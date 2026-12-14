<?php
require __DIR__.'/../includes/common.php';
$patient=signedInPatient();
$prefix='../';
$title='Book appointment';
$area='patient';
$doctors=doctors();
include __DIR__.'/../../private/views/header.php';
include __DIR__.'/../../private/views/sidebar.php';
 ?>
<section class="card"><?php formStart('book'); ?><div class="field"><label>Patient<input value="<?= e($patient['name']) ?>" readonly></label></div><div class="field"><label>Doctor<select name="doctor" required><?php foreach($doctors as $d): ?><option value="<?= e($d['id']) ?>" <?= ($_GET['doctor']??'')===$d['id']?'selected':'' ?>><?= e($d['name']) ?> — <?= rupees($d['fee_paise']) ?></option><?php endforeach; ?></select></label></div><div class="field"><label>Appointment date<select name="date"><option value="<?= date('Y-m-d') ?>">Today — <?= date('d M') ?></option><option value="<?= date('Y-m-d',strtotime('+1 day')) ?>">Tomorrow — <?= date('d M',strtotime('+1 day')) ?></option></select></label></div><p>Eligible follow-ups within five days are calculated by the server. The clinic assigns the official token.</p><button class="btn" <?= !$doctors?'disabled':'' ?>>Continue to booking</button></form></section>
<?php include __DIR__.'/../../private/views/workspace-end.php'; ?>
