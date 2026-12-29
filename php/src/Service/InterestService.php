<?php

declare(strict_types=1);

namespace CalmDaily\Service;

use CalmDaily\Database\Db;
use CalmDaily\Database\DbProvider;

final class InterestService
{
    private const SOURCE_WEIGHTS = ['nav' => 3, 'article' => 1];
    private const HALF_LIFE_DAYS = 14;
    private const WINDOW_DAYS = 90;

    /** 改专题统计前留下的栏目 nodeId，读旧数据时归并到对应专题 */
    private const LEGACY_NODE_TO_TOPIC = [
        '3995' => '1553621',
        '3994' => '1553540',
        '4000' => '1553720',
        '3998' => '1553708',
        '3999' => '1553712',
        '3993' => '1553425',
        '4001' => '1554298',
    ];

    public function __construct(private readonly DbProvider $dbProvider)
    {
    }

    private function db(): Db
    {
        return $this->dbProvider->get();
    }

    public static function cleanId(mixed $value): string
    {
        $value = trim((string) (is_scalar($value) ? $value : ''));
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1 ? $value : '';
    }

    public static function cleanNumber(mixed $value): ?int
    {
        $value = trim((string) (is_scalar($value) ? $value : ''));
        if (preg_match('/^[1-9][0-9]{0,17}$/', $value) !== 1) {
            return null;
        }
        return (int) $value;
    }

    public static function isValidSource(string $source): bool
    {
        return isset(self::SOURCE_WEIGHTS[$source]);
    }

    public static function normalizeTopicId(mixed $value): ?string
    {
        $id = self::cleanNumber($value);
        if ($id === null) {
            return null;
        }
        $key = (string) $id;
        return self::LEGACY_NODE_TO_TOPIC[$key] ?? $key;
    }

    public function record(string $userId, string $clientId, int $topicContId, string $source, ?int $contId): void
    {
        $stmt = $this->db()->prepare(
            'INSERT INTO calmdaily_interest_event (user_id, client_id, node_id, source, cont_id) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $clientId, $topicContId, $source, $contId]);
    }

    /**
     * 按专题汇总兴趣分：按钮 3 分、稿件 1 分，按半衰期 14 天衰减。
     *
     * @return array<string, float>
     */
    public function scores(string $userId, string $clientId): array
    {
        $where = [];
        $params = [];
        if ($userId !== '') {
            $where[] = 'user_id = ?';
            $params[] = $userId;
        }
        if ($clientId !== '') {
            $where[] = 'client_id = ?';
            $params[] = $clientId;
        }
        if ($where === []) {
            return [];
        }

        $sql = sprintf(
            "SELECT node_id,
                SUM(IF(source = 'nav', %d, %d) * POW(0.5, TIMESTAMPDIFF(SECOND, created_at, NOW()) / 86400 / %d)) AS score
             FROM calmdaily_interest_event
             WHERE created_at >= NOW() - INTERVAL %d DAY AND (%s)
             GROUP BY node_id",
            self::SOURCE_WEIGHTS['nav'],
            self::SOURCE_WEIGHTS['article'],
            self::HALF_LIFE_DAYS,
            self::WINDOW_DAYS,
            implode(' OR ', $where),
        );

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        $scores = [];
        foreach ($stmt->fetchAll() as $row) {
            $topicId = self::normalizeTopicId($row['node_id'] ?? '');
            $score = round((float) $row['score'], 3);
            if ($topicId === null || $score <= 0) {
                continue;
            }
            $scores[$topicId] = round(($scores[$topicId] ?? 0) + $score, 3);
        }
        return $scores;
    }

    /**
     * 后台兴趣概览：近 90 天有点击的用户视为已做个性化推荐。
     *
     * @param array<string, string> $topicNames 专题 contId => 导航按钮名称
     * @return array{
     *   windowDays: int,
     *   userCount: int,
     *   loggedInCount: int,
     *   guestCount: int,
     *   eventCount: int,
     *   topics: list<array{nodeId: string, name: string, userCount: int, clicks: int, score: float}>,
     *   users: list<array{kind: string, id: string, clicks: int, lastActive: string, hobbies: list<array{nodeId: string, name: string, score: float}>}>,
     *   truncated: bool
     * }
     */
    public function adminReport(array $topicNames): array
    {
        $empty = [
            'windowDays' => self::WINDOW_DAYS,
            'userCount' => 0,
            'loggedInCount' => 0,
            'guestCount' => 0,
            'eventCount' => 0,
            'topics' => [],
            'users' => [],
            'truncated' => false,
        ];

        $stmt = $this->db()->prepare(
            'SELECT user_id, client_id, node_id, source, created_at
             FROM calmdaily_interest_event
             WHERE created_at >= NOW() - INTERVAL ' . self::WINDOW_DAYS . ' DAY
             ORDER BY created_at ASC, id ASC'
        );
        $stmt->execute([]);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return $empty;
        }

        $clientToUser = [];
        foreach ($rows as $row) {
            $userId = self::cleanId($row['user_id'] ?? '');
            $clientId = self::cleanId($row['client_id'] ?? '');
            if ($userId !== '' && $clientId !== '') {
                $clientToUser[$clientId] = $userId;
            }
        }

        $now = time();
        $users = [];
        foreach ($rows as $row) {
            $userId = self::cleanId($row['user_id'] ?? '');
            $clientId = self::cleanId($row['client_id'] ?? '');
            if ($userId === '' && $clientId !== '' && isset($clientToUser[$clientId])) {
                $userId = $clientToUser[$clientId];
            }

            if ($userId !== '') {
                $key = 'user:' . $userId;
                $kind = 'user';
                $id = $userId;
            } elseif ($clientId !== '') {
                $key = 'client:' . $clientId;
                $kind = 'guest';
                $id = $clientId;
            } else {
                continue;
            }

            $nodeId = self::normalizeTopicId($row['node_id'] ?? '');
            if ($nodeId === null) {
                continue;
            }

            $source = (string) ($row['source'] ?? '');
            $weight = self::SOURCE_WEIGHTS[$source] ?? 0;
            if ($weight <= 0) {
                continue;
            }

            $createdAt = (string) ($row['created_at'] ?? '');
            $createdTs = strtotime($createdAt) ?: $now;
            $ageSeconds = max(0, $now - $createdTs);
            $score = $weight * (0.5 ** ($ageSeconds / 86400 / self::HALF_LIFE_DAYS));

            if (!isset($users[$key])) {
                $users[$key] = [
                    'kind' => $kind,
                    'id' => $id,
                    'clicks' => 0,
                    'lastActive' => $createdAt,
                    'scores' => [],
                ];
            }
            $users[$key]['clicks']++;
            $users[$key]['lastActive'] = $createdAt;
            $users[$key]['scores'][$nodeId] = ($users[$key]['scores'][$nodeId] ?? 0) + $score;
        }

        $topicUsers = [];
        $topicClicks = [];
        $topicScores = [];
        $userRows = [];
        $loggedInCount = 0;
        $guestCount = 0;

        foreach ($users as $user) {
            if ($user['kind'] === 'user') {
                $loggedInCount++;
            } else {
                $guestCount++;
            }

            $hobbies = [];
            foreach ($user['scores'] as $nodeId => $score) {
                $score = round((float) $score, 3);
                if ($score <= 0) {
                    continue;
                }
                $hobbies[] = [
                    'nodeId' => (string) $nodeId,
                    'name' => $this->topicName((string) $nodeId, $topicNames),
                    'score' => $score,
                ];
                $topicUsers[$nodeId] = ($topicUsers[$nodeId] ?? 0) + 1;
                $topicScores[$nodeId] = ($topicScores[$nodeId] ?? 0) + $score;
            }
            usort($hobbies, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

            $userRows[] = [
                'kind' => $user['kind'],
                'id' => $user['id'],
                'clicks' => $user['clicks'],
                'lastActive' => $user['lastActive'],
                'hobbies' => $hobbies,
            ];
        }

        foreach ($rows as $row) {
            $nodeId = self::normalizeTopicId($row['node_id'] ?? '');
            if ($nodeId !== null) {
                $topicClicks[$nodeId] = ($topicClicks[$nodeId] ?? 0) + 1;
            }
        }

        $topics = [];
        foreach ($topicUsers as $nodeId => $userCount) {
            $topics[] = [
                'nodeId' => (string) $nodeId,
                'name' => $this->topicName((string) $nodeId, $topicNames),
                'userCount' => $userCount,
                'clicks' => $topicClicks[$nodeId] ?? 0,
                'score' => round((float) ($topicScores[$nodeId] ?? 0), 3),
            ];
        }
        usort($topics, static function (array $a, array $b): int {
            return [$b['userCount'], $b['score'], $b['clicks']] <=> [$a['userCount'], $a['score'], $a['clicks']];
        });

        usort($userRows, static fn (array $a, array $b): int => strcmp($b['lastActive'], $a['lastActive']));
        $limit = 200;
        $truncated = count($userRows) > $limit;
        if ($truncated) {
            $userRows = array_slice($userRows, 0, $limit);
        }

        return [
            'windowDays' => self::WINDOW_DAYS,
            'userCount' => $loggedInCount + $guestCount,
            'loggedInCount' => $loggedInCount,
            'guestCount' => $guestCount,
            'eventCount' => count($rows),
            'topics' => $topics,
            'users' => $userRows,
            'truncated' => $truncated,
        ];
    }

    /**
     * @param array<string, string> $topicNames
     */
    private function topicName(string $topicId, array $topicNames): string
    {
        $name = trim((string) ($topicNames[$topicId] ?? ''));
        return $name !== '' ? $name : '专题';
    }
}
