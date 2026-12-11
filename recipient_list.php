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

    // Check if blood_request records depend on this recipient
    $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM blood_request WHERE recipient_id=?");
    mysqli_stmt_bind_param($chk, "i", $delId);
    mysqli_stmt_execute($chk);
    $depCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['c'] ?? 0);

    if ($depCount > 0) {
        $msg = "Cannot delete recipient #{$delId} because {$depCount} blood request(s) depend on this recipient.";
        $msgType = "error";
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM recipient WHERE recipient_id=?");
        mysqli_stmt_bind_param($del, "i", $delId);
        if (mysqli_stmt_execute($del)) {
            $msg = "Recipient #{$delId} deleted successfully.";
            $msgType = "success";
        } else {
            $msg = "Unable to delete recipient #{$delId}.";
            $msgType = "error";
        }
    }
}

// Search by name and filter by blood group
$searchName = trim($_GET['q'] ?? '');
$filterBg   = $_GET['blood_group'] ?? '';

$sql = "SELECT r.*, h.hospital_name
        FROM recipient r
        LEFT JOIN hospital h ON r.hospital_id = h.hospital_id
        WHERE 1=1";
$types = "";
$params = [];

if ($searchName !== '') {
    $sql .= " AND r.name LIKE ?";
    $types .= "s";
    $params[] = "%" . $searchName . "%";
}
if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
    $sql .= " AND r.blood_group = ?";
    $types .= "s";
    $params[] = $filterBg;
}
$sql .= " ORDER BY r.recipient_id DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$recipients = mysqli_stmt_get_result($stmt);

$pageTitle = "Recipients";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Recipients List</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Search, filter, edit, or manage registered blood recipients.
        </p>
    </div>
    <a href="recipient_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">group_add</span>
        <span>Add Recipient</span>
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
    <!-- Search & Filter Bar -->
    <form method="get" class="px-5 py-4 border-b border-light-outline-variant flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?php echo e($searchName); ?>" placeholder="Search recipient by name..."
                   class="w-full pl-9 pr-3 py-2 rounded bg-light-surface border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>

        <select name="blood_group" aria-label="Filter by blood group"
                class="rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            <option value="">All Blood Groups</option>
            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $g) {
                $sel = ($filterBg === $g) ? 'selected' : '';
                echo "<option value='{$g}' {$sel}>{$g}</option>";
            } ?>
        </select>

        <button type="submit" class="px-4 py-2 rounded bg-light-secondary text-light-on-secondary font-label text-label-lg hover:opacity-95">
            Filter
        </button>
        <?php if ($searchName !== '' || $filterBg !== '') { ?>
            <a href="recipient_list.php" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-md text-light-on-surface-variant">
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
                    <th class="px-4 py-3">Hospital / Reason</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant text-body-md">
                <?php if (mysqli_num_rows($recipients) === 0) { ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-light-on-surface-variant">No recipients found matching your search.</td>
                    </tr>
                <?php } else {
                    while ($r = mysqli_fetch_assoc($recipients)) { ?>
                    <tr class="hover:bg-light-surface-container-low/40">
                        <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$r['recipient_id']; ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-light-secondary"><?php echo e($r['name']); ?></div>
                            <?php if (!empty($r['address'])) { ?>
                                <div class="text-body-sm text-light-on-surface-variant"><?php echo e($r['address']); ?></div>
                            <?php } ?>
                        </td>
                        <td class="px-4 py-3 text-light-on-surface-variant"><?php echo (int)$r['age']; ?> yrs &middot; <?php echo e($r['gender']); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
                                <?php echo e($r['blood_group']); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-mono-sm"><?php echo e($r['phone']); ?></td>
                        <td class="px-4 py-3 text-body-sm text-light-on-surface-variant">
                            <div><?php echo e($r['hospital_name'] ?: 'Direct / Unspecified'); ?></div>
                            <?php if (!empty($r['disease'])) { ?>
                                <div class="text-light-secondary"><?php echo e($r['disease']); ?></div>
                            <?php } ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="recipient_edit.php?id=<?php echo (int)$r['recipient_id']; ?>" class="nav-transition inline-flex items-center gap-1 px-2.5 py-1 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-sm text-light-secondary">
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">edit</span>
                                    <span>Edit</span>
                                </a>
                                <form method="post" class="inline" onsubmit="return confirm('Are you sure you want to delete this recipient?');">
                                    <input type="hidden" name="delete_id" value="<?php echo (int)$r['recipient_id']; ?>">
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
</section>

<?php include "includes/footer.php"; ?>
