<?php
declare(strict_types=1);
$activePage = $activePage ?? 'dashboard';
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
    <div class="dashboard-role-title">Staff Dashboard</div>
    <a class="dashboard-nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="/Smart Courier/modules/staff/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'register' ? 'active' : ''; ?>" href="/Smart Courier/modules/staff/register_package.php"><i class="bi bi-box-seam me-2"></i>Register Package</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'packages' ? 'active' : ''; ?>" href="/Smart Courier/modules/staff/packages.php"><i class="bi bi-person-check-fill me-2"></i>Assign Driver</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'report' ? 'active' : ''; ?>" href="/Smart Courier/modules/staff/report.php"><i class="bi bi-file-earmark-bar-graph-fill me-2"></i>Report</a>
    <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
</aside>
