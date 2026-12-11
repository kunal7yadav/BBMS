<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
$msg = "";
$msgType = "success";

if (isset($_POST['approve'])) {
    $id = (int)$_POST['request_id'];

    // Use a database transaction so stock deduction and status update happen atomically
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

// Query using the SQL VIEW v_blood_requests (created in changes.sql)
$list = mysqli_query($conn, "SELECT request_id, recipient_name, hospital_name, blood_group, units_needed, request_date, status
                             FROM v_blood_requests
                             ORDER BY request_id DESC");

$pageTitle = "Blood Requests";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Blood Requests</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Review, approve, or reject incoming blood requests from recipients.
        </p>
    </div>
    <a href="request_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        <span>New Request</span>
    </a>
</section>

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
            <span><?php echo htmlspecialchars($msg); ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
<?php } ?>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
    <div class="px-5 py-4 border-b border-light-outline-variant flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded border border-light-outline-variant overflow-hidden bg-light-surface">
            <button type="button" class="filter-btn px-3 py-1.5 font-label text-label-md bg-light-primary text-light-on-primary" data-status="ALL">All</button>
            <button type="button" class="filter-btn px-3 py-1.5 font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container-low" data-status="Pending">Pending</button>
            <button type="button" class="filter-btn px-3 py-1.5 font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container-low" data-status="Approved">Approved</button>
            <button type="button" class="filter-btn px-3 py-1.5 font-label text-label-md text-light-on-surface-variant hover:bg-light-surface-container-low" data-status="Rejected">Rejected</button>
        </div>

        <div class="relative w-full sm:w-64">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input type="search" id="requestSearch" placeholder="Search recipient or group..."
                   class="w-full pl-9 pr-3 py-1.5 rounded bg-light-surface border border-light-outline-variant text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="requestsTable">
            <thead>
                <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Recipient</th>
                    <th class="px-4 py-3">Blood Group</th>
                    <th class="px-4 py-3">Units</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant text-body-md">
                <?php if (mysqli_num_rows($list) === 0) { ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-light-on-surface-variant">
                            No blood requests found.
                        </td>
                    </tr>
                <?php } else {
                    while ($row = mysqli_fetch_assoc($list)) {
                        $status = $row['status'];
                        $badgeClass = $status === 'Approved'
                            ? 'bg-light-success-container text-light-on-success-container'
                            : ($status === 'Rejected'
                                ? 'bg-light-surface-container text-light-on-surface-variant'
                                : 'bg-light-warning-container text-light-on-warning-container');
                ?>
                    <tr data-status="<?php echo htmlspecialchars($status); ?>" class="hover:bg-light-surface-container-low/40">
                        <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$row['request_id']; ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-light-secondary"><?php echo htmlspecialchars($row['recipient_name']); ?></div>
                            <?php if (!empty($row['hospital_name'])) { ?>
                                <div class="text-body-sm text-light-on-surface-variant"><?php echo htmlspecialchars($row['hospital_name']); ?></div>
                            <?php } ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
                                <?php echo htmlspecialchars($row['blood_group']); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 tabular-nums"><?php echo (int)$row['units_needed']; ?> unit(s)</td>
                        <td class="px-4 py-3 text-body-sm text-light-on-surface-variant"><?php echo htmlspecialchars($row['request_date']); ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?php echo $badgeClass; ?> font-label text-label-sm">
                                <?php echo htmlspecialchars($status); ?>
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
                                    <button type="submit" name="reject" class="inline-flex items-center gap-1 px-2.5 py-1 rounded border border-light-outline-variant bg-light-surface text-light-on-surface-variant font-label text-label-sm hover:bg-light-surface-container-low">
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
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterButtons = document.querySelectorAll('.filter-btn');
    const searchInput = document.getElementById('requestSearch');
    const rows = document.querySelectorAll('#requestsTable tbody tr[data-status]');
    let activeStatus = 'ALL';

    function applyFilters() {
        const q = searchInput.value.trim().toLowerCase();
        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const text = row.textContent.toLowerCase();
            const matchesStatus = activeStatus === 'ALL' || status === activeStatus;
            const matchesSearch = q === '' || text.includes(q);
            row.style.display = (matchesStatus && matchesSearch) ? '' : 'none';
        });
    }

    filterButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            filterButtons.forEach(b => {
                b.classList.remove('bg-light-primary', 'text-light-on-primary');
                b.classList.add('text-light-on-surface-variant');
            });
            this.classList.remove('text-light-on-surface-variant');
            this.classList.add('bg-light-primary', 'text-light-on-primary');
            activeStatus = this.getAttribute('data-status');
            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);
});
</script>

<?php include "includes/footer.php"; ?>
