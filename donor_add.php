<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";
$msg = "";
$msgType = "success";

if (isset($_POST['save'])) {
    $name   = trim($_POST['name'] ?? '');
    $age    = (int)($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? '';
    $bg     = $_POST['blood_group'] ?? '';
    $phone  = trim($_POST['phone'] ?? '');
    $addr   = trim($_POST['address'] ?? '');
    $units  = (int)($_POST['units'] ?? 0);
    $camp   = ($_POST['camp_id'] ?? '') === "" ? null : (int)$_POST['camp_id'];
    $today  = date("Y-m-d");

    // Server-side validation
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
    } elseif ($units <= 0) {
        $msg = "Units donated must be greater than 0.";
        $msgType = "error";
    } else {
        // Check 90-day donor eligibility by phone number
        $elig = mysqli_prepare($conn, "SELECT donor_id, name, last_donation_date, DATEDIFF(CURDATE(), last_donation_date) AS days_ago FROM donor WHERE phone=? ORDER BY last_donation_date DESC LIMIT 1");
        mysqli_stmt_bind_param($elig, "s", $phone);
        mysqli_stmt_execute($elig);
        $existingDonor = mysqli_fetch_assoc(mysqli_stmt_get_result($elig));

        if ($existingDonor && $existingDonor['last_donation_date'] !== null && (int)$existingDonor['days_ago'] < 90) {
            $daysAgo = (int)$existingDonor['days_ago'];
            $waitDays = 90 - $daysAgo;
            $msg = "Donor '{$existingDonor['name']}' is not eligible yet. Last donated on {$existingDonor['last_donation_date']} ({$daysAgo} days ago). Please wait {$waitDays} more day(s) (90-day rule).";
            $msgType = "error";
        } else {
            // Use a database transaction so donor and Pending donation save together
            // (blood_stock is NOT increased until a hospital verifies the donation)
            mysqli_begin_transaction($conn);
            try {
                if ($existingDonor) {
                    // Reuse existing donor and update last_donation_date (mark pending verification)
                    $donor_id = (int)$existingDonor['donor_id'];
                    $s1 = mysqli_prepare($conn, "UPDATE donor SET name=?, age=?, gender=?, blood_group=?, address=?, last_donation_date=?, is_verified=0 WHERE donor_id=?");
                    mysqli_stmt_bind_param($s1, "sissssi", $name, $age, $gender, $bg, $addr, $today, $donor_id);
                    if (!mysqli_stmt_execute($s1)) {
                        throw new Exception("Failed to update donor.");
                    }
                } else {
                    // 1. Save new donor (is_verified = 0 until hospital verifies)
                    $s1 = mysqli_prepare($conn, "INSERT INTO donor (name, age, gender, blood_group, phone, address, last_donation_date, is_verified) VALUES (?,?,?,?,?,?,?,0)");
                    mysqli_stmt_bind_param($s1, "sisssss", $name, $age, $gender, $bg, $phone, $addr, $today);
                    if (!mysqli_stmt_execute($s1)) {
                        throw new Exception("Failed to save donor.");
                    }
                    $donor_id = mysqli_insert_id($conn);
                }

                // 2. Save donation record as Pending (stock increases after hospital verification)
                $s2 = mysqli_prepare($conn, "INSERT INTO donation (donor_id, camp_id, donation_date, units_donated, verification_status) VALUES (?,?,?,?,'Pending')");
                mysqli_stmt_bind_param($s2, "iisi", $donor_id, $camp, $today, $units);
                if (!mysqli_stmt_execute($s2)) {
                    throw new Exception("Failed to save donation.");
                }

                mysqli_commit($conn);
                $msg = "Donor '{$name}' and {$units} unit(s) of {$bg} recorded as Pending. Stock will increase once a hospital verifies the donation.";
                $msgType = "success";
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                if (strpos($e->getMessage(), 'is_verified') !== false || strpos($e->getMessage(), 'verification_status') !== false) {
                    $msg = "Database migration is needed before adding donors. Please open run_migration.php (or run migration.sql) first.";
                } else {
                    $msg = "Transaction failed and was rolled back: " . $e->getMessage();
                }
                $msgType = "error";
            }
        }
    }
}

$camps = mysqli_query($conn, "SELECT * FROM blood_camp");

$pageTitle = "Add Donor";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Add Donor</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Register a new blood donor and record their donation into inventory.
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
            <span><?php echo htmlspecialchars($msg); ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
<?php } ?>

<!-- Step-by-step indicator -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <div class="bg-light-surface-container-lowest border border-light-primary/30 rounded-md px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-full bg-light-primary text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
        <div>
            <div class="font-label text-label-md text-light-secondary">Donor Details</div>
            <div class="text-body-sm text-light-on-surface-variant">Age 18–65 &amp; 10-digit phone</div>
        </div>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-full bg-light-secondary text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
        <div>
            <div class="font-label text-label-md text-light-secondary">Donation &amp; Camp</div>
            <div class="text-body-sm text-light-on-surface-variant">Blood group, units &amp; camp</div>
        </div>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-full bg-light-surface-container text-light-on-surface-variant text-xs font-bold flex items-center justify-center shrink-0">3</span>
        <div>
            <div class="font-label text-label-md text-light-secondary">Hospital Verification</div>
            <div class="text-body-sm text-light-on-surface-variant">Stock updates after approval</div>
        </div>
    </div>
</section>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <div class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">person_add</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Donor &amp; Donation Details</h2>
        </div>

        <form method="post" class="p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-6">
                    <label for="name" class="block font-label text-label-md text-light-on-surface mb-1.5">Full Name <span class="text-light-primary">*</span></label>
                    <input type="text" id="name" name="name" required placeholder="e.g. Rahul Sharma"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-3">
                    <label for="age" class="block font-label text-label-md text-light-on-surface mb-1.5">Age <span class="text-light-primary">*</span></label>
                    <input type="number" id="age" name="age" required min="18" max="65" placeholder="18 - 65"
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
                    <label for="blood_group" class="block font-label text-label-md text-light-on-surface mb-1.5">Blood Group <span class="text-light-primary">*</span></label>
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
                    <label for="units" class="block font-label text-label-md text-light-on-surface mb-1.5">Units Donated <span class="text-light-primary">*</span></label>
                    <input type="number" id="units" name="units" required min="1" value="1"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-4">
                    <label for="phone" class="block font-label text-label-md text-light-on-surface mb-1.5">Phone Number <span class="text-light-primary">*</span></label>
                    <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="10-digit number (e.g. 9876543210)"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-6">
                    <label for="address" class="block font-label text-label-md text-light-on-surface mb-1.5">Address</label>
                    <input type="text" id="address" name="address" placeholder="City, Street, Area"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-6">
                    <label for="camp_id" class="block font-label text-label-md text-light-on-surface mb-1.5">Blood Camp / Nearby Camp (Optional)</label>
                    <div class="relative mb-2">
                        <span class="material-symbols-outlined text-[18px] text-light-primary absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">location_on</span>
                        <input type="text" id="campSearch" placeholder="Filter nearby camps by name or area..."
                               class="w-full pl-9 pr-3 py-1.5 rounded bg-light-surface border border-light-outline-variant text-body-sm text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                    </div>
                    <select id="camp_id" name="camp_id"
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <option value="">Direct Walk-in / Nearby Unlisted Camp</option>
                        <?php while ($c = mysqli_fetch_assoc($camps)) {
                            $campLoc = $c['location'] ?? $c['address'] ?? $c['city'] ?? $c['venue'] ?? '';
                            $campLabel = $c['camp_name'] . ($campLoc !== '' ? ' — ' . $campLoc : '');
                            echo "<option value='" . (int)$c['camp_id'] . "'>" . htmlspecialchars($campLabel) . "</option>";
                        } ?>
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-light-outline-variant flex items-center justify-end gap-gutter-sm">
                <button type="reset" class="px-4 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-lg text-light-on-surface transition-colors">
                    Clear Form
                </button>
                <button type="submit" name="save" class="inline-flex items-center gap-gutter-xs px-5 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
                    <span>Save Donor &amp; Update Stock</span>
                </button>
            </div>
        </form>
    </div>

    <aside class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">info</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Donor Guidelines</h2>
        </div>
        <ul class="p-5 space-y-4 text-body-md text-light-on-surface-variant">
            <li class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-light-success text-[18px] mt-0.5 shrink-0" aria-hidden="true">verified</span>
                <span><strong class="text-light-secondary">Age Requirement:</strong> Donor must be between <strong>18 and 65</strong> years old.</span>
            </li>
            <li class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-light-success text-[18px] mt-0.5 shrink-0" aria-hidden="true">inventory</span>
                <span><strong class="text-light-secondary">Auto Stock Update:</strong> Saving a donor records today's donation and increments the blood group stock.</span>
            </li>
            <li class="flex items-start gap-2.5">
                <span class="material-symbols-outlined text-light-success text-[18px] mt-0.5 shrink-0" aria-hidden="true">location_on</span>
                <span><strong class="text-light-secondary">Nearby Camp:</strong> Use the filter box to search camps by name or area, or leave as Direct Walk-in.</span>
            </li>
        </ul>
    </aside>
</section>

<script>
document.getElementById('campSearch').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    const select = document.getElementById('camp_id');
    Array.from(select.options).forEach((opt, idx) => {
        if (idx === 0) {
            opt.hidden = false;
            return;
        }
        opt.hidden = q !== '' && !opt.textContent.toLowerCase().includes(q);
    });
});
</script>

<?php include "includes/footer.php"; ?>
