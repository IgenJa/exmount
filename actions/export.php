<?php

require dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();
require_post();
csrf_verify();
require_admin();

$kind = ($_POST['kind'] ?? '') === 'program' ? 'program' : 'training';
$rows = export_registration_rows($kind, [
    'entity_id' => $_POST['entity_id'] ?? '',
    'status' => $_POST['status'] ?? '',
    'q' => $_POST['q'] ?? '',
]);
$filename = ($kind === 'training' ? 'edzesjelentkezesek' : 'programjelentkezesek') . '-' . now_local()->format('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Robots-Tag: noindex, nofollow');
echo "\xEF\xBB\xBF";
$out = fopen('php://output', 'w');
$header = ['Hivatkozási szám', 'Kapcsolattartó', 'E-mail', 'Telefon', 'Résztvevők száma', 'Résztvevők', 'Életkori csoport', 'Megnevezés', 'Időpont', 'Jelentkezés állapota', 'Jelenlét', 'Rögzítve'];
fputcsv($out, $header, ';');
foreach ($rows as $row) {
    $line = [
        $row['reference_code'],
        $row['contact_name'],
        $row['email'],
        $row['phone'],
        (string) $row['participant_count'],
        (string) ($row['participant_names'] ?? ''),
        (string) ($row['age_groups'] ?? ''),
        $row['entity_name'],
        (string) $row['event_when'],
        label_of(registration_statuses(), $row['status']),
        (string) ($row['attendance_status'] ?? ''),
        (string) $row['created_at'],
    ];
    fputcsv($out, array_map(static fn ($value): string => csv_safe((string) $value), $line), ';');
}
fclose($out);
exit;
