<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$adminName = $_SESSION['admin'] ?? 'Admin';
$adminInitial = strtoupper(substr($adminName, 0, 1));

$pendingNavCount = 0;
$pendingVerifNavCount = 0;
$bbNotifications = [];

if (isset($conn) && $conn) {
    try {
        $pendingRes = mysqli_query($conn, "SELECT COUNT(*) AS c FROM blood_request WHERE status='Pending'");
        if ($pendingRes) {
            $pendingRow = mysqli_fetch_assoc($pendingRes);
            $pendingNavCount = (int)($pendingRow['c'] ?? 0);
        }
    } catch (Throwable $e) {}

    try {
        $verifRes = mysqli_query($conn, "SELECT COUNT(*) AS c FROM donation WHERE verification_status='Pending'");
        if ($verifRes) {
            $verifRow = mysqli_fetch_assoc($verifRes);
            $pendingVerifNavCount = (int)($verifRow['c'] ?? 0);
        }
    } catch (Throwable $e) {}

    // Urgent & Low stock donor alerts
    try {
        $stockAlertRes = mysqli_query($conn, "SELECT blood_group, units_available FROM blood_stock WHERE units_available < 10 ORDER BY units_available ASC, blood_group ASC");
        if ($stockAlertRes) {
            while ($sa = mysqli_fetch_assoc($stockAlertRes)) {
                $u = (int)$sa['units_available'];
                $bg = $sa['blood_group'];
                if ($u <= 2) {
                    $bbNotifications[] = [
                        'type' => 'Urgent',
                        'badgeClass' => 'bg-light-error-container text-light-on-error-container',
                        'icon' => 'emergency',
                        'iconColor' => 'text-light-primary',
                        'title' => "Urgent Donor Required: {$bg}",
                        'desc' => $u <= 0 ? "Out of stock! Immediate {$bg} donors needed." : "Critically low: only {$u} unit(s) remaining.",
                        'href' => 'donor_add.php'
                    ];
                } else {
                    $bbNotifications[] = [
                        'type' => 'Donor Needed',
                        'badgeClass' => 'bg-light-info-container text-light-on-info-container',
                        'icon' => 'volunteer_activism',
                        'iconColor' => 'text-light-info',
                        'title' => "Donor Needed: {$bg} Low Stock",
                        'desc' => "Only {$u} unit(s) available. Schedule {$bg} donors.",
                        'href' => 'donor_add.php'
                    ];
                }
            }
        }
    } catch (Throwable $e) {}

    // Important pending request alerts
    if ($pendingNavCount > 0) {
        $bbNotifications[] = [
            'type' => 'Important',
            'badgeClass' => 'bg-light-warning-container text-light-on-warning-container',
            'icon' => 'fact_check',
            'iconColor' => 'text-light-warning',
            'title' => "Important: {$pendingNavCount} Pending Request(s)",
            'desc' => "Blood requests are awaiting admin approval.",
            'href' => 'request_list.php'
        ];
    }
}
$notifCount = count($bbNotifications);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> — RaktSetu RaktSetu</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            'deep-red': '#C62828',
            'dark-navy': '#172554',
            'soft-red': '#FCE8E6',
            'soft-red-tint': '#FFF1EF',
            'light-primary': '#C62828',
            'light-on-primary': '#FFFFFF',
            'light-primary-container': '#FCE8E6',
            'light-on-primary-container': '#8E1B1B',
            'light-secondary': '#172554',
            'light-on-secondary': '#FFFFFF',
            'light-secondary-container': '#E0E7FF',
            'light-on-secondary-container': '#172554',
            'light-tertiary': '#0369A1',
            'light-on-tertiary': '#FFFFFF',
            'light-tertiary-container': '#E0F2FE',
            'light-on-tertiary-container': '#0C4A6E',
            'light-error': '#BA1A1A',
            'light-on-error': '#FFFFFF',
            'light-error-container': '#FCE8E6',
            'light-on-error-container': '#8E1B1B',
            'light-success': '#15803D',
            'light-on-success': '#FFFFFF',
            'light-success-container': '#DCFCE7',
            'light-on-success-container': '#166534',
            'light-warning': '#B45309',
            'light-on-warning': '#FFFFFF',
            'light-warning-container': '#FEF3C7',
            'light-on-warning-container': '#92400E',
            'light-info': '#1D4ED8',
            'light-on-info': '#FFFFFF',
            'light-info-container': '#DBEAFE',
            'light-on-info-container': '#1E40AF',
            'light-background': '#FAF6F0',
            'light-on-background': '#1F1A17',
            'light-surface': '#FAF6F0',
            'light-surface-dim': '#E2D9CB',
            'light-surface-bright': '#FFFDF9',
            'light-surface-container-lowest': '#FFFDF9',
            'light-surface-container-low': '#F4EFE6',
            'light-surface-container': '#EAE2D6',
            'light-surface-container-high': '#DDD3C3',
            'light-surface-container-highest': '#B8AC9B',
            'light-on-surface': '#1F1A17',
            'light-on-surface-variant': '#5C5349',
            'light-outline': '#7D7468',
            'light-outline-variant': '#E6DFD3',
            'light-inverse-surface': '#172554',
            'light-inverse-on-surface': '#FAF6F0',
            'light-inverse-primary': '#FCA5A5',
            'light-shadow': '#1F1A17',
            'light-scrim': '#1F1A17',
          },
          borderRadius: {
            'sm': '4px',
            'DEFAULT': '8px',
            'md': '12px',
            'lg': '16px',
            'xl': '24px',
            'full': '9999px',
          },
          spacing: {
            'gutter-xs': '4px',
            'gutter-sm': '8px',
            'gutter-md': '16px',
            'gutter-lg': '24px',
            'gutter-xl': '32px',
            'section': '32px',
            'page-margin': '24px',
          },
          fontFamily: {
            'display': ['"Poppins"', 'sans-serif'],
            'headline': ['"Poppins"', 'sans-serif'],
            'title': ['"Inter"', 'sans-serif'],
            'body': ['"Inter"', 'sans-serif'],
            'label': ['"Inter"', 'sans-serif'],
            'mono': ['"Source Code Pro"', 'monospace'],
          },
          fontSize: {
            'display-lg': ['36px', { lineHeight: '44px', letterSpacing: '-0.5px', fontWeight: '700' }],
            'headline-lg': ['28px', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '600' }],
            'headline-md': ['22px', { lineHeight: '28px', letterSpacing: '-0.15px', fontWeight: '600' }],
            'headline-sm': ['18px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
            'title-md': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
            'title-sm': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
            'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
            'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
            'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
            'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0.1px', fontWeight: '500' }],
            'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '500' }],
            'label-sm': ['11px', { lineHeight: '14px', letterSpacing: '0.3px', fontWeight: '600' }],
            'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '500' }],
          },
          transitionDuration: {
            'state-change': '150ms',
            'surface-enter': '200ms',
            'surface-exit': '150ms',
          },
        },
      },
    };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&family=Source+Code+Pro:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <style>
        .material-symbols-outlined {
            display: inline-block;
            width: 1em;
            height: 1em;
            line-height: 1 !important;
            box-sizing: content-box;
            overflow: hidden;
            white-space: nowrap;
            direction: ltr;
            vertical-align: middle;
        }
        @keyframes hemaPageEnter {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .page-enter {
            animation: hemaPageEnter 240ms cubic-bezier(0.2, 0, 0, 1) both;
        }
        .page-exit {
            opacity: 0;
            transform: translateY(-4px);
            transition: opacity 150ms ease-out, transform 150ms ease-out;
        }
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none;
        }
        @media (prefers-reduced-motion: reduce) {
            .page-enter { animation: none; }
            .page-exit { transition: none; }
        }
    </style>
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">

<div class="min-h-screen flex bg-light-surface">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 bg-light-scrim/40 z-30 hidden lg:hidden" aria-hidden="true"></div>

    <!-- Collapsible Sidebar -->
    <aside id="app-sidebar" class="fixed lg:sticky top-0 left-0 z-40 min-h-screen w-[260px] bg-light-surface-container-lowest border-r border-light-outline-variant flex flex-col justify-between transition-transform duration-surface-enter -translate-x-full lg:translate-x-0 shrink-0">
        <div>
            <!-- Brand Header -->
            <div class="h-16 px-4 border-b border-light-outline-variant flex items-center justify-between gap-gutter-sm">
                <a href="dashboard.php" class="nav-transition flex items-center gap-gutter-sm min-w-0">
                    <div class="w-9 h-9 rounded bg-light-primary text-light-on-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">water_drop</span>
                    </div>
                    <div class="sidebar-label flex flex-col min-w-0">
                        <span class="font-headline text-title-md text-light-secondary leading-tight">RaktSetu</span>
                        <span class="font-body text-body-sm text-light-on-surface-variant leading-tight">Blood Bank OS</span>
                    </div>
                </a>
                <button id="sidebar-collapse-btn" type="button" aria-label="Toggle sidebar" class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu_open</span>
                </button>
            </div>

            <!-- Primary Navigation -->
            <nav aria-label="Main Navigation" class="p-3 flex flex-col gap-1">
                <a href="dashboard.php" <?php echo $currentPage === 'dashboard.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'dashboard.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'dashboard.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">inventory_2</span>
                    <span class="sidebar-label">Blood Inventory</span>
                </a>

                <a href="donor_add.php" <?php echo $currentPage === 'donor_add.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'donor_add.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'donor_add.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">person_add</span>
                    <span class="sidebar-label">Add Donor</span>
                </a>

                <a href="donor_list.php" <?php echo in_array($currentPage, ['donor_list.php', 'donor_edit.php']) ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo in_array($currentPage, ['donor_list.php', 'donor_edit.php']) ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo in_array($currentPage, ['donor_list.php', 'donor_edit.php']) ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">volunteer_activism</span>
                    <span class="sidebar-label">Donors</span>
                </a>

                <a href="recipient_add.php" <?php echo $currentPage === 'recipient_add.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'recipient_add.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'recipient_add.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">group_add</span>
                    <span class="sidebar-label">Add Recipient</span>
                </a>

                <a href="recipient_list.php" <?php echo in_array($currentPage, ['recipient_list.php', 'recipient_edit.php']) ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo in_array($currentPage, ['recipient_list.php', 'recipient_edit.php']) ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo in_array($currentPage, ['recipient_list.php', 'recipient_edit.php']) ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">personal_injury</span>
                    <span class="sidebar-label">Recipients</span>
                </a>

                <a href="request_add.php" <?php echo $currentPage === 'request_add.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'request_add.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'request_add.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">bloodtype</span>
                    <span class="sidebar-label">New Request</span>
                </a>

                <a href="request_list.php" <?php echo $currentPage === 'request_list.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center justify-between gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'request_list.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="flex items-center gap-gutter-sm min-w-0">
                        <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'request_list.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">fact_check</span>
                        <span class="sidebar-label">Blood Requests</span>
                    </span>
                    <?php if ($pendingNavCount > 0) { ?>
                        <span role="status" class="sidebar-label inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-full bg-light-primary text-light-on-primary font-label text-label-sm tabular-nums">
                            <?php echo $pendingNavCount; ?>
                        </span>
                    <?php } ?>
                </a>

                <a href="donation_history.php" <?php echo $currentPage === 'donation_history.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'donation_history.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'donation_history.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">history</span>
                    <span class="sidebar-label">Donation History</span>
                </a>

                <a href="hospitals.php" <?php echo $currentPage === 'hospitals.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'hospitals.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'hospitals.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">local_hospital</span>
                    <span class="sidebar-label">Hospitals</span>
                </a>

                <a href="camps.php" <?php echo $currentPage === 'camps.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'camps.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'camps.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">campaign</span>
                    <span class="sidebar-label">Blood Camps</span>
                </a>

                <a href="admin_add.php" <?php echo $currentPage === 'admin_add.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'admin_add.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'admin_add.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">admin_panel_settings</span>
                    <span class="sidebar-label">Add Admin</span>
                </a>

                <a href="run_migration.php" <?php echo $currentPage === 'run_migration.php' ? 'aria-current="page"' : ''; ?> class="nav-transition flex items-center gap-gutter-sm px-3 py-2.5 rounded <?php echo $currentPage === 'run_migration.php' ? 'bg-light-primary-container text-light-on-primary-container' : 'text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary'; ?> font-label text-label-lg transition-colors duration-state-change">
                    <span class="material-symbols-outlined text-[20px] shrink-0" <?php echo $currentPage === 'run_migration.php' ? 'style="font-variation-settings: \'FILL\' 1;"' : ''; ?> aria-hidden="true">database</span>
                    <span class="sidebar-label">Run Migration</span>
                </a>
            </nav>
        </div>

        <!-- Logout Footer -->
        <div class="p-3 border-t border-light-outline-variant">
            <a href="logout.php" class="flex items-center gap-gutter-sm px-3 py-2.5 rounded text-light-error hover:bg-light-error-container font-label text-label-lg transition-colors duration-state-change">
                <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">logout</span>
                <span class="sidebar-label">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Sticky Top Navigation Bar -->
        <header class="sticky top-0 z-20 h-16 bg-light-surface-container-lowest border-b border-light-outline-variant px-4 lg:px-6 flex items-center justify-between gap-gutter-md">
            <!-- Left: Mobile Menu + Breadcrumb -->
            <div class="flex items-center gap-gutter-md min-w-0">
                <button id="mobile-menu-btn" type="button" aria-label="Open navigation menu" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
                </button>

                <nav aria-label="Breadcrumb" class="flex items-center gap-gutter-xs text-body-sm">
                    <a href="dashboard.php" class="nav-transition font-body text-body-sm text-light-on-surface-variant hover:text-light-secondary">RaktSetu</a>
                    <span class="material-symbols-outlined text-[16px] text-light-outline" aria-hidden="true">chevron_right</span>
                    <span class="font-label text-label-md text-light-secondary"><?php echo htmlspecialchars($pageTitle); ?></span>
                </nav>
            </div>

            <!-- Right: Notification Bell Dropdown & Profile -->
            <div class="flex items-center gap-gutter-md">
                <div class="relative">
                    <button id="notification-btn" type="button" aria-label="View notifications" aria-expanded="false" aria-controls="notification-dropdown"
                            class="relative inline-flex items-center justify-center w-9 h-9 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-secondary transition-colors duration-state-change">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">notifications</span>
                        <?php if ($notifCount > 0) { ?>
                            <span role="status" aria-label="<?php echo $notifCount; ?> notifications"
                                  class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-light-primary ring-2 ring-light-surface-container-lowest"></span>
                        <?php } ?>
                    </button>

                    <!-- Notification Dropdown Panel -->
                    <div id="notification-dropdown" role="region" aria-label="Notifications"
                         class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-light-surface-container-lowest border border-light-outline-variant rounded-md shadow-xl z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-light-outline-variant flex items-center justify-between bg-light-surface-container-low/50">
                            <div>
                                <h3 class="font-headline text-title-sm text-light-secondary">Notifications</h3>
                                <p class="font-body text-body-sm text-light-on-surface-variant">Urgent donor &amp; important alerts</p>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-light-primary-container text-light-on-primary-container font-label text-label-sm tabular-nums">
                                <?php echo $notifCount; ?> Alert<?php echo $notifCount === 1 ? '' : 's'; ?>
                            </span>
                        </div>

                        <div class="max-h-80 overflow-y-auto divide-y divide-light-outline-variant">
                            <?php if ($notifCount === 0) { ?>
                                <div class="px-4 py-8 text-center">
                                    <span class="material-symbols-outlined text-[28px] text-light-success mb-1" aria-hidden="true">check_circle</span>
                                    <p class="font-body text-body-md text-light-on-surface-variant">All clear! Stock is optimal and no pending requests.</p>
                                </div>
                            <?php } else {
                                foreach ($bbNotifications as $notif) { ?>
                                    <a href="<?php echo htmlspecialchars($notif['href']); ?>" class="nav-transition flex items-start gap-3 px-4 py-3 hover:bg-light-surface-container-low/60 transition-colors">
                                        <span class="material-symbols-outlined text-[20px] mt-0.5 shrink-0 <?php echo $notif['iconColor']; ?>" aria-hidden="true"><?php echo $notif['icon']; ?></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                                <span class="font-title text-title-sm text-light-secondary truncate"><?php echo htmlspecialchars($notif['title']); ?></span>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full <?php echo $notif['badgeClass']; ?> font-label text-label-sm shrink-0">
                                                    <?php echo htmlspecialchars($notif['type']); ?>
                                                </span>
                                            </div>
                                            <p class="font-body text-body-sm text-light-on-surface-variant"><?php echo htmlspecialchars($notif['desc']); ?></p>
                                        </div>
                                    </a>
                            <?php } } ?>
                        </div>

                        <div class="px-4 py-2.5 border-t border-light-outline-variant bg-light-surface-container-low/40 flex items-center justify-between text-label-md font-label">
                            <a href="donor_add.php" class="nav-transition text-light-primary hover:underline">Add Donor</a>
                            <a href="request_list.php" class="nav-transition text-light-secondary hover:underline">View Requests</a>
                        </div>
                    </div>
                </div>

                <div class="hidden sm:block h-6 w-px bg-light-outline-variant" aria-hidden="true"></div>

                <div class="flex items-center gap-gutter-sm">
                    <div class="w-9 h-9 rounded-full bg-light-secondary text-light-on-secondary flex items-center justify-center font-headline text-title-sm shrink-0">
                        <?php echo htmlspecialchars($adminInitial); ?>
                    </div>
                    <div class="hidden sm:flex flex-col text-left">
                        <span class="font-title text-title-sm text-light-secondary leading-tight"><?php echo htmlspecialchars($adminName); ?></span>
                        <span class="font-body text-body-sm text-light-on-surface-variant leading-tight">Blood Bank Admin</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main id="page-content" class="page-enter flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto flex flex-col gap-section">
