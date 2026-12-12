<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../';
$title='Website settings';
$area='admin';
$r=one("SELECT value FROM portal_settings WHERE setting_key='widgets'");
$widgets=$r?json_decode($r['value'],true):[];
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php formStart('admin-setting'); ?><input type="hidden" name="key" value="widgets"><?php foreach(['hero-title'=>'Homepage title','hero-description'=>'Homepage description','hero-button'=>'Booking button','phone'=>'Phone','address'=>'Address'] as $k=>$label): ?><div class="field"><label><?= e($label) ?><input name="value[<?= e($k) ?>]" value="<?= e($widgets[$k]??'') ?>"></label></div><?php endforeach; ?><button class="btn">Save</button></form></section><?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
