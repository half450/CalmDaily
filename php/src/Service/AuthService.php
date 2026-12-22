<?php

declare(strict_types=1);

namespace CalmDaily\Service;

use CalmDaily\Support\Sanitizer;
use Throwable;

final class AuthService
{
    public function __construct(
        private readonly ConfigStore $configStore,
        private readonly PasswordHasher $passwordHasher,
        private readonly Sanitizer $sanitizer,
        private readonly int $maxAttempts,
        private readonly int $lockoutSeconds,
    ) {
    }

    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_logged_in']);
    }

    public function username(): string
    {
        return isset($_SESSION['admin_username']) ? (string) $_SESSION['admin_username'] : 'admin';
    }

    public function userId(): int
    {
        return isset($_SESSION['admin_user_id']) ? (int) $_SESSION['admin_user_id'] : 0;
    }

    public function isLoginLocked(): bool
    {
        $key = $this->loginAttemptKey();
        if (empty($_SESSION[$key]) || !is_array($_SESSION[$key])) {
            return false;
        }

        $attempts = $_SESSION[$key];
        $count = (int) ($attempts['count'] ?? 0);
        $last = (int) ($attempts['last'] ?? 0);

        if ($count < $this->maxAttempts) {
            return false;
        }

        return (time() - $last) < $this->lockoutSeconds;
    }

    public function attemptLogin(string $username, string $password): true|string
    {
        if ($this->isLoginLocked()) {
            return '登录尝试过多，请稍后再试。';
        }

        $username = $this->sanitizer->string($username, 50);
        if ($username === '') {
            $this->registerFailedLogin();
            return '用户名或密码错误。';
        }

        try {
            $user = $this->configStore->findAdminUser($username);
        } catch (Throwable) {
            return '数据库连接失败，请检查 weixin/db.php（生产）或 php/db.php（测试机）与数据表是否已初始化。';
        }

        if (
            !$user
            || (int) $user['status'] !== 1
            || !$this->passwordHasher->verify($password, (string) $user['password_hash'])
        ) {
            $this->registerFailedLogin();
            return '用户名或密码错误。';
        }

        session_regenerate_id(true);
        $this->clearFailedLogin();
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user_id'] = (int) $user['id'];
        $_SESSION['admin_username'] = (string) $user['username'];
        $_SESSION['admin_login_at'] = time();

        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }
        session_destroy();
    }

    private function loginAttemptKey(): string
    {
        return 'login_attempts_' . md5($this->sanitizer->clientIp());
    }

    private function registerFailedLogin(): void
    {
        $key = $this->loginAttemptKey();
        if (empty($_SESSION[$key]) || !is_array($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'last' => time()];
        }

        $_SESSION[$key]['count'] = (int) $_SESSION[$key]['count'] + 1;
        $_SESSION[$key]['last'] = time();
    }

    private function clearFailedLogin(): void
    {
        unset($_SESSION[$this->loginAttemptKey()]);
    }
}
