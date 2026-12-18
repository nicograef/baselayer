<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @phpstan-type Image array{id: string, w: int, h: int, widths: list<int>, alt: string}
 * @phpstan-type Item array{id: string, slug: string, title: string, summary: string, text: string, link: string, footer: bool, image: Image|null}
 * @phpstan-type Site array{title: string, intro: string, lang: string, theme: string}
 * @phpstan-type Data array{site: Site, entries: list<Item>, pages: list<Item>}
 */
final class Types
{
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Reads a string field from untrusted input: trimmed, control characters removed, cut to $max bytes. */
function field(mixed $value, int $max, bool $multiline = false): string
{
    if (!is_string($value) || preg_match('//u', $value) !== 1) {
        return '';
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = (string) preg_replace($multiline ? '/[^\P{Cc}\n]/u' : '/\p{Cc}/u', '', $value);
    $value = trim($value);
    if (strlen($value) > $max) {
        $value = substr($value, 0, $max);
        if (preg_match('//u', $value) !== 1) {
            $value = (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*$/', '', $value);
        }
    }
    return $value;
}

/** First $chars characters of the text without its markup, on one line, for meta descriptions. */
function clip(string $text, int $chars): string
{
    $text = html_entity_decode(strip_tags(render_text($text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (preg_match('/^.{0,' . $chars . '}/us', $text, $m) !== 1 || $m[0] === $text) {
        return $text;
    }
    return rtrim($m[0]) . '…';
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
    if (preg_match('~^(mailto:[^@:/]+@[^@:/]+\.[^@:/]+|tel:\+?[0-9()/-]+)$~i', $url) === 1) {
        return $url;
    }
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $url) !== 1) {
        $url = (str_contains($url, '@') && !str_contains($url, '/') ? 'mailto:' : 'https://') . $url;
        if (str_starts_with($url, 'mailto:')) {
            return safe_url($url);
        }
    }
    if (preg_match('~^https?://[^/]+\.[^/]+~i', $url) !== 1 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    return $url;
}

/** Host of a link without "www.", as the fallback link label. */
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

/** Renders the plain-text format: blank line = paragraph, "# " = heading, links as in inline(). */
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
        if (preg_match('/^#+ +(.+)$/', $block, $m) === 1) {
            $out .= '<h2>' . inline($m[1]) . "</h2>\n";
            continue;
        }
        $out .= '<p>' . implode("<br>\n", array_map(inline(...), explode("\n", $block))) . "</p>\n";
    }
    return $out;
}

function random_id(): string
{
    return bin2hex(random_bytes(8));
}
