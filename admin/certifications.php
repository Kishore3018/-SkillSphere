<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pageTitle = 'Certifications';

$today = (new DateTime())->format('Y-m-d');
$stmt = db()->prepare('SELECT certifications.*, users.name AS employee FROM certifications JOIN users ON users.id = certifications.user_id ORDER BY expiry_date ASC');
$stmt->execute();
$certs = $stmt->get_result();

require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Certification Expiry Monitor</h5>
    <table class="table align-middle">
        <thead>
            <tr>
                <th>Employee</th>
                <th>Certification</th>
                <th>Issuer</th>
                <th>Expiry</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $certs->fetch_assoc()): ?>
                <?php
                    $status = 'Valid';
                    if (!empty($row['expiry_date'])) {
                        if ($row['expiry_date'] < $today) {
                            $status = 'Expired';
                        } elseif ($row['expiry_date'] <= (new DateTime('+30 days'))->format('Y-m-d')) {
                            $status = 'Expiring';
                        }
                    }
                ?>
                <tr>
                    <td><?= htmlspecialchars($row['employee']) ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['issuer'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['expiry_date'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($status) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
