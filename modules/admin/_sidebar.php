<?php
declare(strict_types=1);
$activePage = $activePage ?? 'dashboard';
?>
<aside class="dashboard-sidebar">
    <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
    <div class="dashboard-role-title">Admin Dashboard</div>
    <a class="dashboard-nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="/Smart Courier/modules/admin/dashboard.php"><i class="bi bi-bar-chart-line-fill me-2"></i>Dashboard</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'users' ? 'active' : ''; ?>" href="/Smart Courier/modules/admin/users.php"><i class="bi bi-person-plus-fill me-2"></i>Create Users</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'live-map' ? 'active' : ''; ?>" href="/Smart Courier/modules/admin/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Driver Map</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'pricing' ? 'active' : ''; ?>" href="/Smart Courier/modules/admin/pricing.php"><i class="bi bi-cash-coin me-2"></i>Pricing Rules</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'offers' ? 'active' : ''; ?>" href="/Smart Courier/modules/admin/offers.php"><i class="bi bi-tags-fill me-2"></i>Offers</a>
    <a class="dashboard-nav-link <?php echo $activePage === 'deliveries' ? 'active' : ''; ?>" href="/Smart Courier/modules/admin/deliveries.php"><i class="bi bi-truck me-2"></i>Deliveries</a>
    <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
</aside>
