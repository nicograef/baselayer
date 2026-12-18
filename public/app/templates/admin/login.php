<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var bool $setup
 * @var string|null $error
 * @var string $csrf
 */
?>
<h1><?= e($app->t($setup ? 'setup_title' : 'login')) ?></h1>
<?php if ($setup) : ?>
<p><?= e($app->t('setup_text', (string) Auth::MIN_LENGTH)) ?></p>
<?php endif; ?>
<?php if ($error !== null) : ?>
<p class="notice error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= e($app->url($setup ? 'admin/setup' : 'admin/login')) ?>">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
<?php if ($setup) : ?>
  <label for="code"><?= e($app->t('setup_code')) ?></label>
  <input id="code" name="code" required autofocus autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX-XXXX">
<?php endif; ?>
  <label for="password"><?= e($app->t('password')) ?></label>
  <input id="password" name="password" type="password" required<?= $setup ? '' : ' autofocus' ?> autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>"<?= $setup ? ' minlength="' . Auth::MIN_LENGTH . '"' : '' ?>>
<?php if ($setup) : ?>
  <label for="repeat"><?= e($app->t('repeat')) ?></label>
  <input id="repeat" name="repeat" type="password" required autocomplete="new-password">
<?php endif; ?>
  <button><?= e($app->t($setup ? 'setup_button' : 'login')) ?></button>
</form>
