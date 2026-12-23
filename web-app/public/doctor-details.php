<?php
require __DIR__.'/includes/common.php';
 $prefix='';
 $title='Doctor details';
 $d=one('SELECT * FROM doctors WHERE id=? AND active=1',[$_GET['doctor']??'']);
 include __DIR__.'/../private/views/header.php';
 ?>
<main class="wrap section"><?php if($d): $info=cleanDoctor($d); ?><h1><?= e($d['name']) ?></h1><p><strong>Speciality:</strong> <?= e(doctorSpeciality($d,$info)) ?></p><p><strong>Consultation Fee:</strong> <?= rupees($d['fee_paise']) ?></p><p><?= e($info['bio']??'') ?></p><a class="btn" href="patient/book-appointment.php?doctor=<?= e($d['id']) ?>">Book appointment</a><?php else: ?><p>Doctor unavailable.</p><?php endif; ?></main>
<?php include __DIR__.'/../private/views/footer.php'; ?>
