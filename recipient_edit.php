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
    $id       = (int)($_POST['recipient_id'] ?? 0);
    $hospital = ($_POST['hospital_id'] ?? '') === "" ? null : (int)$_POST['hospital_id'];
    $name     = trim($_POST['name'] ?? '');
    $age      = (int)($_POST['age'] ?? -1);
    $gender   = $_POST['gender'] ?? '';
    $bg       = $_POST['blood_group'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $addr     = trim($_POST['address'] ?? '');
    $disease  = trim($_POST['disease'] ?? '');

    if ($name === '') {
        $msg = "Recipient name is required.";
        $msgType = "error";
    } elseif ($age < 0 || $age > 120) {
        $msg = "Please enter a valid age between 0 and 120.";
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
        $upd = mysqli_prepare($conn, "UPDATE recipient SET hospital_id=?, name=?, age=?, gender=?, blood_group=?, phone=?, address=?, disease=? WHERE recipient_id=?");
        mysqli_stmt_bind_param($upd, "isisssssi", $hospital, $name, $age, $gender, $bg, $phone, $addr, $disease, $id);
        mysqli_stmt_execute($upd);
        $msg = "Recipient #{$id} updated successfully.";
        $msgType = "success";
    }
}

$q = mysqli_prepare($conn, "SELECT * FROM recipient WHERE recipient_id=?");
mysqli_stmt_bind_param($q, "i", $id);
mysqli_stmt_execute($q);
$rec = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

$hospitals = mysqli_query($conn, "SELECT hospital_id, hospital_name FROM hospital ORDER BY hospital_name ASC");

$pageTitle = "Edit Recipient";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Edit Recipient</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Update registered recipient details.
        </p>
    </div>
    <a href="recipient_list.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        <span>Back to Recipients</span>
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

<?php if (!$rec) { ?>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-8 text-center">
        <p class="text-body-md text-light-on-surface-variant mb-4">Recipient not found.</p>
        <a href="recipient_list.php" class="inline-flex items-center px-4 py-2 rounded bg-light-primary text-light-on-primary font-label text-label-lg">Return to Recipients List</a>
    </div>
<?php } else { ?>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden max-w-3xl">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">edit</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Recipient #<?php echo (int)$rec['recipient_id']; ?></h2>
        </div>

        <form method="post" class="p-6 space-y-5">
            <input type="hidden" name="recipient_id" value="<?php echo (int)$rec['recipient_id']; ?>">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-6">
                    <label for="name" class="block font-label text-label-md text-light-on-surface mb-1.5">Full Name <span class="text-light-primary">*</span></label>
                    <input type="text" id="name" name="name" required value="<?php echo e($rec['name']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="age" class="block font-label text-label-md text-light-on-surface mb-1.5">Age <span class="text-light-primary">*</span></label>
                    <input type="number" id="age" name="age" required min="0" max="120" value="<?php echo (int)$rec['age']; ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="gender" class="block font-label text-label-md text-light-on-surface mb-1.5">Gender <span class="text-light-primary">*</span></label>
                    <select id="gender" name="gender" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <?php foreach (['Male','Female','Other'] as $gen) {
                            $sel = ($rec['gender'] === $gen) ? 'selected' : '';
                            echo "<option value='{$gen}' {$sel}>{$gen}</option>";
                        } ?>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="blood_group" class="block font-label text-label-md text-light-on-surface mb-1.5">Blood Group <span class="text-light-primary">*</span></label>
                    <select id="blood_group" name="blood_group" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g) {
                            $sel = ($rec['blood_group'] === $g) ? 'selected' : '';
                            echo "<option value='{$g}' {$sel}>{$g}</option>";
                        } ?>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="phone" class="block font-label text-label-md text-light-on-surface mb-1.5">Phone Number <span class="text-light-primary">*</span></label>
                    <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" value="<?php echo e($rec['phone']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-4">
                    <label for="hospital_id" class="block font-label text-label-md text-light-on-surface mb-1.5">Hospital (Optional)</label>
                    <select id="hospital_id" name="hospital_id"
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <option value="">Not specified</option>
                        <?php while ($h = mysqli_fetch_assoc($hospitals)) {
                            $sel = ((int)$rec['hospital_id'] === (int)$h['hospital_id']) ? 'selected' : '';
                            echo "<option value='" . (int)$h['hospital_id'] . "' {$sel}>" . e($h['hospital_name']) . "</option>";
                        } ?>
                    </select>
                </div>

                <div class="sm:col-span-6">
                    <label for="disease" class="block font-label text-label-md text-light-on-surface mb-1.5">Medical Reason</label>
                    <input type="text" id="disease" name="disease" value="<?php echo e($rec['disease']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-6">
                    <label for="address" class="block font-label text-label-md text-light-on-surface mb-1.5">Address</label>
                    <input type="text" id="address" name="address" value="<?php echo e($rec['address']); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>
            </div>

            <div class="pt-4 border-t border-light-outline-variant flex items-center justify-end gap-gutter-sm">
                <a href="recipient_list.php" class="nav-transition px-4 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-lg text-light-on-surface transition-colors">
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
