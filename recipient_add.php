<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";
$msg = "";
$msgType = "success";

if (isset($_POST['save'])) {
    $hospital = ($_POST['hospital_id'] ?? '') === "" ? null : (int)$_POST['hospital_id'];
    $name     = trim($_POST['name'] ?? '');
    $age      = (int)($_POST['age'] ?? -1);
    $gender   = $_POST['gender'] ?? '';
    $bg       = $_POST['blood_group'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $addr     = trim($_POST['address'] ?? '');
    $disease  = trim($_POST['disease'] ?? '');

    // Server-side validation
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
        $s = mysqli_prepare($conn, "INSERT INTO recipient (hospital_id, name, age, gender, blood_group, phone, address, disease) VALUES (?,?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($s, "isisssss", $hospital, $name, $age, $gender, $bg, $phone, $addr, $disease);
        mysqli_stmt_execute($s);
        $msg = "Recipient '{$name}' ({$bg}) registered successfully.";
        $msgType = "success";
    }
}

$hospitals = mysqli_query($conn, "SELECT hospital_id, hospital_name FROM hospital");

$pageTitle = "Add Recipient";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Add Recipient</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Register a patient or hospital recipient requiring blood units.
        </p>
    </div>
    <a href="dashboard.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        <span>Back to Inventory</span>
    </a>
</section>

<?php if ($msg != "") {
    $alertClass = $msgType === 'success'
        ? 'border-light-success/20 bg-light-success-container text-light-on-success-container'
        : 'border-light-error/20 bg-light-error-container text-light-on-error-container';
    $alertIcon = $msgType === 'success' ? 'check_circle' : 'error';
?>
    <div class="px-4 py-3 rounded-md border <?php echo $alertClass; ?> flex flex-wrap items-center justify-between gap-3 text-body-md" role="alert">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?php echo $alertIcon; ?></span>
            <span><?php echo htmlspecialchars($msg); ?></span>
        </div>
        <?php if ($msgType === 'success') { ?>
            <a href="request_add.php" class="nav-transition inline-flex items-center gap-1 px-3 py-1.5 rounded bg-light-success text-white font-label text-label-md hover:opacity-95">
                <span>Create Blood Request</span>
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
            </a>
        <?php } ?>
    </div>
<?php } ?>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <div class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">group_add</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Recipient Information</h2>
        </div>

        <form method="post" class="p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-6">
                    <label for="name" class="block font-label text-label-md text-light-on-surface mb-1.5">Patient / Recipient Name <span class="text-light-primary">*</span></label>
                    <input type="text" id="name" name="name" required placeholder="e.g. Priya Verma"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="age" class="block font-label text-label-md text-light-on-surface mb-1.5">Age <span class="text-light-primary">*</span></label>
                    <input type="number" id="age" name="age" required min="0" max="120" placeholder="Age"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="gender" class="block font-label text-label-md text-light-on-surface mb-1.5">Gender <span class="text-light-primary">*</span></label>
                    <select id="gender" name="gender" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <option value="">Select</option>
                        <option>Male</option>
                        <option>Female</option>
                        <option>Other</option>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="blood_group" class="block font-label text-label-md text-light-on-surface mb-1.5">Required Blood Group <span class="text-light-primary">*</span></label>
                    <select id="blood_group" name="blood_group" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <option value="">Select group</option>
                        <option>A+</option><option>A-</option>
                        <option>B+</option><option>B-</option>
                        <option>AB+</option><option>AB-</option>
                        <option>O+</option><option>O-</option>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="phone" class="block font-label text-label-md text-light-on-surface mb-1.5">Contact Phone <span class="text-light-primary">*</span></label>
                    <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="10-digit number (e.g. 9876543210)"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-4">
                    <label for="hospital_id" class="block font-label text-label-md text-light-on-surface mb-1.5">Hospital (Optional)</label>
                    <select id="hospital_id" name="hospital_id"
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <option value="">Not specified</option>
                        <?php while ($h = mysqli_fetch_assoc($hospitals)) {
                            echo "<option value='" . (int)$h['hospital_id'] . "'>" . htmlspecialchars($h['hospital_name']) . "</option>";
                        } ?>
                    </select>
                </div>

                <div class="sm:col-span-6">
                    <label for="disease" class="block font-label text-label-md text-light-on-surface mb-1.5">Medical Reason / Diagnosis</label>
                    <input type="text" id="disease" name="disease" placeholder="e.g. Surgery, Accident, Anemia"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-6">
                    <label for="address" class="block font-label text-label-md text-light-on-surface mb-1.5">Address</label>
                    <input type="text" id="address" name="address" placeholder="City, Street, Area"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>
            </div>

            <div class="pt-4 border-t border-light-outline-variant flex items-center justify-end gap-gutter-sm">
                <button type="reset" class="px-4 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-lg text-light-on-surface transition-colors">
                    Clear Form
                </button>
                <button type="submit" name="save" class="inline-flex items-center gap-gutter-xs px-5 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                    <span>Save Recipient</span>
                </button>
            </div>
        </form>
    </div>

    <aside class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">arrow_circle_right</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Next Step</h2>
        </div>
        <div class="p-5 space-y-4">
            <p class="text-body-md text-light-on-surface-variant">
                After registering a recipient, submit a blood request so the admin team can allocate units from inventory.
            </p>
            <a href="request_add.php" class="nav-transition w-full inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded border border-light-primary text-light-primary hover:bg-light-primary-container font-label text-label-lg transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">bloodtype</span>
                <span>Go to New Request</span>
            </a>
        </div>
    </aside>
</section>

<?php include "includes/footer.php"; ?>
