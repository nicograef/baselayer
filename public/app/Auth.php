<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/** One password, one session cookie. The session exists on /admin only; the public site sets no cookie. */
final class Auth
{
    public const MIN_LENGTH = 12;
    private const MAX_LENGTH = 1000;
    private const IDLE = 2 * 3600;
    private const LIFETIME = 12 * 3600;
    private const MAX_FAILURES = 5;
    private const LOCK = 15 * 60;

    public function __construct(
        private readonly Store $store,
        private readonly string $cookiePath,
        private readonly bool $https,
    ) {
    }

    public function configured(): bool
    {
        return $this->hash() !== '';
    }

    /**
     * The setup code proves FTP access: only who can read data/ may set the first password.
     * Kept in data/auth.php until the password is set, so a person can open and read it.
     */
    public function setupCode(): string
    {
        $code = $this->store->read('auth')['setup'] ?? null;
        if (!is_string($code)) {
            $this->store->update('auth', static function (array $auth): array {
                if (!is_string($auth['setup'] ?? null)) {
                    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                    $auth['setup'] = '';
                    for ($i = 0; $i < 12; $i++) {
                        $auth['setup'] .= ($i > 0 && $i % 4 === 0 ? '-' : '') . $alphabet[random_int(0, 31)];
                    }
                }
                return $auth;
            });
            $code = $this->store->read('auth')['setup'] ?? '';
        }
        return is_string($code) ? $code : '';
    }

    public function setupCodeValid(string $given): bool
    {
        $code = $this->setupCode();
        $given = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $given));
        return $code !== '' && hash_equals(str_replace('-', '', $code), $given);
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Own folder: the shared default is readable by other accounts on many hosts, and Debian never cleans a custom one.
        session_save_path($this->store->dir . '/sessions');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) self::LIFETIME);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '20');
        session_name($this->https ? '__Secure-baselayer' : 'baselayer');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $this->cookiePath,
            'secure' => $this->https,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    public function loggedIn(): bool
    {
        $now = time();
        $ok = ($_SESSION['key'] ?? null) === $this->fingerprint()
            && $this->configured()
            && is_int($_SESSION['since'] ?? null) && $now - $_SESSION['since'] < self::LIFETIME
            && is_int($_SESSION['seen'] ?? null) && $now - $_SESSION['seen'] < self::IDLE;
        if ($ok) {
            $_SESSION['seen'] = $now;
        }
        return $ok;
    }

    /** @return string|null an error key for t(), or null when the password is acceptable */
    public static function passwordError(string $password, string $repeat): ?string
    {
        return match (true) {
            strlen($password) < self::MIN_LENGTH || strlen($password) > self::MAX_LENGTH => 'err_password_length',
            $password !== $repeat => 'err_password_repeat',
            default => null,
        };
    }

    /** Stores the password and signs this browser in. Every other session ends: its fingerprint no longer matches. */
    public function setPassword(string $password): void
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
        $hash = password_hash($password, $algo);
        $this->store->update('auth', static function (array $auth) use ($hash): array {
            $auth['hash'] = $hash;
            $auth['secret'] = is_string($auth['secret'] ?? null) ? $auth['secret'] : bin2hex(random_bytes(32));
            unset($auth['setup']);
            return $auth;
        });
        $this->signIn();
    }

    /**
     * The failure is counted before the slow hash check, under the lock, so parallel guesses cannot share one count.
     *
     * @return 'ok'|'bad'|'locked'
     */
    public function attempt(string $password, string $ip): string
    {
        $key = hash_hmac('sha256', $ip, $this->secret());
        $now = time();
        $locked = false;
        $this->store->update('throttle', static function (array $all) use ($key, $now, &$locked): array {
            $all = array_filter($all, static fn (mixed $e): bool => is_array($e) && is_int($e['n'] ?? null) && is_int($e['t'] ?? null) && $now - $e['t'] < self::LOCK);
            $failures = $all[$key]['n'] ?? 0;
            $locked = $failures >= self::MAX_FAILURES;
            if (!$locked) {
                $all[$key] = ['n' => $failures + 1, 't' => $now];
            }
            return $all;
        });
        if ($locked) {
            return 'locked';
        }
        if (!$this->verify($password)) {
            return 'bad';
        }
        $this->store->update('throttle', static function (array $all) use ($key): array {
            unset($all[$key]);
            return $all;
        });
        $this->signIn();
        return 'ok';
    }

    public function verify(string $password): bool
    {
        return strlen($password) <= self::MAX_LENGTH && password_verify($password, $this->hash());
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        setcookie((string) session_name(), '', [
            'expires' => 1,
            'path' => $this->cookiePath,
            'secure' => $this->https,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }

    public function csrf(): string
    {
        if (!is_string($_SESSION['csrf'] ?? null)) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public function csrfValid(mixed $token): bool
    {
        // A browser that sends Sec-Fetch-Site names cross-site form posts itself.
        $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
        return is_string($token) && is_string($_SESSION['csrf'] ?? null)
            && hash_equals($_SESSION['csrf'], $token)
            && in_array($site, ['same-origin', 'none'], true);
    }

    private function signIn(): void
    {
        session_regenerate_id(true);
        $_SESSION = ['key' => $this->fingerprint(), 'since' => time(), 'seen' => time()];
    }

    private function hash(): string
    {
        $hash = $this->store->read('auth')['hash'] ?? '';
        return is_string($hash) ? $hash : '';
    }

    private function secret(): string
    {
        $secret = $this->store->read('auth')['secret'] ?? '';
        return is_string($secret) ? $secret : '';
    }

    private function fingerprint(): string
    {
        return hash_hmac('sha256', $this->hash(), $this->secret());
    }
}
