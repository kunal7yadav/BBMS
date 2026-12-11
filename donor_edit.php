<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$id = (int)($_GET['id'] ?? 0);
$msg = "";
$msgType = "success";

if (isset($_POST['update'])) {
    $id     = (int)($_POST['donor_id'] ?? 0);
    $name   = trim($_POST['name'] ?? '');
    $age    = (int)($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $bg     = $_POST['blood_group'] ?? '';
    $phone  = trim($_POST['phone'] ?? '');
    $addr   = trim($_POST['address'] ?? '');

    if ($name === '') {
        $msg = "Donor name is required.";
        $msgType = "error";
    } elseif ($age < 18 || $age > 65) {
        $msg = "Donor age must be between 18 and 65 years.";
        $msgType = "error";
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $msg = "Please select a valid gender.";
        $msgType = "error";
    } elseif (!is_valid_blood_group($bg)) {
        $msg = "Blood group must be one of A+, A-, B+, B-, AB+, AB-, O+, O-.";
        $msgType = "error";
    } elseif (!is_valid_phone($phone)) {
        $msg = "Phone number must be exactly 10 digits.";
        $msgType = "error";
    } else {
        $upd = mysqli_prepare($conn, "UPDATE donor SET name=?, age=?, gender=?, blood_group=?, phone=?, address=? WHERE donor_id=?");
        mysqli_stmt_bind_param($upd, "sissssi", $name, $age, $gender, $bg, $phone, $addr, $id);
        mysqli_stmt_execute($upd);
        $msg = "Donor #{$id} updated successfully.";
        $msgType = "success";
    }
}

$q = mysqli_prepare($conn, "SELECT * FROM donor WHERE donor_id=?");
mysqli_stmt_bind_param($q, "i", $id);
mysqli_stmt_execute($q);
$donor = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

$pageTitle = "Edit Donor";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Edit Donor</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Update registered donor details.
        </p>
    </div>
    <a href="donor_list.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        <span>Back to Donors</span>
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

<?php if (!$donor) { ?>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-8 text-center">
        <p class="text-body-md text-light-on-surface-variant mb-4">Donor not found.</p>
        <a href="donor_list.php" class="inline-flex items-center px-4 py-2 rounded bg-light-primary text-light-on-primary font-label text-label-lg">Return to Donors List</a>
    </div>
<?php } else { ?>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden max-w-3xl">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">edit</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Donor #<?php echo (int)$donor['donor_id']; ?></h2>
        </div>

        <form method="post" class="p-6 space-y-5">
            <input type="hidden" name="donor_id" value="<?php echo (int)$donor['donor_id']; ?>">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-6">
                    <label for="name" class="block font-label text-label-md text-light-on-surface mb-1.5">Full Name <span class="text-light-primary">*</span></label>
                    <input type="text" id="name" name="name" required value="<?php echo e($donor['name']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="age" class="block font-label text-label-md text-light-on-surface mb-1.5">Age <span class="text-light-primary">*</span></label>
                    <input type="number" id="age" name="age" required min="18" max="65" value="<?php echo (int)$donor['age']; ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="gender" class="block font-label text-label-md text-light-on-surface mb-1.5">Gender <span class="text-light-primary">*</span></label>
                    <select id="gender" name="gender" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <?php foreach (['Male','Female','Other'] as $gen) {
                            $sel = ($donor['gender'] === $gen) ? 'selected' : '';
                            echo "<option value='{$gen}' {$sel}>{$gen}</option>";
                        } ?>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="blood_group" class="block font-label text-label-md text-light-on-surface mb-1.5">Blood Group <span class="text-light-primary">*</span></label>
                    <select id="blood_group" name="blood_group" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g) {
                            $sel = ($donor['blood_group'] === $g) ? 'selected' : '';
                            echo "<option value='{$g}' {$sel}>{$g}</option>";
                        } ?>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="phone" class="block font-label text-label-md text-light-on-surface mb-1.5">Phone Number <span class="text-light-primary">*</span></label>
                    <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" value="<?php echo e($donor['phone']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-4">
                    <label for="address" class="block font-label text-label-md text-light-on-surface mb-1.5">Address</label>
                    <input type="text" id="address" name="address" value="<?php echo e($donor['address']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>
            </div>

            <div class="pt-4 border-t border-light-outline-variant flex items-center justify-end gap-gutter-sm">
                <a href="donor_list.php" class="nav-transition px-4 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-lg text-light-on-surface transition-colors">
                    Cancel
                </a>
                <button type="submit" name="update" class="inline-flex items-center gap-gutter-xs px-5 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
<?php } ?>

<?php include "includes/footer.php"; ?>
