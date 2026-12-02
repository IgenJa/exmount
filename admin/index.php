<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
$admin = require_admin();
$pageTitle = 'Áttekintés';
$activeNav = 'index.php';
$today = now_local()->format('Y-m-d');
$todaySessions = query_trainings(['date_from' => $today, 'date_to' => $today], 'admin');
$upcoming = array_slice(query_trainings(['date_from' => $today], 'admin'), 0, 8);
$unassigned = query_trainings(['date_from' => $today, 'unassigned' => 1], 'admin');
$urgent = array_values(array_filter($unassigned, 'needs_instructor_attention'));
$instructors = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'instructor' AND is_active = 1")->fetchColumn();
$registered = (int) db()->query("SELECT COALESCE(SUM(participant_count),0) FROM training_registrations WHERE status = 'aktiv'")->fetchColumn();
$capacity = db()->prepare("SELECT COALESCE(SUM(max_participants),0) AS cap, COALESCE(SUM((SELECT COALESCE(SUM(participant_count),0) FROM training_registrations r WHERE r.training_session_id = t.id AND r.status = 'aktiv')),0) AS used FROM training_sessions t WHERE t.session_date >= ? AND t.status IN ('meghirdetve','oktatohoz_rendelve')");
$capacity->execute([$today]);
$capRow = $capacity->fetch();
$programs = array_slice(query_programs(['upcoming' => 1, 'status' => 'publikalt'], 'admin'), 0, 5);
$recent = db()->query('SELECT reference_code, contact_name, participant_count, created_at FROM training_registrations ORDER BY id DESC LIMIT 6')->fetchAll();
$unreadMessages = (int) db()->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'uj'")->fetchColumn();
$activity = db()->query('SELECT description, created_at, user_role FROM activity_logs ORDER BY id DESC LIMIT 8')->fetchAll();
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="quick-actions">
    <a class="button" href="<?= e(url('admin/edzes.php')) ?>">Új edzés</a>
    <a class="button" href="<?= e(url('admin/oktato.php')) ?>">Oktató hozzáadása</a>
    <a class="button" href="<?= e(url('admin/jelentkezes.php')) ?>">Jelentkezés rögzítése</a>
    <a class="button" href="<?= e(url('admin/program.php')) ?>">Program közzététele</a>
</div>
<div class="stats">
    <article class="stat"><b><?= count($todaySessions) ?></b>Mai edzés</article>
    <article class="stat"><b><?= count($unassigned) ?></b>Oktató nélküli jövőbeli edzés</article>
    <article class="stat"><b><?= $instructors ?></b>Aktív oktató</article>
    <article class="stat"><b><?= $registered ?></b>Aktív edzésrésztvevő</article>
    <article class="stat"><b><?= (int) $capRow['cap'] > 0 ? (int) round(((int) $capRow['used'] / (int) $capRow['cap']) * 100) : 0 ?>%</b>Közelgő kapacitás</article>
    <article class="stat"><b><?= $unreadMessages ?></b>Olvasatlan üzenet</article>
</div>
<div class="two-col stack-top">
    <section>
        <h2>Sürgős: jelentkező oktató nélkül</h2>
        <?php if ($urgent === []): ?><p class="empty">Nincs ilyen edzés.</p><?php endif; ?>
        <ul>
            <?php foreach ($urgent as $session): ?>
                <li><a href="<?= e(url('admin/edzes.php?id=' . (int) $session['id'])) ?>"><?= e($session['name']) ?></a> – <?= (int) $session['registered_count'] ?> fő, <?= e(format_date($session['session_date'])) ?></li>
            <?php endforeach; ?>
        </ul>
        <h2>Mai edzések</h2>
        <?php if ($todaySessions === []): ?><p class="empty">Ma nincs edzés.</p><?php endif; ?>
        <ul>
            <?php foreach ($todaySessions as $session): ?>
                <li><a href="<?= e(url('admin/edzes.php?id=' . (int) $session['id'])) ?>"><?= e(format_time($session['start_time']) . ' ' . $session['name']) ?></a><?= empty($session['instructor_id']) ? ' <span class="urgent">Nincs oktató</span>' : ' – ' . e($session['instructor_name']) ?></li>
            <?php endforeach; ?>
        </ul>
        <h2>Közelgő programok</h2>
        <?php if ($programs === []): ?><p class="empty">Nincs közelgő publikált program.</p><?php endif; ?>
        <ul>
            <?php foreach ($programs as $program): ?>
                <li><a href="<?= e(url('admin/program.php?id=' . (int) $program['id'])) ?>"><?= e($program['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section>
        <h2>Legutóbbi jelentkezések</h2>
        <ul>
            <?php foreach ($recent as $row): ?>
                <li><?= e($row['reference_code']) ?> – <?= e($row['contact_name']) ?>, <?= (int) $row['participant_count'] ?> fő</li>
            <?php endforeach; ?>
        </ul>
        <h2>Legutóbbi tevékenység</h2>
        <ul>
            <?php foreach ($activity as $row): ?>
                <li><?= e(format_datetime($row['created_at'])) ?> – <?= e($row['description']) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
