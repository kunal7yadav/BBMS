<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include "db.php";
include "includes/validators.php";

$stock = mysqli_query($conn, "SELECT blood_group, units_available, last_updated FROM blood_stock ORDER BY blood_group ASC");
$isUserLoggedIn = isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'user';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Public Blood Stock — RaktSetu RaktSetu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      theme: {
        extend: {
          colors: {
            'light-primary': '#C62828',
            'light-on-primary': '#FFFFFF',
            'light-primary-container': '#FCE8E6',
            'light-on-primary-container': '#8E1B1B',
            'light-secondary': '#172554',
            'light-surface': '#FAF6F0',
            'light-surface-container-lowest': '#FFFDF9',
            'light-surface-container-low': '#F4EFE6',
            'light-on-surface': '#1F1A17',
            'light-on-surface-variant': '#5C5349',
            'light-outline-variant': '#E6DFD3',
            'light-success-container': '#DCFCE7',
            'light-on-success-container': '#166534',
            'light-warning-container': '#FEF3C7',
            'light-on-warning-container': '#92400E',
            'light-error-container': '#FCE8E6',
            'light-on-error-container': '#8E1B1B',
          },
          fontFamily: {
            'headline': ['"Poppins"', 'sans-serif'],
            'body': ['"Inter"', 'sans-serif'],
          }
        }
      }
    };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <style>
        .material-symbols-outlined {
            display: inline-block; width: 1em; height: 1em; line-height: 1 !important;
            overflow: hidden; white-space: nowrap; vertical-align: middle;
        }
    </style>
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased flex flex-col">

<!-- Public Topbar -->
<header class="bg-light-surface-container-lowest border-b border-light-outline-variant px-4 lg:px-8 h-16 flex items-center justify-between">
    <a href="public_stock.php" class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded bg-light-primary text-white flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">water_drop</span>
        </div>
        <div>
            <div class="font-headline font-semibold text-light-secondary leading-tight">RaktSetu</div>
            <div class="text-xs text-light-on-surface-variant leading-tight">Public Blood Availability</div>
        </div>
    </a>

    <div class="flex items-center gap-2 sm:gap-3">
        <?php if ($isUserLoggedIn) { ?>
            <a href="user_request.php" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded bg-light-primary text-white text-sm font-medium hover:bg-light-on-primary-container transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">bloodtype</span>
                <span>Request Blood</span>
            </a>
            <a href="user_logout.php" class="px-3 py-2 rounded border border-light-outline-variant text-sm text-light-on-surface-variant hover:bg-light-surface-container-low">
                Logout
            </a>
        <?php } else { ?>
            <a href="user_login.php" class="px-3 py-2 rounded border border-light-outline-variant text-sm font-medium text-light-secondary hover:bg-light-surface-container-low">
                User Login
            </a>
            <a href="user_signup.php" class="px-3.5 py-2 rounded bg-light-primary text-white text-sm font-medium hover:bg-light-on-primary-container transition-colors">
                User Signup
            </a>
            <a href="hospital_login.php" class="hidden sm:inline-block px-3 py-2 text-xs text-light-on-surface-variant hover:text-light-secondary">
                Hospital Login
            </a>
            <a href="login.php" class="hidden sm:inline-block px-3 py-2 text-xs text-light-on-surface-variant hover:text-light-secondary">
                Admin Login
            </a>
        <?php } ?>
    </div>
</header>

<main class="flex-1 max-w-6xl w-full mx-auto p-4 lg:p-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-headline text-2xl sm:text-3xl font-semibold text-light-secondary">Live Blood Stock Availability</h1>
            <p class="text-sm text-light-on-surface-variant mt-1">
                Public real-time blood unit availability. Sign in or create a user account to submit an online blood request.
            </p>
        </div>
        <a href="<?php echo $isUserLoggedIn ? 'user_request.php' : 'user_login.php'; ?>"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-light-secondary text-white text-sm font-medium hover:opacity-95">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
            <span>Submit Online Blood Request</span>
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <?php while ($row = mysqli_fetch_assoc($stock)) {
            $units = (int)$row['units_available'];
            $bg = $row['blood_group'];
            $updated = $row['last_updated'] ?: '—';

            if ($units < 3) {
                $pillClass = 'bg-light-error-container text-light-on-error-container';
                $status = 'Low (< 3)';
            } elseif ($units < 10) {
                $pillClass = 'bg-light-warning-container text-light-on-warning-container';
                $status = 'Moderate';
            } else {
                $pillClass = 'bg-light-success-container text-light-on-success-container';
                $status = 'Available';
            }
        ?>
            <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl p-5 flex flex-col justify-between gap-3">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-1 rounded bg-light-primary-container text-light-on-primary-container font-headline font-semibold text-base">
                        <?php echo e($bg); ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo $pillClass; ?>">
                        <?php echo $status; ?>
                    </span>
                </div>
                <div>
                    <div class="font-headline text-2xl font-semibold text-light-secondary tabular-nums">
                        <?php echo $units; ?> <span class="text-xs font-normal text-light-on-surface-variant">Units</span>
                    </div>
                    <div class="text-xs text-light-on-surface-variant mt-1">Updated: <?php echo e($updated); ?></div>
                </div>
            </div>
        <?php } ?>
    </div>
</main>

</body>
</html>
