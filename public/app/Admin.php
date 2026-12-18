<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * The admin area under /admin. Every change is a POST with a CSRF token, followed by a redirect.
 *
 * @phpstan-import-type Item from Types
 * @phpstan-import-type Data from Types
 */
final class Admin
{
    public function __construct(private readonly App $app)
    {
    }

    public function handle(string $path): void
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: same-origin');
        header('Content-Type: text/html; charset=utf-8');

        // .htaccess already redirects; this holds where it is not in force. A password never travels in clear text.
        if (!$this->app->https && preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', App::server('HTTP_HOST')) !== 1) {
            header('Location: ' . preg_replace('/^http:/', 'https:', $this->app->absolute('admin')), true, 302);
            return;
        }
        if (!$this->app->store->ready()) {
            http_response_code(503);
            $this->render('message', ['title' => $this->app->t('err_data_title'), 'message' => $this->app->t('err_data')]);
            return;
        }
        $auth = $this->app->auth;
        $auth->start();
        $post = App::server('REQUEST_METHOD') === 'POST';
        if (!$post && !in_array(App::server('REQUEST_METHOD'), ['GET', 'HEAD'], true)) {
            http_response_code(405);
            return;
        }
        if ($post) {
            // PHP drops the whole body of a request above post_max_size; the token is then missing too.
            if ($_POST === [] && (int) App::server('CONTENT_LENGTH') > 0) {
                $_SESSION['flash'] = ['text' => $this->app->t('err_image_size', (string) Images::limitMb()), 'error' => true];
                $this->redirect();
            }
            if (!$auth->csrfValid($_POST['csrf'] ?? null)) {
                http_response_code(403);
                $this->render('message', ['title' => $this->app->t('err_csrf_title'), 'message' => $this->app->t('err_csrf')]);
                return;
            }
        }

        if (!$auth->configured()) {
            $auth->setupCode();
            $post && $path === 'setup' ? $this->setup() : $this->render('login', ['setup' => true, 'error' => null]);
            return;
        }
        if (!$auth->loggedIn()) {
            $post && $path === 'login' ? $this->login() : $this->render('login', ['setup' => false, 'error' => null]);
            return;
        }

        $route = ($post ? 'POST ' : 'GET ') . $path;
        match (true) {
            $route === 'GET ' => $this->render('dashboard'),
            $route === 'GET entries/new' => $this->form('entries', Store::item([])),
            $route === 'GET pages/new' => $this->form('pages', Store::item([])),
            $post === false && str_starts_with($path, 'edit/') => $this->edit(substr($path, 5)),
            $route === 'POST save' => $this->save(),
            $route === 'POST move' => $this->move(),
            $route === 'POST delete' => $this->delete(),
            $route === 'GET settings' => $this->render('settings', ['error' => null]),
            $route === 'POST settings' => $this->settings(),
            $route === 'POST password' => $this->password(),
            $route === 'POST logout' => $this->logout(),
            default => $this->redirect(),
        };
    }

    /** @param array<string, mixed> $vars */
    private function render(string $template, array $vars = []): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $vars += ['flash' => is_array($flash) ? $flash : null, 'csrf' => session_status() === PHP_SESSION_ACTIVE ? $this->app->auth->csrf() : ''];
        echo $this->app->view('admin/layout', $vars + ['content' => $this->app->view('admin/' . $template, $vars), 'name' => $template]);
    }

    private function redirect(string $path = ''): never
    {
        header('Location: ' . $this->app->url(rtrim('admin/' . $path, '/')), true, 303);
        exit;
    }

    private function flash(string $key): void
    {
        $_SESSION['flash'] = ['text' => $this->app->t($key), 'error' => false];
    }

    private static function post(string $key, int $max, bool $multiline = false): string
    {
        return field($_POST[$key] ?? '', $max, $multiline);
    }

    /** Passwords are compared byte for byte, so they skip field()'s trimming. */
    private static function secret(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function setup(): void
    {
        $error = $this->app->auth->setupCodeValid(self::secret('code'))
            ? Auth::passwordError(self::secret('password'), self::secret('repeat'))
            : 'err_setup_code';
        if ($error !== null) {
            http_response_code(422);
            $this->render('login', ['setup' => true, 'error' => $this->app->t($error, (string) Auth::MIN_LENGTH)]);
            return;
        }
        $this->app->auth->setPassword(self::secret('password'));
        $this->flash('ok_setup');
        $this->redirect('settings');
    }

    private function login(): void
    {
        $result = $this->app->auth->attempt(self::secret('password'), App::server('REMOTE_ADDR'));
        if ($result === 'ok') {
            $this->redirect();
        }
        http_response_code($result === 'locked' ? 429 : 401);
        $this->render('login', ['setup' => false, 'error' => $this->app->t($result === 'locked' ? 'err_locked' : 'err_login')]);
    }

    private function logout(): never
    {
        $this->app->auth->logout();
        header('Location: ' . $this->app->url(), true, 303);
        exit;
    }

    /** @return array{0: 'entries'|'pages', 1: int}|null */
    private function find(string $id): ?array
    {
        foreach (['entries', 'pages'] as $kind) {
            foreach ($this->app->data[$kind] as $index => $item) {
                if ($item['id'] === $id) {
                    return [$kind, $index];
                }
            }
        }
        return null;
    }

    /**
     * @param 'entries'|'pages' $kind
     * @param Item $item
     */
    private function form(string $kind, array $item, bool $exists = false, ?string $error = null): void
    {
        $this->render('edit', ['kind' => $kind, 'item' => $item, 'exists' => $exists, 'error' => $error]);
    }

    private function edit(string $id): void
    {
        $found = $this->find($id);
        if ($found === null) {
            $this->redirect();
        }
        $this->form($found[0], $this->app->data[$found[0]][$found[1]], true);
    }

    private function save(): void
    {
        $found = $this->find(self::post('id', 16));
        $kind = $found[0] ?? (self::post('kind', 10) === 'pages' ? 'pages' : 'entries');
        $old = $found === null ? null : $this->app->data[$kind][$found[1]];
        $link = self::post('link', 2000);
        $item = Store::item([
            'id' => $old['id'] ?? '',
            'title' => self::post('title', 200),
            'summary' => self::post('summary', 500, true),
            'text' => self::post('text', 20000, true),
            'link' => $link,
            'footer' => $kind === 'pages' && isset($_POST['footer']),
        ]);
        $item['slug'] = Store::freeSlug($this->app->data, self::post('slug', 80), $item['title'], $item['id']);
        $item['image'] = $old['image'] ?? null;

        $error = match (true) {
            $item['title'] === '' => 'err_title',
            $link !== '' && $item['link'] === '' => 'err_link',
            default => null,
        };
        $upload = $error === null ? $this->app->images->store($_FILES['image'] ?? null) : null;
        if (is_string($upload)) {
            $error = $upload;
        }
        if ($error !== null) {
            http_response_code(422);
            $item['link'] = $item['link'] !== '' ? $item['link'] : $link;
            $this->form($kind, $item, $old !== null, $this->app->t($error, (string) Images::limitMb()));
            return;
        }
        if (is_array($upload)) {
            $item['image'] = $upload;
        } elseif (isset($_POST['removeImage'])) {
            $item['image'] = null;
        }
        if ($item['image'] !== null) {
            $item['image']['alt'] = self::post('alt', 300);
        }

        $this->app->store->update('site', static function (array $raw) use ($kind, $item): array {
            $data = Store::normalize($raw);
            foreach ($data[$kind] as $index => $existing) {
                if ($existing['id'] === $item['id']) {
                    $data[$kind][$index] = $item;
                    return $data;
                }
            }
            // A new entry leads the portfolio; a new page joins the end of the menu.
            $kind === 'entries' ? array_unshift($data[$kind], $item) : $data[$kind][] = $item;
            return $data;
        });
        if ($old !== null && $old['image'] !== null && $old['image']['id'] !== ($item['image']['id'] ?? '')) {
            $this->app->images->delete($old['image']);
        }
        $this->flash('ok_saved');
        $this->redirect();
    }

    private function move(): void
    {
        $id = self::post('id', 16);
        $step = self::post('to', 4) === 'up' ? -1 : 1;
        $this->app->store->update('site', static function (array $raw) use ($id, $step): array {
            $data = Store::normalize($raw);
            foreach (['entries', 'pages'] as $kind) {
                foreach ($data[$kind] as $index => $item) {
                    $other = $index + $step;
                    if ($item['id'] === $id && isset($data[$kind][$other])) {
                        $data[$kind][$index] = $data[$kind][$other];
                        $data[$kind][$other] = $item;
                        return $data;
                    }
                }
            }
            return $data;
        });
        $this->redirect();
    }

    private function delete(): void
    {
        $found = $this->find(self::post('id', 16));
        if ($found !== null) {
            $item = $this->app->data[$found[0]][$found[1]];
            $this->app->store->update('site', static function (array $raw) use ($found, $item): array {
                $data = Store::normalize($raw);
                $data[$found[0]] = array_values(array_filter($data[$found[0]], static fn (array $i): bool => $i['id'] !== $item['id']));
                return $data;
            });
            $this->app->images->delete($item['image']);
            $this->flash('ok_deleted');
        }
        $this->redirect();
    }

    private function settings(): void
    {
        $theme = self::post('theme', 40);
        $site = [
            'title' => self::post('title', 120),
            'intro' => self::post('intro', 5000, true),
            'lang' => self::post('lang', 5),
            'theme' => in_array($theme, $this->app->themes(), true) ? $theme : $this->app->theme(),
        ];
        $this->app->store->update('site', static fn (array $raw): array => Store::normalize(['site' => $site] + $raw));
        $this->app->data = $this->app->store->site();
        $this->flash('ok_saved');
        $this->redirect('settings');
    }

    private function password(): void
    {
        $auth = $this->app->auth;
        $error = $auth->verify(self::secret('current'))
            ? Auth::passwordError(self::secret('password'), self::secret('repeat'))
            : 'err_password_current';
        if ($error !== null) {
            http_response_code(422);
            $this->render('settings', ['error' => $this->app->t($error, (string) Auth::MIN_LENGTH)]);
            return;
        }
        $auth->setPassword(self::secret('password'));
        $this->flash('ok_password');
        $this->redirect('settings');
    }
}
