<?php if ($area==='patient'): ?>
<div class="workspace"><aside class="workspace-sidebar patient-sidebar">
<div class="sidebar-title">Patient portal</div>
<div class="portal-menu-top"><div class="patient-menu-identity"><strong><?= e($patient['name']) ?></strong><small><?= e($patient['registration'] ?? 'Registration pending') ?></small></div><button type="button" class="portal-menu-toggle" aria-controls="patient-menu-links" aria-expanded="true">Menu <span aria-hidden="true">▾</span></button></div>
<div id="patient-menu-links" class="portal-menu-links">
<a href="dashboard.php">Overview</a><a href="book-appointment.php">Book appointment</a><a href="appointments.php">My appointments</a><a href="visits.php">Visit history</a><a href="payments.php">Payments</a><a href="notifications.php">Notifications</a><a href="account.php">My registration</a>
<?php else: ?>
<div class="workspace"><aside class="workspace-sidebar"><div class="sidebar-title">Administration</div>
<a href="dashboard.php">Dashboard</a><a href="patients.php">Patients</a><a href="doctors.php">Doctors</a><a href="appointments.php">Appointments</a><a href="payments.php">Payments</a><a href="sync.php">Clinic sync</a><a href="pages.php">Page content</a><a href="menus.php">Menus</a><a href="settings.php">Website settings</a><a href="configuration.php">Configuration</a><a href="razorpay.php">Payment configuration</a><a href="reset-data.php">Reset test data</a>
<?php endif; ?>
<a href="../index.php">Hospital website</a>
<?php formStart('logout'); ?><button class="btn secondary" type="submit">Sign out</button></form>
<?php if($area==='patient'): ?></div><script>
(function(){
 const button=document.querySelector('.portal-menu-toggle'), links=document.getElementById('patient-menu-links');
 if(!button||!links)return;
 const query=window.matchMedia('(max-width: 800px)');
 const set=open=>{links.classList.toggle('portal-collapsed',!open);button.setAttribute('aria-expanded',String(open));};
 set(!query.matches);
 button.addEventListener('click',()=>set(button.getAttribute('aria-expanded')!=='true'));
 query.addEventListener?.('change',()=>set(!query.matches));
 const page=location.pathname.split('/').pop();
 links.querySelectorAll('a').forEach(a=>{if(a.getAttribute('href')===page){a.classList.add('current');a.setAttribute('aria-current','page');}});
})();
</script><?php endif; ?>
</aside><main id="main" class="workspace-main"><h1><?= e($title) ?></h1><?php flash(); ?>
