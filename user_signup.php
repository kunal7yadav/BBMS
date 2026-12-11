<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include "db.php";
include "includes/validators.php";

$msg = "";
$msgType = "success";

if (isset($_POST['signup'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullName === '' || $email === '' || $password === '') {
        $msg = "All fields are required.";
        $msgType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Please enter a valid email address.";
        $msgType = "error";
    } elseif (!is_valid_phone($phone)) {
        $msg = "Phone number must be exactly 10 digits.";
        $msgType = "error";
    } elseif (strlen($password) < 4) {
        $msg = "Password must be at least 4 characters long.";
        $msgType = "error";
    } else {
        $chk = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email=?");
        mysqli_stmt_bind_param($chk, "s", $email);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $msg = "An account with this email already exists.";
            $msgType = "error";
        } else {
            // Public signup ALWAYS assigns role = 'user' (never admin)
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'user')");
            mysqli_stmt_bind_param($stmt, "ssss", $fullName, $email, $phone, $password);
            if (mysqli_stmt_execute($stmt)) {
                $msg = "Account created successfully! You can now log in.";
                $msgType = "success";
            } else {
                $msg = "Registration failed. Please try again.";
                $msgType = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Signup — RaktSetu RaktSetu</title>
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
            'light-success-container': '#DCFCE7',
            'light-on-success-container': '#166534',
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
        <a href="public_stock.php" class="text-xs text-light-on-surface-variant hover:text-light-secondary">View Stock</a>
    </div>

    <h1 class="font-headline text-2xl font-semibold text-light-secondary">Create User Account</h1>
    <p class="text-sm text-light-on-surface-variant mt-1 mb-5">Sign up to submit online blood requests.</p>

    <?php if ($msg != "") {
        $cls = $msgType === 'success' ? 'bg-light-success-container text-light-on-success-container' : 'bg-light-error-container text-light-on-error-container';
    ?>
        <div class="mb-4 px-4 py-3 rounded-lg text-sm <?php echo $cls; ?>" role="alert">
            <?php echo e($msg); ?>
        </div>
    <?php } ?>

    <form method="post" class="space-y-4">
        <div>
            <label for="full_name" class="block text-sm font-medium mb-1">Full Name</label>
            <input type="text" id="full_name" name="full_name" required placeholder="e.g. Amit Patel"
                   class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <div>
            <label for="email" class="block text-sm font-medium mb-1">Email Address</label>
            <input type="email" id="email" name="email" required placeholder="amit@example.com"
                   class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium mb-1">Phone Number (10 digits)</label>
            <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="9876543210"
                   class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <div>
            <label for="password" class="block text-sm font-medium mb-1">Password</label>
            <input type="password" id="password" name="password" required minlength="4" placeholder="Min 4 characters"
                   class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
        <button type="submit" name="signup" class="w-full py-2.5 rounded-lg bg-light-primary hover:bg-light-on-primary-container text-white font-medium text-sm transition-colors">
            Create Account
        </button>
    </form>

    <p class="text-sm text-center text-light-on-surface-variant mt-5">
        Already have an account? <a href="user_login.php" class="text-light-primary font-medium hover:underline">User Login</a>
    </p>
</div>

</body>
</html>
