<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Oktatók';
$activeNav = 'oktatok.php';
$rows = db()->query("SELECT u.id, u.full_name, u.email, u.phone, u.is_active, p.is_public FROM users u LEFT JOIN instructor_profiles p ON p.user_id = u.id WHERE u.role = 'instructor' ORDER BY u.full_name")->fetchAll();
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<p><a class="button" href="<?= e(url('admin/oktato.php')) ?>">Új oktató</a></p>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Név</th><th>E-mail</th><th>Telefon</th><th>Állapot</th><th>Nyilvános</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><a href="<?= e(url('admin/oktato.php?id=' . (int) $row['id'])) ?>"><?= e($row['full_name']) ?></a></td>
                <td><?= e($row['email']) ?></td>
                <td><?= e($row['phone']) ?></td>
                <td><?= (int) $row['is_active'] === 1 ? 'Aktív' : 'Inaktív' ?></td>
                <td><?= (int) $row['is_public'] === 1 ? 'Igen' : 'Nem' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
