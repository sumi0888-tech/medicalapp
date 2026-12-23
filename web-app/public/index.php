<?php
require __DIR__.'/includes/common.php';
 $prefix='';
 try{$row=one("SELECT value FROM portal_settings WHERE setting_key='widgets'");}catch(Throwable $e){$row=null;}
 $widgets=$row?json_decode($row['value'],true):[];
 $title='Index';
 $homeCareHero=true;
 include __DIR__.'/../private/views/header.php';
 ?>
<main id="main"><section class="home-care-hero" aria-labelledby="home-care-title">
  <div class="home-care-layout">
    <div class="home-care-photo"><img src="images/hero-care.webp" width="1774" height="887" alt="A doctor caring for a smiling child and her mother" fetchpriority="high" decoding="async"></div>
    <div class="home-care-copy">
      <h1 id="home-care-title" data-content="hero-title">Comprehensive care for children and women</h1>
      <p data-content="hero-description"><?= e($widgets['hero-description']??'Paediatric, women’s and fertility care in Pilibhit. Caring Hands, Smiling Kids.') ?></p>
      <div class="actions"><a class="btn" href="patient/login.php">Book an appointment</a><a class="btn light" href="contact.php">Contact our team</a></div>
    </div>
  </div>
</section><div class="information"><section><img src="images/ambulance.png" alt=""><h2>Emergency Care</h2><p>Contact our reception for hospital information and emergency enquiries.</p><a class="large-call" href="tel:9219214112">☎ 9219214112</a></section><section><img src="images/doctor.png" alt=""><h2>Our Doctors</h2><p>Specialist care for newborns, children and women.</p><a class="btn light" href="doctors.php">Meet our doctors</a></section><section><img src="images/healthcare.png" alt=""><h2>Plan Your Visit</h2><p>Select your physician and an available date. Your token follows clinic verification.</p><a class="btn light" href="patient/login.php">Book appointment</a></section></div><section class="section wrap"><div class="center"><div class="eyebrow">Care for your family</div><h2>Our Medical Services</h2></div><div class="grid"><section class="card "><span class="icon">♡</span><h3>Paediatric Care</h3><p>Newborn and child care, vaccination and growth monitoring.</p><a class="" href="pediatrics.php">Explore service →</a></section><section class="card "><span class="icon">✚</span><h3>Women’s Health</h3><p>Obstetric and gynaecological consultations across life stages.</p><a class="" href="gynaecology.php">Explore service →</a></section><section class="card "><span class="icon">✧</span><h3>Allergy Care</h3><p>Assessment and ongoing support for allergic conditions.</p><a class="" href="allergy.php">Explore service →</a></section></div></section><section class="section solutions"><div class="wrap center"><h2>The Best Medical Health Solution</h2><div class="grid"><article class="solution-card"><img src="images/ambulance-c.png" alt=""><h3>Emergency support</h3></article><article class="solution-card"><img src="images/doctor-c.png" alt=""><h3>Experienced specialists</h3></article><article class="solution-card"><img src="images/healthcare-c.png" alt=""><h3>Care for your family</h3></article></div></div></section><section class="section wrap"><div class="two"><div><div class="eyebrow">Anuj Nursing Home</div><h2>Children & Women’s Care in Pilibhit</h2><p>Specialised care includes neonatal support, phototherapy, ROP screening, vaccination, obstetrics and gynaecology.</p><a class="btn" href="about.php">About our hospital</a></div><section class="card "><h3>Your patient portal</h3><p>View your registration, book appointments, view receipts and follow your token.</p><a class="btn" href="patient/login.php">Open patient portal →</a></section></div></section></main><section class="emergency-banner"><h2>Caring Hands, Smiling Kids</h2><a class="" href="patient/book-appointment.php">Book an appointment →</a></section>
<?php include __DIR__.'/../private/views/footer.php'; ?>

