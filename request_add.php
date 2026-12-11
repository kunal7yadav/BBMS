<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";
$msg = "";
$msgType = "success";

if (isset($_POST['save'])) {
    $rid   = (int)($_POST['recipient_id'] ?? 0);
    $units = (int)($_POST['units'] ?? 0);
    $today = date("Y-m-d");

    $q = mysqli_prepare($conn, "SELECT blood_group FROM recipient WHERE recipient_id=?");
    mysqli_stmt_bind_param($q, "i", $rid);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

    if (!$row) {
        $msg = "Please select a valid registered recipient.";
        $msgType = "error";
    } elseif ($units <= 0) {
        $msg = "Units needed must be greater than 0.";
        $msgType = "error";
    } elseif (!is_valid_blood_group($row['blood_group'])) {
        $msg = "Recipient has an invalid blood group.";
        $msgType = "error";
    } else {
        $bg = $row['blood_group'];
        $s = mysqli_prepare($conn, "INSERT INTO blood_request (recipient_id, blood_group, units_needed, request_date, status) VALUES (?,?,?,?, 'Pending')");
        mysqli_stmt_bind_param($s, "isis", $rid, $bg, $units, $today);
        mysqli_stmt_execute($s);
        $msg = "Blood request for {$units} unit(s) of {$bg} created with status 'Pending'.";
        $msgType = "success";
    }
}

$recipients = mysqli_query($conn, "SELECT recipient_id, name, blood_group FROM recipient ORDER BY name ASC");

$stockMap = [];
$stockRes = mysqli_query($conn, "SELECT blood_group, units_available FROM blood_stock");
while ($sr = mysqli_fetch_assoc($stockRes)) {
    $stockMap[$sr['blood_group']] = (int)$sr['units_available'];
}

$pageTitle = "New Blood Request";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">New Blood Request</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Create a pending blood request for a registered recipient.
        </p>
    </div>
    <a href="request_list.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
        <span>View All Requests</span>
    </a>
</section>

<?php if ($msg != "") {
    $alertClass = $msgType === 'success'
        ? 'bg-light-success-container text-light-on-success-container border-light-success/20'
        : 'bg-light-error-container text-light-on-error-container border-light-error/20';
    $alertIcon = $msgType === 'success' ? 'check_circle' : 'error';
?>
    <div class="px-4 py-3 rounded-md border <?php echo $alertClass; ?> flex flex-wrap items-center justify-between gap-3 text-body-md" role="alert">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?php echo $alertIcon; ?></span>
            <span><?php echo htmlspecialchars($msg); ?></span>
        </div>
        <a href="request_list.php" class="nav-transition font-label text-label-md underline">Go to Blood Requests</a>
    </div>
<?php } ?>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <div class="lg:col-span-7 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-6 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">bloodtype</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Request Details</h2>
        </div>

        <form method="post" class="p-6 space-y-5">
            <div>
                <label for="recipient_id" class="block font-label text-label-md text-light-on-surface mb-1.5">Select Recipient <span class="text-light-primary">*</span></label>
                <select id="recipient_id" name="recipient_id" required
                        class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                    <option value="" data-bg="">Choose a registered recipient...</option>
                    <?php while ($r = mysqli_fetch_assoc($recipients)) {
                        echo "<option value='" . (int)$r['recipient_id'] . "' data-bg='" . htmlspecialchars($r['blood_group']) . "'>"
                           . htmlspecialchars($r['name']) . " (" . htmlspecialchars($r['blood_group']) . ")</option>";
                    } ?>
                </select>
                <p class="text-body-sm text-light-on-surface-variant mt-1.5">
                    Recipient not listed? <a href="recipient_add.php" class="nav-transition text-light-primary font-medium hover:underline">Add a new recipient</a> first.
                </p>
            </div>

            <div>
                <label for="units" class="block font-label text-label-md text-light-on-surface mb-1.5">Units Needed <span class="text-light-primary">*</span></label>
                <input type="number" id="units" name="units" required min="1" value="1" placeholder="Enter number of units (e.g. 2)"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>

            <div class="pt-4 border-t border-light-outline-variant flex items-center justify-end gap-gutter-sm">
                <a href="dashboard.php" class="nav-transition px-4 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-lg text-light-on-surface transition-colors">
                    Cancel
                </a>
                <button type="submit" name="save" class="inline-flex items-center gap-gutter-xs px-5 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">send</span>
                    <span>Submit Request</span>
                </button>
            </div>
        </form>
    </div>

    <aside class="lg:col-span-5 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">water_drop</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Live Stock Check</h2>
        </div>
        <div class="p-5" id="stockPreview">
            <div class="text-center py-4 text-body-md text-light-on-surface-variant">
                Select a recipient on the left to check available stock for their blood group.
            </div>
        </div>
    </aside>
</section>

<script>
const stockMap = <?php echo json_encode($stockMap); ?>;
const recipientSelect = document.getElementById('recipient_id');
const unitsInput = document.getElementById('units');
const previewEl = document.getElementById('stockPreview');

function updateStockPreview() {
    const selected = recipientSelect.options[recipientSelect.selectedIndex];
    const bg = selected ? selected.getAttribute('data-bg') : '';
    const rawUnits = unitsInput.value.trim();
    const needed = rawUnits === '' ? NaN : parseInt(rawUnits, 10);

    if (!bg) {
        previewEl.innerHTML = '<div class="text-center py-4 text-body-md text-light-on-surface-variant">Select a recipient on the left to check available stock for their blood group.</div>';
        return;
    }

    const available = stockMap[bg] ?? 0;
    let statusBadge = '';

    if (isNaN(needed) || needed <= 0) {
        statusBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant font-label text-label-sm">Enter Units Needed</span>';
    } else if (available >= needed) {
        statusBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-success-container text-light-on-success-container font-label text-label-sm">Sufficient Stock</span>';
    } else {
        statusBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-error-container text-light-on-error-container font-label text-label-sm">Insufficient Stock</span>';
    }

    previewEl.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <span class="inline-flex items-center justify-center px-3 py-1 rounded bg-light-primary-container text-light-on-primary-container font-headline text-title-md">${bg}</span>
            ${statusBadge}
        </div>
        <div class="flex items-center justify-between py-2.5 border-b border-light-outline-variant text-body-md">
            <span class="text-light-on-surface-variant">Available in Bank</span>
            <strong class="text-light-secondary tabular-nums">${available} unit(s)</strong>
        </div>
        <div class="flex items-center justify-between py-2.5 text-body-md">
            <span class="text-light-on-surface-variant">Requested Units</span>
            <strong class="text-light-secondary tabular-nums">${isNaN(needed) || needed <= 0 ? '—' : needed + ' unit(s)'}</strong>
        </div>
    `;
}

recipientSelect.addEventListener('change', updateStockPreview);
unitsInput.addEventListener('input', updateStockPreview);
</script>

<?php include "includes/footer.php"; ?>
