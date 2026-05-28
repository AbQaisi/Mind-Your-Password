<?php
// Shared admin-panel sidebar.
// Set the $nav_active string before including this file to highlight the current page.
$nav_active = $nav_active ?? '';
$uname      = $_SESSION['username'] ?? '';
$initial    = strtoupper(substr($uname, 0, 1));
if (!function_exists('nav_active_class')) {
    function nav_active_class($key, $active) {
        return $key === $active ? ' class="active"' : '';
    }
}
?>
<button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation">
    <span></span><span></span><span></span>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="../index.php" style="display:flex;align-items:center;gap:10px;text-decoration:none;">
            <svg viewBox="0 0 42 42" fill="none" style="width:36px;height:36px;flex-shrink:0;">
                <path d="M21 2L4 10V22C4 31.4 11.4 40.2 21 42C30.6 40.2 38 31.4 38 22V10L21 2Z" fill="rgba(0,200,255,0.1)" stroke="#00c8ff" stroke-width="1.5"/>
                <rect x="15" y="19" width="12" height="10" rx="2" fill="#00c8ff"/>
                <path d="M17 19V16C17 13.8 18.8 12 21 12C23.2 12 25 13.8 25 16V19" stroke="#00c8ff" stroke-width="2" stroke-linecap="round"/>
                <circle cx="21" cy="24" r="1.5" fill="#0a0a14"/>
            </svg>
            <div>
                <div style="font-family:'Space Mono',monospace;color:#00c8ff;font-size:16px;font-weight:700;letter-spacing:0.05em;line-height:1.2;">MYP</div>
                <div style="font-size:10px;color:#888;letter-spacing:0.08em;text-transform:uppercase;line-height:1.4;">Admin Panel</div>
            </div>
        </a>
    </div>

    <div class="user-strip">
        <div class="avatar"><?php echo htmlspecialchars($initial); ?></div>
        <div class="user-info">
            <div class="name"><?php echo htmlspecialchars($uname); ?></div>
            <div class="role">Administrator</div>
        </div>
        <div class="status-dot"></div>
    </div>

    <nav>
        <div class="nav-label">Main</div>
        <a href="dashboard.php"<?php echo nav_active_class('dashboard', $nav_active); ?>>Dashboard</a>

        <div class="nav-divider"></div>

        <div class="nav-label">Management</div>
        <a href="manage_users.php"<?php echo nav_active_class('manage_users', $nav_active); ?>>Manage Users</a>
        <a href="password_tests.php"<?php echo nav_active_class('password_tests', $nav_active); ?>>Password Tests</a>
        <a href="view_logs.php"<?php echo nav_active_class('view_logs', $nav_active); ?>>View Logs</a>

        <div class="nav-divider"></div>

        <div class="nav-label">Support</div>
        <a href="tickets.php"<?php echo nav_active_class('tickets', $nav_active); ?>>Tickets</a>
        <a href="closed_tickets.php"<?php echo nav_active_class('closed_tickets', $nav_active); ?>>Closed Tickets</a>
    </nav>

    <div class="sidebar-footer">
        <a href="#" onclick="confirmLogout()">Logout</a>
    </div>
</div>
<script>
(function(){
    var btn=document.getElementById('mobileMenuBtn');
    var sb=document.getElementById('sidebar');
    var ov=document.getElementById('sidebarOverlay');
    if(!btn||!sb||!ov)return;
    function closeSidebar(){sb.classList.remove('open');ov.classList.remove('active');btn.classList.remove('active');}
    btn.addEventListener('click',function(){
        sb.classList.toggle('open');ov.classList.toggle('active');btn.classList.toggle('active');
    });
    ov.addEventListener('click',closeSidebar);
    document.querySelectorAll('.sidebar nav a').forEach(function(a){a.addEventListener('click',closeSidebar);});

    document.addEventListener('DOMContentLoaded',function(){
        document.querySelectorAll('.main-content table').forEach(function(t){
            if(t.closest('.tk-table-wrap')||t.closest('.tbl-scroll'))return;
            var w=document.createElement('div');
            w.className='tbl-scroll';
            w.style.cssText='overflow-x:auto;-webkit-overflow-scrolling:touch;width:100%';
            t.parentNode.insertBefore(w,t);
            w.appendChild(t);
        });
    });
})();
</script>
