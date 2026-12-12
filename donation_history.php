<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$searchName   = trim($_GET['q'] ?? '');
$filterBg     = $_GET['blood_group'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 10;
$offset       = ($page - 1) * $perPage;

$where = " WHERE 1=1";
$types = "";
$params = [];

if ($searchName !== '') {
    $where .= " AND dn.name LIKE ?";
    $types .= "s";
    $params[] = "%" . $searchName . "%";
}
if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
    $where .= " AND dn.blood_group = ?";
    $types .= "s";
    $params[] = $filterBg;
}
if (in_array($filterStatus, ['Pending', 'Verified', 'Rejected'], true)) {
    $where .= " AND d.verification_status = ?";
    $types .= "s";
    $params[] = $filterStatus;
}

$migrationPending = false;
$totalRows = 0;
$totalPages = 1;
$history = false;

try {
    $cntSql = "SELECT COUNT(*) AS total FROM donation d JOIN donor dn ON d.donor_id = dn.donor_id" . $where;
    $cntStmt = mysqli_prepare($conn, $cntSql);
    if ($types !== "") {
        mysqli_stmt_bind_param($cntStmt, $types, ...$params);
    }
    mysqli_stmt_execute($cntStmt);
    $totalRows  = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt))['total'] ?? 0);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));

    $sql = "SELECT d.donation_id, d.donation_date, d.units_donated, d.verification_status, d.verified_at, d.remarks,
                   dn.donor_id, dn.name AS donor_name, dn.blood_group, dn.phone,
                   c.camp_name, c.location,
                   h.hospital_name AS verified_hospital
            FROM donation d
            JOIN donor dn ON d.donor_id = dn.donor_id
            LEFT JOIN blood_camp c ON d.camp_id = c.camp_id
            LEFT JOIN hospital h ON d.verified_by = h.hospital_id"
            . $where .
            " ORDER BY d.donation_id DESC LIMIT ? OFFSET ?";

    $stmt = mysqli_prepare($conn, $sql);
    $typesPage = $types . "ii";
    $paramsPage = array_merge($params, [$perPage, $offset]);
    mysqli_stmt_bind_param($stmt, $typesPage, ...$paramsPage);
    mysqli_stmt_execute($stmt);
    $history = mysqli_stmt_get_result($stmt);
} catch (Throwable $e) {
    $migrationPending = true;
    $fbWhere = " WHERE 1=1";
    $fbTypes = "";
    $fbParams = [];
    if ($searchName !== '') {
        $fbWhere .= " AND dn.name LIKE ?";
        $fbTypes .= "s";
        $fbParams[] = "%" . $searchName . "%";
    }
    if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
        $fbWhere .= " AND dn.blood_group = ?";
        $fbTypes .= "s";
        $fbParams[] = $filterBg;
    }

    $cntStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM donation d JOIN donor dn ON d.donor_id = dn.donor_id" . $fbWhere);
    if ($fbTypes !== "") {
        mysqli_stmt_bind_param($cntStmt, $fbTypes, ...$fbParams);
    }
    mysqli_stmt_execute($cntStmt);
    $totalRows  = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt))['total'] ?? 0);
    $totalPages = max(1, (int)ceil($totalRows / $perPage));

    $fbSql = "SELECT d.donation_id, d.donation_date, d.units_donated, 'Verified' AS verification_status, NULL AS verified_at, NULL AS remarks,
                     dn.donor_id, dn.name AS donor_name, dn.blood_group, dn.phone,
                     c.camp_name, c.location, NULL AS verified_hospital
              FROM donation d
              JOIN donor dn ON d.donor_id = dn.donor_id
              LEFT JOIN blood_camp c ON d.camp_id = c.camp_id"
              . $fbWhere .
              " ORDER BY d.donation_id DESC LIMIT ? OFFSET ?";
    $stmt = mysqli_prepare($conn, $fbSql);
    $fbTypesPage = $fbTypes . "ii";
    $fbParamsPage = array_merge($fbParams, [$perPage, $offset]);
    mysqli_stmt_bind_param($stmt, $fbTypesPage, ...$fbParamsPage);
    mysqli_stmt_execute($stmt);
    $history = mysqli_stmt_get_result($stmt);
}

$pageTitle = "Donation History";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Donation History</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Complete log of blood donations with hospital verification status.
        </p>
    </div>
    <a href="donor_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
        <span>Record New Donation</span>
    </a>
</section>

<?php if ($migrationPending) { ?>
    <div class="px-4 py-3 rounded-md border border-yellow-600/20 bg-light-warning-container text-light-on-warning-container flex flex-wrap items-center justify-between gap-2 text-body-md" role="alert">
        <span><strong>Notice:</strong> Verification columns are not in your database yet.</span>
        <a href="run_migration.php" class="px-3 py-1 rounded bg-light-secondary text-white font-label text-label-sm">Run Migration Now</a>
    </div>
<?php } ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
    <form method="get" class="px-5 py-4 border-b border-light-outline-variant flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?php echo e($searchName); ?>" placeholder="Search by donor name..."
                   class="w-full pl-9 pr-3 py-2 rounded bg-light-surface border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>

        <select name="blood_group" aria-label="Filter by blood group"
                class="rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary">
            <option value="">All Blood Groups</option>
            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g) {
                $sel = ($filterBg === $g) ? 'selected' : '';
                echo "<option value='{$g}' {$sel}>{$g}</option>";
            } ?>
        </select>

        <select name="status" aria-label="Filter by verification status"
                class="rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary">
            <option value="">All Statuses</option>
            <?php foreach (['Pending','Verified','Rejected'] as $st) {
                $sel = ($filterStatus === $st) ? 'selected' : '';
                echo "<option value='{$st}' {$sel}>{$st}</option>";
            } ?>
        </select>

        <button type="submit" class="px-4 py-2 rounded bg-light-secondary text-light-on-secondary font-label text-label-lg hover:opacity-95">
            Filter
        </button>
        <?php if ($searchName !== '' || $filterBg !== '' || $filterStatus !== '') { ?>
            <a href="donation_history.php" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-md text-light-on-surface-variant">
                Reset
            </a>
        <?php } ?>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Donor Name</th>
                    <th class="px-4 py-3">Group / Units</th>
                    <th class="px-4 py-3">Date &amp; Camp</th>
                    <th class="px-4 py-3">Verification</th>
                    <th class="px-4 py-3">Verified By / Remarks</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant text-body-md">
                <?php if (mysqli_num_rows($history) === 0) { ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-light-on-surface-variant">No donation records found.</td>
                    </tr>
                <?php } else {
                    while ($row = mysqli_fetch_assoc($history)) {
                        $vst = $row['verification_status'] ?? 'Pending';
                        $vBadge = $vst === 'Verified'
                            ? 'bg-light-success-container text-light-on-success-container'
                            : ($vst === 'Rejected'
                                ? 'bg-light-error-container text-light-on-error-container'
                                : 'bg-light-warning-container text-light-on-warning-container');
                ?>
                    <tr class="hover:bg-light-surface-container-low/40">
                        <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$row['donation_id']; ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-light-secondary"><?php echo e($row['donor_name']); ?></div>
                            <div class="text-body-sm text-light-on-surface-variant font-mono"><?php echo e($row['phone']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm mr-1">
                                <?php echo e($row['blood_group']); ?>
                            </span>
                            <span class="tabular-nums font-medium"><?php echo (int)$row['units_donated']; ?> unit(s)</span>
                        </td>
                        <td class="px-4 py-3 text-body-sm">
                            <div class="text-light-secondary"><?php echo e($row['donation_date']); ?></div>
                            <div class="text-light-on-surface-variant"><?php echo e($row['camp_name'] ?: 'Direct Walk-in'); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?php echo $vBadge; ?> font-label text-label-sm">
                                <?php echo e($vst); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-body-sm text-light-on-surface-variant">
                            <div><?php echo e($row['verified_hospital'] ?: 'Awaiting hospital'); ?></div>
                            <?php if (!empty($row['remarks'])) { ?>
                                <div class="text-xs italic"><?php echo e($row['remarks']); ?></div>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1) { ?>
        <div class="px-5 py-3 border-t border-light-outline-variant flex items-center justify-between text-body-sm">
            <span class="text-light-on-surface-variant">Page <?php echo $page; ?> of <?php echo $totalPages; ?> (<?php echo $totalRows; ?> donations)</span>
            <div class="flex items-center gap-1">
                <?php for ($p = 1; $p <= $totalPages; $p++) {
                    $qs = http_build_query(['q' => $searchName, 'blood_group' => $filterBg, 'status' => $filterStatus, 'page' => $p]);
                    $activeCls = $p === $page ? 'bg-light-primary text-white' : 'border border-light-outline-variant bg-light-surface text-light-secondary hover:bg-light-surface-container-low';
                    echo "<a href='donation_history.php?{$qs}' class='px-2.5 py-1 rounded font-label text-label-sm {$activeCls}'>{$p}</a>";
                } ?>
            </div>
        </div>
    <?php } ?>
</section>

<?php include "includes/footer.php"; ?>
