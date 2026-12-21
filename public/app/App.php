<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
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
    public readonly array $data;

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
        $admin = $path === 'admin' || str_starts_with($path, 'admin/');
        $this->headers($admin);

        if ($admin) {
            require __DIR__ . '/Admin.php';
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
            $path === 'assets/custom.css' => $this->customCss(),
            $path === 'favicon.svg' => $this->icon(),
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

    /** URL of any whitelisted file with its mtime, so the long cache lifetime never serves a stale file. */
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
        $wanted = $this->data['site']['theme'];
        return is_file($this->root . '/themes/' . $wanted . '.css') ? $wanted : 'paper';
    }

    /** URL of the theme folder's script, or '' when the theme brings none. */
    public function themeScript(): string
    {
        $file = 'themes/' . $this->theme() . '/script.js';
        return is_file($this->root . '/' . $file) ? $this->asset($file) : '';
    }

    /**
     * The light palette and text font of a theme's stylesheet: of $theme when it is installed, else of the current one.
     * The colour fields and the previews of the Design page start from them.
     *
     * @return array{bg: string, fg: string, accent: string, text: string}
     */
    public function themeColors(string $theme = ''): array
    {
        $theme = in_array($theme, $this->themes(), true) ? $theme : $this->theme();
        $css = (string) @file_get_contents($this->root . '/themes/' . $theme . '.css');
        $find = static fn (string $name, string $fallback): string
            => preg_match('/--' . $name . ':\s*(#[0-9a-f]{6})\b/i', $css, $m) === 1 ? strtolower($m[1]) : $fallback;
        $text = preg_match('/--text:\s*([^;{}]+);/', $css, $m) === 1 ? trim($m[1]) : 'system-ui, sans-serif';
        return ['bg' => $find('bg', '#ffffff'), 'fg' => $find('fg', '#111111'), 'accent' => $find('accent', '#111111'), 'text' => $text];
    }

    /** URL of the site's own font and colours, or '' when it has none; the hash renews the long cache lifetime. */
    public function customCssUrl(): string
    {
        $css = custom_css($this->data['site']);
        return $css === '' ? '' : $this->url('assets/custom.css') . '?v=' . hash('crc32b', $css);
    }

    /** URL of the site's icon: the uploaded one at 180 px, else the letter. The hash renews the letter's long cache lifetime. */
    public function iconUrl(): string
    {
        $icon = $this->data['site']['icon'];
        if ($icon !== '') {
            return $this->url('media/' . $icon . '-180.png');
        }
        return $this->url('favicon.svg') . '?v=' . hash('crc32b', $this->iconSvg());
    }

    /** The icon lines of a head, for public pages and the admin. */
    public function iconLinks(): string
    {
        $icon = $this->data['site']['icon'];
        if ($icon !== '') {
            return '<link rel="icon" type="image/png" sizes="32x32" href="' . e($this->url('media/' . $icon . '-32.png')) . '">' . "\n"
                . '<link rel="apple-touch-icon" href="' . e($this->iconUrl()) . '">' . "\n";
        }
        return '<link rel="icon" type="image/svg+xml" href="' . e($this->iconUrl()) . '">' . "\n";
    }

    /** URL of the latin file of the shipped font in effect, for the preload: the chosen one, else the theme's; '' for a device font. */
    public function fontFile(): string
    {
        $font = FONTS[$this->data['site']['font']] ?? null;
        if ($font === null) {
            // No chosen font: the theme's own, when its first family is a shipped one.
            $family = trim(explode(',', $this->themeColors()['text'])[0], " \t\"'");
            $shipped = array_filter(FONTS, static fn (array $f): bool => $f['family'] !== '' && $f['family'] === $family);
            $font = $shipped === [] ? null : reset($shipped);
        }
        $file = $font['file'] ?? '';
        // No version: the address must equal the one a @font-face rule resolves to.
        return $file === '' ? '' : $this->url('assets/fonts/' . $file . '-latin.woff2');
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
     * @param bool $lead the one image of a page that loads first; every other image is lazy
     */
    public function img(array $image, string $sizes, bool $lead = false): string
    {
        $srcset = [];
        foreach ($image['widths'] as $width) {
            $srcset[] = $this->url($this->imagePath($image, $width)) . ' ' . $width . 'w';
        }
        return '<img src="' . e($this->url($this->imagePath($image))) . '" srcset="' . e(implode(', ', $srcset)) . '"'
            . ' sizes="' . e($sizes) . '" width="' . $image['w'] . '" height="' . $image['h'] . '"'
            . ' alt="' . e($image['alt']) . '"'
            . ($lead ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async">';
    }

    /**
     * An image in its figure, as the shared templates print every image, with its photo credit as the caption.
     *
     * @param Image $image
     */
    public function figure(array $image, string $class, string $sizes, bool $lead = false): string
    {
        return '<figure class="' . e($class) . '">' . $this->img($image, $sizes, $lead)
            . ($image['credit'] !== '' ? '<figcaption class="credit">' . e($image['credit']) . '</figcaption>' : '') . '</figure>';
    }

    /**
     * Renders a template to a string: the theme folder's own for a public page, else the shared one.
     *
     * @param array<string, mixed> $vars
     */
    public function view(string $template, array $vars = []): string
    {
        $app = $this;
        extract($vars, EXTR_SKIP);
        ob_start();
        require $this->templateFile($template);
        return (string) ob_get_clean();
    }

    /** A theme folder may replace the four public templates and no other: never the head, never an admin template. */
    private function templateFile(string $template): string
    {
        if (in_array($template, ['layout', 'home', 'item', '404'], true)) {
            $own = $this->root . '/themes/' . $this->theme() . '/' . $template . '.php';
            if (is_file($own)) {
                return $own;
            }
        }
        return $this->root . '/app/templates/' . $template . '.php';
    }

    private function headers(bool $admin): void
    {
        // A script is allowed in the admin, for assets/admin.js, and on public pages of a theme folder with script.js.
        // blob: images are for the admin's upload preview. No connect-src: a script can start no request.
        $script = $admin || $this->themeScript() !== '' ? "script-src 'self'; " : '';
        header("Content-Security-Policy: default-src 'none'; img-src 'self'" . ($admin ? ' blob:' : '') . "; style-src 'self'; font-src 'self'; " . $script
            . "form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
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
            'slug' => '',
            'title' => '',
            'description' => $site['intro'] !== '' ? clip($site['intro'], 160) : $site['tagline'],
            'canonical' => $this->absolute(),
            'image' => $site['image'] ?? $this->data['entries'][0]['image'] ?? null,
            'fresh' => $this->data['entries'] === [] && !$this->auth->configured(),
        ]);
    }

    private function item(string $slug): void
    {
        $found = Store::find($this->data, 'slug', $slug);
        if ($found === null) {
            header('X-Robots-Tag: noindex');
            $this->page('404', ['slug' => null, 'title' => $this->t('not_found'), 'description' => '', 'canonical' => '', 'image' => null], 404);
            return;
        }
        [$kind, $index] = $found;
        $item = $this->data[$kind][$index];
        if (!has_page($item, $kind)) {
            // Its card opens the link; the old address stays valid and is checked again once the entry gets a text.
            http_response_code(301);
            header('Location: ' . $this->url());
            header('Cache-Control: no-cache');
            return;
        }
        $this->page('item', [
            'slug' => $slug,
            'title' => $item['title'],
            'description' => clip($item['summary'] !== '' ? $item['summary'] : $item['text'], 160),
            'canonical' => $this->absolute($slug),
            'image' => $item['image'],
            'item' => $item,
            'kind' => $kind,
            'previous' => $kind === 'entries' ? $this->neighbour($index, -1) : null,
            'next' => $kind === 'entries' ? $this->neighbour($index, 1) : null,
        ]);
    }

    /**
     * The nearest entry before (-1) or after (1) $index that has a page.
     *
     * @return Item|null
     */
    private function neighbour(int $index, int $step): ?array
    {
        for ($i = $index + $step; isset($this->data['entries'][$i]); $i += $step) {
            if (has_page($this->data['entries'][$i], 'entries')) {
                return $this->data['entries'][$i];
            }
        }
        return null;
    }

    private function customCss(): void
    {
        header('Content-Type: text/css; charset=utf-8');
        $css = custom_css($this->data['site']);
        // Only the address a page links right now may be kept for long; any other version is checked again.
        $current = $css !== '' && ($_GET['v'] ?? '') === hash('crc32b', $css);
        header('Cache-Control: ' . ($current ? 'public, max-age=31536000, immutable' : 'no-cache'));
        echo $css;
    }

    /** The letter icon: the first grapheme of the site title, else P, in the site's text and background colour. */
    private function iconSvg(): string
    {
        $site = $this->data['site'];
        $colors = $site['bg'] !== '' ? $site : $this->themeColors();
        // The first sign of the title that draws something: a letter, a digit or a pictograph, with what belongs to it.
        $letter = preg_match('/^(?:(?![\p{L}\p{N}\p{So}])\X)*+(\X)/u', $site['title'], $m) === 1 ? $m[1] : 'P';
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="6" fill="' . e($colors['fg']) . '"/>'
            . '<text x="16" y="23" text-anchor="middle" font-family="system-ui, sans-serif" font-size="20" font-weight="700" fill="' . e($colors['bg']) . '">'
            . e($letter) . '</text></svg>';
    }

    private function icon(): void
    {
        header('Content-Type: image/svg+xml');
        $svg = $this->iconSvg();
        // As for the own stylesheet: only the linked version may be kept for long.
        header('Cache-Control: ' . (($_GET['v'] ?? '') === hash('crc32b', $svg) ? 'public, max-age=31536000, immutable' : 'no-cache'));
        echo $svg;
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
        // Every content change rewrites site.php, so its change time is the start page's.
        echo $this->sitemapUrl('', (int) @filemtime($this->store->dir . '/site.php'));
        foreach (['entries', 'pages'] as $kind) {
            foreach ($this->data[$kind] as $item) {
                if (has_page($item, $kind)) {
                    echo $this->sitemapUrl($item['slug'], $item['updated']);
                }
            }
        }
        echo "</urlset>\n";
    }

    /** One sitemap line; a time of 0 is unknown and prints no date. */
    private function sitemapUrl(string $path, int $time): string
    {
        return '  <url><loc>' . e($this->absolute($path)) . '</loc>'
            . ($time > 0 ? '<lastmod>' . gmdate('Y-m-d', $time) . '</lastmod>' : '') . "</url>\n";
    }
}
