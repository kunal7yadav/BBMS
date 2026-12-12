<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$msg = "";
$msgType = "success";

// Handle Delete with foreign key dependency check
if (isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];

    $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM donation WHERE donor_id=?");
    mysqli_stmt_bind_param($chk, "i", $delId);
    mysqli_stmt_execute($chk);
    $depCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['c'] ?? 0);

    if ($depCount > 0) {
        $msg = "Cannot delete donor #{$delId} because {$depCount} donation record(s) depend on this donor.";
        $msgType = "error";
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM donor WHERE donor_id=?");
        mysqli_stmt_bind_param($del, "i", $delId);
        if (mysqli_stmt_execute($del)) {
            $msg = "Donor #{$delId} deleted successfully.";
            $msgType = "success";
        } else {
            $msg = "Unable to delete donor #{$delId}.";
            $msgType = "error";
        }
    }
}

// Search, filter by blood group, filter by verification status, and pagination
$searchName   = trim($_GET['q'] ?? '');
$filterBg     = $_GET['blood_group'] ?? '';
$filterVerify = $_GET['verified'] ?? '';
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 10;
$offset       = ($page - 1) * $perPage;

$where = " WHERE 1=1";
$types = "";
$params = [];

if ($searchName !== '') {
    $where .= " AND name LIKE ?";
    $types .= "s";
    $params[] = "%" . $searchName . "%";
}
if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
    $where .= " AND blood_group = ?";
    $types .= "s";
    $params[] = $filterBg;
}
if ($filterVerify === '1' || $filterVerify === '0') {
    $where .= " AND is_verified = ?";
    $types .= "i";
    $params[] = (int)$filterVerify;
}

// Count total matching rows for pagination
$cntStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM donor" . $where);
if ($types !== "") {
    mysqli_stmt_bind_param($cntStmt, $types, ...$params);
}
mysqli_stmt_execute($cntStmt);
$totalRows  = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt))['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$sql = "SELECT * FROM donor" . $where . " ORDER BY donor_id DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
$typesPage = $types . "ii";
$paramsPage = array_merge($params, [$perPage, $offset]);
mysqli_stmt_bind_param($stmt, $typesPage, ...$paramsPage);
mysqli_stmt_execute($stmt);
$donors = mysqli_stmt_get_result($stmt);

$pageTitle = "Donors";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Donors List</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Search, filter, edit, or check hospital verification status of registered donors.
        </p>
    </div>
    <a href="donor_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
        <span>Add Donor</span>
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

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
    <form method="get" class="px-5 py-4 border-b border-light-outline-variant flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?php echo e($searchName); ?>" placeholder="Search donor by name..."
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

        <select name="verified" aria-label="Filter by verification status"
                class="rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary">
            <option value="">All Statuses</option>
            <option value="1" <?php echo $filterVerify === '1' ? 'selected' : ''; ?>>Verified</option>
            <option value="0" <?php echo $filterVerify === '0' ? 'selected' : ''; ?>>Pending</option>
        </select>

        <button type="submit" class="px-4 py-2 rounded bg-light-secondary text-light-on-secondary font-label text-label-lg hover:opacity-95">
            Filter
        </button>
        <?php if ($searchName !== '' || $filterBg !== '' || $filterVerify !== '') { ?>
            <a href="donor_list.php" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-md text-light-on-surface-variant">
                Reset
            </a>
        <?php } ?>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Age / Gender</th>
                    <th class="px-4 py-3">Blood Group</th>
                    <th class="px-4 py-3">Phone</th>
                    <th class="px-4 py-3">Verification</th>
                    <th class="px-4 py-3">Last Donation</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant text-body-md">
                <?php if (mysqli_num_rows($donors) === 0) { ?>
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-light-on-surface-variant">No donors found matching your search.</td>
                    </tr>
                <?php } else {
                    while ($d = mysqli_fetch_assoc($donors)) {
                        $isVer = (int)($d['is_verified'] ?? 0) === 1;
                        $verClass = $isVer ? 'bg-light-success-container text-light-on-success-container' : 'bg-light-warning-container text-light-on-warning-container';
                        $verLabel = $isVer ? 'Verified' : 'Pending';
                ?>
                    <tr class="hover:bg-light-surface-container-low/40">
                        <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$d['donor_id']; ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-light-secondary"><?php echo e($d['name']); ?></div>
                            <?php if (!empty($d['address'])) { ?>
                                <div class="text-body-sm text-light-on-surface-variant"><?php echo e($d['address']); ?></div>
                            <?php } ?>
                        </td>
                        <td class="px-4 py-3 text-light-on-surface-variant"><?php echo (int)$d['age']; ?> yrs &middot; <?php echo e($d['gender']); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
                                <?php echo e($d['blood_group']); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-mono-sm"><?php echo e($d['phone']); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?php echo $verClass; ?> font-label text-label-sm">
                                <?php echo $verLabel; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-body-sm text-light-on-surface-variant"><?php echo e($d['last_donation_date'] ?: '—'); ?></td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="donor_edit.php?id=<?php echo (int)$d['donor_id']; ?>" class="nav-transition inline-flex items-center gap-1 px-2.5 py-1 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-sm text-light-secondary">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">edit</span>
                                    <span>Edit</span>
                                </a>
                                <form method="post" class="inline" onsubmit="return confirm('Are you sure you want to delete this donor?');">
                                    <input type="hidden" name="delete_id" value="<?php echo (int)$d['donor_id']; ?>">
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-light-error-container text-light-on-error-container hover:bg-light-primary hover:text-white font-label text-label-sm transition-colors">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete</span>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1) { ?>
        <div class="px-5 py-3 border-t border-light-outline-variant flex items-center justify-between text-body-sm">
            <span class="text-light-on-surface-variant">Page <?php echo $page; ?> of <?php echo $totalPages; ?> (<?php echo $totalRows; ?> donors)</span>
            <div class="flex items-center gap-1">
                <?php for ($p = 1; $p <= $totalPages; $p++) {
                    $qs = http_build_query(['q' => $searchName, 'blood_group' => $filterBg, 'verified' => $filterVerify, 'page' => $p]);
                    $activeCls = $p === $page ? 'bg-light-primary text-white' : 'border border-light-outline-variant bg-light-surface text-light-secondary hover:bg-light-surface-container-low';
                    echo "<a href='donor_list.php?{$qs}' class='px-2.5 py-1 rounded font-label text-label-sm {$activeCls}'>{$p}</a>";
                } ?>
            </div>
        </div>
    <?php } ?>
</section>

<?php include "includes/footer.php"; ?>
