<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$msg = "";
$msgType = "success";

// Add Blood Camp
if (isset($_POST['save'])) {
    $campName  = trim($_POST['camp_name'] ?? '');
    $location  = trim($_POST['location'] ?? '');
    $campDate  = trim($_POST['camp_date'] ?? '');
    $organizer = trim($_POST['organizer'] ?? '');

    if ($campName === '' || $location === '' || $campDate === '') {
        $msg = "Camp name, location, and date are required.";
        $msgType = "error";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO blood_camp (camp_name, location, camp_date, organizer) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $campName, $location, $campDate, $organizer);
        mysqli_stmt_execute($stmt);
        $msg = "Blood camp '{$campName}' added successfully.";
        $msgType = "success";
    }
}

// Delete Blood Camp with FK check
if (isset($_POST['delete_id'])) {
    $delId = (int)$_POST['delete_id'];
    $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM donation WHERE camp_id=?");
    mysqli_stmt_bind_param($chk, "i", $delId);
    mysqli_stmt_execute($chk);
    $depCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['c'] ?? 0);

    if ($depCount > 0) {
        $msg = "Cannot delete camp #{$delId} because {$depCount} donation(s) are linked to this camp.";
        $msgType = "error";
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM blood_camp WHERE camp_id=?");
        mysqli_stmt_bind_param($del, "i", $delId);
        mysqli_stmt_execute($del);
        $msg = "Blood camp #{$delId} deleted successfully.";
        $msgType = "success";
    }
}

$camps = mysqli_query($conn, "SELECT * FROM blood_camp ORDER BY camp_date DESC, camp_id DESC");

$pageTitle = "Blood Camps";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Blood Camps</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Schedule and view blood donation camps.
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
            <span><?php echo e($msg); ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
<?php } ?>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
    <!-- Add Camp Form -->
    <div class="lg:col-span-4 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center gap-2">
            <span class="material-symbols-outlined text-light-primary text-[20px]" aria-hidden="true">campaign</span>
            <h2 class="font-headline text-headline-sm text-light-secondary">Add Blood Camp</h2>
        </div>
        <form method="post" class="p-5 space-y-4">
            <div>
                <label for="camp_name" class="block font-label text-label-md text-light-on-surface mb-1">Camp Name <span class="text-light-primary">*</span></label>
                <input type="text" id="camp_name" name="camp_name" required placeholder="e.g. Red Cross Mega Drive"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div>
                <label for="location" class="block font-label text-label-md text-light-on-surface mb-1">Location <span class="text-light-primary">*</span></label>
                <input type="text" id="location" name="location" required placeholder="e.g. Town Hall Ground"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div>
                <label for="camp_date" class="block font-label text-label-md text-light-on-surface mb-1">Camp Date <span class="text-light-primary">*</span></label>
                <input type="date" id="camp_date" name="camp_date" required value="<?php echo date('Y-m-d'); ?>"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <div>
                <label for="organizer" class="block font-label text-label-md text-light-on-surface mb-1">Organizer</label>
                <input type="text" id="organizer" name="organizer" placeholder="e.g. Lions Club / NSS"
                       class="w-full rounded bg-light-surface border border-light-outline-variant px-3 py-2 text-body-md text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            </div>
            <button type="submit" name="save" class="w-full inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
                <span>Add Blood Camp</span>
            </button>
        </form>
    </div>

    <!-- View Camps Table -->
    <div class="lg:col-span-8 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant">
            <h2 class="font-headline text-headline-sm text-light-secondary">Scheduled &amp; Past Camps</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Camp Name</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Organizer</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant text-body-md">
                    <?php if (mysqli_num_rows($camps) === 0) { ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-light-on-surface-variant">No blood camps added yet.</td>
                        </tr>
                    <?php } else {
                        while ($c = mysqli_fetch_assoc($camps)) { ?>
                        <tr class="hover:bg-light-surface-container-low/40">
                            <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$c['camp_id']; ?></td>
                            <td class="px-4 py-3 font-medium text-light-secondary"><?php echo e($c['camp_name']); ?></td>
                            <td class="px-4 py-3"><?php echo e($c['location']); ?></td>
                            <td class="px-4 py-3 text-body-sm text-light-on-surface-variant"><?php echo e($c['camp_date']); ?></td>
                            <td class="px-4 py-3 text-light-on-surface-variant"><?php echo e($c['organizer'] ?: '—'); ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" class="inline" onsubmit="return confirm('Delete this blood camp?');">
                                    <input type="hidden" name="delete_id" value="<?php echo (int)$c['camp_id']; ?>">
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-light-error-container text-light-on-error-container hover:bg-light-primary hover:text-white font-label text-label-sm transition-colors">
                                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">delete</span>
                                        <span>Delete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
