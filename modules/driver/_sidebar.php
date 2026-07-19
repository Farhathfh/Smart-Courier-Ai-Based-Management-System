<?php
declare(strict_types=1);
$activePage = $activePage ?? 'dashboard';
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
    <div class="dashboard-role-title">Driver Dashboard</div>
    <a class="dashboard-nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="/Smart Courier/modules/driver/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'deliveries' ? 'active' : ''; ?>" href="/Smart Courier/modules/driver/deliveries.php"><i class="bi bi-list-check me-2"></i>Assigned Deliveries</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'live-share' ? 'active' : ''; ?>" href="/Smart Courier/modules/driver/live_share.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Location Share</a>
    <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
</aside>
