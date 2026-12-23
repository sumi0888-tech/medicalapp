<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../'; $title='Page content'; $area='admin';
$record=one("SELECT value FROM portal_settings WHERE setting_key='content'");
$content=$record?json_decode($record['value'],true):[];
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card"><?php formStart('admin-setting'); ?><input type="hidden" name="key" value="content">
<?php foreach(['home','about','services','doctors','facilities','contact'] as $page): $item=$content[$page]??[]; ?>
<h2><?= e(ucfirst($page)) ?></h2><label>Heading<input name="value[<?= e($page) ?>][heading]" value="<?= e($item['heading']??'') ?>"></label><label>Content<textarea name="value[<?= e($page) ?>][content]"><?= e($item['content']??'') ?></textarea></label><label>Publication<select name="value[<?= e($page) ?>][published]"><option value="draft">Draft</option><option value="published" <?= ($item['published']??'')==='published'?'selected':'' ?>>Published</option></select></label>
<?php endforeach; ?><button class="btn">Save page content</button></form></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
