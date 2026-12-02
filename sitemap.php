<?php

require __DIR__ . '/includes/bootstrap.php';
if (!app_installed()) {
    http_response_code(404);
    exit;
}
header('Content-Type: application/xml; charset=UTF-8');
$pages = ['index.php', 'edzesek.php', 'arlista.php', 'rolunk.php', 'gyik.php', 'kapcsolat.php', 'adatkezeles.php'];
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($pages as $page) {
    echo '<url><loc>' . e(absolute_url($page)) . '</loc></url>';
}
foreach (query_trainings(['date_from' => now_local()->format('Y-m-d')], 'public') as $session) {
    if ($session['status'] === 'lemondva') {
        continue;
    }
    echo '<url><loc>' . e(absolute_url('edzes.php?id=' . (int) $session['id'])) . '</loc></url>';
}
foreach (query_programs(['upcoming' => 1], 'public') as $program) {
    if ($program['status'] !== 'publikalt') {
        continue;
    }
    echo '<url><loc>' . e(absolute_url('program.php?id=' . (int) $program['id'])) . '</loc></url>';
}
echo '</urlset>';
