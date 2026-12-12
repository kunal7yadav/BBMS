<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";
$msg = "";
$msgType = "success";

if (isset($_POST['approve'])) {
    $id = (int)$_POST['request_id'];

    // Atomic transaction: lock request row, deduct blood_stock if sufficient, mark Approved
    mysqli_begin_transaction($conn);
    try {
        $q = mysqli_prepare($conn, "SELECT blood_group, units_needed, status FROM blood_request WHERE request_id=? FOR UPDATE");
        mysqli_stmt_bind_param($q, "i", $id);
        mysqli_stmt_execute($q);
        $req = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

        if ($req && $req['status'] == 'Pending') {
            $u = mysqli_prepare($conn, "UPDATE blood_stock SET units_available = units_available - ? WHERE blood_group = ? AND units_available >= ?");
            mysqli_stmt_bind_param($u, "isi", $req['units_needed'], $req['blood_group'], $req['units_needed']);
            mysqli_stmt_execute($u);

            if (mysqli_stmt_affected_rows($u) > 0) {
                $a = mysqli_prepare($conn, "UPDATE blood_request SET status='Approved' WHERE request_id=?");
                mysqli_stmt_bind_param($a, "i", $id);
                if (!mysqli_stmt_execute($a)) {
                    throw new Exception("Status update failed.");
                }
                mysqli_commit($conn);
                $msg = "Request #{$id} approved and {$req['units_needed']} unit(s) of {$req['blood_group']} deducted from stock.";
                $msgType = "success";
            } else {
                mysqli_rollback($conn);
                $msg = "Insufficient {$req['blood_group']} stock to approve Request #{$id}.";
                $msgType = "error";
            }
        } else {
            mysqli_rollback($conn);
        }
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $msg = "Approval transaction failed and was rolled back.";
        $msgType = "error";
    }
}

if (isset($_POST['reject'])) {
    $id = (int)$_POST['request_id'];
    $r = mysqli_prepare($conn, "UPDATE blood_request SET status='Rejected' WHERE request_id=? AND status='Pending'");
    mysqli_stmt_bind_param($r, "i", $id);
    mysqli_stmt_execute($r);
    $msg = "Request #{$id} has been rejected.";
    $msgType = "warning";
}

// Filters & Pagination
$filterStatus = $_GET['status'] ?? '';
$filterBg     = $_GET['blood_group'] ?? '';
$searchName   = trim($_GET['q'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 10;
$offset       = ($page - 1) * $perPage;

$where = " WHERE 1=1";
$types = "";
$params = [];

if (in_array($filterStatus, ['Pending', 'Approved', 'Rejected'], true)) {
    $where .= " AND status = ?";
    $types .= "s";
    $params[] = $filterStatus;
}
if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
    $where .= " AND blood_group = ?";
    $types .= "s";
    $params[] = $filterBg;
}
if ($searchName !== '') {
    $where .= " AND recipient_name LIKE ?";
    $types .= "s";
    $params[] = "%" . $searchName . "%";
}

$migrationPending = false;
$totalRows = 0;
$totalPages = 1;
$list = false;

try {
    $cntStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM v_blood_requests" . $where);
    if ($types !== "") {
        mysqli_stmt_bind_param($cntStmt, $types, ...$params);
    }
    mysqli_stmt_execute($cntStmt);
    $totalRows  = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt))['total'] ?? 0);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));

    // Sort Pending requests first, then Emergency -> Urgent -> Normal
    $sql = "SELECT request_id, recipient_name, hospital_name, blood_group, units_needed, urgency, required_by, reason, request_date, status
            FROM v_blood_requests"
            . $where .
            " ORDER BY (status = 'Pending') DESC, FIELD(urgency, 'Emergency', 'Urgent', 'Normal') ASC, request_id DESC LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $sql);
    $typesPage = $types . "ii";
    $paramsPage = array_merge($params, [$perPage, $offset]);
    mysqli_stmt_bind_param($stmt, $typesPage, ...$paramsPage);
    mysqli_stmt_execute($stmt);
    $list = mysqli_stmt_get_result($stmt);
} catch (Throwable $e) {
    // Fallback if Phase 2 migration.sql has not been run yet
    $migrationPending = true;
    $fbWhere = " WHERE 1=1";
    $fbTypes = "";
    $fbParams = [];
    if (in_array($filterStatus, ['Pending', 'Approved', 'Rejected'], true)) {
        $fbWhere .= " AND b.status = ?";
        $fbTypes .= "s";
        $fbParams[] = $filterStatus;
    }
    if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
        $fbWhere .= " AND b.blood_group = ?";
        $fbTypes .= "s";
        $fbParams[] = $filterBg;
    }
    if ($searchName !== '') {
        $fbWhere .= " AND r.name LIKE ?";
        $fbTypes .= "s";
        $fbParams[] = "%" . $searchName . "%";
    }

    $cntStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM blood_request b JOIN recipient r ON b.recipient_id = r.recipient_id" . $fbWhere);
    if ($fbTypes !== "") {
        mysqli_stmt_bind_param($cntStmt, $fbTypes, ...$fbParams);
    }
    mysqli_stmt_execute($cntStmt);
    $totalRows  = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt))['total'] ?? 0);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));

    $fbSql = "SELECT b.request_id, r.name AS recipient_name, h.hospital_name, b.blood_group, b.units_needed,
                     'Normal' AS urgency, NULL AS required_by, NULL AS reason, b.request_date, b.status
              FROM blood_request b
              JOIN recipient r ON b.recipient_id = r.recipient_id
              LEFT JOIN hospital h ON r.hospital_id = h.hospital_id"
              . $fbWhere .
              " ORDER BY (b.status = 'Pending') DESC, b.request_id DESC LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $fbSql);
    $fbTypesPage = $fbTypes . "ii";
    $fbParamsPage = array_merge($fbParams, [$perPage, $offset]);
    mysqli_stmt_bind_param($stmt, $fbTypesPage, ...$fbParamsPage);
    mysqli_stmt_execute($stmt);
    $list = mysqli_stmt_get_result($stmt);
}

$pageTitle = "Blood Requests";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Blood Requests</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Pending requests sorted by urgency (Emergency &rarr; Urgent &rarr; Normal).
        </p>
    </div>
    <a href="request_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        <span>New Request</span>
    </a>
</section>

<?php if ($migrationPending) { ?>
    <div class="px-4 py-3 rounded-md border border-yellow-600/20 bg-light-warning-container text-light-on-warning-container flex flex-wrap items-center justify-between gap-2 text-body-md" role="alert">
        <span><strong>Notice:</strong> Phase 2 database columns (<code>urgency</code>, <code>required_by</code>, <code>reason</code>) are not in your database yet.</span>
        <a href="run_migration.php" class="px-3 py-1 rounded bg-light-secondary text-white font-label text-label-sm">Run Migration Now</a>
    </div>
<?php } ?>

<?php if ($msg != "") {
    $alertClass = $msgType === 'success'
        ? 'bg-light-success-container text-light-on-success-container border-light-success/20'
        : ($msgType === 'error'
            ? 'bg-light-error-container text-light-on-error-container border-light-error/20'
            : 'bg-light-warning-container text-light-on-warning-container border-light-warning/20');
    $alertIcon = $msgType === 'success' ? 'check_circle' : ($msgType === 'error' ? 'error' : 'info');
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

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
    <form method="get" class="px-5 py-4 border-b border-light-outline-variant flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?php echo e($searchName); ?>" placeholder="Search recipient..."
                   class="w-full pl-9 pr-3 py-2 rounded bg-light-surface border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:border-light-primary">
        </div>

        <select name="blood_group" aria-label="Filter by blood group" class="rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md">
            <option value="">All Groups</option>
            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g) {
                $sel = ($filterBg === $g) ? 'selected' : '';
                echo "<option value='{$g}' {$sel}>{$g}</option>";
            } ?>
        </select>

        <select name="status" aria-label="Filter by status" class="rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md">
            <option value="">All Statuses</option>
            <?php foreach (['Pending','Approved','Rejected'] as $st) {
                $sel = ($filterStatus === $st) ? 'selected' : '';
                echo "<option value='{$st}' {$sel}>{$st}</option>";
            } ?>
        </select>

        <button type="submit" class="px-4 py-2 rounded bg-light-secondary text-white font-label text-label-lg hover:opacity-95">Filter</button>
        <?php if ($searchName !== '' || $filterBg !== '' || $filterStatus !== '') { ?>
            <a href="request_list.php" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface font-label text-label-md text-light-on-surface-variant">Reset</a>
        <?php } ?>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Recipient / Hospital</th>
                    <th class="px-4 py-3">Group / Units</th>
                    <th class="px-4 py-3">Urgency</th>
                    <th class="px-4 py-3">Required By</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant text-body-md">
                <?php if (mysqli_num_rows($list) === 0) { ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-light-on-surface-variant">No blood requests found.</td>
                    </tr>
                <?php } else {
                    while ($row = mysqli_fetch_assoc($list)) {
                        $status = $row['status'];
                        $badgeClass = $status === 'Approved'
                            ? 'bg-light-success-container text-light-on-success-container'
                            : ($status === 'Rejected'
                                ? 'bg-light-error-container text-light-on-error-container'
                                : 'bg-light-warning-container text-light-on-warning-container');

                        $urg = $row['urgency'] ?? 'Normal';
                        $urgClass = $urg === 'Emergency'
                            ? 'bg-light-primary text-white'
                            : ($urg === 'Urgent'
                                ? 'bg-light-warning-container text-light-on-warning-container'
                                : 'bg-light-surface-container-low text-light-on-surface-variant');
                ?>
                    <tr class="hover:bg-light-surface-container-low/40">
                        <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$row['request_id']; ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-light-secondary"><?php echo e($row['recipient_name']); ?></div>
                            <div class="text-body-sm text-light-on-surface-variant">
                                <?php echo e($row['hospital_name'] ?: 'Direct'); ?>
                                <?php if (!empty($row['reason'])) { echo ' &middot; ' . e($row['reason']); } ?>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm mr-1">
                                <?php echo e($row['blood_group']); ?>
                            </span>
                            <span class="tabular-nums font-medium"><?php echo (int)$row['units_needed']; ?> u</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?php echo $urgClass; ?> font-label text-label-sm">
                                <?php echo e($urg); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-body-sm text-light-on-surface-variant">
                            <div><?php echo e($row['required_by'] ?: 'Flexible'); ?></div>
                            <div class="text-xs">Req: <?php echo e($row['request_date']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?php echo $badgeClass; ?> font-label text-label-sm">
                                <?php echo e($status); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <?php if ($status == 'Pending') { ?>
                                <form method="post" class="inline-flex items-center gap-1.5">
                                    <input type="hidden" name="request_id" value="<?php echo (int)$row['request_id']; ?>">
                                    <button type="submit" name="approve" class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-light-success text-white font-label text-label-sm hover:opacity-90">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">check</span>
                                        <span>Approve</span>
                                    </button>
                                    <button type="submit" name="reject" onclick="return confirm('Reject this blood request?');" class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-light-outline-variant bg-light-surface text-light-on-surface-variant font-label text-label-sm hover:bg-light-surface-container-low">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">close</span>
                                        <span>Reject</span>
                                    </button>
                                </form>
                            <?php } else { ?>
                                <span class="text-body-sm text-light-on-surface-variant">Completed</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1) { ?>
        <div class="px-5 py-3 border-t border-light-outline-variant flex items-center justify-between text-body-sm">
            <span class="text-light-on-surface-variant">Page <?php echo $page; ?> of <?php echo $totalPages; ?> (<?php echo $totalRows; ?> requests)</span>
            <div class="flex items-center gap-1">
                <?php for ($p = 1; $p <= $totalPages; $p++) {
                    $qs = http_build_query(['q' => $searchName, 'blood_group' => $filterBg, 'status' => $filterStatus, 'page' => $p]);
                    $activeCls = $p === $page ? 'bg-light-primary text-white' : 'border border-light-outline-variant bg-light-surface text-light-secondary hover:bg-light-surface-container-low';
                    echo "<a href='request_list.php?{$qs}' class='px-2.5 py-1 rounded font-label text-label-sm {$activeCls}'>{$p}</a>";
                } ?>
            </div>
        </div>
    <?php } ?>
</section>

<?php include "includes/footer.php"; ?>
