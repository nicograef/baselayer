<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @phpstan-type Image array{id: string, w: int, h: int, widths: list<int>, alt: string, credit: string}
 * @phpstan-type Item array{id: string, slug: string, title: string, summary: string, text: string, link: string, label: string, info: string, updated: int, footer: bool, image: Image|null}
 * @phpstan-type Site array{title: string, tagline: string, intro: string, image: Image|null, footer: string, icon: string, lang: string, theme: string, font: string, bg: string, fg: string, accent: string}
 * @phpstan-type Data array{site: Site, entries: list<Item>, pages: list<Item>}
 */
final class Types
{
}

/**
 * The fonts a site can choose instead of its theme's: a CSS stack, and for a shipped font
 * the family name, its weight range and the file prefix in assets/fonts/; '' for a font of the device.
 */
const FONTS = [
    'sans' => ['stack' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif', 'family' => '', 'weight' => '', 'file' => ''],
    'serif' => ['stack' => '"Iowan Old Style", "Palatino Linotype", Palatino, "Book Antiqua", Georgia, serif', 'family' => '', 'weight' => '', 'file' => ''],
    'mono' => ['stack' => 'ui-monospace, "SF Mono", "Cascadia Mono", Menlo, Consolas, monospace', 'family' => '', 'weight' => '', 'file' => ''],
    'inter' => ['stack' => 'Inter, system-ui, sans-serif', 'family' => 'Inter', 'weight' => '100 900', 'file' => 'inter'],
    'source-serif' => ['stack' => '"Source Serif 4", Georgia, serif', 'family' => 'Source Serif 4', 'weight' => '200 900', 'file' => 'source-serif-4'],
];

/** The two subsets each shipped font comes in; a browser loads only the ones a page needs. */
const FONT_SUBSETS = [
    'latin' => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
    'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C4,U+2113,U+2C60-2C7F,U+A720-A7FF',
];

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Reads a string field from untrusted input: trimmed, control characters removed, cut to $max characters. */
function field(mixed $value, int $max, bool $multiline = false): string
{
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        return '';
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = (string) preg_replace($multiline ? '/[^\P{Cc}\n]/u' : '/\p{Cc}/u', '', $value);
    $value = trim($value);
    return preg_match('/^.{0,' . $max . '}/us', $value, $m) === 1 ? $m[0] : $value;
}

/** The text without its markup, on one line and cut after the last whole word within $chars, for meta descriptions. */
function clip(string $text, int $chars): string
{
    $text = html_entity_decode(strip_tags(render_text($text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (preg_match('/^.{0,' . $chars . '}/us', $text, $m) !== 1 || $m[0] === $text) {
        return $text;
    }
    // A cut inside a word steps back to the word's start, unless the text is one long word.
    $cut = preg_match('/^\s/u', substr($text, strlen($m[0]))) === 1 ? $m[0] : (string) preg_replace('/\s+\S*$/u', '', $m[0]);
    return rtrim($cut !== '' ? $cut : $m[0], " \t,;:–-") . '…';
}

function slugify(string $text): string
{
    $map = [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o', 'œ' => 'oe',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ý' => 'y', 'ÿ' => 'y',
        'À' => 'a', 'Á' => 'a', 'Â' => 'a', 'Å' => 'a', 'Ç' => 'c', 'È' => 'e', 'É' => 'e', 'Ê' => 'e',
        'Í' => 'i', 'Î' => 'i', 'Ñ' => 'n', 'Ó' => 'o', 'Ô' => 'o', 'Ø' => 'o', 'Ú' => 'u', 'Û' => 'u',
    ];
    $slug = strtolower(strtr($text, $map));
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
    return trim(substr($slug, 0, 80), '-');
}

/** Returns a link target that is safe in href, or '' when the input is none. */
function safe_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || preg_match('/[\s<>"\'\\\\]/', $url) === 1) {
        return '';
    }
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) !== 1) {
        $url = (str_contains($url, '@') && !str_contains($url, '/') ? 'mailto:' : 'https://') . $url;
    }
    if (preg_match('~^(mailto:[^@:/]+@[^@:/]+\.[^@:/]+|tel:\+?[0-9()/-]+)$~i', $url) === 1) {
        return $url;
    }
    if (preg_match('~^https?://[^/]+\.[^/]+~i', $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    return $url;
}

/**
 * Whether an item has a page of its own: a page always, an entry unless it is only a link.
 *
 * @param array{text: string, link: string} $item
 */
function has_page(array $item, string $kind): bool
{
    return $kind === 'pages' || $item['text'] !== '' || $item['link'] === '';
}

/** Host of a link without "www.", shown as the link's label. */
function link_host(string $url): string
{
    if (preg_match('~^mailto:(.+)$~i', $url, $m) === 1 || preg_match('~^tel:(.+)$~i', $url, $m) === 1) {
        return $m[1];
    }
    $host = parse_url($url, PHP_URL_HOST);
    return is_string($host) ? (string) preg_replace('/^www\./', '', $host) : $url;
}

/** Escapes one line and turns [label](url), bare URLs and e-mail addresses into links. */
function inline(string $raw): string
{
    $pattern = '~\[([^\]\n]+)\]\(((?:[^()\s]|\([^()\s]*\))+)\)|(https?://[^\s<>"\'“”‘’„]+)|([\w.+-]+@[\w-]+(?:\.[\w-]+)+)~iu';
    preg_match_all($pattern, $raw, $hits, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $out = '';
    $pos = 0;
    foreach ($hits as $hit) {
        [$full, $offset] = $hit[0];
        $label = $full;
        $target = $full;
        $tail = '';
        if (($hit[1][1] ?? -1) >= 0) {
            $label = $hit[1][0];
            $target = $hit[2][0] ?? '';
        } elseif (($hit[3][1] ?? -1) >= 0) {
            // A closing parenthesis belongs to the URL only when the URL opens one.
            $target = rtrim($full, str_contains($full, '(') ? '.,;:!?' : '.,;:!?)');
            $tail = substr($full, strlen($target));
            $label = (string) preg_replace('~^https?://(www\.)?~i', '', rtrim($target, '/'));
        }
        $href = safe_url($target);
        $out .= e(substr($raw, $pos, $offset - $pos));
        $out .= $href === '' ? e($full) : '<a href="' . e($href) . '">' . e($label) . '</a>' . e($tail);
        $pos = $offset + strlen($full);
    }
    return $out . e(substr($raw, $pos));
}

/** Renders the plain-text format: blank line = paragraph, "# " = heading, "## " = sub-heading, "- " lines = list, links as in inline(). */
function render_text(string $text): string
{
    $out = '';
    // A heading line becomes a block of its own; a line of only spaces counts as blank.
    $text = (string) preg_replace('/^(#+ +.+)$/m', "\n$1\n", $text);
    foreach (preg_split('/\n\s*\n/', trim($text)) ?: [] as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }
        if (preg_match('/^(#+) +(.+)$/', $block, $m) === 1) {
            $tag = $m[1] === '#' ? 'h2' : 'h3';
            $out .= "<$tag>" . inline($m[2]) . "</$tag>\n";
            continue;
        }
        $lines = explode("\n", $block);
        // A list only when every line is an item; a mixed block stays a paragraph.
        if (preg_grep('/^- +\S/', $lines, PREG_GREP_INVERT) === []) {
            $out .= "<ul>\n";
            foreach ($lines as $line) {
                $out .= '<li>' . inline(ltrim(substr($line, 1))) . "</li>\n";
            }
            $out .= "</ul>\n";
            continue;
        }
        $out .= '<p>' . implode("<br>\n", array_map(inline(...), $lines)) . "</p>\n";
    }
    return $out;
}

/** A colour as #rrggbb in lower case, or '' when the input is none. */
function hex_color(string $value): string
{
    return preg_match('/^#[0-9a-f]{6}$/i', $value) === 1 ? strtolower($value) : '';
}

/** The colour $share of the way from $to to $from; both as #rrggbb. */
function mix(string $from, string $to, float $share): string
{
    $out = '#';
    foreach ([1, 3, 5] as $at) {
        $out .= sprintf('%02x', (int) round(hexdec(substr($from, $at, 2)) * $share + hexdec(substr($to, $at, 2)) * (1 - $share)));
    }
    return $out;
}

/** How bright a #rrggbb colour looks, from 0 to 255. */
function luminance(string $color): float
{
    return .2126 * hexdec(substr($color, 1, 2)) + .7152 * hexdec(substr($color, 3, 2)) + .0722 * hexdec(substr($color, 5, 2));
}

/**
 * The stylesheet that lays a site's own font and colours over its theme; '' when it chose neither.
 * Every value comes from FONTS or passed hex_color(), so nothing typed reaches the CSS.
 *
 * @param array{font: string, bg: string, fg: string, accent: string} $site
 */
function custom_css(array $site): string
{
    $css = '';
    $vars = [];
    $font = FONTS[$site['font']] ?? null;
    if ($font !== null) {
        $vars['text'] = $font['stack'];
        foreach ($font['file'] !== '' ? FONT_SUBSETS : [] as $subset => $range) {
            $css .= '@font-face { font-family: "' . $font['family'] . '"; font-weight: ' . $font['weight'] . '; font-display: swap; '
                . 'src: url("fonts/' . $font['file'] . '-' . $subset . '.woff2") format("woff2"); unicode-range: ' . $range . "; }\n";
        }
    }
    [$bg, $fg, $accent] = [hex_color($site['bg']), hex_color($site['fg']), hex_color($site['accent'])];
    if ($bg !== '' && $fg !== '' && $accent !== '') {
        $vars += ['bg' => $bg, 'fg' => $fg, 'accent' => $accent, 'muted' => mix($fg, $bg, .62), 'line' => mix($fg, $bg, .15), 'card' => mix($fg, $bg, .04)];
        $scheme = luminance($bg) < luminance($fg) ? 'dark' : 'light';
    }
    if ($vars === []) {
        return '';
    }
    $css .= ':root {';
    foreach ($vars as $name => $value) {
        $css .= ' --' . $name . ': ' . $value . ';';
    }
    // The browser draws its own parts, such as scrollbars, to match the palette.
    return $css . (isset($scheme) ? ' color-scheme: ' . $scheme . ';' : '') . " }\n";
}

function random_id(): string
{
    return bin2hex(random_bytes(8));
}
