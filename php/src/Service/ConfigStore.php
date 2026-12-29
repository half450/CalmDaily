<?php

declare(strict_types=1);

namespace CalmDaily\Service;

use CalmDaily\Database\Db;
use CalmDaily\Database\DbProvider;
use CalmDaily\Support\Sanitizer;
use Throwable;

final class ConfigStore
{
    private string $lastDbError = '';

    /** @var array<string, mixed>|null */
    private ?array $liveSaveMeta = null;

    public function __construct(
        private readonly DbProvider $dbProvider,
        private readonly Sanitizer $sanitizer,
        private readonly LiveApiService $liveApi,
        private readonly UploadService $uploadService,
        private readonly PasswordHasher $passwordHasher,
    ) {
    }

    private function db(): Db
    {
        return $this->dbProvider->get();
    }

    public function getLastDbError(): string
    {
        return $this->lastDbError;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLiveSaveMeta(): ?array
    {
        return $this->liveSaveMeta;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultSiteConfig(): array
    {
        return [
            'live' => [
                'enabled' => true,
                'contId' => '1458876',
                'forwardType' => '8',
                'streamUrl' => 'https://css.cyol.com/zqh/1458876.m3u8',
                'title' => '“青年舒压艺术空间”慢直播',
                'poster' => 'https://prod-cyolcos-1409912444.cos.ap-beijing.myqcloud.com/image/20260902/1788311233408.JPEG?imageMogr2/thumbnail/1000x/ignore-error/1',
            ],
            'navButtons' => [
                ['img' => 'assets/button1_video.png', 'alt' => '舒压视频', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1553621']],
                ['img' => 'assets/button2_art.png', 'alt' => '舒压艺术', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1553540']],
                ['img' => 'assets/button3_community.png', 'alt' => '舒压社群', 'visible' => true, 'jump' => ['forwardType' => '54', 'contId' => '19']],
                ['img' => 'assets/button4_live.png', 'alt' => '舒压直播', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1553720']],
                ['img' => 'assets/button5_music.png', 'alt' => '舒压音乐', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1553708']],
                ['img' => 'assets/button6_poem.png', 'alt' => '舒压诗歌', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1553712']],
                ['img' => 'assets/button7_news.png', 'alt' => '中青健闻', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1553425']],
                ['img' => 'assets/button8_mental.png', 'alt' => '心理健康', 'visible' => true, 'jump' => ['forwardType' => '6', 'link' => 'https://news.youth.cn/zt/wrxlzzcz/']],
                ['img' => 'assets/button9_course.png', 'alt' => '专家课程', 'visible' => true, 'jump' => ['forwardType' => '9', 'contId' => '1554298']],
            ],
            'waterfall' => [
                'showTime' => false,
                'contIds' => ['1553621', '1553540', '1553720', '1553708', '1553712', '1553425', '1554298'],
            ],
            'recommend' => [
                'enabled' => true,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function readSiteConfig(): array
    {
        try {
            $db = $this->db();
            $liveStmt = $db->prepare(
                'SELECT enabled, cont_id, forward_type, stream_url, title, poster FROM calmdaily_live WHERE id = 1 LIMIT 1'
            );
            $liveStmt->execute([]);
            $live = $liveStmt->fetch();

            $navStmt = $db->prepare(
                'SELECT img, alt, jump_enabled, forward_type, cont_id, link_url, node_id FROM calmdaily_nav_button ORDER BY sort_order ASC, id ASC'
            );
            $navStmt->execute([]);
            $navRows = $navStmt->fetchAll();

            $wfStmt = $db->prepare(
                'SELECT show_time, cont_ids FROM calmdaily_waterfall WHERE id = 1 LIMIT 1'
            );
            $wfStmt->execute([]);
            $wf = $wfStmt->fetch();

            $recommendEnabled = true;
            try {
                $recStmt = $db->prepare(
                    'SELECT enabled FROM calmdaily_recommend WHERE id = 1 LIMIT 1'
                );
                $recStmt->execute([]);
                $rec = $recStmt->fetch();
                if ($rec) {
                    $recommendEnabled = (int) $rec['enabled'] === 1;
                }
            } catch (Throwable) {
                $recommendEnabled = true;
            }

            if (!$live || $navRows === [] || !$wf) {
                return $this->defaultSiteConfig();
            }

            return $this->normalizeSiteConfig([
                'live' => [
                    'enabled' => (int) $live['enabled'] === 1,
                    'contId' => $live['cont_id'],
                    'forwardType' => $live['forward_type'],
                    'streamUrl' => $live['stream_url'],
                    'title' => $live['title'],
                    'poster' => $live['poster'],
                ],
                'navButtons' => $this->rowsToNavButtons($navRows),
                'waterfall' => [
                    'showTime' => (int) $wf['show_time'] === 1,
                    'contIds' => $this->parseContIds((string) $wf['cont_ids']),
                ],
                'recommend' => [
                    'enabled' => $recommendEnabled,
                ],
            ]);
        } catch (Throwable) {
            return $this->defaultSiteConfig();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function publicSiteConfig(): array
    {
        $config = $this->readSiteConfig();
        $visibleButtons = [];
        foreach ($config['navButtons'] as $btn) {
            if (empty($btn['visible'])) {
                continue;
            }
            $visibleButtons[] = [
                'img' => $btn['img'],
                'alt' => $btn['alt'],
                'jump' => $btn['jump'] ?? null,
            ];
        }
        $config['navButtons'] = $visibleButtons;
        $topicIds = $this->topicContIdsFromNavButtons($visibleButtons);
        if ($topicIds !== []) {
            $config['waterfall']['contIds'] = $topicIds;
        }
        return $config;
    }

    /**
     * 瀑布流专题 ID：取导航里可见的专题按钮，保持按钮顺序并去重。
     *
     * @param list<array<string, mixed>> $buttons
     * @return list<string>
     */
    private function topicContIdsFromNavButtons(array $buttons): array
    {
        $ids = [];
        foreach ($buttons as $btn) {
            if (!is_array($btn)) {
                continue;
            }
            $jump = $btn['jump'] ?? null;
            if (!is_array($jump) || (string) ($jump['forwardType'] ?? '') !== '9') {
                continue;
            }
            $id = $this->sanitizer->contId($jump['contId'] ?? '');
            if ($id !== '' && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * @param array<string, mixed> $post
     */
    public function saveLiveFromPost(array $post): bool
    {
        try {
            $pageInput = $post['live_page_url'] ?? '';
            $titleOverride = $post['live_title'] ?? '';
            $detail = $this->liveApi->resolveFromPageInput($pageInput, $titleOverride);

            if (!is_array($detail)) {
                $this->lastDbError = is_string($detail) ? $detail : '直播信息解析失败';
                return false;
            }

            $existing = $this->readSiteConfig();
            $streamUrl = (string) $detail['streamUrl'];
            if ($streamUrl === '' && !empty($existing['live']['streamUrl'])) {
                $streamUrl = (string) $existing['live']['streamUrl'];
            }

            $poster = (string) $detail['poster'];
            if ($poster === '' && !empty($existing['live']['poster'])) {
                $poster = (string) $existing['live']['poster'];
            }

            $enabled = !empty($post['live_enabled']);

            $stmt = $this->db()->prepare(
                'UPDATE calmdaily_live SET enabled = ?, cont_id = ?, forward_type = ?, stream_url = ?, title = ?, poster = ? WHERE id = 1'
            );
            $stmt->execute([
                $enabled ? 1 : 0,
                $detail['contId'],
                '8',
                $streamUrl,
                $detail['title'],
                $poster,
            ]);

            $this->lastDbError = '';
            $this->liveSaveMeta = [
                'statusText' => $detail['statusText'],
                'contId' => $detail['contId'],
                'isOnAir' => !empty($detail['isOnAir']),
            ];
            return true;
        } catch (Throwable $e) {
            $this->lastDbError = $e->getMessage();
            return false;
        }
    }

    /**
     * @param array<string, mixed> $post
     */
    public function saveWaterfallFromPost(array $post): bool
    {
        try {
            $stmt = $this->db()->prepare('UPDATE calmdaily_waterfall SET show_time = ? WHERE id = 1');
            $stmt->execute([
                !empty($post['waterfall_show_time']) ? 1 : 0,
            ]);

            if (!$this->saveRecommendFromPost($post)) {
                return false;
            }

            $this->lastDbError = '';
            return true;
        } catch (Throwable $e) {
            $this->lastDbError = $e->getMessage();
            return false;
        }
    }

    /**
     * @param array<string, mixed> $post
     */
    public function saveRecommendFromPost(array $post): bool
    {
        try {
            $enabled = !empty($post['recommend_enabled']) ? 1 : 0;
            $stmt = $this->db()->prepare(
                'INSERT INTO calmdaily_recommend (id, enabled) VALUES (1, ?)
                 ON DUPLICATE KEY UPDATE enabled = VALUES(enabled)'
            );
            $stmt->execute([$enabled]);
            $this->lastDbError = '';
            return true;
        } catch (Throwable $e) {
            $this->lastDbError = $e->getMessage();
            return false;
        }
    }

    public function isRecommendEnabled(): bool
    {
        $config = $this->readSiteConfig();
        return !empty($config['recommend']['enabled']);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     */
    public function saveNavFromPost(array $post, array $files): bool
    {
        try {
            $buttons = [];
            $rows = isset($post['nav_alt']) && is_array($post['nav_alt']) ? $post['nav_alt'] : [];

            foreach ($rows as $index => $alt) {
                $alt = $this->sanitizer->string($alt, 40);
                if ($alt === '') {
                    continue;
                }

                $existingImg = $this->sanitizer->navImagePath($post['nav_img_existing'][$index] ?? '');
                $img = $existingImg;

                if (
                    isset($files['nav_img']['name'][$index])
                    && (int) $files['nav_img']['error'][$index] === UPLOAD_ERR_OK
                ) {
                    $uploaded = $this->uploadService->saveNavImage(
                        (string) $files['nav_img']['tmp_name'][$index],
                        (string) $files['nav_img']['name'][$index],
                        (int) $files['nav_img']['size'][$index]
                    );
                    if ($uploaded !== '') {
                        $img = $uploaded;
                    }
                }

                if ($img === '') {
                    continue;
                }

                $visible = !empty($post['nav_visible'][$index]);
                $forwardType = $this->sanitizer->navForwardType($post['nav_forward_type'][$index] ?? '');
                $contId = $this->sanitizer->contId($post['nav_cont_id'][$index] ?? '');
                $link = $this->sanitizer->url($post['nav_link'][$index] ?? '', 500);
                $nodeId = $this->sanitizer->contId($post['nav_node_id'][$index] ?? '');
                if ($forwardType === '6') {
                    $contId = '';
                } else {
                    $link = '';
                }
                if ($forwardType !== '9') {
                    $nodeId = '';
                }

                $buttons[] = [
                    'img' => $img,
                    'alt' => $alt,
                    'visible' => $visible,
                    'forwardType' => $forwardType,
                    'contId' => $contId,
                    'link' => $link,
                    'nodeId' => $nodeId,
                ];
            }

            if ($buttons === []) {
                return false;
            }

            $normalized = $this->normalizeSiteConfig(['navButtons' => $buttons]);
            $buttons = $normalized['navButtons'];

            $db = $this->db();
            $db->beginTransaction();
            $db->exec('DELETE FROM calmdaily_nav_button');

            $insert = $db->prepare(
                'INSERT INTO calmdaily_nav_button (sort_order, img, alt, jump_enabled, forward_type, cont_id, link_url, node_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($buttons as $sort => $btn) {
                $forwardType = !empty($btn['forwardType']) ? $btn['forwardType'] : null;
                $contId = !empty($btn['contId']) ? $btn['contId'] : null;
                $link = !empty($btn['link']) ? $btn['link'] : null;
                $nodeId = !empty($btn['nodeId']) ? $btn['nodeId'] : null;

                $insert->execute([
                    $sort + 1,
                    $btn['img'],
                    $btn['alt'],
                    !empty($btn['visible']) ? 1 : 0,
                    $forwardType,
                    $contId,
                    $link,
                    $nodeId,
                ]);
            }

            $db->commit();
            $this->lastDbError = '';
            return true;
        } catch (Throwable $e) {
            try {
                if ($this->db()->inTransaction()) {
                    $this->db()->rollBack();
                }
            } catch (Throwable) {
            }
            $this->lastDbError = $e->getMessage();
            return false;
        }
    }

    /**
     * @return array<string, mixed>|false
     */
    public function findAdminUser(string $username): array|false
    {
        $stmt = $this->db()->prepare(
            'SELECT id, username, password_hash, status FROM calmdaily_admin_user WHERE username = ? LIMIT 1'
        );
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function changeAdminPassword(int $userId, string $currentPassword, string $newPassword): true|string
    {
        if ($userId <= 0) {
            return '账号无效。';
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            return '新密码长度须为 8～72 位。';
        }

        try {
            $db = $this->db();
            $stmt = $db->prepare(
                'SELECT id, password_hash, status FROM calmdaily_admin_user WHERE id = ? LIMIT 1'
            );
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user || (int) $user['status'] !== 1) {
                return '账号不可用。';
            }

            if (!$this->passwordHasher->verify($currentPassword, (string) $user['password_hash'])) {
                return '当前密码不正确。';
            }

            $hash = $this->passwordHasher->hash($newPassword);
            $upd = $db->prepare('UPDATE calmdaily_admin_user SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, $userId]);

            $this->lastDbError = '';
            return true;
        } catch (Throwable $e) {
            $this->lastDbError = $e->getMessage();
            return '修改密码失败。';
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function rowsToNavButtons(array $rows): array
    {
        $buttons = [];
        foreach ($rows as $row) {
            $forwardType = isset($row['forward_type']) ? (string) $row['forward_type'] : '';
            $contId = isset($row['cont_id']) ? (string) $row['cont_id'] : '';
            $link = isset($row['link_url']) ? (string) $row['link_url'] : '';
            $nodeId = isset($row['node_id']) ? (string) $row['node_id'] : '';

            $jump = null;
            if ($forwardType === '6' && $link !== '') {
                $jump = ['forwardType' => '6', 'link' => $link];
            } elseif ($forwardType !== '' && $contId !== '') {
                $jump = ['forwardType' => $forwardType, 'contId' => $contId];
                if ($forwardType === '9' && $nodeId !== '') {
                    $jump['nodeId'] = $nodeId;
                }
            }

            $buttons[] = [
                'img' => $row['img'],
                'alt' => $row['alt'],
                'visible' => (int) $row['jump_enabled'] === 1,
                'forwardType' => $forwardType,
                'contId' => $contId,
                'link' => $link,
                'nodeId' => $nodeId,
                'jump' => $jump,
            ];
        }

        return $buttons;
    }

    /**
     * @return list<string>
     */
    private function parseContIds(string $raw): array
    {
        $ids = [];
        foreach (preg_split('/[\s,，]+/', trim($raw)) as $id) {
            $clean = $this->sanitizer->contId($id);
            if ($clean !== '') {
                $ids[] = $clean;
            }
        }
        return $ids;
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function normalizeSiteConfig(array $config): array
    {
        $defaults = $this->defaultSiteConfig();
        $out = $defaults;

        if (isset($config['live']) && is_array($config['live'])) {
            $live = $config['live'];
            $out['live']['enabled'] = !empty($live['enabled']);
            $out['live']['contId'] = $this->sanitizer->contId($live['contId'] ?? $defaults['live']['contId']);
            $out['live']['forwardType'] = $this->sanitizer->forwardType($live['forwardType'] ?? $defaults['live']['forwardType']);
            $out['live']['streamUrl'] = $this->sanitizer->url($live['streamUrl'] ?? $defaults['live']['streamUrl'], 500);
            $out['live']['title'] = $this->sanitizer->string($live['title'] ?? $defaults['live']['title'], 120);
            $out['live']['poster'] = $this->sanitizer->url($live['poster'] ?? $defaults['live']['poster'], 500);
        }

        if (isset($config['navButtons']) && is_array($config['navButtons'])) {
            $buttons = [];
            foreach ($config['navButtons'] as $btn) {
                if (!is_array($btn)) {
                    continue;
                }
                $normalizedBtn = $this->normalizeNavButton($btn);
                if ($normalizedBtn !== null) {
                    $buttons[] = $normalizedBtn;
                }
            }
            if ($buttons !== []) {
                $out['navButtons'] = $buttons;
            }
        }

        if (isset($config['waterfall']) && is_array($config['waterfall'])) {
            $wf = $config['waterfall'];
            $out['waterfall']['showTime'] = !empty($wf['showTime']);
            if (isset($wf['contIds']) && is_array($wf['contIds'])) {
                $ids = [];
                foreach ($wf['contIds'] as $id) {
                    $clean = $this->sanitizer->contId($id);
                    if ($clean !== '') {
                        $ids[] = $clean;
                    }
                }
                if ($ids !== []) {
                    $out['waterfall']['contIds'] = $ids;
                }
            }
        }

        if (isset($config['recommend']) && is_array($config['recommend'])) {
            $out['recommend']['enabled'] = !empty($config['recommend']['enabled']);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $btn
     * @return array<string, mixed>|null
     */
    private function normalizeNavButton(array $btn): ?array
    {
        $img = $this->sanitizer->navImagePath($btn['img'] ?? '');
        $alt = $this->sanitizer->string($btn['alt'] ?? '', 40);
        if ($img === '' || $alt === '') {
            return null;
        }

        $forwardType = $this->sanitizer->navForwardType($btn['forwardType'] ?? '');
        $contId = $this->sanitizer->contId($btn['contId'] ?? '');
        $link = $this->sanitizer->url($btn['link'] ?? '', 500);

        $jump = null;
        if (isset($btn['jump']) && is_array($btn['jump'])) {
            $jump = $this->normalizeJump($btn['jump']);
        }
        if ($jump === null) {
            $draft = ['forwardType' => $forwardType];
            if ($forwardType === '6') {
                $draft['link'] = $link;
            } else {
                $draft['contId'] = $contId;
                $draft['nodeId'] = $btn['nodeId'] ?? '';
            }
            $jump = $this->normalizeJump($draft);
        }
        $nodeId = '';
        if ($jump) {
            $forwardType = $jump['forwardType'];
            $contId = $jump['contId'] ?? '';
            $link = $jump['link'] ?? '';
            $nodeId = $jump['nodeId'] ?? '';
        }

        return [
            'img' => $img,
            'alt' => $alt,
            'visible' => !isset($btn['visible']) || !empty($btn['visible']),
            'forwardType' => $forwardType,
            'contId' => $contId,
            'link' => $link,
            'nodeId' => $nodeId,
            'jump' => $jump,
        ];
    }

    /**
     * @param array<string, mixed> $jump
     * @return array<string, string>|null
     */
    private function normalizeJump(array $jump): ?array
    {
        $forwardType = $this->sanitizer->navForwardType($jump['forwardType'] ?? '');
        if ($forwardType === '') {
            return null;
        }

        if ($forwardType === '6') {
            $link = $this->sanitizer->url($jump['link'] ?? '', 500);
            if ($link === '') {
                return null;
            }
            return ['forwardType' => '6', 'link' => $link];
        }

        $contId = $this->sanitizer->contId($jump['contId'] ?? '');
        if ($contId === '') {
            return null;
        }

        $out = ['forwardType' => $forwardType, 'contId' => $contId];
        $nodeId = $this->sanitizer->contId($jump['nodeId'] ?? '');
        if ($forwardType === '9' && $nodeId !== '') {
            $out['nodeId'] = $nodeId;
        }
        return $out;
    }
}
