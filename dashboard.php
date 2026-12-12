<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";

$stockRows = [];
$chartLabels = [];
$chartValues = [];
$chartColors = [];
$totalUnits = 0;
$lowStockGroups = [];

$result = mysqli_query($conn, "SELECT * FROM blood_stock ORDER BY blood_group");
while ($row = mysqli_fetch_assoc($result)) {
    $units = (int)$row['units_available'];
    $bg = $row['blood_group'];
    $totalUnits += $units;

    if ($units < 3) {
        $lowStockGroups[] = $bg;
    }

    $stockRows[] = $row;
    $chartLabels[] = $bg;
    $chartValues[] = $units;
    $chartColors[] = ($units < 3) ? '#C62828' : '#172554';
}

$donorCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM donor"))['c'] ?? 0);
$recipientCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM recipient"))['c'] ?? 0);
$pendingVerifCount = 0;
try {
    $pendingVerifCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM donation WHERE verification_status='Pending'"))['c'] ?? 0);
} catch (Throwable $e) {}
$pendingCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM blood_request WHERE status='Pending'"))['c'] ?? 0);

$recentRequests = mysqli_query($conn, "SELECT b.request_id, r.name, b.blood_group, b.units_needed, b.request_date, b.status
                                       FROM blood_request b
                                       JOIN recipient r ON b.recipient_id = r.recipient_id
                                       ORDER BY b.request_id DESC
                                       LIMIT 5");

$pageTitle = "Blood Inventory";
include "includes/header.php";
?>

<!-- Page Header & Quick Actions -->
<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Blood Inventory</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Current refrigerated unit stock by ABO/Rh blood group across all storage units.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-gutter-sm">
        <select id="inventory-status-filter" name="stock_filter" aria-label="Filter blood groups by stock level" class="rounded bg-light-surface-container-lowest border border-light-outline-variant px-3 py-2 font-label text-label-lg text-light-on-surface focus:outline-none focus:border-light-primary focus:ring-1 focus:ring-light-primary">
            <option value="all">All Stock Levels</option>
            <option value="Optimal">Optimal (&ge; 10)</option>
            <option value="Low Stock">Moderate (3–9)</option>
            <option value="Critical">Low Stock Alert (&lt; 3)</option>
        </select>
        <a href="donor_add.php" class="nav-transition inline-flex items-center justify-center gap-gutter-sm px-4 py-2.5 rounded bg-light-primary text-light-on-primary font-label text-label-lg shadow-sm hover:bg-light-on-primary-container transition-colors duration-state-change">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            <span>Add Blood Unit</span>
        </a>
    </div>
</section>

<!-- Low Stock Alert Banner (< 3 units) -->
<?php if (count($lowStockGroups) > 0) { ?>
    <div class="px-4 py-3 rounded-md border border-light-primary/30 bg-light-error-container text-light-on-error-container flex flex-wrap items-center justify-between gap-3 text-body-md" role="alert">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px] text-light-primary" aria-hidden="true">warning</span>
            <span>
                <strong>Low Stock Alert (&lt; 3 units):</strong>
                <?php echo htmlspecialchars(implode(', ', $lowStockGroups), ENT_QUOTES, 'UTF-8'); ?>
                need urgent donor replenishment.
            </span>
        </div>
        <a href="donor_add.php" class="nav-transition font-label text-label-md underline">Add Donor</a>
    </div>
<?php } ?>

<!-- Phase 4 KPI Counts Strip -->
<section aria-label="Inventory Summary" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-gutter-md items-stretch">
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-4 flex flex-col gap-1">
        <span class="font-label text-label-md text-light-on-surface-variant">Total Units Available</span>
        <span class="font-headline text-headline-md text-light-secondary tabular-nums"><?php echo $totalUnits; ?></span>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-4 flex flex-col gap-1">
        <span class="font-label text-label-md text-light-on-surface-variant">Total Donors</span>
        <span class="font-headline text-headline-md text-light-secondary tabular-nums"><?php echo $donorCount; ?></span>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-4 flex flex-col gap-1">
        <span class="font-label text-label-md text-light-on-surface-variant">Total Recipients</span>
        <span class="font-headline text-headline-md text-light-secondary tabular-nums"><?php echo $recipientCount; ?></span>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-4 flex flex-col gap-1">
        <span class="font-label text-label-md text-light-on-surface-variant">Pending Verifications</span>
        <span class="font-headline text-headline-md text-light-warning tabular-nums"><?php echo $pendingVerifCount; ?></span>
    </div>
    <div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-4 flex flex-col gap-1 col-span-2 md:col-span-1">
        <span class="font-label text-label-md text-light-on-surface-variant">Pending Requests</span>
        <span class="font-headline text-headline-md text-light-primary tabular-nums"><?php echo $pendingCount; ?></span>
    </div>
</section>

<!-- 8 Blood Groups Grid -->
<section aria-labelledby="blood-groups-grid-heading">
    <h2 id="blood-groups-grid-heading" class="sr-only">Blood Groups Stock</h2>
    <div id="blood-inventory-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-gutter-md items-stretch">
        <?php foreach ($stockRows as $row) {
            $units = (int)$row['units_available'];
            $bg = $row['blood_group'];
            $updated = !empty($row['last_updated']) ? $row['last_updated'] : '—';

            // Highlight blood groups with fewer than 3 units in red
            if ($units < 3) {
                $stockLevel = 'Critical';
                $cardBorder = 'border-light-primary bg-light-error-container/30';
                $pillClass = 'bg-light-primary text-light-on-primary';
                $badgeText = 'Low (< 3)';
                $numClass = 'text-light-primary';
                $barClass = 'bg-light-primary';
                $pct = $units <= 0 ? 4 : min(100, $units * 10);
            } elseif ($units < 10) {
                $stockLevel = 'Low Stock';
                $cardBorder = 'border-light-outline-variant bg-light-surface-container-lowest';
                $pillClass = 'bg-light-warning-container text-light-on-warning-container';
                $badgeText = 'Moderate';
                $numClass = 'text-light-secondary';
                $barClass = 'bg-light-warning';
                $pct = min(100, max(20, $units * 6));
            } else {
                $stockLevel = 'Optimal';
                $cardBorder = 'border-light-outline-variant bg-light-surface-container-lowest';
                $pillClass = 'bg-light-success-container text-light-on-success-container';
                $badgeText = 'Optimal';
                $numClass = 'text-light-secondary';
                $barClass = 'bg-light-success';
                $pct = min(100, $units * 3);
            }
        ?>
            <article data-stock="<?php echo $stockLevel; ?>" class="h-full border <?php echo $cardBorder; ?> rounded-md p-5 flex flex-col justify-between gap-gutter-sm hover:border-light-primary transition-colors duration-state-change">
                <header class="flex items-center justify-between gap-gutter-xs">
                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded bg-light-primary-container text-light-on-primary-container font-headline text-title-md">
                        <?php echo htmlspecialchars($bg, ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full <?php echo $pillClass; ?> font-label text-label-sm">
                        <?php echo $badgeText; ?>
                    </span>
                </header>
                <div>
                    <p class="font-headline text-headline-md <?php echo $numClass; ?> tabular-nums">
                        <?php echo $units; ?> <span class="font-body text-body-sm text-light-on-surface-variant font-normal">Units</span>
                    </p>
                    <p class="font-body text-body-sm text-light-on-surface-variant mt-1">
                        Updated: <?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
                <div class="w-full h-1.5 rounded-full bg-light-surface-container-low overflow-hidden">
                    <div class="h-full <?php echo $barClass; ?> rounded-full" style="width: <?php echo $pct; ?>%"></div>
                </div>
            </article>
        <?php } ?>
    </div>
</section>

<!-- Chart.js Stock Visualization + Recent Requests -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-md items-start">
    <!-- Blood Stock Bar Chart -->
    <div class="lg:col-span-5 bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-5">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="font-headline text-headline-sm text-light-secondary">Stock by Blood Group</h2>
                <p class="font-body text-body-sm text-light-on-surface-variant">Red bars indicate fewer than 3 units</p>
            </div>
        </div>
        <div class="relative h-64">
            <canvas id="stockChart"></canvas>
        </div>
    </div>

    <!-- Recent Requests Table -->
    <div class="lg:col-span-7 bg-light-surface-container-lowest border border-light-outline-variant rounded-md overflow-hidden">
        <div class="px-5 py-4 border-b border-light-outline-variant flex items-center justify-between gap-4">
            <div>
                <h2 class="font-headline text-headline-sm text-light-secondary">Recent Blood Requests</h2>
                <p class="font-body text-body-sm text-light-on-surface-variant">Latest 5 requests submitted to the bank</p>
            </div>
            <a href="request_list.php" class="nav-transition inline-flex items-center gap-1 font-label text-label-md text-light-primary hover:underline">
                <span>View All</span>
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant font-label text-label-sm uppercase tracking-wider text-light-on-surface-variant">
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Recipient</th>
                        <th class="px-4 py-3">Group</th>
                        <th class="px-4 py-3">Units</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant text-body-md">
                    <?php if (mysqli_num_rows($recentRequests) === 0) { ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-light-on-surface-variant">No blood requests yet.</td>
                        </tr>
                    <?php } else {
                        while ($req = mysqli_fetch_assoc($recentRequests)) {
                            $st = $req['status'];
                            $stClass = $st === 'Approved' ? 'bg-light-success-container text-light-on-success-container'
                                     : ($st === 'Rejected' ? 'bg-light-surface-container text-light-on-surface-variant' : 'bg-light-warning-container text-light-on-warning-container');
                    ?>
                        <tr class="hover:bg-light-surface-container-low/40">
                            <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface-variant">#<?php echo (int)$req['request_id']; ?></td>
                            <td class="px-4 py-3 font-medium text-light-secondary"><?php echo htmlspecialchars($req['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-light-primary-container text-light-on-primary-container font-label text-label-sm">
                                    <?php echo htmlspecialchars($req['blood_group'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums"><?php echo (int)$req['units_needed']; ?></td>
                            <td class="px-4 py-3 text-light-on-surface-variant text-body-sm"><?php echo htmlspecialchars($req['request_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full <?php echo $stClass; ?> font-label text-label-sm">
                                    <?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const stockFilter = document.getElementById('inventory-status-filter');
    const cards = document.querySelectorAll('#blood-inventory-grid article');
    if (stockFilter) {
        stockFilter.addEventListener('change', function () {
            const val = stockFilter.value;
            cards.forEach(function (card) {
                const stock = card.getAttribute('data-stock');
                card.classList.toggle('hidden', val !== 'all' && stock !== val);
            });
        });
    }

    const ctx = document.getElementById('stockChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chartLabels); ?>,
                datasets: [{
                    label: 'Units Available',
                    data: <?php echo json_encode($chartValues); ?>,
                    backgroundColor: <?php echo json_encode($chartColors); ?>,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }
})();
</script>

<?php include "includes/footer.php"; ?>
