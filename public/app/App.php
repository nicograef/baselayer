<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * Routes a request and renders the public site.
 *
 * @phpstan-import-type Image from Types
 * @phpstan-import-type Item from Types
 * @phpstan-import-type Data from Types
 */
final class App
{
    public readonly Store $store;
    public readonly Images $images;
    public readonly Auth $auth;
    /** Folder Baselayer is installed in, as a URL prefix: '' in the web root, else '/folder'. */
    public readonly string $base;
    public readonly bool $https;
    /** @var Data */
    public array $data;

    public function __construct(public readonly string $root)
    {
        $script = PHP_SAPI === 'cli-server' ? '/index.php' : self::server('SCRIPT_NAME');
        $this->base = rtrim(str_replace('\\', '/', dirname($script)), '/.');
        $this->https = !in_array(strtolower(self::server('HTTPS')), ['', 'off'], true)
            || strtolower(self::server('HTTP_X_FORWARDED_PROTO')) === 'https';
        $this->store = new Store($root . '/data');
        $this->images = new Images($root . '/media');
        $this->auth = new Auth($this->store, $this->base . '/admin', $this->https);
        $this->data = $this->store->site();
    }

    public static function server(string $key): string
    {
        $value = $_SERVER[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    public function run(): void
    {
        $path = rawurldecode((string) parse_url(self::server('REQUEST_URI'), PHP_URL_PATH));
        if ($this->base !== '' && str_starts_with($path, $this->base . '/')) {
            $path = substr($path, strlen($this->base));
        }
        $path = trim($path, '/');
        $this->headers();

        if ($path === 'admin' || str_starts_with($path, 'admin/')) {
            (new Admin($this))->handle(substr($path, 6));
            return;
        }
        if (!in_array(self::server('REQUEST_METHOD'), ['GET', 'HEAD'], true)) {
            http_response_code(405);
            header('Allow: GET, HEAD');
            return;
        }
        match (true) {
            $path === '', $path === 'index.php' => $this->home(),
            $path === 'robots.txt' => $this->robots(),
            $path === 'sitemap.xml' => $this->sitemap(),
            default => $this->item($path),
        };
    }

    public function t(string $key, string ...$args): string
    {
        return t($this->data['site']['lang'], $key, ...$args);
    }

    public function url(string $path = ''): string
    {
        return $this->base . '/' . ltrim($path, '/');
    }

    public function absolute(string $path = ''): string
    {
        $host = self::server('HTTP_HOST');
        if (preg_match('/^[a-z0-9.-]+(:\d+)?$/i', $host) !== 1) {
            $host = 'localhost';
        }
        return ($this->https ? 'https' : 'http') . '://' . $host . $this->url($path);
    }

    /** URL of a shipped stylesheet with its mtime, so the long cache lifetime never serves a stale file. */
    public function asset(string $file): string
    {
        $mtime = @filemtime($this->root . '/' . $file);
        return $this->url($file) . ($mtime === false ? '' : '?v=' . $mtime);
    }

    /** @return list<string> */
    public function themes(): array
    {
        $names = array_map(static fn (string $f): string => basename($f, '.css'), glob($this->root . '/themes/*.css') ?: []);
        return array_values(array_filter($names, static fn (string $n): bool => preg_match('/^[\w-]+$/', $n) === 1));
    }

    public function theme(): string
    {
        $themes = $this->themes();
        $wanted = $this->data['site']['theme'];
        return in_array($wanted, $themes, true) ? $wanted : ($themes[0] ?? 'paper');
    }

    /**
     * Path of an image file below the install folder; without a width, the default size.
     *
     * @param Image $image
     */
    public function imagePath(array $image, ?int $width = null): string
    {
        $width ??= $image['widths'][min(1, count($image['widths']) - 1)];
        return 'media/' . $image['id'] . '-' . $width . '.webp';
    }

    /**
     * @param Image $image
     * @param string $sizes the CSS width the image is shown at, for the browser's srcset choice
     */
    public function img(array $image, string $fallbackAlt, string $sizes, bool $lazy = true): string
    {
        $srcset = [];
        foreach ($image['widths'] as $width) {
            $srcset[] = $this->url($this->imagePath($image, $width)) . ' ' . $width . 'w';
        }
        return '<img src="' . e($this->url($this->imagePath($image))) . '" srcset="' . e(implode(', ', $srcset)) . '"'
            . ' sizes="' . e($sizes) . '" width="' . $image['w'] . '" height="' . $image['h'] . '"'
            . ' alt="' . e($image['alt'] !== '' ? $image['alt'] : $fallbackAlt) . '"'
            . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async">';
    }

    /**
     * Renders a template from app/templates/ to a string.
     *
     * @param array<string, mixed> $vars
     */
    public function view(string $template, array $vars = []): string
    {
        $app = $this;
        extract($vars, EXTR_SKIP);
        ob_start();
        require $this->root . '/app/templates/' . $template . '.php';
        return (string) ob_get_clean();
    }

    private function headers(): void
    {
        // No script-src: Baselayer ships no JavaScript, and none can be injected.
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), browsing-topics=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        if ($this->https) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    /** @param array<string, mixed> $vars */
    private function page(string $template, array $vars, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache');
        echo $this->view('layout', $vars + ['content' => $this->view($template, $vars)]);
    }

    private function home(): void
    {
        $site = $this->data['site'];
        $this->page('home', [
            'title' => $site['title'] !== '' ? $site['title'] : 'Portfolio',
            'description' => clip($site['intro'], 160),
            'canonical' => $this->absolute(),
            'image' => $this->data['entries'][0]['image'] ?? null,
            'fresh' => !$this->auth->configured(),
        ]);
    }

    private function item(string $slug): void
    {
        foreach (['entries', 'pages'] as $kind) {
            foreach ($this->data[$kind] as $index => $item) {
                if ($item['slug'] !== $slug) {
                    continue;
                }
                $this->page('item', [
                    'title' => $item['title'],
                    'description' => clip($item['summary'] !== '' ? $item['summary'] : $item['text'], 160),
                    'canonical' => $this->absolute($slug),
                    'image' => $item['image'],
                    'item' => $item,
                    'kind' => $kind,
                    'previous' => $kind === 'entries' ? ($this->data['entries'][$index - 1] ?? null) : null,
                    'next' => $kind === 'entries' ? ($this->data['entries'][$index + 1] ?? null) : null,
                ]);
                return;
            }
        }
        $this->page('404', ['title' => $this->t('not_found'), 'description' => '', 'canonical' => '', 'image' => null], 404);
    }

    private function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: " . $this->url('admin') . "\n\nSitemap: " . $this->absolute('sitemap.xml') . "\n";
    }

    private function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        echo '  <url><loc>' . e($this->absolute()) . "</loc></url>\n";
        foreach ([...$this->data['entries'], ...$this->data['pages']] as $item) {
            echo '  <url><loc>' . e($this->absolute($item['slug'])) . "</loc></url>\n";
        }
        echo "</urlset>\n";
    }
}
