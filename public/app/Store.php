<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * JSON files in data/. Each file is a .php file that starts with an exit guard,
 * so a server without the .htaccess rules still never prints its content.
 *
 * @phpstan-import-type Image from Types
 * @phpstan-import-type Item from Types
 * @phpstan-import-type Data from Types
 */
final class Store
{
    private const GUARD = "<?php exit; ?>\n";

    /** Slugs that would shadow a route or a folder. */
    public const RESERVED = ['admin', 'app', 'assets', 'data', 'media', 'themes', 'index'];

    public function __construct(public readonly string $dir)
    {
    }

    /** Creates data/ on first use. False means the folder is missing and cannot be created or written. */
    public function ready(): bool
    {
        foreach ([$this->dir, $this->dir . '/sessions'] as $dir) {
            if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
                return false;
            }
        }
        if (!is_file($this->dir . '/.htaccess')) {
            @file_put_contents($this->dir . '/.htaccess', "Require all denied\n");
        }
        return is_writable($this->dir);
    }

    /** @return array<mixed> */
    public function read(string $name): array
    {
        if (!is_file($this->path($name))) {
            return [];
        }
        $raw = file_get_contents($this->path($name));
        if ($raw === false) {
            throw new \RuntimeException("cannot read data/$name.php");
        }
        if (str_starts_with($raw, self::GUARD)) {
            $raw = substr($raw, strlen(self::GUARD));
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new \RuntimeException("data/$name.php holds no valid JSON; data/$name.bak.php is the previous version");
        }
        return $data;
    }

    /**
     * Writes atomically and keeps the previous version as <name>.bak.php.
     *
     * @param array<mixed> $data
     */
    public function write(string $name, array $data): void
    {
        $path = $this->path($name);
        $tmp = $path . '.' . random_id() . '.tmp';
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        if (file_put_contents($tmp, self::GUARD . json_encode($data, $flags) . "\n", LOCK_EX) === false) {
            throw new \RuntimeException("cannot write data/$name.php");
        }
        chmod($tmp, 0600);
        if (is_file($path)) {
            // copy() applies the umask; the backup holds the same secrets as the file.
            @copy($path, $this->path($name . '.bak'));
            @chmod($this->path($name . '.bak'), 0600);
        }
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException("cannot replace data/$name.php");
        }
    }

    /**
     * Read-modify-write under an exclusive lock.
     *
     * @param callable(array<mixed>): array<mixed> $change
     */
    public function update(string $name, callable $change): void
    {
        $lock = fopen($this->dir . '/lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new \RuntimeException('cannot lock data/');
        }
        try {
            $this->write($name, $change($this->read($name)));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return Data */
    public function site(): array
    {
        return self::normalize($this->read('site'));
    }

    /**
     * Read-modify-write of the site data, in the shape normalize() gives it.
     *
     * @param callable(Data): Data $change
     */
    public function changeSite(callable $change): void
    {
        $this->update('site', static fn (array $raw): array => $change(self::normalize($raw)));
    }

    /**
     * Brings stored or submitted data into the one shape the templates rely on.
     *
     * @param array<mixed> $raw
     * @return Data
     */
    public static function normalize(array $raw): array
    {
        $site = is_array($raw['site'] ?? null) ? $raw['site'] : [];
        $lang = field($site['lang'] ?? '', 5);
        $theme = field($site['theme'] ?? '', 40);
        $font = field($site['font'] ?? '', 40);
        $icon = field($site['icon'] ?? '', 16);
        // Own colours come as a full palette or not at all: the quiet tones are mixed from all of them.
        $bg = hex_color(field($site['bg'] ?? '', 7));
        $fg = hex_color(field($site['fg'] ?? '', 7));
        $accent = hex_color(field($site['accent'] ?? '', 7));
        $own = $bg !== '' && $fg !== '' && $accent !== '';
        $data = [
            'site' => [
                'title' => field($site['title'] ?? '', 120),
                'tagline' => field($site['tagline'] ?? '', 200),
                'intro' => field($site['intro'] ?? '', 5000, true),
                'image' => is_array($site['image'] ?? null) ? self::image($site['image']) : null,
                'footer' => field($site['footer'] ?? '', 600, true),
                'icon' => preg_match('/^[a-f0-9]{16}$/', $icon) === 1 ? $icon : '',
                'lang' => isset(STRINGS[$lang]) ? $lang : 'de',
                'theme' => preg_match('/^[\w-]+$/', $theme) === 1 ? $theme : 'paper',
                'font' => isset(FONTS[$font]) ? $font : '',
                'bg' => $own ? $bg : '',
                'fg' => $own ? $fg : '',
                'accent' => $own ? $accent : '',
            ],
            'entries' => [],
            'pages' => [],
        ];
        foreach (['entries', 'pages'] as $kind) {
            foreach (is_array($raw[$kind] ?? null) ? $raw[$kind] : [] as $item) {
                if (is_array($item)) {
                    $data[$kind][] = self::item($item);
                }
            }
        }
        return $data;
    }

    /**
     * @param array<mixed> $raw
     * @return Item
     */
    public static function item(array $raw): array
    {
        $id = field($raw['id'] ?? '', 32);
        return [
            'id' => preg_match('/^[a-f0-9]{16}$/', $id) === 1 ? $id : random_id(),
            'slug' => slugify(field($raw['slug'] ?? '', 80)),
            'title' => field($raw['title'] ?? '', 200),
            'summary' => field($raw['summary'] ?? '', 500, true),
            'text' => field($raw['text'] ?? '', 20000, true),
            'link' => safe_url(field($raw['link'] ?? '', 2000)),
            'label' => field($raw['label'] ?? '', 80),
            'info' => field($raw['info'] ?? '', 120),
            'updated' => is_int($raw['updated'] ?? null) && $raw['updated'] > 0 ? $raw['updated'] : 0,
            'footer' => ($raw['footer'] ?? false) === true,
            'image' => is_array($raw['image'] ?? null) ? self::image($raw['image']) : null,
        ];
    }

    /**
     * @param array<mixed> $raw
     * @return Image|null
     */
    private static function image(array $raw): ?array
    {
        $id = field($raw['id'] ?? '', 32);
        $widths = [];
        foreach (is_array($raw['widths'] ?? null) ? $raw['widths'] : [] as $width) {
            if (is_int($width) && $width > 0) {
                $widths[] = $width;
            }
        }
        $w = $raw['w'] ?? 0;
        $h = $raw['h'] ?? 0;
        if (preg_match('/^[a-f0-9]{16}$/', $id) !== 1 || $widths === [] || !is_int($w) || !is_int($h) || $w < 1 || $h < 1) {
            return null;
        }
        sort($widths);
        return ['id' => $id, 'w' => $w, 'h' => $h, 'widths' => $widths, 'alt' => field($raw['alt'] ?? '', 300), 'credit' => field($raw['credit'] ?? '', 120)];
    }

    /**
     * A free slug for the item: the wanted one, or the title's, with -2, -3, … appended while taken, 80 characters at most.
     *
     * @param Data $data
     */
    public static function freeSlug(array $data, string $wanted, string $title, string $ownId): string
    {
        $base = slugify($wanted) ?: (slugify($title) ?: 'eintrag');
        $taken = self::RESERVED;
        foreach ([...$data['entries'], ...$data['pages']] as $item) {
            if ($item['id'] !== $ownId) {
                $taken[] = $item['slug'];
            }
        }
        $slug = $base;
        for ($n = 2; in_array($slug, $taken, true); $n++) {
            $slug = rtrim(substr($base, 0, 80 - strlen('-' . $n)), '-') . '-' . $n;
        }
        return $slug;
    }

    /**
     * The items in the order of $ids, or unchanged unless $ids names every item's id exactly once and nothing else.
     *
     * @param list<Item> $items
     * @param array<mixed> $ids
     * @return list<Item>
     */
    public static function reorder(array $items, array $ids): array
    {
        $byId = array_column($items, null, 'id');
        $sorted = [];
        foreach ($ids as $id) {
            if (!is_string($id) || !isset($byId[$id])) {
                return $items;
            }
            $sorted[] = $byId[$id];
            unset($byId[$id]);
        }
        return $byId === [] ? $sorted : $items;
    }

    /**
     * Kind and index of the first entry or page whose $field equals $value.
     *
     * @param Data $data
     * @param 'id'|'slug' $field
     * @return array{'entries'|'pages', int}|null
     */
    public static function find(array $data, string $field, string $value): ?array
    {
        foreach (['entries', 'pages'] as $kind) {
            foreach ($data[$kind] as $index => $item) {
                if ($item[$field] === $value) {
                    return [$kind, $index];
                }
            }
        }
        return null;
    }

    private function path(string $name): string
    {
        return $this->dir . '/' . $name . '.php';
    }
}
