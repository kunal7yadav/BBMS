<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'user') {
    header("Location: user_request.php");
    exit;
}

include "db.php";
include "includes/validators.php";
$error = "";

if (isset($_POST['login'])) {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT user_id, full_name, role FROM users WHERE email=? AND password=? AND role='user'");
    mysqli_stmt_bind_param($stmt, "ss", $email, $password);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($res);

    if ($user) {
        // Set user session variables ONLY (never $_SESSION['admin'])
        $_SESSION['user_id']   = (int)$user['user_id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        header("Location: user_request.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login — RaktSetu RaktSetu</title>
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
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased flex items-center justify-center p-4">

<div class="w-full max-w-md bg-light-surface-container-lowest border border-light-outline-variant rounded-2xl p-8 shadow-lg">
    <div class="flex items-center justify-between mb-6">
        <a href="public_stock.php" class="flex items-center gap-2 text-light-secondary">
            <div class="w-9 h-9 rounded bg-light-primary text-white flex items-center justify-center">
                <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">water_drop</span>
            </div>
            <span class="font-headline font-semibold text-lg">RaktSetu</span>
        </a>
        <a href="public_stock.php" class="text-xs text-light-on-surface-variant hover:text-light-secondary">Public Stock</a>
    </div>

    <h1 class="font-headline text-2xl font-semibold text-light-secondary">User Login</h1>
    <p class="text-sm text-light-on-surface-variant mt-1 mb-5">Sign in to submit an online blood request.</p>

    <?php if ($error != "") { ?>
        <div class="mb-4 px-4 py-3 rounded-lg text-sm bg-light-error-container text-light-on-error-container" role="alert">
            <?php echo e($error); ?>
        </div>
    <?php } ?>

    <form method="post" class="space-y-4">
        <div>
            <label for="email" class="block text-sm font-medium mb-1">Email Address</label>
            <input type="email" id="email" name="email" required placeholder="you@example.com"
                   class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <div>
            <label for="password" class="block text-sm font-medium mb-1">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter password"
                   class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <button type="submit" name="login" class="w-full py-2.5 rounded-lg bg-light-primary hover:bg-light-on-primary-container text-white font-medium text-sm transition-colors">
            Sign In
        </button>
    </form>

    <p class="text-sm text-center text-light-on-surface-variant mt-5">
        New user? <a href="user_signup.php" class="text-light-primary font-medium hover:underline">Create an account</a>
    </p>
</div>

</body>
</html>
