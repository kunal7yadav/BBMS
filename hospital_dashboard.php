<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "hospital_check.php";
include "db.php";
include "includes/validators.php";

$hospitalId   = (int)$_SESSION['hospital_id'];
$hospitalName = $_SESSION['hospital_name'];
$msg = "";
$msgType = "success";

// Handle Verify or Reject inside a single atomic transaction
if (isset($_POST['verify_donation']) || isset($_POST['reject_donation'])) {
    $donationId = (int)($_POST['donation_id'] ?? 0);
    $remarks    = trim($_POST['remarks'] ?? '');
    $today      = date("Y-m-d");

    if (strlen($remarks) > 255) {
        $remarks = substr($remarks, 0, 255);
    }

    $isVerify = isset($_POST['verify_donation']);

    mysqli_begin_transaction($conn);
    try {
        // Lock donation row and get donor blood_group + units
        $q = mysqli_prepare($conn, "SELECT d.donation_id, d.donor_id, d.units_donated, d.verification_status, dn.blood_group, dn.name AS donor_name
                                    FROM donation d
                                    JOIN donor dn ON d.donor_id = dn.donor_id
                                    WHERE d.donation_id = ? FOR UPDATE");
        mysqli_stmt_bind_param($q, "i", $donationId);
        mysqli_stmt_execute($q);
        $don = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

        if (!$don || $don['verification_status'] !== 'Pending') {
            mysqli_rollback($conn);
            $msg = "Donation #{$donationId} was already processed or not found.";
            $msgType = "error";
        } elseif ($isVerify) {
            // 1. Update donation status to Verified
            $u1 = mysqli_prepare($conn, "UPDATE donation SET verification_status='Verified', verified_by=?, verified_at=NOW(), remarks=? WHERE donation_id=?");
            mysqli_stmt_bind_param($u1, "isi", $hospitalId, $remarks, $donationId);
            if (!mysqli_stmt_execute($u1)) {
                throw new Exception("Failed to update donation status.");
            }

            // 2. Mark donor as verified
            $donorId = (int)$don['donor_id'];
            $u2 = mysqli_prepare($conn, "UPDATE donor SET is_verified=1 WHERE donor_id=?");
            mysqli_stmt_bind_param($u2, "i", $donorId);
            if (!mysqli_stmt_execute($u2)) {
                throw new Exception("Failed to update donor verification.");
            }

            // 3. Increase blood_stock now that hospital verified the blood
            $units = (int)$don['units_donated'];
            $bg    = $don['blood_group'];
            $u3 = mysqli_prepare($conn, "UPDATE blood_stock SET units_available = units_available + ?, last_updated = ? WHERE blood_group = ?");
            mysqli_stmt_bind_param($u3, "iss", $units, $today, $bg);
            if (!mysqli_stmt_execute($u3)) {
                throw new Exception("Failed to update blood stock.");
            }

            mysqli_commit($conn);
            $msg = "Donation #{$donationId} ({$don['donor_name']}, {$units} unit(s) of {$bg}) verified and added to blood stock.";
            $msgType = "success";
        } else {
            // Reject donation (no stock change)
            $u1 = mysqli_prepare($conn, "UPDATE donation SET verification_status='Rejected', verified_by=?, verified_at=NOW(), remarks=? WHERE donation_id=?");
            mysqli_stmt_bind_param($u1, "isi", $hospitalId, $remarks, $donationId);
            if (!mysqli_stmt_execute($u1)) {
                throw new Exception("Failed to reject donation.");
            }

            mysqli_commit($conn);
            $msg = "Donation #{$donationId} marked as Rejected. Stock was not changed.";
            $msgType = "warning";
        }
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $msg = "Verification transaction failed and was rolled back.";
        $msgType = "error";
    }
}

// (a) Pending donations to verify
$pendingDonations = mysqli_query($conn, "SELECT d.donation_id, d.donation_date, d.units_donated,
                                                dn.donor_id, dn.name AS donor_name, dn.age, dn.gender, dn.blood_group, dn.phone,
                                                c.camp_name
                                         FROM donation d
                                         JOIN donor dn ON d.donor_id = dn.donor_id
                                         LEFT JOIN blood_camp c ON d.camp_id = c.camp_id
                                         WHERE d.verification_status = 'Pending'
                                         ORDER BY d.donation_id DESC");

// (b) History of donations verified/rejected by THIS hospital
$histStmt = mysqli_prepare($conn, "SELECT d.donation_id, d.donation_date, d.units_donated, d.verification_status, d.verified_at, d.remarks,
                                          dn.name AS donor_name, dn.blood_group
                                   FROM donation d
                                   JOIN donor dn ON d.donor_id = dn.donor_id
                                   WHERE d.verified_by = ?
                                   ORDER BY d.verified_at DESC, d.donation_id DESC");
mysqli_stmt_bind_param($histStmt, "i", $hospitalId);
mysqli_stmt_execute($histStmt);
$myHistory = mysqli_stmt_get_result($histStmt);

// (c) Pending blood requests of THIS hospital's recipients
$reqStmt = mysqli_prepare($conn, "SELECT b.request_id, r.name AS recipient_name, r.phone, b.blood_group, b.units_needed, b.urgency, b.required_by, b.request_date, b.status
                                  FROM blood_request b
                                  JOIN recipient r ON b.recipient_id = r.recipient_id
                                  WHERE r.hospital_id = ? AND b.status = 'Pending'
                                  ORDER BY FIELD(b.urgency, 'Emergency', 'Urgent', 'Normal') ASC, b.request_id DESC");
mysqli_stmt_bind_param($reqStmt, "i", $hospitalId);
mysqli_stmt_execute($reqStmt);
$hospitalRequests = mysqli_stmt_get_result($reqStmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Dashboard — RaktSetu</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      theme: {
        extend: {
          colors: {
            'light-primary': '#C62828',
            'light-primary-container': '#FCE8E6',
            'light-on-primary-container': '#8E1B1B',
            'light-secondary': '#172554',
            'light-surface': '#FAF6F0',
            'light-surface-container-lowest': '#FFFDF9',
            'light-surface-container-low': '#F4EFE6',
            'light-on-surface': '#1F1A17',
            'light-on-surface-variant': '#5C5349',
            'light-outline-variant': '#E6DFD3',
            'light-success': '#15803D',
            'light-success-container': '#DCFCE7',
            'light-on-success-container': '#166534',
            'light-warning-container': '#FEF3C7',
            'light-on-warning-container': '#92400E',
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
    </style>
</head>
<body class="min-h-screen bg-light-surface text-light-on-surface font-body antialiased flex flex-col">

<header class="bg-light-surface-container-lowest border-b border-light-outline-variant px-4 lg:px-8 h-16 flex items-center justify-between sticky top-0 z-20">
    <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded bg-light-primary text-white flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">local_hospital</span>
        </div>
        <div>
            <div class="font-headline font-semibold text-light-secondary leading-tight">RaktSetu Hospital Portal</div>
            <div class="text-xs text-light-on-surface-variant leading-tight"><?php echo e($hospitalName); ?></div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <span class="hidden sm:inline text-xs text-light-on-surface-variant">Logged in as <strong><?php echo e($_SESSION['hospital_username']); ?></strong></span>
        <a href="hospital_logout.php" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-light-error-container text-light-on-error-container text-sm font-medium hover:bg-light-primary hover:text-white transition-colors">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">logout</span>
            <span>Logout</span>
        </a>
    </div>
</header>

<main class="flex-1 max-w-7xl w-full mx-auto p-4 lg:p-8 space-y-8">
    <?php if ($msg != "") {
        $cls = $msgType === 'success'
            ? 'bg-light-success-container text-light-on-success-container border-light-success/20'
            : ($msgType === 'warning'
                ? 'bg-light-warning-container text-light-on-warning-container border-yellow-600/20'
                : 'bg-light-error-container text-light-on-error-container border-light-primary/20');
    ?>
        <div class="px-4 py-3 rounded-lg border <?php echo $cls; ?> flex items-center justify-between gap-3 text-sm" role="alert">
            <span><?php echo e($msg); ?></span>
            <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100">&times;</button>
        </div>
    <?php } ?>

    <!-- (a) Pending Donations to Verify -->
    <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center justify-between">
            <div>
                <h1 class="font-headline text-lg font-semibold text-light-secondary">Pending Donations to Verify</h1>
                <p class="text-xs text-light-on-surface-variant">Verify donor eligibility and blood units before stock is added to RaktSetu.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-light-warning-container text-light-on-warning-container text-xs font-semibold">
                <?php echo mysqli_num_rows($pendingDonations); ?> Pending
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant text-xs uppercase tracking-wider text-light-on-surface-variant">
                        <th class="px-4 py-3">Donation</th>
                        <th class="px-4 py-3">Donor</th>
                        <th class="px-4 py-3">Group</th>
                        <th class="px-4 py-3">Units</th>
                        <th class="px-4 py-3">Camp / Date</th>
                        <th class="px-4 py-3">Remarks &amp; Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant text-sm">
                    <?php if (mysqli_num_rows($pendingDonations) === 0) { ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-light-on-surface-variant">No pending donations awaiting verification.</td>
                        </tr>
                    <?php } else {
                        while ($pd = mysqli_fetch_assoc($pendingDonations)) { ?>
                        <tr class="hover:bg-light-surface-container-low/30">
                            <td class="px-4 py-3 font-mono text-xs text-light-on-surface-variant">#<?php echo (int)$pd['donation_id']; ?></td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-light-secondary"><?php echo e($pd['donor_name']); ?></div>
                                <div class="text-xs text-light-on-surface-variant"><?php echo (int)$pd['age']; ?> yrs &middot; <?php echo e($pd['gender']); ?> &middot; <?php echo e($pd['phone']); ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-semibold text-xs">
                                    <?php echo e($pd['blood_group']); ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium"><?php echo (int)$pd['units_donated']; ?> unit(s)</td>
                            <td class="px-4 py-3 text-xs text-light-on-surface-variant">
                                <div><?php echo e($pd['camp_name'] ?: 'Direct Walk-in'); ?></div>
                                <div><?php echo e($pd['donation_date']); ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <form method="post" class="flex flex-wrap items-center gap-2">
                                    <input type="hidden" name="donation_id" value="<?php echo (int)$pd['donation_id']; ?>">
                                    <input type="text" name="remarks" maxlength="255" placeholder="Remarks (optional)..."
                                           class="w-44 rounded bg-light-surface border border-light-outline-variant px-2.5 py-1 text-xs focus:outline-none focus:border-light-primary">
                                    <button type="submit" name="verify_donation" class="px-3 py-1.5 rounded bg-light-success text-white text-xs font-medium hover:opacity-95">
                                        Verify
                                    </button>
                                    <button type="submit" name="reject_donation" class="px-3 py-1.5 rounded bg-light-error-container text-light-on-error-container text-xs font-medium hover:bg-light-primary hover:text-white transition-colors">
                                        Reject
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- (b) History of what this hospital verified -->
        <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-light-outline-variant">
                <h2 class="font-headline text-base font-semibold text-light-secondary">Your Verification History</h2>
                <p class="text-xs text-light-on-surface-variant">Donations verified or rejected by <?php echo e($hospitalName); ?></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant text-xs uppercase text-light-on-surface-variant">
                            <th class="px-4 py-2.5">Donor</th>
                            <th class="px-4 py-2.5">Group / Units</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-outline-variant">
                        <?php if (mysqli_num_rows($myHistory) === 0) { ?>
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-light-on-surface-variant text-xs">No verification history yet.</td>
                            </tr>
                        <?php } else {
                            while ($h = mysqli_fetch_assoc($myHistory)) {
                                $st = $h['verification_status'];
                                $stCls = $st === 'Verified' ? 'bg-light-success-container text-light-on-success-container' : 'bg-light-error-container text-light-on-error-container';
                        ?>
                            <tr>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-light-secondary"><?php echo e($h['donor_name']); ?></div>
                                    <div class="text-xs text-light-on-surface-variant"><?php echo e($h['verified_at']); ?></div>
                                </td>
                                <td class="px-4 py-2.5"><?php echo e($h['blood_group']); ?> (<?php echo (int)$h['units_donated']; ?>)</td>
                                <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo $stCls; ?>"><?php echo e($st); ?></span></td>
                                <td class="px-4 py-2.5 text-xs text-light-on-surface-variant"><?php echo e($h['remarks'] ?: '—'); ?></td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- (c) Pending blood requests of this hospital's recipients -->
        <section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-light-outline-variant">
                <h2 class="font-headline text-base font-semibold text-light-secondary">Pending Requests (Your Recipients)</h2>
                <p class="text-xs text-light-on-surface-variant">Requests submitted for patients at <?php echo e($hospitalName); ?></p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant text-xs uppercase text-light-on-surface-variant">
                            <th class="px-4 py-2.5">Recipient</th>
                            <th class="px-4 py-2.5">Group / Units</th>
                            <th class="px-4 py-2.5">Urgency</th>
                            <th class="px-4 py-2.5">Required By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-outline-variant">
                        <?php if (mysqli_num_rows($hospitalRequests) === 0) { ?>
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-light-on-surface-variant text-xs">No pending blood requests for your hospital.</td>
                            </tr>
                        <?php } else {
                            while ($hr = mysqli_fetch_assoc($hospitalRequests)) {
                                $urg = $hr['urgency'] ?? 'Normal';
                                $urgCls = $urg === 'Emergency' ? 'bg-light-error-container text-light-on-error-container'
                                        : ($urg === 'Urgent' ? 'bg-light-warning-container text-light-on-warning-container' : 'bg-light-surface-container-low text-light-on-surface-variant');
                        ?>
                            <tr>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-light-secondary"><?php echo e($hr['recipient_name']); ?></div>
                                    <div class="text-xs text-light-on-surface-variant"><?php echo e($hr['phone']); ?></div>
                                </td>
                                <td class="px-4 py-2.5"><?php echo e($hr['blood_group']); ?> (<?php echo (int)$hr['units_needed']; ?>)</td>
                                <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo $urgCls; ?>"><?php echo e($urg); ?></span></td>
                                <td class="px-4 py-2.5 text-xs text-light-on-surface-variant"><?php echo e($hr['required_by'] ?: '—'); ?></td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>

</body>
</html>
