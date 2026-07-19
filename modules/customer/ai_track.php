<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);
require_once __DIR__ . '/../../includes/dashboard_header.php';
?>
<div class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
        <div class="dashboard-role-title">Customer Dashboard</div>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_payment.php"><i class="bi bi-credit-card-2-front-fill me-2"></i>Package Payment</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Package Tracking</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_history.php"><i class="bi bi-clock-history me-2"></i>Package History</a>
        <a class="dashboard-nav-link active" href="/Smart Courier/modules/customer/ai_track.php"><i class="bi bi-robot me-2"></i>AI Track</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/profile_management.php"><i class="bi bi-person-gear me-2"></i>Profile Management</a>
        <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </aside>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/AI Track</div>
            <h4 class="mb-0">AI Track</h4>
        </div>
        <template id="aiTrackWelcomeTemplate">
            <div class="mb-3">
                <div class="d-inline-block p-2 px-3 rounded-3 bg-white border shadow-sm text-start" style="max-width: 92%; white-space: pre-wrap;">Hi! I'm here to help. Ask how Smart Courier works, or say you're trying to track a package — I'll ask for your tracking ID, then I can summarize your shipment, costs, and delivery estimates.</div>
            </div>
        </template>
        <div class="card">
            <div class="card-header d-flex align-items-center flex-wrap gap-2">
                <i class="bi bi-chat-heart text-primary"></i>
                <span>Chat with your assistant</span>
                <button type="button" id="aiTrackClear" class="btn btn-outline-secondary btn-sm ms-auto" title="Clear conversation" aria-label="Clear chat">Clear chat</button>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Ask anything about your account in plain language. For your own packages, mention tracking or paste your ID (starts with <code class="small">SC</code>) to get full details and delivery timing.</p>
                <div id="aiTrackChatBody" class="ai-track-chat-body border rounded p-3 mb-3 bg-light"></div>
                <div class="input-group">
                    <input id="aiTrackInput" type="text" class="form-control" placeholder="Type your message…" autocomplete="off">
                    <button id="aiTrackSend" class="btn btn-primary" type="button">
                        <i class="bi bi-send-fill me-1"></i>Send
                    </button>
                </div>
                <p class="text-muted small mt-2 mb-0">Replies may use Smart Courier rules or Gemini AI when enabled. We never show another customer's packages — only IDs linked to your account.</p>
            </div>
        </div>
    </section>
</div>
<script>
(function () {
    var b = document.getElementById("aiTrackChatBody");
    var t = document.getElementById("aiTrackWelcomeTemplate");
    if (b && t) b.innerHTML = t.innerHTML;
})();
</script>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
