<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include "check.php";
include "db.php";
include "includes/validators.php";

$results = [];

if (isset($_POST['run_migration'])) {
    $statements = [
        "Create hospital_login table" => "CREATE TABLE IF NOT EXISTS hospital_login (
            hospital_login_id INT AUTO_INCREMENT PRIMARY KEY,
            hospital_id INT NOT NULL,
            username VARCHAR(80) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_hospital_login_hospital
                FOREIGN KEY (hospital_id) REFERENCES hospital(hospital_id)
                ON DELETE CASCADE
        )",
        "Add donation.verification_status" => "ALTER TABLE donation ADD COLUMN verification_status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending'",
        "Add donation.verified_by" => "ALTER TABLE donation ADD COLUMN verified_by INT NULL",
        "Add donation.verified_at" => "ALTER TABLE donation ADD COLUMN verified_at DATETIME NULL",
        "Add donation.remarks" => "ALTER TABLE donation ADD COLUMN remarks VARCHAR(255) NULL",
        "Add donation.verified_by FK" => "ALTER TABLE donation ADD CONSTRAINT fk_donation_verified_by FOREIGN KEY (verified_by) REFERENCES hospital(hospital_id) ON DELETE SET NULL",
        "Add donor.is_verified" => "ALTER TABLE donor ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0",
        "Mark existing donations Verified" => "UPDATE donation SET verification_status = 'Verified' WHERE verification_status = 'Pending'",
        "Mark existing donors Verified" => "UPDATE donor SET is_verified = 1 WHERE is_verified = 0",
        "Add blood_request.urgency" => "ALTER TABLE blood_request ADD COLUMN urgency ENUM('Normal','Urgent','Emergency') NOT NULL DEFAULT 'Normal'",
        "Add blood_request.required_by" => "ALTER TABLE blood_request ADD COLUMN required_by DATE NULL",
        "Add blood_request.reason" => "ALTER TABLE blood_request ADD COLUMN reason VARCHAR(255) NULL",
        "Create/Update v_blood_requests view" => "CREATE OR REPLACE VIEW v_blood_requests AS
            SELECT b.request_id,
                   b.recipient_id,
                   r.name AS recipient_name,
                   r.phone AS recipient_phone,
                   r.hospital_id,
                   h.hospital_name,
                   b.blood_group,
                   b.units_needed,
                   b.urgency,
                   b.required_by,
                   b.reason,
                   b.request_date,
                   b.status
            FROM blood_request b
            JOIN recipient r ON b.recipient_id = r.recipient_id
            LEFT JOIN hospital h ON r.hospital_id = h.hospital_id"
    ];

    foreach ($statements as $label => $sql) {
        try {
            mysqli_query($conn, $sql);
            $results[] = ['label' => $label, 'status' => 'Applied', 'ok' => true];
        } catch (mysqli_sql_exception $e) {
            $code = $e->getCode();
            // 1050 = table exists, 1060 = duplicate column, 1061 = duplicate key, 1826 = duplicate FK
            if (in_array($code, [1050, 1060, 1061, 1826], true)) {
                $results[] = ['label' => $label, 'status' => 'Already exists (skipped)', 'ok' => true];
            } else {
                $results[] = ['label' => $label, 'status' => 'Error: ' . $e->getMessage(), 'ok' => false];
            }
        }
    }
}

$pageTitle = "Database Migration";
include "includes/header.php";
?>

<section class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
    <div>
        <h1 class="font-headline text-headline-lg text-light-secondary">Database Migration</h1>
        <p class="font-body text-body-md text-light-on-surface-variant mt-1">
            Apply Phase 1 &amp; Phase 2 schema updates safely to your connected database (<code><?php echo e(getenv('DB_NAME') ?: 'bloodbank'); ?></code>).
        </p>
    </div>
    <a href="dashboard.php" class="nav-transition inline-flex items-center gap-gutter-xs px-4 py-2 rounded border border-light-outline-variant bg-light-surface-container-lowest hover:bg-light-surface-container-low font-label text-label-lg text-light-secondary">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        <span>Back to Dashboard</span>
    </a>
</section>

<div class="bg-light-surface-container-lowest border border-light-outline-variant rounded-md p-6 space-y-4">
    <p class="text-body-md text-light-on-surface-variant">
        Click the button below once to add <code>hospital_login</code>, <code>donor.is_verified</code>, <code>donation.verification_status</code>, <code>blood_request.urgency</code>, and the <code>v_blood_requests</code> view. Existing data is preserved.
    </p>
    <form method="post">
        <button type="submit" name="run_migration" class="inline-flex items-center gap-2 px-5 py-2.5 rounded bg-light-primary text-white font-label text-label-lg hover:bg-light-on-primary-container transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">database</span>
            <span>Run Database Migration</span>
        </button>
    </form>

    <?php if (!empty($results)) { ?>
        <div class="mt-4 border border-light-outline-variant rounded-md overflow-hidden">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-light-surface-container-low/60 border-b border-light-outline-variant text-xs uppercase text-light-on-surface-variant">
                        <th class="px-4 py-2.5">Migration Step</th>
                        <th class="px-4 py-2.5">Result</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant">
                    <?php foreach ($results as $r) {
                        $cls = $r['ok'] ? 'text-light-success' : 'text-light-primary font-medium';
                    ?>
                        <tr>
                            <td class="px-4 py-2.5 text-light-secondary font-medium"><?php echo e($r['label']); ?></td>
                            <td class="px-4 py-2.5 <?php echo $cls; ?>"><?php echo e($r['status']); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<?php include "includes/footer.php"; ?>
