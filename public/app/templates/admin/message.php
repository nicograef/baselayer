<?php

declare(strict_types=1);

namespace Baselayer;

defined('BASELAYER') || exit;

/**
 * @var App $app
 * @var string $title
 * @var string $message
 */
?>
<h1><?= e($title) ?></h1>
<p><?= e($message) ?></p>
<p><a href="<?= e($app->url('admin')) ?>"><?= e($app->t('admin')) ?></a></p>
