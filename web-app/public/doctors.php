<?php
require __DIR__.'/includes/common.php';
 $prefix='';
 $title='Doctors';
 $doctors=doctors();
 include __DIR__.'/../private/views/header.php';
 ?>
<main class="wrap section"><h1>Our doctors</h1><div class="two"><?php foreach($doctors as $d): $info=cleanDoctor($d); if(!$info['visible'])continue; ?><article class="card doctor-card"><h2><?= e($d['name']) ?></h2><p><strong>Speciality:</strong> <?= e(doctorSpeciality($d,$info)) ?></p><p><strong>Consultation Fee:</strong> <?= rupees($d['fee_paise']) ?></p><a class="btn" href="patient/book-appointment.php?doctor=<?= e($d['id']) ?>">Book appointment</a></article><?php endforeach; ?></div></main>
<?php include __DIR__.'/../private/views/footer.php'; ?>
