<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "user_check.php";
include "db.php";
include "includes/validators.php";

$msg = "";
$msgType = "success";

if (isset($_POST['submit_request'])) {
    $name     = trim($_POST['name'] ?? '');
    $age      = (int)($_POST['age'] ?? -1);
    $gender   = $_POST['gender'] ?? '';
    $bg       = $_POST['blood_group'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $disease  = trim($_POST['disease'] ?? '');
    $hospital = ($_POST['hospital_id'] ?? '') === '' ? null : (int)$_POST['hospital_id'];
    $units    = (int)($_POST['units'] ?? 0);
    $today    = date("Y-m-d");

    if ($name === '') {
        $msg = "Patient name is required.";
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
    } elseif ($units <= 0) {
        $msg = "Units needed must be greater than 0.";
        $msgType = "error";
    } else {
        // Insert recipient and Pending blood_request atomically
        mysqli_begin_transaction($conn);
        try {
            $s1 = mysqli_prepare($conn, "INSERT INTO recipient (hospital_id, name, age, gender, blood_group, phone, address, disease) VALUES (?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($s1, "isisssss", $hospital, $name, $age, $gender, $bg, $phone, $address, $disease);
            if (!mysqli_stmt_execute($s1)) {
                throw new Exception("Recipient insert failed.");
            }
            $recipientId = mysqli_insert_id($conn);

            $s2 = mysqli_prepare($conn, "INSERT INTO blood_request (recipient_id, blood_group, units_needed, request_date, status) VALUES (?,?,?,?, 'Pending')");
            mysqli_stmt_bind_param($s2, "isis", $recipientId, $bg, $units, $today);
            if (!mysqli_stmt_execute($s2)) {
                throw new Exception("Request insert failed.");
            }

            mysqli_commit($conn);
            $msg = "Your blood request for {$units} unit(s) of {$bg} has been submitted with status 'Pending'. An admin will review it shortly.";
            $msgType = "success";
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $msg = "Could not submit your request. Please try again.";
            $msgType = "error";
        }
    }
}

$hospitals = mysqli_query($conn, "SELECT hospital_id, hospital_name FROM hospital ORDER BY hospital_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Blood Request — RaktSetu RaktSetu</title>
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
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased flex flex-col">

<header class="bg-light-surface-container-lowest border-b border-light-outline-variant px-4 lg:px-8 h-16 flex items-center justify-between">
    <a href="public_stock.php" class="flex items-center gap-2.5">
        <div class="w-9 h-9 rounded bg-light-primary text-white flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">water_drop</span>
        </div>
        <div>
            <div class="font-headline font-semibold text-light-secondary leading-tight">RaktSetu</div>
            <div class="text-xs text-light-on-surface-variant leading-tight">User Portal</div>
        </div>
    </a>

    <div class="flex items-center gap-3">
        <span class="text-sm text-light-on-surface-variant hidden sm:inline">Signed in as <strong class="text-light-secondary"><?php echo e($_SESSION['user_name']); ?></strong></span>
        <a href="public_stock.php" class="px-3 py-1.5 rounded border border-light-outline-variant text-sm text-light-secondary hover:bg-light-surface">View Stock</a>
        <a href="user_logout.php" class="px-3 py-1.5 rounded bg-light-error-container text-light-on-error-container text-sm font-medium">Logout</a>
    </div>
</header>

<main class="flex-1 max-w-3xl w-full mx-auto p-4 lg:p-8">
    <h1 class="font-headline text-2xl font-semibold text-light-secondary">Submit Online Blood Request</h1>
    <p class="text-sm text-light-on-surface-variant mt-1 mb-6">
        Your request will be sent to the Blood Bank Admin with status <strong>Pending</strong> for approval.
    </p>

    <?php if ($msg != "") {
        $cls = $msgType === 'success' ? 'bg-light-success-container text-light-on-success-container' : 'bg-light-error-container text-light-on-error-container';
    ?>
        <div class="mb-5 px-4 py-3 rounded-lg text-sm <?php echo $cls; ?>" role="alert">
            <?php echo e($msg); ?>
        </div>
    <?php } ?>

    <form method="post" class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl p-6 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
            <div class="sm:col-span-6">
                <label for="name" class="block text-sm font-medium mb-1">Patient Name *</label>
                <input type="text" id="name" name="name" required value="<?php echo e($_SESSION['user_name']); ?>"
                       class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div class="sm:col-span-3">
                <label for="age" class="block text-sm font-medium mb-1">Age *</label>
                <input type="number" id="age" name="age" required min="0" max="120"
                       class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div class="sm:col-span-3">
                <label for="gender" class="block text-sm font-medium mb-1">Gender *</label>
                <select id="gender" name="gender" required
                        class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                    <option value="">Select</option>
                    <option>Male</option><option>Female</option><option>Other</option>
                </select>
            </div>

            <div class="sm:col-span-4">
                <label for="blood_group" class="block text-sm font-medium mb-1">Blood Group *</label>
                <select id="blood_group" name="blood_group" required
                        class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                    <option value="">Select</option>
                    <option>A+</option><option>A-</option>
                    <option>B+</option><option>B-</option>
                    <option>AB+</option><option>AB-</option>
                    <option>O+</option><option>O-</option>
                </select>
            </div>
            <div class="sm:col-span-4">
                <label for="units" class="block text-sm font-medium mb-1">Units Needed *</label>
                <input type="number" id="units" name="units" required min="1" value="1"
                       class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div class="sm:col-span-4">
                <label for="phone" class="block text-sm font-medium mb-1">Phone (10 digits) *</label>
                <input type="text" id="phone" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="9876543210"
                       class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>

            <div class="sm:col-span-4">
                <label for="hospital_id" class="block text-sm font-medium mb-1">Hospital (Optional)</label>
                <select id="hospital_id" name="hospital_id"
                        class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                    <option value="">Not specified</option>
                    <?php while ($h = mysqli_fetch_assoc($hospitals)) {
                        echo "<option value='" . (int)$h['hospital_id'] . "'>" . e($h['hospital_name']) . "</option>";
                    } ?>
                </select>
            </div>
            <div class="sm:col-span-4">
                <label for="disease" class="block text-sm font-medium mb-1">Medical Reason</label>
                <input type="text" id="disease" name="disease" placeholder="e.g. Surgery"
                       class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div class="sm:col-span-4">
                <label for="address" class="block text-sm font-medium mb-1">Address</label>
                <input type="text" id="address" name="address" placeholder="City / Area"
                       class="w-full rounded-lg bg-light-surface border border-light-outline-variant px-3 py-2 text-sm focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
        </div>

        <div class="pt-4 border-t border-light-outline-variant flex justify-end">
            <button type="submit" name="submit_request" class="px-5 py-2.5 rounded-lg bg-light-primary hover:bg-light-on-primary-container text-white font-medium text-sm transition-colors">
                Submit Blood Request
            </button>
        </div>
    </form>
</main>

</body>
</html>
