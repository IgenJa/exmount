<?php
// Rebuild the bundled read-only preview from the installation defaults.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$dir = dirname(__DIR__) . '/database';
$sql = file_get_contents($dir . '/install.sql');
$preview = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tables = ['site_content', 'site_settings', 'faq_categories', 'faq_items', 'age_groups',
    'pricing_categories', 'pricing_items', 'training_sessions', 'training_registrations',
    'training_session_age_groups', 'instructor_profiles', 'users', 'promotional_programs',
    'program_registrations'];
foreach ($tables as $table) {
    if (!preg_match("~CREATE TABLE $table \\((.*?)\\) ENGINE~s", $sql, $ddl)) {
        throw new RuntimeException("Missing table $table");
    }
    preg_match_all('/^    ([a-z_]+) ([A-Z]+)/m', $ddl[1], $columns, PREG_SET_ORDER);
    $definitions = [];
    foreach ($columns as [, $name, $type]) {
        $definitions[] = $name . ($name === 'id' ? ' INTEGER PRIMARY KEY' : (str_contains($type, 'INT') ? ' INTEGER' : ' TEXT'));
    }
    $preview->exec("CREATE TABLE $table (" . implode(', ', $definitions) . ')');
}
foreach (['age_groups', 'faq_categories', 'faq_items', 'site_content'] as $table) {
    preg_match("~INSERT INTO $table .*?;(?=\\s*(?:INSERT|$))~s", $sql, $insert);
    $preview->exec(str_replace(['NOW()', '\n'], ['CURRENT_TIMESTAMP', "\n"], $insert[0]));
}
// The installer includes editing prompts for the site owner. Publish visitor-facing copy.
$preview->exec("DELETE FROM site_content WHERE content_key LIKE 'benefit_%' OR content_key LIKE 'meta_%'");
$update = $preview->prepare('UPDATE site_content SET content_value = ? WHERE content_key = ?');
foreach ([
    'hero_text' => 'Edzések, síiskolai programok és tudnivalók a jelentkezéshez.',
    'intro_title' => 'Edzések és jelentkezés',
    'intro_text' => 'Az edzésnaptárban időpont és korosztály szerint kereshetsz. A jelentkezés menetéről a gyakori kérdések között olvashatsz.',
    'about_intro' => 'Itt találod az Exmount Síiskola edzéseit, programjait és oktatóit.',
    'about_mission_title' => 'Edzésnaptár',
    'about_mission' => 'Az időpontokat listában és havi naptárban is megnézheted.',
    'about_philosophy_title' => 'Oktatók',
    'about_philosophy' => 'Az oktatók bemutatkozásai ezen az oldalon jelennek meg.',
    'footer_text' => 'Exmount Síiskola',
    'contact_address' => 'Az elérhetőségek közzététele folyamatban van.',
    'contact_phone' => '', 'contact_email' => '', 'contact_hours' => 'Még nincs közzétéve.',
    'privacy_policy' => 'Ezen a felületen jelenleg nincs online jelentkezés vagy üzenetküldés.',
] as $key => $value) {
    $update->execute([$value, $key]);
}
$target = $dir . '/public-preview.sqlite';
$temporary = tempnam($dir, 'preview');
try {
    $preview->exec('VACUUM INTO ' . $preview->quote($temporary));
    if (!rename($temporary, $target)) { throw new RuntimeException('Unable to save preview'); }
} finally {
    if (is_file($temporary)) { unlink($temporary); }
}
