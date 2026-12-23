<?php

declare(strict_types=1);

namespace Baselayer;

define('BASELAYER', dirname(__DIR__) . '/public');
foreach (['helpers', 'lang', 'Store', 'Images'] as $file) {
    require BASELAYER . '/app/' . $file . '.php';
}

$failed = 0;
$same = static function (string $name, mixed $actual, mixed $expected) use (&$failed): void {
    if ($actual === $expected) {
        return;
    }
    $failed++;
    echo "FAIL: $name\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n";
};

$same('slugify transliterates umlauts', slugify('Über mich: Größe & Maß'), 'ueber-mich-groesse-mass');
$same('slugify drops everything else', slugify('  ../../etc/passwd '), 'etc-passwd');
$same('slugify of symbols is empty', slugify('???'), '');

$same('safe_url keeps https', safe_url('https://example.org/a?b=1&c=2'), 'https://example.org/a?b=1&c=2');
$same('safe_url adds https to a bare host', safe_url('www.example.org/x'), 'https://www.example.org/x');
$same('safe_url turns an address into mailto', safe_url('me@example.org'), 'mailto:me@example.org');
$same('safe_url keeps tel', safe_url('tel:+49761123'), 'tel:+49761123');
$same('safe_url refuses javascript', safe_url('javascript:alert(1)'), '');
$same('safe_url refuses data', safe_url('data:text/html,<script>'), '');
$same('safe_url refuses protocol-relative', safe_url('//evil.example'), '');
$same('safe_url refuses quotes', safe_url('https://example.org/" onclick="x'), '');
$same('link_host prints a host in lower case', link_host('https://WWW.Example.ORG/Path'), 'example.org');
$same('link_host keeps a mail address as typed', link_host('mailto:Ada@Example.org'), 'Ada@Example.org');

$same('inline escapes HTML', inline('<script>alert(1)</script> & co'), '&lt;script&gt;alert(1)&lt;/script&gt; &amp; co');
$same(
    'inline links a labelled URL',
    inline('Read [the story](https://example.org/a?b=1&c=2).'),
    'Read <a href="https://example.org/a?b=1&amp;c=2">the story</a>.',
);
$same(
    'inline links a bare URL without its full stop',
    inline('See https://www.example.org/x.'),
    'See <a href="https://www.example.org/x">example.org/x</a>.',
);
$same('inline links an address', inline('Mail me@example.org'), 'Mail <a href="mailto:me@example.org">me@example.org</a>');
$same('inline leaves an unsafe labelled link as text', inline('[x](javascript:alert(1))'), '[x](javascript:alert(1))');
$same('inline leaves quotes outside a bare URL', inline('„https://example.org/a“'), '„<a href="https://example.org/a">example.org/a</a>“');
$same(
    'inline keeps balanced parentheses in a URL',
    inline('[W](https://example.org/Foo_(Bar)) (https://example.org/b)'),
    '<a href="https://example.org/Foo_(Bar)">W</a> (<a href="https://example.org/b">example.org/b</a>)',
);
$same('inline links an uppercase scheme', inline('HTTPS://EXAMPLE.ORG/x'), '<a href="HTTPS://EXAMPLE.ORG/x">EXAMPLE.ORG/x</a>');

$same(
    'render_text builds paragraphs, breaks and headings',
    render_text("# Title\n\nOne\nTwo\n\n\nThree <b>"),
    "<h2>Title</h2>\n<p>One<br>\nTwo</p>\n<p>Three &lt;b&gt;</p>\n",
);
$same(
    'render_text finds a heading inside a block and a blank line of spaces',
    render_text("# Title\nOne\n  \nTwo"),
    "<h2>Title</h2>\n<p>One</p>\n<p>Two</p>\n",
);
$same(
    'render_text builds a list',
    render_text("- one\n- two [x](https://example.org)"),
    "<ul>\n<li>one</li>\n<li>two <a href=\"https://example.org\">x</a></li>\n</ul>\n",
);
$same('render_text keeps a mixed block a paragraph', render_text("- one\ntwo"), "<p>- one<br>\ntwo</p>\n");
$same('render_text builds a sub-heading', render_text("## Sub\n\n### Deep"), "<h3>Sub</h3>\n<h3>Deep</h3>\n");

$same('field strips control characters and trims', field(" a\x00b\tc\r\n ", 10), 'abc');
$same('field keeps newlines when multiline', field("a\r\nb", 10, true), "a\nb");
$same('field cuts to characters, not bytes', field('aää', 2), 'aä');
$same('field refuses non-strings', field(['x'], 10), '');
$same('field refuses invalid UTF-8', field("a\xff", 10), '');

$same('clip shortens with an ellipsis', clip("one  two\nthree", 7), 'one two…');
$same('clip cuts between words', clip('one two three', 9), 'one two…');
$same('clip cuts a single long word', clip('abcdefghij', 4), 'abcd…');
$same('clip drops the text markup', clip("# Hi\nSee [this](https://example.org) & 'that'", 160), "Hi See this & 'that'");

$data = Store::normalize([
    'site' => ['title' => 'T', 'lang' => 'fr', 'theme' => '../x', 'font' => 'x', 'bg' => '#FFFFFF', 'fg' => '#000', 'accent' => '#ff0000'],
    'entries' => [
        ['id' => 'nope', 'slug' => 'A B', 'title' => 'One', 'link' => 'javascript:x', 'image' => ['id' => '../../x', 'w' => 1, 'h' => 1, 'widths' => [1]]],
        'junk',
    ],
]);
$same('normalize falls back to German', $data['site']['lang'], 'de');
$same('normalize refuses a theme name with a path', $data['site']['theme'], 'paper');
$same('normalize has no start page image by default', $data['site']['image'], null);
$same('normalize refuses an unknown font', $data['site']['font'], '');
$same('normalize drops a palette with a bad colour', $data['site']['bg'] . $data['site']['accent'], '');
$same('normalize drops non-array items', count($data['entries']), 1);
$same('normalize replaces a bad id', preg_match('/^[a-f0-9]{16}$/', $data['entries'][0]['id']), 1);
$same('normalize slugifies', $data['entries'][0]['slug'], 'a-b');
$same('normalize drops an unsafe link', $data['entries'][0]['link'], '');
$same('normalize drops an image with a path as id', $data['entries'][0]['image'], null);
$credited = static fn (array $image): ?array => Store::normalize(['site' => ['image' => $image + ['id' => str_repeat('a', 16), 'w' => 1, 'h' => 1, 'widths' => [1]]]])['site']['image'];
$same('normalize cuts a credit to 120 characters', $credited(['credit' => str_repeat('ä', 121)])['credit'] ?? null, str_repeat('ä', 120));
$same('normalize reads a missing credit as empty', $credited([])['credit'] ?? null, '');
$icon = static fn (string $id): string => Store::normalize(['site' => ['icon' => $id]])['site']['icon'];
$same('normalize keeps an icon id', $icon('0123456789abcdef'), '0123456789abcdef');
$same('normalize drops an icon that is no id', $icon('../x'), '');
$footer = static fn (string $text): string => Store::normalize(['site' => ['footer' => $text]])['site']['footer'];
$same('normalize keeps a footer of several lines', $footer("© Ada\r\n\r\nSecond line"), "© Ada\n\nSecond line");
$same('normalize cuts a footer to 600 characters', $footer(str_repeat('ä', 601)), str_repeat('ä', 600));
$same('normalize keeps a credit on one line', $credited(['credit' => "Foto: A\r\n/ B"])['credit'] ?? null, 'Foto: A/ B');

$same('item keeps a change time', Store::item(['updated' => 1750000000])['updated'], 1750000000);
$same('item has no change time by default', [Store::item([])['updated'], Store::item(['updated' => -5])['updated'], Store::item(['updated' => '1750000000'])['updated']], [0, 0, 0]);

$same('has_page is true for a page', has_page(['text' => '', 'link' => 'https://example.org'], 'pages'), true);
$same('has_page is true for an entry with text and link', has_page(['text' => 'Body', 'link' => 'https://example.org'], 'entries'), true);
$same('has_page is true for an entry with neither', has_page(['text' => '', 'link' => ''], 'entries'), true);
$same('has_page is false for a link-only entry', has_page(['text' => '', 'link' => 'https://example.org'], 'entries'), false);

$same('hex_color lowers a colour', hex_color('#AbCdEf'), '#abcdef');
$same('hex_color refuses CSS', hex_color('#fff;}body{'), '');
$none = ['font' => '', 'bg' => '', 'fg' => '', 'accent' => ''];
$same('custom_css is empty without a choice', custom_css($none), '');
$same('custom_css sets a system font', custom_css(['font' => 'mono'] + $none), ':root { --text: ' . FONTS['mono']['stack'] . "; }\n");
$same('custom_css loads no font file', custom_css(['font' => 'inter'] + $none), ":root { --text: Inter, system-ui, sans-serif; }\n");
$same(
    'custom_css sets the three colours and the scheme',
    custom_css(['bg' => '#ffffff', 'fg' => '#000000', 'accent' => '#ff0000'] + $none),
    ":root { --bg: #ffffff; --fg: #000000; --accent: #ff0000; color-scheme: light; }\n",
);
$same('custom_css tells the browser a dark palette is dark', str_contains(custom_css(['bg' => '#14181c', 'fg' => '#e8e6e1', 'accent' => '#e0a458'] + $none), 'color-scheme: dark;'), true);
$same('custom_css ignores a value that is no colour', custom_css(['bg' => 'red', 'fg' => '#000000', 'accent' => '#ff0000'] + $none), '');
// The two subsets each shipped font comes in; a browser loads only the ones a page needs.
$subsets = [
    'latin' => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
    'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C4,U+2113,U+2C60-2C7F,U+A720-A7FF',
];
foreach (FONTS as $font) {
    foreach ($font['file'] !== '' ? array_keys($subsets) : [] as $subset) {
        $same('font file ' . $font['file'] . '-' . $subset . ' ships', is_file(__DIR__ . '/../public/assets/fonts/' . $font['file'] . '-' . $subset . '.woff2'), true);
    }
}
$sheets = ['admin.css' => ['admin.css loads ', 'admin.css has the range of '], 'base.css' => ['base.css loads ', 'base.css has the range of ']];
foreach ($sheets as $name => [$loads, $hasRange]) {
    $css = (string) file_get_contents(__DIR__ . '/../public/assets/' . $name);
    foreach (FONTS as $font) {
        foreach ($font['file'] !== '' ? array_keys($subsets) : [] as $subset) {
            $same($loads . $font['file'] . '-' . $subset, str_contains($css, 'url("fonts/' . $font['file'] . '-' . $subset . '.woff2") format("woff2")'), true);
        }
    }
    foreach ($subsets as $subset => $range) {
        $same($hasRange . $subset, substr_count($css, 'unicode-range: ' . $range . ';'), 2);
    }
}
foreach (['paper', 'gallery', 'mono'] as $theme) {
    $css = (string) file_get_contents(__DIR__ . '/../public/themes/' . $theme . '.css');
    $same($theme . ' declares its palette twice', [preg_match_all('/--bg:\s*#[0-9a-f]{6}/', $css), preg_match_all('~/\* text [\d.]+:1, muted [\d.]+:1, accent [\d.]+:1 \*/~', $css)], [2, 2]);
    $same($theme . ' leaves the tones to base.css', preg_match('/--(muted|line|card):/', $css), 0);
    $same($theme . ' hides nothing', preg_match('/display:\s*none|visibility:\s*hidden/', $css), 0);
}

$taken = Store::normalize(['entries' => [['id' => str_repeat('a', 16), 'slug' => 'hello', 'title' => 'x']]]);
$same('freeSlug numbers a taken slug', Store::freeSlug($taken, '', 'Hello', str_repeat('b', 16)), 'hello-2');
$same('freeSlug keeps an item its own slug', Store::freeSlug($taken, 'hello', 'x', str_repeat('a', 16)), 'hello');
$same('freeSlug avoids reserved words', Store::freeSlug($taken, 'admin', 'x', ''), 'admin-2');
$long = str_repeat('a', 77) . '-bc';
$numbered = Store::freeSlug(Store::normalize(['entries' => [['slug' => $long]]]), $long, 'x', '');
$same('freeSlug numbers a slug of 80 characters within 80', $numbered, str_repeat('a', 77) . '-2');
$same('a numbered slug is read back as stored', Store::item(['slug' => $numbered])['slug'], $numbered);

$ids = [str_repeat('a', 16), str_repeat('b', 16), str_repeat('c', 16)];
$list = Store::normalize(['entries' => array_map(static fn (string $id): array => ['id' => $id, 'title' => $id], $ids)])['entries'];
$order = static fn (array $wanted): array => array_column(Store::reorder($list, $wanted), 'id');
$same('reorder follows the full set of ids', $order([$ids[2], $ids[0], $ids[1]]), [$ids[2], $ids[0], $ids[1]]);
$same('reorder ignores a missing id', $order([$ids[2], $ids[0]]), $ids);
$same('reorder ignores an unknown id', $order([$ids[2], $ids[0], str_repeat('d', 16)]), $ids);
$same('reorder ignores a duplicate', $order([$ids[2], $ids[0], $ids[0]]), $ids);
$same('reorder ignores an id beside the full set', $order([$ids[2], $ids[0], $ids[1], $ids[1]]), $ids);
$same('reorder ignores a non-string', $order([$ids[2], $ids[0], [$ids[1]]]), $ids);
$same('reorder of an empty list stays empty', Store::reorder([], []), []);

$exif = static fn (string $order, string $entry): string => "\xFF\xD8\xFF\xE1\x00\x22Exif\0\0" . $order . $entry;
$same('orientation reads little-endian EXIF', Images::orientation($exif("II*\0\x08\0\0\0", "\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0")), 6);
$same('orientation reads big-endian EXIF', Images::orientation($exif("MM\0*\0\0\0\x08", "\0\x01\x01\x12\0\x03\0\0\0\x01\0\x08\0\0")), 8);
$same('orientation defaults to upright', Images::orientation("\xFF\xD8\xFF\xE0 no exif"), 1);
$same('orientation survives a truncated header', Images::orientation("Exif\0\0II*\0\xFF\xFF\xFF\x7F"), 1);

$same('every German string has an English one', array_keys(STRINGS['de']), array_keys(STRINGS['en']));

echo $failed === 0 ? "unit: ok\n" : "unit: $failed failed\n";
exit($failed === 0 ? 0 : 1);
