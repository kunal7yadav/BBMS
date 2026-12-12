<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$msg = "";
$msgType = "success";

// Add Hospital
if (isset($_POST['save'])) {
    $name    = trim($_POST['hospital_name'] ?? '');
    $city    = trim($_POST['city'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name === '' || $city === '') {
        $msg = "Hospital name and city are required.";
        $msgType = "error";
    } elseif (!is_valid_phone($phone)) {
        $msg = "Phone number must be exactly 10 digits.";
        $msgType = "error";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO hospital (hospital_name, city, phone, address) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $name, $city, $phone, $address);
        mysqli_stmt_execute($stmt);
        $msg = "Hospital '{$name}' added successfully.";
        $msgType = "success";
    }
}

// Delete Hospital with FK check
if (isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];
    $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM recipient WHERE hospital_id=?");
    mysqli_stmt_bind_param($chk, "i", $delId);
    mysqli_stmt_execute($chk);
    $depCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['c'] ?? 0);

    if ($depCount > 0) {
        $msg = "Cannot delete hospital #{$delId} because {$depCount} recipient(s) are linked to it.";
        $msgType = "error";
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM hospital WHERE hospital_id=?");
        mysqli_stmt_bind_param($del, "i", $delId);
        mysqli_stmt_execute($del);
        $msg = "Hospital #{$delId} deleted successfully.";
        $msgType = "success";
    }
}

// Add Hospital Login Account (hashed with password_hash)
if (isset($_POST['create_login'])) {
    $hId      = (int)($_POST['hospital_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($hId <= 0 || $username === '' || $password === '') {
        $msg = "Hospital, username, and password are required.";
        $msgType = "error";
    } elseif (strlen($password) < 4) {
        $msg = "Hospital account password must be at least 4 characters.";
        $msgType = "error";
    } else {
        $chk = mysqli_prepare($conn, "SELECT hospital_login_id FROM hospital_login WHERE username=?");
        mysqli_stmt_bind_param($chk, "s", $username);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $msg = "Hospital username '{$username}' already exists.";
            $msgType = "error";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = mysqli_prepare($conn, "INSERT INTO hospital_login (hospital_id, username, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($ins, "iss", $hId, $username, $hash);
            mysqli_stmt_execute($ins);
            $msg = "Hospital login '{$username}' created successfully.";
            $msgType = "success";
        }
    }
}

$hospitals = mysqli_query($conn, "SELECT * FROM hospital ORDER BY hospital_id DESC");
$hospitalDropdown = mysqli_query($conn, "SELECT hospital_id, hospital_name FROM hospital ORDER BY hospital_name ASC");

$pageTitle = "Hospitals";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Hospitals</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Add and manage partner hospitals.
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
            <span><?php echo e($msg); ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
<?php } ?>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <!-- Add Hospital Form -->
    <div class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">local_hospital</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Add Hospital</h2>
        </div>
        <form method="post" class="p-5 space-y-4">
            <div>
                <label for="hospital_name" class="block font-label text-label-md text-light-on-surface mb-1">Hospital Name <span class="text-light-primary">*</span></label>
                <input type="text" id="hospital_name" name="hospital_name" required placeholder="e.g. City Care Hospital"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div>
                <label for="city" class="block font-label text-label-md text-light-on-surface mb-1">City <span class="text-light-primary">*</span></label>
                <input type="text" id="city" name="city" required placeholder="e.g. Pune"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div>
                <label for="phone" class="block font-label text-label-md text-light-on-surface mb-1">Phone (10 digits) <span class="text-light-primary">*</span></label>
                <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="9876543210"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div>
                <label for="address" class="block font-label text-label-md text-light-on-surface mb-1">Address</label>
                <input type="text" id="address" name="address" placeholder="Street / Area"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <button type="submit" name="save" class="w-full inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                <span>Add Hospital</span>
            </button>
        </form>
    </div>

    <!-- View Hospitals Table -->
    <div class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center justify-between">
            <h2 class="font-headline text-headline-sm text-light-secondary">Registered Hospitals</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Hospital Name</th>
                        <th class="px-4 py-3">City</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant text-body-md">
                    <?php if (mysqli_num_rows($hospitals) === 0) { ?>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-light-on-surface-variant">No hospitals added yet.</td>
                        </tr>
                    <?php } else {
                        while ($h = mysqli_fetch_assoc($hospitals)) { ?>
                        <tr class="hover:bg-light-surface-container-low/40">
                            <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$h['hospital_id']; ?></td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-light-secondary"><?php echo e($h['hospital_name']); ?></div>
                                <?php if (!empty($h['address'])) { ?>
                                    <div class="text-body-sm text-light-on-surface-variant"><?php echo e($h['address']); ?></div>
                                <?php } ?>
                            </td>
                            <td class="px-4 py-3"><?php echo e($h['city']); ?></td>
                            <td class="px-4 py-3 font-mono text-mono-sm"><?php echo e($h['phone']); ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" class="inline" onsubmit="return confirm('Delete this hospital?');">
                                    <input type="hidden" name="delete_id" value="<?php echo (int)$h['hospital_id']; ?>">
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-light-error-container text-light-on-error-container hover:bg-light-primary hover:text-white font-label text-label-sm transition-colors">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete</span>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create Hospital Login Account -->
    <div class="lg:col-span-12 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">vpn_key</span>
            <div>
                <h2 class="font-headline text-headline-sm text-light-secondary">Create Hospital Login Account</h2>
                <p class="text-body-sm text-light-on-surface-variant">Allow a partner hospital to log into the Hospital Verification Portal (passwords hashed securely).</p>
            </div>
        </div>
        <form method="post" class="p-5 grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
            <div class="sm:col-span-4">
                <label for="login_hospital_id" class="block font-label text-label-md text-light-on-surface mb-1">Select Hospital *</label>
                <select id="login_hospital_id" name="hospital_id" required class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md">
                    <option value="">Choose hospital...</option>
                    <?php while ($hd = mysqli_fetch_assoc($hospitalDropdown)) {
                        echo "<option value='" . (int)$hd['hospital_id'] . "'>" . e($hd['hospital_name']) . "</option>";
                    } ?>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label for="h_username" class="block font-label text-label-md text-light-on-surface mb-1">Username *</label>
                <input type="text" id="h_username" name="username" required placeholder="e.g. citycare_hosp"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md">
            </div>
            <div class="sm:col-span-3">
                <label for="h_password" class="block font-label text-label-md text-light-on-surface mb-1">Password *</label>
                <input type="password" id="h_password" name="password" required minlength="4" placeholder="Min 4 characters"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" name="create_login" class="w-full px-4 py-2.5 rounded bg-light-secondary text-white font-label text-label-lg hover:opacity-95">
                    Create Login
                </button>
            </div>
        </form>
    </div>
</section>

<?php include "includes/footer.php"; ?>
