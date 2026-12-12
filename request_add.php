<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

// AJAX endpoint for "+ Add New Recipient" tab inside the sliding drawer
if (isset($_GET['ajax']) && $_GET['ajax'] === 'add_recipient') {
    header('Content-Type: application/json');
    $name     = trim($_POST['name'] ?? '');
    $age      = (int)($_POST['age'] ?? -1);
    $gender   = $_POST['gender'] ?? '';
    $bg       = $_POST['blood_group'] ?? '';
    $phone    = trim($_POST['phone'] ?? '');
    $hospital = ($_POST['hospital_id'] ?? '') === '' ? null : (int)$_POST['hospital_id'];
    $disease  = trim($_POST['disease'] ?? '');
    $address  = '';

    if ($name === '') {
        echo json_encode(['ok' => false, 'error' => 'Recipient name is required.']);
        exit;
    }
    if ($age < 0 || $age > 120) {
        echo json_encode(['ok' => false, 'error' => 'Age must be between 0 and 120.']);
        exit;
    }
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        echo json_encode(['ok' => false, 'error' => 'Please select a valid gender.']);
        exit;
    }
    if (!is_valid_blood_group($bg)) {
        echo json_encode(['ok' => false, 'error' => 'Please select a valid blood group.']);
        exit;
    }
    if (!is_valid_phone($phone)) {
        echo json_encode(['ok' => false, 'error' => 'Phone number must be exactly 10 digits.']);
        exit;
    }

    $ins = mysqli_prepare($conn, "INSERT INTO recipient (hospital_id, name, age, gender, blood_group, phone, address, disease) VALUES (?,?,?,?,?,?,?,?)");
    mysqli_stmt_bind_param($ins, "isisssss", $hospital, $name, $age, $gender, $bg, $phone, $address, $disease);
    if (!mysqli_stmt_execute($ins)) {
        echo json_encode(['ok' => false, 'error' => 'Could not save recipient.']);
        exit;
    }
    $newId = mysqli_insert_id($conn);

    $hospName = '';
    if ($hospital !== null) {
        $hq = mysqli_prepare($conn, "SELECT hospital_name FROM hospital WHERE hospital_id=?");
        mysqli_stmt_bind_param($hq, "i", $hospital);
        mysqli_stmt_execute($hq);
        $hRow = mysqli_fetch_assoc(mysqli_stmt_get_result($hq));
        $hospName = $hRow['hospital_name'] ?? '';
    }

    echo json_encode([
        'ok' => true,
        'recipient' => [
            'recipient_id' => $newId,
            'name' => $name,
            'age' => $age,
            'gender' => $gender,
            'blood_group' => $bg,
            'phone' => $phone,
            'hospital_name' => $hospName,
            'disease' => $disease,
        ]
    ]);
    exit;
}

$msg = "";
$msgType = "success";

if (isset($_POST['save'])) {
    $rid        = (int)($_POST['recipient_id'] ?? 0);
    $units      = (int)($_POST['units'] ?? 0);
    $urgency    = $_POST['urgency'] ?? 'Normal';
    $requiredBy = trim($_POST['required_by'] ?? '');
    $reason     = trim($_POST['reason'] ?? '');
    $today      = date("Y-m-d");

    $q = mysqli_prepare($conn, "SELECT blood_group FROM recipient WHERE recipient_id=?");
    mysqli_stmt_bind_param($q, "i", $rid);
    mysqli_stmt_execute($q);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

    if (!$row) {
        $msg = "Please select a recipient using the Select Recipient panel.";
        $msgType = "error";
    } elseif ($units <= 0) {
        $msg = "Units needed must be greater than 0.";
        $msgType = "error";
    } elseif (!is_valid_blood_group($row['blood_group'])) {
        $msg = "Recipient has an invalid blood group.";
        $msgType = "error";
    } elseif (!in_array($urgency, ['Normal', 'Urgent', 'Emergency'], true)) {
        $msg = "Please select a valid urgency level.";
        $msgType = "error";
    } elseif ($requiredBy !== '' && $requiredBy < $today) {
        $msg = "Required-by date cannot be in the past.";
        $msgType = "error";
    } elseif (strlen($reason) > 255) {
        $msg = "Reason / doctor's note cannot exceed 255 characters.";
        $msgType = "error";
    } else {
        $bg = $row['blood_group'];
        $reqDateVal = $requiredBy === '' ? null : $requiredBy;
        $reasonVal  = $reason === '' ? null : $reason;

        $s = mysqli_prepare($conn, "INSERT INTO blood_request (recipient_id, blood_group, units_needed, urgency, required_by, reason, request_date, status) VALUES (?,?,?,?,?,?,?, 'Pending')");
        mysqli_stmt_bind_param($s, "isissss", $rid, $bg, $units, $urgency, $reqDateVal, $reasonVal, $today);
        mysqli_stmt_execute($s);
        $msg = "Blood request ({$urgency}) for {$units} unit(s) of {$bg} created with status 'Pending'.";
        $msgType = "success";
    }
}

// Fetch recipients with hospital name for the sliding drawer
$recList = [];
$recRes = mysqli_query($conn, "SELECT r.recipient_id, r.name, r.age, r.gender, r.blood_group, r.phone, r.disease, h.hospital_name
                               FROM recipient r
                               LEFT JOIN hospital h ON r.hospital_id = h.hospital_id
                               ORDER BY r.recipient_id DESC");
while ($rr = mysqli_fetch_assoc($recRes)) {
    $recList[] = $rr;
}

$hospitals = mysqli_query($conn, "SELECT hospital_id, hospital_name FROM hospital ORDER BY hospital_name ASC");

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
            Select a recipient, specify urgency and units needed, and check live stock availability.
        </p>
    </div>
    <a href="request_list.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
        <span>View All Requests</span>
    </a>
</section>

<!-- Step-by-step indicator -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <div class="bg-light-surface-container-lowest border border-light-primary/30 rounded-md px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-full bg-light-primary text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
        <div>
            <div class="font-label text-label-md text-light-secondary">Select Recipient</div>
            <div class="text-body-sm text-light-on-surface-variant">Search or add in sliding drawer</div>
        </div>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-full bg-light-secondary text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
        <div>
            <div class="font-label text-label-md text-light-secondary">Units &amp; Urgency</div>
            <div class="text-body-sm text-light-on-surface-variant">Live stock check &amp; required date</div>
        </div>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md px-4 py-3 flex items-center gap-3">
        <span class="w-7 h-7 rounded-full bg-light-surface-container text-light-on-surface-variant text-xs font-bold flex items-center justify-center shrink-0">3</span>
        <div>
            <div class="font-label text-label-md text-light-secondary">Submit Request</div>
            <div class="text-body-sm text-light-on-surface-variant">Queued for admin approval</div>
        </div>
    </div>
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
            <span><?php echo e($msg); ?></span>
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

        <form method="post" id="requestForm" class="p-6 space-y-5">
            <input type="hidden" id="recipient_id" name="recipient_id" value="">

            <!-- Step 1: Select Recipient Button + Summary -->
            <div>
                <label class="block font-label text-label-md text-light-on-surface mb-1.5">Recipient <span class="text-light-primary">*</span></label>

                <div id="noRecipientBox" class="border border-dashed border-light-outline rounded-md p-4 bg-light-surface flex flex-wrap items-center justify-between gap-3">
                    <div class="text-body-md text-light-on-surface-variant">No recipient selected yet.</div>
                    <button type="button" id="openDrawerBtn"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-light-secondary text-white font-label text-label-md hover:opacity-95">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_search</span>
                        <span>Select Recipient</span>
                    </button>
                </div>

                <div id="selectedRecipientBox" class="hidden border border-light-primary/40 rounded-md p-4 bg-light-primary-container/25 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span id="selRecBg" class="px-2.5 py-1 rounded bg-light-primary text-white font-headline text-title-sm"></span>
                        <div>
                            <div id="selRecName" class="font-semibold text-light-secondary text-body-md"></div>
                            <div id="selRecMeta" class="text-body-sm text-light-on-surface-variant"></div>
                        </div>
                    </div>
                    <button type="button" id="changeRecipientBtn" class="text-light-primary font-label text-label-md hover:underline">
                        Change
                    </button>
                </div>
            </div>

            <!-- Step 2: Units, Urgency, Required-by Date, Reason -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-4">
                    <label for="units" class="block font-label text-label-md text-light-on-surface mb-1.5">Units Needed <span class="text-light-primary">*</span></label>
                    <input type="number" id="units" name="units" required min="1" value="1" placeholder="e.g. 2"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>

                <div class="sm:col-span-4">
                    <label for="urgency" class="block font-label text-label-md text-light-on-surface mb-1.5">Urgency <span class="text-light-primary">*</span></label>
                    <select id="urgency" name="urgency" required
                            class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                        <option value="Normal">Normal</option>
                        <option value="Urgent">Urgent</option>
                        <option value="Emergency">Emergency</option>
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="required_by" class="block font-label text-label-md text-light-on-surface mb-1.5">Required-by Date</label>
                    <input type="date" id="required_by" name="required_by" min="<?php echo date('Y-m-d'); ?>"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
                </div>
            </div>

            <div>
                <label for="reason" class="block font-label text-label-md text-light-on-surface mb-1.5">Reason / Doctor's Note (Optional, max 255 chars)</label>
                <textarea id="reason" name="reason" rows="2" maxlength="255" placeholder="e.g. Scheduled cardiac surgery, severe anemia..."
                          class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary"></textarea>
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

    <!-- Live Stock Check Card -->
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

<!-- Sliding Recipient Drawer (Phase 3) -->
<div id="drawerBackdrop" class="fixed inset-0 bg-black/50 z-40 hidden"></div>
<aside id="recipientDrawer" aria-label="Select Recipient" aria-hidden="true"
       class="fixed top-0 right-0 h-full w-full max-w-lg bg-light-surface-container-lowest border-l border-light-outline-variant shadow-2xl z-50 transform translate-x-full transition-transform duration-200 flex flex-col">
    <!-- Drawer Header -->
    <div class="px-5 py-4 border-b border-light-outline-variant flex items-center justify-between">
        <div>
            <h2 class="font-headline text-headline-sm text-light-secondary">Select Recipient</h2>
            <p class="text-xs text-light-on-surface-variant">Choose an existing recipient or add a new one</p>
        </div>
        <button type="button" id="closeDrawerBtn" aria-label="Close drawer"
                class="w-8 h-8 rounded flex items-center justify-center text-light-on-surface-variant hover:bg-light-surface-container-low">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
        </button>
    </div>

    <!-- Tabs -->
    <div class="px-5 pt-3 border-b border-light-outline-variant flex gap-4">
        <button type="button" id="tabChooseBtn" class="pb-2.5 text-sm font-semibold border-b-2 border-light-primary text-light-primary">
            Existing Recipients
        </button>
        <button type="button" id="tabAddBtn" class="pb-2.5 text-sm font-medium border-b-2 border-transparent text-light-on-surface-variant hover:text-light-secondary">
            + Add New Recipient
        </button>
    </div>

    <!-- Tab 1: Existing Recipients -->
    <div id="tabChoosePanel" class="flex-1 flex flex-col min-h-0">
        <div class="p-4 space-y-3 border-b border-light-outline-variant bg-light-surface/60">
            <div class="relative">
                <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                <input type="search" id="drawerSearch" placeholder="Search by name or 10-digit phone..."
                       class="w-full pl-9 pr-3 py-2 rounded bg-light-surface-container-lowest border border-light-outline-variant text-sm focus:outline-none focus:border-light-primary">
            </div>
            <div class="flex flex-wrap gap-1.5" id="bgChipGroup">
                <button type="button" data-bg="" class="bg-chip px-2.5 py-1 rounded-full text-xs font-medium bg-light-primary text-white">All</button>
                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g) {
                    echo "<button type='button' data-bg='{$g}' class='bg-chip px-2.5 py-1 rounded-full text-xs font-medium bg-light-surface-container-low text-light-on-surface-variant hover:bg-light-primary-container'>{$g}</button>";
                } ?>
            </div>
        </div>

        <div id="drawerRecipientList" class="flex-1 overflow-y-auto p-4 space-y-2.5"></div>
    </div>

    <!-- Tab 2: Add New Recipient (AJAX) -->
    <div id="tabAddPanel" class="hidden flex-1 overflow-y-auto p-5">
        <div id="quickAddError" class="hidden mb-4 px-3 py-2 rounded bg-light-error-container text-light-on-error-container text-sm"></div>
        <form id="quickAddForm" class="space-y-3.5">
            <div>
                <label class="block text-xs font-semibold mb-1">Full Name *</label>
                <input type="text" name="name" required placeholder="e.g. Neha Kulkarni"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Age (0–120) *</label>
                    <input type="number" name="age" required min="0" max="120"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Gender *</label>
                    <select name="gender" required class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
                        <option value="">Select</option>
                        <option>Male</option><option>Female</option><option>Other</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold mb-1">Blood Group *</label>
                    <select name="blood_group" required class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
                        <option value="">Select</option>
                        <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                        <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Phone (10 digits) *</label>
                    <input type="text" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="9876543210"
                           class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Hospital (Optional)</label>
                <select name="hospital_id" class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
                    <option value="">Not specified</option>
                    <?php while ($h = mysqli_fetch_assoc($hospitals)) {
                        echo "<option value='" . (int)$h['hospital_id'] . "'>" . e($h['hospital_name']) . "</option>";
                    } ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Medical Reason / Disease</label>
                <input type="text" name="disease" placeholder="e.g. Surgery, Trauma"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded bg-light-primary text-white text-sm font-medium hover:bg-light-on-primary-container transition-colors">
                Save &amp; Select Recipient
            </button>
        </form>
    </div>
</aside>

<script>
const stockMap = <?php echo json_encode($stockMap); ?>;
let recipientsData = <?php echo json_encode($recList); ?>;
let selectedRecipient = null;
let activeBgFilter = '';

const drawer = document.getElementById('recipientDrawer');
const backdrop = document.getElementById('drawerBackdrop');
const openDrawerBtn = document.getElementById('openDrawerBtn');
const changeRecipientBtn = document.getElementById('changeRecipientBtn');
const closeDrawerBtn = document.getElementById('closeDrawerBtn');
const drawerSearch = document.getElementById('drawerSearch');
const listContainer = document.getElementById('drawerRecipientList');
const recipientIdInput = document.getElementById('recipient_id');
const unitsInput = document.getElementById('units');
const previewEl = document.getElementById('stockPreview');

function openDrawer() {
    backdrop.classList.remove('hidden');
    drawer.classList.remove('translate-x-full');
    drawer.setAttribute('aria-hidden', 'false');
    renderRecipients();
}

function closeDrawer() {
    drawer.classList.add('translate-x-full');
    backdrop.classList.add('hidden');
    drawer.setAttribute('aria-hidden', 'true');
}

openDrawerBtn.addEventListener('click', openDrawer);
changeRecipientBtn.addEventListener('click', openDrawer);
closeDrawerBtn.addEventListener('click', closeDrawer);
backdrop.addEventListener('click', closeDrawer);
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !backdrop.classList.contains('hidden')) {
        closeDrawer();
    }
});

// Tabs
const tabChooseBtn = document.getElementById('tabChooseBtn');
const tabAddBtn = document.getElementById('tabAddBtn');
const tabChoosePanel = document.getElementById('tabChoosePanel');
const tabAddPanel = document.getElementById('tabAddPanel');

tabChooseBtn.addEventListener('click', function () {
    tabChooseBtn.classList.add('border-light-primary', 'text-light-primary', 'font-semibold');
    tabChooseBtn.classList.remove('border-transparent', 'text-light-on-surface-variant');
    tabAddBtn.classList.remove('border-light-primary', 'text-light-primary', 'font-semibold');
    tabAddBtn.classList.add('border-transparent', 'text-light-on-surface-variant');
    tabChoosePanel.classList.remove('hidden');
    tabAddPanel.classList.add('hidden');
});

tabAddBtn.addEventListener('click', function () {
    tabAddBtn.classList.add('border-light-primary', 'text-light-primary', 'font-semibold');
    tabAddBtn.classList.remove('border-transparent', 'text-light-on-surface-variant');
    tabChooseBtn.classList.remove('border-light-primary', 'text-light-primary', 'font-semibold');
    tabChooseBtn.classList.add('border-transparent', 'text-light-on-surface-variant');
    tabAddPanel.classList.remove('hidden');
    tabChoosePanel.classList.add('hidden');
});

// Blood group filter chips
document.querySelectorAll('.bg-chip').forEach(chip => {
    chip.addEventListener('click', function () {
        document.querySelectorAll('.bg-chip').forEach(c => {
            c.classList.remove('bg-light-primary', 'text-white');
            c.classList.add('bg-light-surface-container-low', 'text-light-on-surface-variant');
        });
        this.classList.remove('bg-light-surface-container-low', 'text-light-on-surface-variant');
        this.classList.add('bg-light-primary', 'text-white');
        activeBgFilter = this.getAttribute('data-bg');
        renderRecipients();
    });
});

drawerSearch.addEventListener('input', renderRecipients);

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function renderRecipients() {
    const q = drawerSearch.value.trim().toLowerCase();
    const filtered = recipientsData.filter(r => {
        const matchBg = activeBgFilter === '' || r.blood_group === activeBgFilter;
        const matchQ = q === '' || (r.name || '').toLowerCase().includes(q) || (r.phone || '').toLowerCase().includes(q);
        return matchBg && matchQ;
    });

    if (filtered.length === 0) {
        listContainer.innerHTML = '<div class="text-center py-10 text-sm text-light-on-surface-variant">No matching recipients found. Try the "+ Add New Recipient" tab.</div>';
        return;
    }

    listContainer.innerHTML = filtered.map(r => `
        <button type="button" data-id="${r.recipient_id}"
                class="rec-card w-full text-left p-3.5 rounded-lg border border-light-outline-variant bg-light-surface hover:border-light-primary hover:bg-light-primary-container/20 transition-colors flex items-center justify-between gap-3">
            <div>
                <div class="font-semibold text-sm text-light-secondary">${escapeHtml(r.name)} <span class="font-normal text-xs text-light-on-surface-variant">(${escapeHtml(r.age)} yrs)</span></div>
                <div class="text-xs text-light-on-surface-variant mt-0.5">${escapeHtml(r.hospital_name || 'Direct / No Hospital')} &middot; ${escapeHtml(r.phone)}</div>
            </div>
            <span class="px-2.5 py-1 rounded bg-light-primary-container text-light-on-primary-container font-headline text-xs font-semibold shrink-0">${escapeHtml(r.blood_group)}</span>
        </button>
    `).join('');

    listContainer.querySelectorAll('.rec-card').forEach(card => {
        card.addEventListener('click', function () {
            const id = parseInt(this.getAttribute('data-id'), 10);
            const rec = recipientsData.find(x => parseInt(x.recipient_id, 10) === id);
            if (rec) {
                selectRecipient(rec);
                closeDrawer();
            }
        });
    });
}

function selectRecipient(rec) {
    selectedRecipient = rec;
    recipientIdInput.value = rec.recipient_id;
    document.getElementById('noRecipientBox').classList.add('hidden');
    document.getElementById('selectedRecipientBox').classList.remove('hidden');
    document.getElementById('selRecBg').textContent = rec.blood_group;
    document.getElementById('selRecName').textContent = `${rec.name} (${rec.age} yrs)`;
    document.getElementById('selRecMeta').textContent = `${rec.hospital_name || 'Direct / No Hospital'} · ${rec.phone}`;
    updateStockPreview();
}

function updateStockPreview() {
    if (!selectedRecipient) {
        previewEl.innerHTML = '<div class="text-center py-4 text-body-md text-light-on-surface-variant">Select a recipient on the left to check available stock for their blood group.</div>';
        return;
    }

    const bg = selectedRecipient.blood_group;
    const rawUnits = unitsInput.value.trim();
    const needed = rawUnits === '' ? NaN : parseInt(rawUnits, 10);
    const available = stockMap[bg] ?? 0;

    let statusBadge = '';
    let warnHtml = '';

    if (isNaN(needed) || needed <= 0) {
        statusBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-surface-container text-light-on-surface-variant font-label text-label-sm">Enter Units Needed</span>';
    } else if (available >= needed) {
        statusBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-success-container text-light-on-success-container font-label text-label-sm">Sufficient Stock</span>';
    } else {
        statusBadge = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-light-error-container text-light-on-error-container font-label text-label-sm">Insufficient Stock</span>';
        warnHtml = `<div class="mt-3 px-3 py-2 rounded bg-light-error-container text-light-on-error-container text-xs font-medium">Warning: Requested ${needed} unit(s) exceeds available stock (${available} unit(s)).</div>`;
    }

    previewEl.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <span class="inline-flex items-center justify-center px-3 py-1 rounded bg-light-primary-container text-light-on-primary-container font-headline text-title-md">${escapeHtml(bg)}</span>
            ${statusBadge}
        </div>
        <div class="flex items-center justify-between py-2.5 border-b border-light-outline-variant text-body-md">
            <span class="text-light-on-surface-variant">Available:</span>
            <strong class="text-light-secondary tabular-nums">${available} units</strong>
        </div>
        <div class="flex items-center justify-between py-2.5 text-body-md">
            <span class="text-light-on-surface-variant">Requested Units:</span>
            <strong class="text-light-secondary tabular-nums">${isNaN(needed) || needed <= 0 ? '—' : needed + ' unit(s)'}</strong>
        </div>
        ${warnHtml}
    `;
}

unitsInput.addEventListener('input', updateStockPreview);

// AJAX Quick Add Recipient inside drawer
document.getElementById('quickAddForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const errEl = document.getElementById('quickAddError');
    errEl.classList.add('hidden');

    const formData = new FormData(this);
    try {
        const res = await fetch('request_add.php?ajax=add_recipient', { method: 'POST', body: formData });
        const data = await res.json();
        if (!data.ok) {
            errEl.textContent = data.error || 'Could not add recipient.';
            errEl.classList.remove('hidden');
            return;
        }
        recipientsData.unshift(data.recipient);
        selectRecipient(data.recipient);
        this.reset();
        closeDrawer();
    } catch (err) {
        errEl.textContent = 'Network error while saving recipient.';
        errEl.classList.remove('hidden');
    }
});

document.getElementById('requestForm').addEventListener('submit', function (e) {
    if (!recipientIdInput.value) {
        e.preventDefault();
        openDrawer();
    }
});
</script>

<?php include "includes/footer.php"; ?>
