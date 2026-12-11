<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$searchName = trim($_GET['q'] ?? '');
$filterBg   = $_GET['blood_group'] ?? '';

$sql = "SELECT d.donation_id, d.donation_date, d.units_donated,
               dn.donor_id, dn.name AS donor_name, dn.blood_group, dn.phone,
               c.camp_name, c.location
        FROM donation d
        JOIN donor dn ON d.donor_id = dn.donor_id
        LEFT JOIN blood_camp c ON d.camp_id = c.camp_id
        WHERE 1=1";
$types = "";
$params = [];

if ($searchName !== '') {
    $sql .= " AND dn.name LIKE ?";
    $types .= "s";
    $params[] = "%" . $searchName . "%";
}
if ($filterBg !== '' && is_valid_blood_group($filterBg)) {
    $sql .= " AND dn.blood_group = ?";
    $types .= "s";
    $params[] = $filterBg;
}
$sql .= " ORDER BY d.donation_id DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$history = mysqli_stmt_get_result($stmt);

$pageTitle = "Donation History";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Donation History</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Complete log of blood donations joined with donor and camp details.
        </p>
    </div>
    <a href="donor_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-xs px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
        <span>Record New Donation</span>
    </a>
</section>

<section class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
    <form method="get" class="px-5 py-4 border-b border-light-outline-variant flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?php echo e($searchName); ?>" placeholder="Search by donor name..."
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
            <a href="donation_history.php" class="px-3 py-2 rounded border border-light-outline-variant bg-light-surface hover:bg-light-surface-container-low font-label text-label-md text-light-on-surface-variant">
                Reset
            </a>
        <?php } ?>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                    <th class="px-4 py-3">Donation ID</th>
                    <th class="px-4 py-3">Donor Name</th>
                    <th class="px-4 py-3">Blood Group</th>
                    <th class="px-4 py-3">Units Donated</th>
                    <th class="px-4 py-3">Donation Date</th>
                    <th class="px-4 py-3">Camp / Source</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-outline-variant text-body-md">
                <?php if (mysqli_num_rows($history) === 0) { ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-light-on-surface-variant">No donation records found.</td>
                    </tr>
                <?php } else {
                    while ($row = mysqli_fetch_assoc($history)) { ?>
                    <tr class="hover:bg-light-surface-container-low/40">
                        <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$row['donation_id']; ?></td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-light-secondary"><?php echo e($row['donor_name']); ?></div>
                            <div class="text-body-sm text-light-on-surface-variant font-mono"><?php echo e($row['phone']); ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
                                <?php echo e($row['blood_group']); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 tabular-nums font-medium"><?php echo (int)$row['units_donated']; ?> unit(s)</td>
                        <td class="px-4 py-3 text-body-sm text-light-on-surface-variant"><?php echo e($row['donation_date']); ?></td>
                        <td class="px-4 py-3 text-body-sm">
                            <?php if (!empty($row['camp_name'])) { ?>
                                <div class="font-medium text-light-secondary"><?php echo e($row['camp_name']); ?></div>
                                <div class="text-light-on-surface-variant"><?php echo e($row['location']); ?></div>
                            <?php } else { ?>
                                <span class="text-light-on-surface-variant">Direct Walk-in</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } } ?>
            </tbody>
        </table>
    </div>
</section>

<?php include "includes/footer.php"; ?>
