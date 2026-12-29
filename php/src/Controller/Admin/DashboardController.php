<?php

declare(strict_types=1);

namespace CalmDaily\Controller\Admin;

use CalmDaily\Service\AuthService;
use CalmDaily\Service\ConfigStore;
use CalmDaily\Service\InterestService;
use CalmDaily\Service\LiveApiService;
use CalmDaily\Service\SpecialNewsService;
use CalmDaily\Service\UploadService;
use CalmDaily\Support\AppPaths;
use CalmDaily\Support\Csrf;
use CalmDaily\Support\Sanitizer;
use CalmDaily\Support\View;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class DashboardController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ConfigStore $configStore,
        private readonly InterestService $interestService,
        private readonly LiveApiService $liveApi,
        private readonly SpecialNewsService $specialNews,
        private readonly Sanitizer $sanitizer,
        private readonly Csrf $csrf,
        private readonly View $view,
        private readonly AppPaths $paths,
    ) {
    }

    public function handle(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $message = '';
        $error = '';
        $dbError = $this->configStore->getLastDbError();
        $config = $this->configStore->readSiteConfig();
        $navForwardTypes = $this->sanitizer->allowedNavForwardTypes();
        $activePanel = 'live';
        $username = $this->auth->username();

        $liveForm = [
            'pageUrl' => $this->liveApi->liveDetailPageUrl($config['live']['contId']),
            'title' => $config['live']['title'],
            'enabled' => !empty($config['live']['enabled']),
            'contId' => $config['live']['contId'],
            'statusText' => '',
        ];

        if ($request->getMethod() === 'POST') {
            $body = $request->getParsedBody();
            $body = is_array($body) ? $body : [];
            $files = $request->getUploadedFiles();

            if (!$this->csrf->verify(isset($body['csrf_token']) ? (string) $body['csrf_token'] : null)) {
                $error = '请求无效，请刷新页面后重试。';
            } else {
                $action = (string) ($body['action'] ?? '');
                $ok = false;

                if ($action === 'live_parse' || $action === 'live') {
                    $activePanel = 'live';
                } elseif ($action === 'nav') {
                    $activePanel = 'nav';
                } elseif ($action === 'waterfall') {
                    $activePanel = 'waterfall';
                } elseif ($action === 'interest') {
                    $activePanel = 'interest';
                } elseif ($action === 'password') {
                    $activePanel = 'password';
                }

                if ($action === 'live_parse') {
                    $pageInput = $body['live_page_url'] ?? '';
                    $titleOverride = $body['live_title'] ?? '';
                    $detail = $this->liveApi->resolveFromPageInput($pageInput, $titleOverride);
                    $liveForm['pageUrl'] = $this->sanitizer->string($pageInput, 500);
                    $liveForm['enabled'] = !empty($body['live_enabled']);
                    if (is_array($detail)) {
                        $ok = true;
                        $liveForm['pageUrl'] = $detail['pageUrl'];
                        $liveForm['title'] = $detail['title'];
                        $liveForm['contId'] = $detail['contId'];
                        $liveForm['statusText'] = $detail['statusText'];
                        $message = '已解析直播信息，可修改标题后点击「更新直播配置」。当前状态：' . $detail['statusText'];
                    } else {
                        $error = is_string($detail) ? $detail : '解析失败';
                        if ((string) $titleOverride !== '') {
                            $liveForm['title'] = $this->sanitizer->string($titleOverride, 120);
                        }
                    }
                } elseif ($action === 'live') {
                    $ok = $this->configStore->saveLiveFromPost($body);
                    if ($ok) {
                        $meta = $this->configStore->getLiveSaveMeta();
                        $status = ($meta && !empty($meta['statusText'])) ? (string) $meta['statusText'] : '';
                        $message = '直播配置已更新。' . ($status !== '' ? ' 当前状态：' . $status : '');
                    } else {
                        $message = '直播配置保存失败。';
                    }
                    $liveForm['pageUrl'] = isset($body['live_page_url'])
                        ? $this->sanitizer->string($body['live_page_url'], 500)
                        : $liveForm['pageUrl'];
                    $liveForm['title'] = isset($body['live_title'])
                        ? $this->sanitizer->string($body['live_title'], 120)
                        : $liveForm['title'];
                    $liveForm['enabled'] = !empty($body['live_enabled']);
                } elseif ($action === 'nav') {
                    if (!UploadService::ENABLED && $this->hasUploadedFile($files)) {
                        $error = UploadService::DISABLED_MESSAGE . '本次未保存，请去掉所选图片后重试。';
                    } else {
                        $ok = $this->configStore->saveNavFromPost(
                            $body,
                            UploadService::ENABLED ? $this->normalizeFiles($files) : []
                        );
                        $message = $ok ? '导航按钮已保存。' : '导航按钮保存失败，请检查图标与名称。';
                    }
                } elseif ($action === 'waterfall') {
                    $ok = $this->configStore->saveWaterfallFromPost($body);
                    $message = $ok ? '瀑布流配置已保存。' : '瀑布流配置保存失败。';
                } elseif ($action === 'password') {
                    $result = $this->configStore->changeAdminPassword(
                        $this->auth->userId(),
                        (string) ($body['current_password'] ?? ''),
                        (string) ($body['new_password'] ?? '')
                    );
                    if ($result === true) {
                        $ok = true;
                        $message = '密码已更新。';
                    } else {
                        $error = is_string($result) ? $result : '修改密码失败。';
                    }
                } else {
                    $error = '未知操作。';
                }

                if (!$ok && $error === '') {
                    $error = $message;
                    $message = '';
                }

                $dbError = $this->configStore->getLastDbError();
                $config = $this->configStore->readSiteConfig();
                if ($action === 'live' && $ok) {
                    $liveForm['pageUrl'] = $this->liveApi->liveDetailPageUrl($config['live']['contId']);
                    $liveForm['title'] = $config['live']['title'];
                    $liveForm['enabled'] = !empty($config['live']['enabled']);
                    $liveForm['contId'] = $config['live']['contId'];
                    $meta = $this->configStore->getLiveSaveMeta();
                    if ($meta && !empty($meta['statusText'])) {
                        $liveForm['statusText'] = (string) $meta['statusText'];
                    }
                }
            }
        } else {
            $params = $request->getQueryParams();
            if (isset($params['panel'])) {
                $panel = $this->sanitizer->string($params['panel'], 20);
                if (in_array($panel, ['live', 'nav', 'waterfall', 'interest', 'password'], true)) {
                    $activePanel = $panel;
                }
            }
        }

        $interestReport = $this->loadInterestReport($config, $dbError);

        return $this->view->render($response, 'admin/dashboard.php', [
            'message' => $message,
            'error' => $error,
            'dbError' => $dbError,
            'config' => $config,
            'interestReport' => $interestReport,
            'navForwardTypes' => $navForwardTypes,
            'activePanel' => $activePanel,
            'username' => $username,
            'liveForm' => $liveForm,
            'csrfToken' => $this->csrf->token(),
            'uploadsEnabled' => UploadService::ENABLED,
            'uploadDisabledMessage' => UploadService::DISABLED_MESSAGE,
            'adminUrl' => $this->paths->url('/admin'),
            'logoutUrl' => $this->paths->url('/admin/logout'),
            'parseLiveUrl' => $this->paths->url('/admin/parse-live'),
            'assetsCss' => $this->adminCssUrl(),
            'e' => static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'),
        ]);
    }

    /**
     * 请求里是否带了实际选择的上传文件（递归检查 PSR-7 UploadedFile 树）。
     *
     * @param array<mixed> $files
     */
    private function hasUploadedFile(array $files): bool
    {
        foreach ($files as $file) {
            if (is_array($file)) {
                if ($this->hasUploadedFile($file)) {
                    return true;
                }
            } elseif (is_object($file) && method_exists($file, 'getError')
                && (int) $file->getError() !== UPLOAD_ERR_NO_FILE) {
                return true;
            }
        }

        return false;
    }

    private function adminCssUrl(): string
    {
        $cssFile = dirname(__DIR__, 3) . '/public/assets/admin.css';
        $version = is_file($cssFile) ? (string) filemtime($cssFile) : '1';
        return $this->paths->assetUrl('/assets/admin.css') . '?v=' . $version;
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function loadInterestReport(array $config, string &$dbError): array
    {
        $nodeNames = $this->resolveInterestNodeNames($config);

        try {
            return $this->interestService->adminReport($nodeNames);
        } catch (Throwable) {
            if ($dbError === '') {
                $dbError = '读取兴趣数据失败。';
            }
            return [
                'windowDays' => 90,
                'userCount' => 0,
                'loggedInCount' => 0,
                'guestCount' => 0,
                'eventCount' => 0,
                'topics' => [],
                'users' => [],
                'truncated' => false,
            ];
        }
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, string>
     */
    private function resolveInterestNodeNames(array $config): array
    {
        $names = [];
        $topicLabels = [];

        foreach ($config['navButtons'] ?? [] as $btn) {
            if (!is_array($btn)) {
                continue;
            }
            $label = trim((string) ($btn['alt'] ?? ''));
            $nodeId = trim((string) ($btn['nodeId'] ?? ''));
            if ($nodeId !== '' && $label !== '') {
                $names[$nodeId] = $label;
            }

            $jump = isset($btn['jump']) && is_array($btn['jump']) ? $btn['jump'] : [];
            $forwardType = (string) ($jump['forwardType'] ?? $btn['forwardType'] ?? '');
            $contId = trim((string) ($jump['contId'] ?? $btn['contId'] ?? ''));
            if ($forwardType === '9' && $contId !== '') {
                $topicLabels[$contId] = $label;
            }
        }

        foreach ($config['waterfall']['contIds'] ?? [] as $contId) {
            $contId = trim((string) $contId);
            if ($contId !== '' && $contId !== '1448267' && !isset($topicLabels[$contId])) {
                $topicLabels[$contId] = '';
            }
        }

        try {
            $nodesByContId = $this->specialNews->nodesByContIds(array_keys($topicLabels));
        } catch (Throwable) {
            return $names;
        }

        foreach ($nodesByContId as $contId => $nodes) {
            $topicLabel = trim((string) ($topicLabels[$contId] ?? ''));
            $single = count($nodes) === 1;
            foreach ($nodes as $node) {
                $nodeId = trim((string) ($node['id'] ?? ''));
                $nodeName = trim((string) ($node['name'] ?? ''));
                if ($nodeId === '') {
                    continue;
                }
                if ($single && $topicLabel !== '') {
                    $names[$nodeId] = $topicLabel;
                } elseif ($nodeName !== '') {
                    $names[$nodeId] = $topicLabel !== '' && $topicLabel !== $nodeName
                        ? ($topicLabel . ' / ' . $nodeName)
                        : $nodeName;
                } elseif ($topicLabel !== '') {
                    $names[$nodeId] = $topicLabel;
                }
            }
        }

        return $names;
    }

    /**
     * Convert PSR-7 uploaded files tree into the classic $_FILES-like shape expected by ConfigStore.
     *
     * @param array<string, mixed> $files
     * @return array<string, mixed>
     */
    private function normalizeFiles(array $files): array
    {
        if (!isset($files['nav_img'])) {
            return [];
        }

        $nav = $files['nav_img'];
        if (!is_array($nav)) {
            return [
                'nav_img' => [
                    'name' => [$nav->getClientFilename()],
                    'type' => [$nav->getClientMediaType()],
                    'tmp_name' => [$nav->getStream()->getMetadata('uri')],
                    'error' => [$nav->getError()],
                    'size' => [$nav->getSize()],
                ],
            ];
        }

        $out = [
            'nav_img' => [
                'name' => [],
                'type' => [],
                'tmp_name' => [],
                'error' => [],
                'size' => [],
            ],
        ];

        foreach ($nav as $index => $file) {
            if (!is_object($file) || !method_exists($file, 'getError')) {
                continue;
            }
            // Move to a real temp path for move_uploaded_file compatibility when possible.
            $tmp = $file->getStream()->getMetadata('uri');
            if (!is_string($tmp) || $tmp === '' || !is_file($tmp)) {
                $tmp = tempnam(sys_get_temp_dir(), 'cdnav');
                if ($tmp === false) {
                    continue;
                }
                $file->moveTo($tmp);
            }

            $out['nav_img']['name'][$index] = (string) $file->getClientFilename();
            $out['nav_img']['type'][$index] = (string) $file->getClientMediaType();
            $out['nav_img']['tmp_name'][$index] = $tmp;
            $out['nav_img']['error'][$index] = (int) $file->getError();
            $out['nav_img']['size'][$index] = (int) $file->getSize();
        }

        return $out;
    }
}
