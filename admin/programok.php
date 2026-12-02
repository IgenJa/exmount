<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_admin();
$pageTitle = 'Promóciós programok';
$activeNav = 'programok.php';
$status = (string) ($_GET['status'] ?? '');
$programs = query_programs(['status' => $status, 'q' => trim((string) ($_GET['q'] ?? ''))], 'admin');
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<p><a class="button" href="<?= e(url('admin/program.php')) ?>">Új program</a></p>
<form class="filters" method="get">
    <label class="field"><span>Keresés</span><input name="q" value="<?= e($_GET['q'] ?? '') ?>"></label>
    <label class="field"><span>Állapot</span><select name="status"><option value="">Összes</option><?php foreach (program_statuses() as $key => $label): ?><option value="<?= e($key) ?>"<?= selected_if($status, $key) ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <button type="submit">Szűrés</button>
</form>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Program</th><th>Típus</th><th>Kezdés</th><th>Létszám</th><th>Állapot</th></tr></thead>
        <tbody>
        <?php foreach ($programs as $program): ?>
            <tr>
                <td><a href="<?= e(url('admin/program.php?id=' . (int) $program['id'])) ?>"><?= e($program['name']) ?></a></td>
                <td><?= $program['program_type'] === 'esemeny' ? 'Esemény' : 'Program' ?></td>
                <td><?= e(format_datetime($program['starts_at'])) ?></td>
                <td><?= (int) $program['registered_count'] ?> / <?= (int) $program['max_participants'] ?></td>
                <td><span class="badge status-<?= e($program['status']) ?>"><?= e(label_of(program_statuses(), $program['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
