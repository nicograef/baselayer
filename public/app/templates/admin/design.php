<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $csrf
 */
$site = $app->data['site'];
$current = $app->theme();
$look = $app->themeColors();
$colors = $site['bg'] !== '' ? $site : $look;
$own = $site['bg'] !== '';
$menu = array_values(array_filter($app->data['pages'], static fn (array $page): bool => !$page['footer']));
$intro = $site['intro'] !== '' ? clip($site['intro'], 90) : $site['tagline'];
$entries = array_slice($app->data['entries'], 0, 2);
// A theme's layout as rows of x, y, width, height and opacity, drawn in its text colour on its background.
$drawings = [
    'paper' => [[30, 8, 60, 34, '.25'], [30, 48, 44, 5, '1'], [30, 58, 60, 3, '.35']],
    'gallery' => [
        [10, 10, 30, 22, '.25'], [45, 10, 30, 22, '.25'], [80, 10, 30, 22, '.25'],
        [10, 40, 30, 22, '.25'], [45, 40, 30, 22, '.25'], [80, 40, 30, 22, '.25'],
    ],
    'mono' => [
        [10, 10, 52, 5, '1'], [10, 26, 68, 5, '1'], [10, 42, 44, 5, '1'], [10, 58, 60, 5, '1'],
        [10, 20, 100, 1, '.35'], [10, 36, 100, 1, '.35'], [10, 52, 100, 1, '.35'], [10, 68, 100, 1, '.35'],
    ],
];
?>
<h1><?= e($app->t('nav_design')) ?></h1>
<p class="lead"><?= e($app->t('d_help')) ?></p>
<form method="post" action="<?= e($app->url('admin/design')) ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <design-preview class="cols">
    <div class="main-col">

      <fieldset class="group">
        <legend><?= e($app->t('s_theme')) ?></legend>
        <div class="choices themes">
<?php foreach ($app->themes() as $theme) :
    $t = $app->themeColors($theme);
    $hint = STRINGS[$site['lang']]['theme_' . $theme] ?? '';
    ?>
          <label class="choice">
            <svg class="swatch" viewBox="0 0 120 72" aria-hidden="true"><rect width="120" height="72" fill="<?= e($t['bg']) ?>"/><?php
    if (isset($drawings[$theme])) :
        foreach ($drawings[$theme] as [$x, $y, $w, $h, $opacity]) :
            ?><rect x="<?= e((string) $x) ?>" y="<?= e((string) $y) ?>" width="<?= e((string) $w) ?>" height="<?= e((string) $h) ?>" fill="<?= e($t['fg']) ?>" opacity="<?= e($opacity) ?>"/><?php
        endforeach;
    else :
        ?><rect x="12" y="12" width="44" height="7" fill="<?= e($t['fg']) ?>"/><rect x="12" y="27" width="96" height="4" fill="<?= e($t['fg']) ?>" opacity=".35"/><rect x="12" y="35" width="70" height="4" fill="<?= e($t['fg']) ?>" opacity=".35"/><rect x="12" y="51" width="34" height="9" fill="<?= e($t['accent']) ?>"/><?php
    endif; ?></svg>
            <span><input type="radio" name="theme" value="<?= e($theme) ?>" data-bg="<?= e($t['bg']) ?>" data-fg="<?= e($t['fg']) ?>" data-accent="<?= e($t['accent']) ?>" data-text="<?= e($t['text']) ?>"<?= $theme === $current ? ' checked' : '' ?>>
              <strong><?= e(ucfirst($theme)) ?></strong></span>
<?php if ($hint !== '') : ?>
            <small><?= e($hint) ?></small>
<?php endif; ?>
          </label>
<?php endforeach; ?>
        </div>
      </fieldset>

      <fieldset class="group">
        <legend><?= e($app->t('s_font')) ?></legend>
        <div class="choices fonts">
<?php foreach (['' => null] + FONTS as $key => $font) : ?>
          <label class="choice">
            <svg class="sample" viewBox="0 0 48 34" width="48" height="34" aria-hidden="true"><text x="0" y="27" font-size="30" font-family="<?= e($font['stack'] ?? $look['text']) ?>" fill="currentColor"<?= $font === null ? ' data-as-theme' : '' ?>>Ag</text></svg>
            <span><input type="radio" name="font" value="<?= e($key) ?>"<?= $font === null ? '' : ' data-stack="' . e($font['stack']) . '"' ?><?= $site['font'] === $key ? ' checked' : '' ?>>
              <?= e($app->t($font === null ? 'font_theme' : 'font_' . $key)) ?></span>
          </label>
<?php endforeach; ?>
        </div>
      </fieldset>

      <fieldset class="group colors">
        <legend><?= e($app->t('s_colors')) ?></legend>
        <div class="choices">
          <label class="choice"><input type="radio" name="colors" value="theme"<?= $own ? '' : ' checked' ?>>
            <strong><?= e($app->t('s_colors_theme')) ?></strong><small><?= e($app->t('s_colors_theme_hint')) ?></small></label>
          <label class="choice"><input type="radio" name="colors" value="own"<?= $own ? ' checked' : '' ?>>
            <strong><?= e($app->t('s_colors_own')) ?></strong><small><?= e($app->t('s_colors_own_hint')) ?></small></label>
        </div>
        <div class="palette">
<?php foreach (['bg', 'fg', 'accent'] as $name) : ?>
          <label><input type="color" name="<?= $name ?>" value="<?= e($colors[$name]) ?>"> <?= e($app->t('s_color_' . $name)) ?></label>
<?php endforeach; ?>
          <p class="notice" role="status" data-contrast data-ok="<?= e($app->t('contrast_ok')) ?>" data-low="<?= e($app->t('contrast_low')) ?>" hidden></p>
        </div>
      </fieldset>

      <fieldset class="panel">
        <legend><?= e($app->t('s_icon')) ?></legend>
        <image-preview>
          <img class="preview" src="<?= e($app->iconUrl()) ?>" alt="" width="64" height="64">
          <input id="icon" name="icon" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= e($app->t('s_icon')) ?>" aria-describedby="icon-help">
        </image-preview>
        <p class="help" id="icon-help"><?= e($app->t('s_icon_help', (string) Images::limitMb())) ?></p>
<?php if ($site['icon'] !== '') : ?>
        <label class="check"><input type="checkbox" name="removeIcon" value="1"> <?= e($app->t('s_icon_remove')) ?></label>
<?php endif; ?>
      </fieldset>

    </div>
    <aside class="side">
      <h2><?= e($app->t('d_preview')) ?></h2>
      <div class="mini">
        <p class="mini-head"><strong><?= e($site['title'] !== '' ? $site['title'] : 'Portfolio') ?></strong><?= $menu !== [] ? '<span data-accent>' . e($menu[0]['title']) . '</span>' : '' ?></p>
<?php if ($intro !== '') : ?>
        <p class="mini-intro"><?= e($intro) ?></p>
<?php endif; ?>
<?php if ($entries !== []) : ?>
        <ul class="mini-entries">
<?php foreach ($entries as $entry) : ?>
          <li><?= $entry['image'] !== null ? '<img src="' . e($app->url($app->imagePath($entry['image'], $entry['image']['widths'][0]))) . '" alt="">' : '' ?><span><?= e($entry['title']) ?></span></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
        <p data-accent><?= e($app->t('d_preview_link')) ?></p>
      </div>
      <p class="help"><?= e($app->t('d_preview_help')) ?></p>
    </aside>
  </design-preview>
  <div class="actions">
    <button><?= e($app->t('save')) ?></button>
    <a href="<?= e($app->url('admin')) ?>"><?= e($app->t('cancel')) ?></a>
  </div>
</form>
