<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
$msg = "";
$msgType = "success";

if (isset($_POST['save'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Server-side validation
    if ($username === '' || $password === '') {
        $msg = "Both username and password are required.";
        $msgType = "error";
    } elseif (strlen($username) < 3) {
        $msg = "Username must be at least 3 characters long.";
        $msgType = "error";
    } elseif (strlen($password) < 4) {
        $msg = "Password must be at least 4 characters long.";
        $msgType = "error";
    } else {
        // Check if username already exists
        $chk = mysqli_prepare($conn, "SELECT admin_id FROM admin WHERE username=?");
        mysqli_stmt_bind_param($chk, "s", $username);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $msg = "Admin username '{$username}' already exists. Please choose another username.";
            $msgType = "error";
        } else {
            // Insert new admin (plain-text password as per project rule)
            $stmt = mysqli_prepare($conn, "INSERT INTO admin (username, password) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $username, $password);
            if (mysqli_stmt_execute($stmt)) {
                $msg = "New admin '{$username}' added successfully.";
                $msgType = "success";
            } else {
                $msg = "Could not add admin. Please try again.";
                $msgType = "error";
            }
        }
    }
}

$admins = mysqli_query($conn, "SELECT admin_id, username FROM admin ORDER BY admin_id ASC");

$pageTitle = "Add Admin";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Add Admin</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Create a new administrator account. Only logged-in admins can access this page.
        </p>
    </div>
    <a href="dashboard.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        <span>Back to Inventory</span>
    </a>
</section>

<?php if ($msg != "") {
    $alertClass = $msgType === 'success'
        ? 'bg-light-success-container text-light-on-success-container border-light-success/20'
        : 'bg-light-error-container text-light-on-error-container border-light-error/20';
    $alertIcon = $msgType === 'success' ? 'check_circle' : 'error';
?>
    <div class="px-4 py-3 rounded-md border <?php echo $alertClass; ?> flex items-center justify-between gap-3 text-body-md" role="alert">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?php echo $alertIcon; ?></span>
            <span><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
<?php } ?>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <div class="lg:col-span-7 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">admin_panel_settings</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">New Admin Credentials</h2>
        </div>

        <form method="post" autocomplete="off" class="p-6 space-y-5">
            <div>
                <label for="username" class="block font-label text-label-md text-light-on-surface mb-1.5">Username <span class="text-light-primary">*</span></label>
                <input type="text" id="username" name="username" required minlength="3" placeholder="e.g. admin2"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>

            <div>
                <label for="password" class="block font-label text-label-md text-light-on-surface mb-1.5">Password <span class="text-light-primary">*</span></label>
                <input type="password" id="password" name="password" required minlength="4" placeholder="Enter password (min 4 characters)"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>

            <div class="pt-4 border-t border-light-outline-variant flex items-center justify-end gap-gutter-sm">
                <button type="reset" class="px-4 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-lg text-light-on-surface transition-colors">
                    Clear
                </button>
                <button type="submit" name="save" class="inline-flex items-center gap-gutter-xs px-5 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
                    <span>Create Admin</span>
                </button>
            </div>
        </form>
    </div>

    <aside class="lg:col-span-5 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">shield_person</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Existing Admins</h2>
        </div>
        <div class="divide-y divide-light-outline-variant">
            <?php while ($a = mysqli_fetch_assoc($admins)) { ?>
                <div class="px-5 py-3 flex items-center justify-between text-body-md">
                    <span class="font-medium text-light-secondary"><?php echo htmlspecialchars($a['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$a['admin_id']; ?></span>
                </div>
            <?php } ?>
        </div>
    </aside>
</section>

<?php include "includes/footer.php"; ?>
