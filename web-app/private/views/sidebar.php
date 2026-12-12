<?php if ($area==='patient'): ?>
<div class="workspace"><aside class="workspace-sidebar">
<div class="sidebar-title">Patient portal</div>
<div class="patient-menu-identity"><strong><?= e($patient['name']) ?></strong><small><?= e($patient['registration'] ?? 'Registration pending') ?></small></div>
<a href="dashboard.php">Overview</a><a href="book-appointment.php">Book appointment</a><a href="appointments.php">My appointments</a><a href="visits.php">Visit history</a><a href="payments.php">Payments</a><a href="notifications.php">Notifications</a><a href="account.php">My registration</a>
<?php else: ?>
<div class="workspace"><aside class="workspace-sidebar"><div class="sidebar-title">Administration</div>
<a href="dashboard.php">Dashboard</a><a href="patients.php">Patients</a><a href="doctors.php">Doctors</a><a href="appointments.php">Appointments</a><a href="payments.php">Payments</a><a href="sync.php">Clinic sync</a><a href="pages.php">Page content</a><a href="menus.php">Menus</a><a href="settings.php">Website settings</a><a href="configuration.php">Configuration</a><a href="razorpay.php">Payment configuration</a><a href="reset-data.php">Reset test data</a>
<?php endif; ?>
<a href="../index.php">Hospital website</a>
<?php formStart('logout'); ?><button class="btn secondary" type="submit">Sign out</button></form>
</aside><main id="main" class="workspace-main"><h1><?= e($title) ?></h1><?php flash(); ?>
