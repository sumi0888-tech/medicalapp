<?php
require __DIR__.'/../includes/common.php';
signedInAdmin();
$prefix='../'; $title='Menus'; $area='admin';
$record=one("SELECT value FROM portal_settings WHERE setting_key='menus'");
$menus=$record?json_decode($record['value'],true):array_map(fn($p)=>['path'=>$p.'.php','label'=>ucfirst($p==='index'?'home':$p),'visible'=>true],['index','about','doctors','services','facilities','contact']);
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
?>
<section class="card"><?php formStart('admin-setting'); ?><input type="hidden" name="key" value="menus"><?php foreach($menus as $i=>$m): ?><div class="field"><input type="hidden" name="value[<?= $i ?>][path]" value="<?= e($m['path']) ?>"><label><?= e($m['path']) ?><input name="value[<?= $i ?>][label]" required value="<?= e($m['label']) ?>"></label><label><select name="value[<?= $i ?>][visible]"><option value="1">Visible</option><option value="0" <?= empty($m['visible'])?'selected':'' ?>>Hidden</option></select></label></div><?php endforeach; ?><button class="btn">Save menus</button></form></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
