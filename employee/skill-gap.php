<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Skill Gap Analysis';
require __DIR__ . '/../includes/header.php';
?>
<div class="card-surface p-4">
    <h5 class="mb-3">Your Skill Gaps</h5>
    <p class="text-muted">Compare current proficiency with required levels.</p>
    <table class="table align-middle" id="gapTable">
        <thead>
            <tr>
                <th>Skill</th>
                <th>Current</th>
                <th>Required</th>
                <th>Gap</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
<script src="<?= base_url('assets/js/skill-gap.js') ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
