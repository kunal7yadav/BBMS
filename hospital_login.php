<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
if (isset($_SESSION['hospital_id'])) {
    header("Location: hospital_dashboard.php");
    exit;
}

include "db.php";
include "includes/validators.php";
$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT hl.hospital_login_id, hl.hospital_id, hl.username, hl.password, h.hospital_name
                                   FROM hospital_login hl
                                   JOIN hospital h ON hl.hospital_id = h.hospital_id
                                   WHERE hl.username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);

    if ($row && password_verify($password, $row['password'])) {
        $_SESSION['hospital_id']       = (int)$row['hospital_id'];
        $_SESSION['hospital_name']     = $row['hospital_name'];
        $_SESSION['hospital_username'] = $row['username'];
        header("Location: hospital_dashboard.php");
        exit;
    } else {
        $error = "Invalid hospital username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Login — RaktSetu</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      theme: {
        extend: {
          colors: {
            'light-primary': '#C62828',
            'light-on-primary-container': '#8E1B1B',
            'light-secondary': '#172554',
            'light-surface': '#FAF6F0',
            'light-surface-container-lowest': '#FFFDF9',
            'light-on-surface': '#1F1A17',
            'light-on-surface-variant': '#5C5349',
            'light-outline-variant': '#E6DFD3',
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
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear { display: none; }
    </style>
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased flex items-center justify-center p-4">

<div class="w-full max-w-[880px] bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl overflow-hidden shadow-lg grid grid-cols-1 md:grid-cols-12">
    <div class="md:col-span-5 bg-light-secondary text-white p-8 flex flex-col justify-between gap-8">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-xs font-medium mb-6">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">local_hospital</span>
                <span>Hospital Verification Portal</span>
            </div>
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-lg bg-light-primary text-white flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">water_drop</span>
                </div>
                <div>
                    <div class="font-headline text-lg font-semibold leading-tight">RaktSetu</div>
                    <div class="text-xs text-white/70">Hospital Partner Access</div>
                </div>
            </div>
            <p class="text-sm text-white/80 leading-relaxed">
                Verify donated blood units and donor eligibility before stock is released into the central blood bank inventory.
            </p>
        </div>

        <div class="pt-4 border-t border-white/15 text-xs text-white/80">
            Hospital accounts are created by the RaktSetu Blood Bank Administrator.
        </div>
    </div>

    <div class="md:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
        <h1 class="font-headline text-2xl font-semibold text-light-secondary">Hospital Staff Sign In</h1>
        <p class="text-sm text-light-on-surface-variant mt-1 mb-6">Enter your hospital credentials to verify donations.</p>

        <?php if ($error != "") { ?>
            <div class="mb-5 px-4 py-3 rounded-lg bg-light-error-container text-light-on-error-container text-sm flex items-center gap-2" role="alert">
                <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">error</span>
                <span><?php echo e($error); ?></span>
            </div>
        <?php } ?>

        <form method="post" autocomplete="off" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium mb-1.5">Hospital Username</label>
                <div class="relative">
                    <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">person</span>
                    <input type="text" id="username" name="username" required autofocus placeholder="Enter hospital username"
                           class="w-full pl-10 pr-3 py-2.5 rounded-lg bg-light-surface border border-light-outline-variant text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium mb-1.5">Password</label>
                <div class="relative">
                    <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">lock</span>
                    <input type="password" id="password" name="password" required placeholder="Enter your password"
                           class="w-full pl-10 pr-10 py-2.5 rounded-lg bg-light-surface border border-light-outline-variant text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                    <button type="button" id="togglePwd" aria-label="Toggle password visibility"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded flex items-center justify-center text-light-on-surface-variant hover:text-light-secondary">
                        <span class="material-symbols-outlined text-[19px]" id="togglePwdIcon" aria-hidden="true">visibility</span>
                    </button>
                </div>
            </div>

            <button type="submit" name="login"
                    class="w-full mt-2 py-2.5 px-4 rounded-lg bg-light-primary hover:bg-light-on-primary-container text-white font-medium text-sm flex items-center justify-center gap-2 transition-colors shadow-sm">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                <span>Sign In to Hospital Portal</span>
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-light-outline-variant flex items-center justify-between text-xs text-light-on-surface-variant">
            <a href="public_stock.php" class="hover:text-light-secondary font-medium">Public Blood Stock</a>
            <a href="login.php" class="text-light-primary hover:underline font-medium">Admin Login</a>
        </div>
    </div>
</div>

<script>
document.getElementById('togglePwd').addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const icon = document.getElementById('togglePwdIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.textContent = 'visibility_off';
    } else {
        pwd.type = 'password';
        icon.textContent = 'visibility';
    }
});
</script>
</body>
</html>
