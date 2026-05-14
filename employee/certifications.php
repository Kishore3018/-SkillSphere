<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_role('employee');

$pageTitle = 'Certifications';
$user = current_user();
$errors = [];
$editCert = null;

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$editId = (int) ($_GET['id'] ?? 0);

if ($action === 'edit' && $editId > 0) {
    $stmt = db()->prepare('SELECT * FROM certifications WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $editId, $user['id']);
    $stmt->execute();
    $editCert = $stmt->get_result()->fetch_assoc();
}

if (is_post() && verify_csrf_token($_POST['csrf'] ?? '')) {
    $name = sanitize($_POST['name'] ?? '');
    $issuer = sanitize($_POST['issuer'] ?? '');
    $issueDate = sanitize($_POST['issue_date'] ?? '');
    $expiryDate = sanitize($_POST['expiry_date'] ?? '');
    $certId = (int) ($_POST['cert_id'] ?? 0);

    if ($action === 'delete' && $certId > 0) {
        $stmt = db()->prepare('DELETE FROM certifications WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $certId, $user['id']);
        $stmt->execute();
        log_audit($user['id'], 'cert_delete', 'Certification ID ' . $certId);
        flash('success', 'Certification deleted.');
        redirect('employee/certifications.php');
    }

    if ($name === '' && $action !== 'delete') {
        $errors[] = 'Certification name is required.';
    }

    $docPath = null;
    if ($action !== 'delete') {
        try {
            $docPath = upload_file('doc', ALLOWED_DOC_TYPES, ALLOWED_DOC_EXT, 'certifications');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        if ($action === 'update' && $certId > 0) {
            if ($docPath !== null) {
                $stmt = db()->prepare('UPDATE certifications SET name = ?, issuer = ?, issue_date = ?, expiry_date = ?, doc_path = ? WHERE id = ? AND user_id = ?');
                $stmt->bind_param('sssssii', $name, $issuer, $issueDate, $expiryDate, $docPath, $certId, $user['id']);
            } else {
                $stmt = db()->prepare('UPDATE certifications SET name = ?, issuer = ?, issue_date = ?, expiry_date = ? WHERE id = ? AND user_id = ?');
                $stmt->bind_param('ssssii', $name, $issuer, $issueDate, $expiryDate, $certId, $user['id']);
            }
            $stmt->execute();
            log_audit($user['id'], 'cert_update', 'Certification ID ' . $certId);
            flash('success', 'Certification updated.');
            redirect('employee/certifications.php');
        }

        if ($action === 'create' || $action === '') {
            $stmt = db()->prepare('INSERT INTO certifications (user_id, name, issuer, issue_date, expiry_date, doc_path) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('isssss', $user['id'], $name, $issuer, $issueDate, $expiryDate, $docPath);
            $stmt->execute();
            log_audit($user['id'], 'cert_create', 'Certification ID ' . $stmt->insert_id);
            flash('success', 'Certification added.');
            redirect('employee/certifications.php');
        }
    }
}

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$countSql = 'SELECT COUNT(*) AS total FROM certifications WHERE user_id = ?';
$listSql = 'SELECT * FROM certifications WHERE user_id = ?';
$params = [$user['id']];
$types = 'i';

if ($search !== '') {
    $countSql .= ' AND (name LIKE ? OR issuer LIKE ?)';
    $listSql .= ' AND (name LIKE ? OR issuer LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$countStmt = db()->prepare($countSql);
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$total = (int) $countStmt->get_result()->fetch_assoc()['total'];

$listSql .= ' ORDER BY expiry_date DESC LIMIT ? OFFSET ?';
$listStmt = db()->prepare($listSql);
$typesList = $types . 'ii';
$params[] = $perPage;
$params[] = $offset;
$listStmt->bind_param($typesList, ...$params);
$listStmt->execute();
$certs = $listStmt->get_result();
$paginationParams = $search !== '' ? ['search' => $search] : [];
$pagination = paginate_links($total, $perPage, $page, base_url('employee/certifications.php'), $paginationParams);

require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-surface p-4">
            <h5 class="mb-3"><?= $editCert ? 'Edit Certification' : 'Add Certification' ?></h5>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
            <?php if ($msg = flash('success')): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="<?= $editCert ? 'update' : 'create' ?>">
                <?php if ($editCert): ?>
                    <input type="hidden" name="cert_id" value="<?= (int) $editCert['id'] ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Certification name</label>
                    <input class="form-control" name="name" value="<?= htmlspecialchars($editCert['name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Issuer</label>
                    <input class="form-control" name="issuer" value="<?= htmlspecialchars($editCert['issuer'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Issue date</label>
                    <input class="form-control" name="issue_date" type="date" value="<?= htmlspecialchars($editCert['issue_date'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Expiry date</label>
                    <input class="form-control" name="expiry_date" type="date" value="<?= htmlspecialchars($editCert['expiry_date'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Document <?= $editCert ? '(optional)' : '' ?></label>
                    <input class="form-control" name="doc" type="file" accept="application/pdf,image/*">
                </div>
                <button class="btn btn-primary" type="submit"><?= $editCert ? 'Update' : 'Save' ?></button>
                <?php if ($editCert): ?>
                    <a class="btn btn-outline-secondary ms-2" href="<?= base_url('employee/certifications.php') ?>">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Your Certifications</h5>
                <form class="d-flex" method="get">
                    <input class="form-control me-2" name="search" placeholder="Search" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit">Find</button>
                </form>
            </div>
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Issuer</th>
                        <th>Expiry</th>
                        <th>Document</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $certs->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['issuer'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['expiry_date'] ?? '-') ?></td>
                            <td>
                                <?php if (!empty($row['doc_path'])): ?>
                                    <a href="<?= base_url($row['doc_path']) ?>" target="_blank">View</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('employee/certifications.php?action=edit&id=' . (int) $row['id']) ?>">Edit</a>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="cert_id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" onclick="return confirm('Delete this certification?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?= $pagination ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
