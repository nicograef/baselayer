<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * The admin area under /admin. Every change is a POST with a CSRF token, followed by a redirect.
 *
 * @phpstan-import-type Item from Types
 */
final class Admin
{
    /** Path data of the 16 by 16 icons; stroke and caps come from the stylesheet. */
    private const ICONS = [
        'up' => 'M8 13V3M3.5 7.5 8 3l4.5 4.5',
        'down' => 'M8 3v10M3.5 8.5 8 13l4.5-4.5',
        'plus' => 'M8 3v10M3 8h10',
        'out' => 'M6 3h7v7M13 3 4 12',
        'back' => 'M13 8H3M7.5 3.5 3 8l4.5 4.5',
        'check' => 'm3 8.5 3.2 3.2L13 4.8',
    ];

    private bool $signedIn = false;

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
        $this->signedIn = $auth->loggedIn();
        $post = App::server('REQUEST_METHOD') === 'POST';
        if (!$post && !in_array(App::server('REQUEST_METHOD'), ['GET', 'HEAD'], true)) {
            http_response_code(405);
            return;
        }
        if ($post) {
            // PHP drops the whole body of a request above post_max_size; the token is then missing too.
            if ($_POST === [] && (int) App::server('CONTENT_LENGTH') > 0) {
                $this->flash('err_image_size');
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
        if (!$this->signedIn) {
            $post && $path === 'login' ? $this->login() : $this->render('login', ['setup' => false, 'error' => null]);
            return;
        }

        $route = ($post ? 'POST ' : 'GET ') . $path;
        match (true) {
            $route === 'GET ' => $this->render('content'),
            $route === 'GET entries/new' => $this->form('entries', Store::item([]), click: $this->firstClick()),
            $route === 'GET pages/new' => $this->form('pages', Store::item([])),
            $post === false && str_starts_with($path, 'edit/') => $this->edit(substr($path, 5)),
            $route === 'POST save' => $this->save(),
            $route === 'POST move' => $this->move(),
            $route === 'POST order' => $this->order(),
            $route === 'POST delete' => $this->delete(),
            $route === 'GET start' => $this->startForm(),
            $route === 'POST start' => $this->start(),
            $route === 'GET design' => $this->render('design'),
            $route === 'POST design' => $this->design(),
            $route === 'GET account' => $this->render('account', ['error' => null]),
            $route === 'GET settings' => $this->redirect('start'),
            $route === 'POST password' => $this->password(),
            $route === 'POST logout' => $this->logout(),
            default => $this->redirect(),
        };
    }

    /** @param key-of<self::ICONS> $name */
    public static function icon(string $name): string
    {
        return '<svg class="icon" aria-hidden="true" width="16" height="16" viewBox="0 0 16 16"><path d="' . self::ICONS[$name] . '"/></svg>';
    }

    /** @param array<string, mixed> $vars */
    private function render(string $template, array $vars = []): void
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $vars += ['failed' => in_array(http_response_code(), [401, 422, 429], true)];
        $vars += ['flash' => is_array($flash) ? $flash : null, 'csrf' => session_status() === PHP_SESSION_ACTIVE ? $this->app->auth->csrf() : ''];
        echo $this->app->view('admin/layout', $vars + ['content' => $this->app->view('admin/' . $template, $vars), 'name' => $template, 'signedIn' => $this->signedIn]);
    }

    private function redirect(string $path = '', string $fragment = ''): never
    {
        header('Location: ' . $this->app->url(rtrim('admin/' . $path, '/')) . ($fragment !== '' ? '#' . $fragment : ''), true, 303);
        exit;
    }

    /**
     * The %s of an error is the upload limit, of any other message $arg; $link leads to the public page.
     * The key is stored, not the text: the notice appears in the language of the page that shows it.
     */
    private function flash(string $key, string $arg = '', string $link = ''): void
    {
        $error = str_starts_with($key, 'err_');
        $_SESSION['flash'] = ['key' => $key, 'arg' => $error ? (string) Images::limitMb() : $arg, 'link' => $link, 'error' => $error];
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
        $this->redirect('start');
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

    /**
     * @param 'entries'|'pages' $kind
     * @param Item $item
     * @param string|null $error the key of the error; its field is marked and linked from the notice
     * @param 'link'|'page'|null $click the submitted choice; without one it follows from the stored text and link
     * @param string|null $alt the submitted image description; without one the stored
     */
    private function form(string $kind, array $item, bool $exists = false, ?string $error = null, ?string $click = null, ?string $alt = null, ?string $credit = null): void
    {
        $click ??= has_page($item, 'entries') ? 'page' : 'link';
        $alt ??= $item['image']['alt'] ?? '';
        $credit ??= $item['image']['credit'] ?? '';
        $invalid = match (true) {
            $error === null => '',
            $error === 'err_title' => 'title',
            str_starts_with($error, 'err_link') => 'link',
            str_starts_with($error, 'err_image') => 'image',
            default => '',
        };
        $text = $error === null ? null : $this->app->t($error, (string) Images::limitMb());
        $this->render('edit', ['kind' => $kind, 'item' => $item, 'exists' => $exists, 'error' => $text, 'invalid' => $invalid, 'click' => $click, 'alt' => $alt, 'credit' => $credit, 'remove' => isset($_POST['removeImage'])]);
    }

    /**
     * A new entry starts with the choice of the entry that leads the list.
     *
     * @return 'link'|'page'
     */
    private function firstClick(): string
    {
        $first = $this->app->data['entries'][0] ?? null;
        return $first !== null && !has_page($first, 'entries') ? 'link' : 'page';
    }

    private function edit(string $id): void
    {
        $found = Store::find($this->app->data, 'id', $id);
        if ($found === null) {
            $this->redirect();
        }
        $this->form($found[0], $this->app->data[$found[0]][$found[1]], true);
    }

    private function save(): void
    {
        $found = Store::find($this->app->data, 'id', self::post('id', 16));
        $kind = $found[0] ?? (self::post('kind', 10) === 'pages' ? 'pages' : 'entries');
        $old = $found === null ? null : $this->app->data[$kind][$found[1]];
        $link = self::post('link', 2000);
        $click = $kind === 'entries' && self::post('click', 4) === 'link' ? 'link' : 'page';
        $item = Store::item([
            'id' => $old['id'] ?? '',
            'slug' => self::post('slug', 80),
            'title' => self::post('title', 200),
            'summary' => self::post('summary', 500, true),
            'text' => self::post('text', 20000, true),
            'link' => $link,
            'label' => self::post('label', 80),
            'info' => $kind === 'entries' ? self::post('info', 120) : '',
            'updated' => time(),
            'footer' => $kind === 'pages' && isset($_POST['footer']),
        ]);
        $alt = self::post('alt', 300);
        $credit = self::post('credit', 120);
        $item['image'] = $old['image'] ?? null;
        if ($item['image'] !== null) {
            $item['image']['alt'] = $alt;
            $item['image']['credit'] = $credit;
        }

        $error = match (true) {
            $item['title'] === '' => 'err_title',
            $link !== '' && $item['link'] === '' => 'err_link',
            $click === 'link' && $link === '' => 'err_link_missing',
            default => null,
        };
        $upload = $error === null ? $this->app->images->store($_FILES['image'] ?? null) : null;
        if (is_string($upload)) {
            $error = $upload;
        }
        if ($error !== null) {
            http_response_code(422);
            $item['link'] = $item['link'] !== '' ? $item['link'] : $link;
            $this->form($kind, $item, $old !== null, $error, $click, $alt, $credit);
            return;
        }
        // An entry that opens a link has no page, so it keeps no text.
        if ($click === 'link') {
            $item['text'] = '';
        }
        if (is_array($upload)) {
            $item['image'] = ['alt' => $alt, 'credit' => $credit] + $upload;
        } elseif (isset($_POST['removeImage'])) {
            $item['image'] = null;
        }

        $slug = '';
        $this->app->store->changeSite(static function (array $data) use ($kind, $item, &$slug): array {
            $slug = $item['slug'] = Store::freeSlug($data, $item['slug'], $item['title'], $item['id']);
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
        $first = $old === null && $kind === 'entries';
        $this->flash($first ? 'ok_saved_first' : 'ok_saved', $item['title'], has_page($item, $kind) ? $this->app->url($slug) : $this->app->url());
        $this->redirect();
    }

    private function move(): void
    {
        $id = self::post('id', 16);
        $step = self::post('to', 4) === 'up' ? -1 : 1;
        $this->app->store->changeSite(static function (array $data) use ($id, $step): array {
            foreach (['entries', 'pages'] as $kind) {
                foreach ($data[$kind] as $index => $item) {
                    $other = $index + $step;
                    if ($item['id'] === $id && isset($data[$kind][$other])) {
                        $data[$kind] = array_values(array_replace($data[$kind], [$index => $data[$kind][$other], $other => $item]));
                        return $data;
                    }
                }
            }
            return $data;
        });
        // The address ends at the pressed button, so the row is marked and the next press is one key away.
        $this->redirect('', preg_match('/^[a-f0-9]{16}$/', $id) === 1 ? ($step === -1 ? 'up-' : 'down-') . $id : '');
    }

    /** Stores the order a drag left: every id of one kind, once. Anything else changes nothing. */
    private function order(): void
    {
        $kind = self::post('kind', 10) === 'pages' ? 'pages' : 'entries';
        $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
        $changed = false;
        $this->app->store->changeSite(static function (array $data) use ($kind, $ids, &$changed): array {
            $sorted = Store::reorder($data[$kind], $ids);
            $changed = $sorted !== $data[$kind];
            $data[$kind] = $sorted;
            return $data;
        });
        if ($changed) {
            $this->flash('ok_order', '', $this->app->url());
        }
        $this->redirect();
    }

    private function delete(): void
    {
        $found = Store::find($this->app->data, 'id', self::post('id', 16));
        if ($found !== null) {
            $item = $this->app->data[$found[0]][$found[1]];
            $this->app->store->changeSite(static function (array $data) use ($found, $item): array {
                $data[$found[0]] = array_values(array_filter($data[$found[0]], static fn (array $i): bool => $i['id'] !== $item['id']));
                return $data;
            });
            $this->app->images->delete($item['image']);
            $this->flash('ok_deleted', $item['title']);
        }
        $this->redirect();
    }

    /**
     * Writes the given site fields and leaves the others as stored.
     *
     * @param array<string, mixed> $fields
     */
    private function saveSite(array $fields): void
    {
        $this->app->store->changeSite(static fn (array $data): array => Store::normalize(['site' => $fields + $data['site']] + $data));
    }

    private function startForm(): void
    {
        $alt = $_SESSION['alt'] ?? null;
        $credit = $_SESSION['credit'] ?? null;
        unset($_SESSION['alt'], $_SESSION['credit']);
        $image = $this->app->data['site']['image'];
        $this->render('start', [
            'alt' => is_string($alt) ? $alt : $image['alt'] ?? '',
            'credit' => is_string($credit) ? $credit : $image['credit'] ?? '',
        ]);
    }

    private function start(): void
    {
        $old = $this->app->data['site']['image'];
        $upload = $this->app->images->store($_FILES['image'] ?? null);
        $image = is_array($upload) ? $upload : (isset($_POST['removeImage']) ? null : $old);
        if ($image !== null) {
            $image['alt'] = self::post('alt', 300);
            $image['credit'] = self::post('credit', 120);
        } elseif (is_string($upload)) {
            // No image can hold the description and credit of a refused one; the next form shows them once.
            $_SESSION['alt'] = self::post('alt', 300);
            $_SESSION['credit'] = self::post('credit', 120);
        }
        $this->saveSite([
            'title' => self::post('title', 120),
            'tagline' => self::post('tagline', 200),
            'intro' => self::post('intro', 5000, true),
            'image' => $image,
            'footer' => self::post('footer', 600, true),
            'lang' => self::post('lang', 5),
        ]);
        if ($old !== null && $old['id'] !== ($image['id'] ?? '')) {
            $this->app->images->delete($old);
        }
        // A refused image leaves the other fields saved, so nothing typed is lost.
        is_string($upload) ? $this->flash($upload) : $this->flash('ok_start', '', $this->app->url());
        $this->redirect('start');
    }

    private function design(): void
    {
        $theme = self::post('theme', 40);
        $own = self::post('colors', 5) === 'own';
        $fields = ['font' => self::post('font', 40)];
        foreach (['bg', 'fg', 'accent'] as $name) {
            $fields[$name] = $own ? self::post($name, 7) : '';
        }
        if (in_array($theme, $this->app->themes(), true)) {
            $fields['theme'] = $theme;
        }
        $old = $this->app->data['site']['icon'];
        $upload = $this->app->images->storeIcon($_FILES['icon'] ?? null);
        $fields['icon'] = is_array($upload) ? $upload['id'] : (isset($_POST['removeIcon']) ? '' : $old);
        $this->saveSite($fields);
        if ($old !== '' && $old !== $fields['icon']) {
            $this->app->images->deleteIcon($old);
        }
        // A refused icon leaves the other fields saved.
        is_string($upload) ? $this->flash($upload) : $this->flash('ok_design', '', $this->app->url());
        $this->redirect('design');
    }

    private function password(): void
    {
        $auth = $this->app->auth;
        $error = $auth->verify(self::secret('current'))
            ? Auth::passwordError(self::secret('password'), self::secret('repeat'))
            : 'err_password_current';
        if ($error !== null) {
            http_response_code(422);
            $this->render('account', ['error' => $this->app->t($error, (string) Auth::MIN_LENGTH)]);
            return;
        }
        $auth->setPassword(self::secret('password'));
        $this->flash('ok_password');
        $this->redirect('account');
    }
}
