<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

class AppException extends RuntimeException
{
}

function cfg(string $key, mixed $default = null): mixed
{
    $config = $GLOBALS['exmount_config'] ?? null;
    if (!is_array($config) || !array_key_exists($key, $config)) {
        return $default;
    }
    return $config[$key];
}

function app_timezone(): DateTimeZone
{
    static $zone = null;
    if (!$zone instanceof DateTimeZone) {
        $zone = new DateTimeZone('Europe/Budapest');
    }
    return $zone;
}

function now_local(): DateTime
{
    return new DateTime('now', app_timezone());
}

function sql_now(): string
{
    return now_local()->format('Y-m-d H:i:s');
}

function app_installed(): bool
{
    if (defined('EXMOUNT_PUBLIC_PREVIEW')) {
        return true;
    }
    if (defined('EXMOUNT_VERCEL')) {
        return (bool) db()->query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
    }
    return is_file(ROOT_PATH . '/storage/installed.lock') && is_array($GLOBALS['exmount_config'] ?? null);
}

function require_installed(): void
{
    if (!app_installed()) {
        redirect('telepites.php');
    }
}

function base_path(): string
{
    return rtrim((string) cfg('base_path', ''), '/');
}

function url(string $path = ''): string
{
    $base = base_path();
    $path = ltrim($path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}

function absolute_url(string $path): string
{
    $origin = rtrim((string) cfg('app_url', ''), '/');
    return $origin . url($path);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function selected_if(mixed $left, mixed $right): string
{
    return (string) $left === (string) $right ? ' selected' : '';
}

function checked_if(mixed $condition): string
{
    return $condition ? ' checked' : '';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function load_form_state(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $GLOBALS['form_old'] = [];
        $GLOBALS['form_errors'] = [];
        return;
    }
    $GLOBALS['form_old'] = $_SESSION['form_old'] ?? [];
    $GLOBALS['form_errors'] = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);
}

function form_remember(array $data, array $errors): void
{
    unset($data['csrf_token'], $data['password'], $data['password_confirm'], $data['current_password'], $data['smtp_pass']);
    $_SESSION['form_old'] = $data;
    $_SESSION['form_errors'] = array_values($errors);
}

function form_errors(): array
{
    return is_array($GLOBALS['form_errors'] ?? null) ? $GLOBALS['form_errors'] : [];
}

function old(string $key, mixed $default = ''): mixed
{
    $bag = $GLOBALS['form_old'] ?? [];
    return is_array($bag) && array_key_exists($key, $bag) ? $bag[$key] : $default;
}

function render_errors(?array $errors = null): void
{
    $errors = $errors ?? form_errors();
    if ($errors === []) {
        return;
    }
    echo '<div class="form-errors" role="alert"><p>Javítsa a következőket:</p><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}

function safe_return(string $path, string $fallback): string
{
    $path = str_replace(["\r", "\n", '\\'], '', $path);
    if ($path === '' || str_contains($path, '..') || str_contains($path, '://')) {
        return $fallback;
    }
    if (!preg_match('#^[a-z0-9_./?&=%\\-]+$#i', $path)) {
        return $fallback;
    }
    return $path;
}

function post_string(string $key, int $max = 5000): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if (mb_strlen($value) > $max) {
        $value = mb_substr($value, 0, $max);
    }
    return $value;
}

function post_bool(string $key): int
{
    return isset($_POST[$key]) && (string) $_POST[$key] !== '' && (string) $_POST[$key] !== '0' ? 1 : 0;
}

function valid_email(string $email): bool
{
    return $email !== '' && strlen($email) <= 190 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && !str_contains($email, "\n") && !str_contains($email, "\r");
}

function valid_phone(string $phone): bool
{
    $compact = preg_replace('/[^\d+]/', '', $phone) ?? '';
    return (bool) preg_match('/^\+?[0-9]{6,15}$/', $compact);
}

function valid_date(string $value): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $value, app_timezone());
    return $date instanceof DateTime && $date->format('Y-m-d') === $value;
}

function valid_time(string $value): bool
{
    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
        $value .= ':00';
    }
    $time = DateTime::createFromFormat('H:i:s', $value, app_timezone());
    return $time instanceof DateTime && $time->format('H:i:s') === $value;
}

function normalize_time(string $value): string
{
    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
        return $value . ':00';
    }
    return $value;
}

function parse_local_datetime(string $value): ?string
{
    $value = trim(str_replace('T', ' ', $value));
    if ($value === '') {
        return null;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value)) {
        $value .= ':00';
    }
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $value, app_timezone());
    if (!$date instanceof DateTime || $date->format('Y-m-d H:i:s') !== $value) {
        return null;
    }
    return $value;
}

function format_date(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $value = DateTime::createFromFormat('Y-m-d', substr($date, 0, 10), app_timezone());
    if (!$value) {
        return e_plain($date);
    }
    return $value->format('Y. m. d.');
}

function e_plain(string $value): string
{
    return $value;
}

function format_time(?string $time): string
{
    if ($time === null || $time === '') {
        return '';
    }
    return substr($time, 0, 5);
}

function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $date = new DateTime($value, app_timezone());
    return $date->format('Y. m. d. H:i');
}

function format_money(mixed $amount, ?string $label = null): string
{
    if ($amount === null || $amount === '') {
        if ($label !== null && $label !== '') {
            return $label;
        }
        return 'Nincs megadva';
    }
    if ((float) $amount == 0.0) {
        return 'Ingyenes';
    }
    return number_format((float) $amount, 0, ',', ' ') . ' Ft';
}

function hu_month(int $month): string
{
    $names = [1 => 'január', 'február', 'március', 'április', 'május', 'június', 'július', 'augusztus', 'szeptember', 'október', 'november', 'december'];
    return $names[$month] ?? '';
}

function hu_weekday(int $iso): string
{
    $names = [1 => 'hétfő', 'kedd', 'szerda', 'csütörtök', 'péntek', 'szombat', 'vasárnap'];
    return $names[$iso] ?? '';
}

function hu_weekday_short(int $iso): string
{
    $names = [1 => 'H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V'];
    return $names[$iso] ?? '';
}

function text_block(?string $value): string
{
    return nl2br(e($value ?? ''), false);
}

function skill_levels(): array
{
    return [
        'kezdo' => 'Kezdő',
        'kozephalado' => 'Középhaladó',
        'halado' => 'Haladó',
        'vegyes' => 'Vegyes tudásszint',
    ];
}

function audiences(): array
{
    return [
        'gyerek' => 'Gyerek',
        'felnott' => 'Felnőtt',
        'vegyes' => 'Vegyes',
    ];
}

function training_statuses(): array
{
    return [
        'piszkozat' => 'Piszkozat',
        'meghirdetve' => 'Meghirdetve',
        'oktatohoz_rendelve' => 'Oktatóhoz rendelve',
        'teljesitve' => 'Teljesítve',
        'lemondva' => 'Lemondva',
    ];
}

function program_statuses(): array
{
    return [
        'piszkozat' => 'Piszkozat',
        'publikalt' => 'Publikált',
        'archivalt' => 'Archivált',
        'lemondva' => 'Lemondva',
    ];
}

function registration_statuses(): array
{
    return [
        'aktiv' => 'Aktív',
        'lemondva' => 'Lemondva',
    ];
}

function attendance_statuses(): array
{
    return [
        'jelen' => 'Jelen volt',
        'hianyzott' => 'Nem jelent meg',
    ];
}

function availability_labels(): array
{
    return [
        'open' => 'Jelentkezés nyitva',
        'few' => 'Már csak néhány hely maradt',
        'full' => 'Betelt',
        'closed' => 'Jelentkezés lezárva',
        'cancelled' => 'Elmarad',
    ];
}

function activity_actions(): array
{
    return [
        'login_success' => 'Sikeres belépés',
        'login_failed' => 'Sikertelen belépés',
        'training_created' => 'Edzés létrehozása',
        'training_updated' => 'Edzés módosítása',
        'training_duplicated' => 'Edzés másolása',
        'training_cancelled' => 'Edzés lemondása',
        'training_completed' => 'Edzés teljesítettnek jelölése',
        'instructor_assigned' => 'Oktató hozzárendelése',
        'instructor_unassigned' => 'Oktató leválasztása',
        'training_claimed' => 'Edzés felvétele',
        'training_released' => 'Edzés leadása',
        'registration_created' => 'Jelentkezés rögzítése',
        'registration_updated' => 'Jelentkezés módosítása',
        'registration_cancelled' => 'Jelentkezés lemondása',
        'attendance_saved' => 'Jelenlét rögzítése',
        'program_saved' => 'Program mentése',
        'program_cancelled' => 'Program lemondása',
        'instructor_saved' => 'Oktatói fiók módosítása',
        'content_saved' => 'Weboldal tartalmának módosítása',
        'settings_saved' => 'Beállítás módosítása',
        'pricing_saved' => 'Árlista módosítása',
        'faq_saved' => 'GYIK módosítása',
        'message_updated' => 'Üzenet kezelése',
        'data_anonymized' => 'Személyes adat anonimizálása',
        'profile_updated' => 'Profil módosítása',
        'password_changed' => 'Jelszó módosítása',
    ];
}

function label_of(array $map, ?string $key): string
{
    if ($key === null || $key === '') {
        return '';
    }
    return $map[$key] ?? $key;
}

function setting(string $key, ?string $default = null): ?string
{
    $all = all_settings();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function all_settings(): array
{
    if (!isset($GLOBALS['settings_cache']) || !is_array($GLOBALS['settings_cache'])) {
        $GLOBALS['settings_cache'] = [];
        if (app_installed()) {
            foreach (db()->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
                $GLOBALS['settings_cache'][$row['setting_key']] = $row['setting_value'];
            }
        }
    }
    return $GLOBALS['settings_cache'];
}

function save_setting(string $key, ?string $value): void
{
    $statement = db()->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $statement->execute([$key, $value]);
    unset($GLOBALS['settings_cache']);
}

function content(string $key, string $default = ''): string
{
    $all = all_content();
    $value = $all[$key] ?? $default;
    return $value === null ? $default : (string) $value;
}

function all_content(): array
{
    if (!isset($GLOBALS['content_cache']) || !is_array($GLOBALS['content_cache'])) {
        $GLOBALS['content_cache'] = [];
        if (app_installed()) {
            foreach (db()->query('SELECT content_key, content_value FROM site_content') as $row) {
                $GLOBALS['content_cache'][$row['content_key']] = $row['content_value'];
            }
        }
    }
    return $GLOBALS['content_cache'];
}

function save_content(string $key, ?string $value): void
{
    $statement = db()->prepare('INSERT INTO site_content (content_key, content_value, updated_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE content_value = VALUES(content_value), updated_at = VALUES(updated_at)');
    $statement->execute([$key, $value, sql_now()]);
    unset($GLOBALS['content_cache']);
}

function page_meta(string $key, string $fallbackTitle, string $fallbackDescription): array
{
    $title = content('meta_' . $key . '_title', $fallbackTitle);
    $description = content('meta_' . $key . '_description', $fallbackDescription);
    return [
        'title' => $title !== '' ? $title : $fallbackTitle,
        'description' => $description !== '' ? $description : $fallbackDescription,
    ];
}

function site_name(): string
{
    return 'Exmount Síiskola';
}

function client_ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash('sha256', $ip . '|' . (string) cfg('app_key', 'exmount'));
}

function rate_limit_allow(string $action, int $max, int $windowSeconds): bool
{
    $hash = client_ip_hash();
    $now = now_local();
    $cutoff = (clone $now)->modify('-' . $windowSeconds . ' seconds')->format('Y-m-d H:i:s');
    $pdo = db();
    $delete = $pdo->prepare('DELETE FROM rate_limits WHERE action_key = ? AND created_at < ?');
    $delete->execute([$action, $cutoff]);
    $count = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE action_key = ? AND ip_hash = ? AND created_at >= ?');
    $count->execute([$action, $hash, $cutoff]);
    if ((int) $count->fetchColumn() >= $max) {
        return false;
    }
    $insert = $pdo->prepare('INSERT INTO rate_limits (action_key, ip_hash, created_at) VALUES (?, ?, ?)');
    $insert->execute([$action, $hash, $now->format('Y-m-d H:i:s')]);
    return true;
}

function form_timer_start(string $key): void
{
    if (empty($_SESSION['form_time'][$key])) {
        $_SESSION['form_time'][$key] = time();
    }
}

function form_timer_ok(string $key, int $minSeconds = 2): bool
{
    $started = $_SESSION['form_time'][$key] ?? 0;
    return is_numeric($started) && (time() - (int) $started) >= $minSeconds;
}

function honeypot_tripped(): bool
{
    $value = $_POST['company_website'] ?? '';
    return is_string($value) && trim($value) !== '';
}

function paginate(int $total, int $page, int $perPage = 25): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage,
        'total' => $total,
    ];
}

function like_pattern(string $value): string
{
    $value = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    return '%' . $value . '%';
}

function csv_safe(string $value): string
{
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    if (preg_match('/^[=+\-@\t]/u', $value) === 1) {
        $value = "'" . $value;
    }
    return $value;
}

function log_exception(Throwable $exception): void
{
    $line = date('Y-m-d H:i:s') . ' ' . $exception::class . ' ' . $exception->getMessage()
        . ' in ' . $exception->getFile() . ':' . $exception->getLine() . PHP_EOL;
    if (defined('EXMOUNT_VERCEL')) {
        error_log($line);
    } else {
        @file_put_contents(ROOT_PATH . '/storage/php-error.log', $line, FILE_APPEND);
    }
}

function password_is_strong(string $password): bool
{
    return mb_strlen($password) >= 10
        && preg_match('/\p{L}/u', $password) === 1
        && preg_match('/\d/', $password) === 1;
}

function https_url_or_empty(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (!preg_match('#^https://#i', $value)) {
        throw new AppException('A közösségi link csak https címmel adható meg.');
    }
    if (filter_var($value, FILTER_VALIDATE_URL) === false) {
        throw new AppException('A megadott link érvénytelen.');
    }
    return $value;
}

function map_embed_is_safe(string $value): bool
{
    if ($value === '') {
        return true;
    }
    $parts = parse_url($value);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
        return false;
    }
    $host = strtolower($parts['host']);
    $allowed = ['www.openstreetmap.org', 'openstreetmap.org', 'www.google.com', 'google.com', 'maps.google.com'];
    return in_array($host, $allowed, true);
}

function age_group_rows(): array
{
    static $rows = null;
    if ($rows === null) {
        $rows = db()->query('SELECT id, name FROM age_groups ORDER BY sort_order, id')->fetchAll();
    }
    return $rows;
}

function age_group_map(): array
{
    $map = [];
    foreach (age_group_rows() as $row) {
        $map[(int) $row['id']] = $row['name'];
    }
    return $map;
}

function contact_is_placeholder(string $value): bool
{
    return $value === '' || str_starts_with($value, '[');
}

function action_guard(callable $callback, string $fallback): void
{
    try {
        $callback();
    } catch (AppException $exception) {
        form_remember($_POST, [$exception->getMessage()]);
        flash('error', $exception->getMessage());
        redirect(safe_return((string) ($_POST['return_to'] ?? ''), $fallback));
    } catch (Throwable $exception) {
        log_exception($exception);
        flash('error', 'Váratlan hiba történt. A művelet nem fejeződött be.');
        redirect(safe_return((string) ($_POST['return_to'] ?? ''), $fallback));
    }
}

function render_pagination(array $pager, string $baseQuery): void
{
    if ($pager['pages'] < 2) {
        return;
    }
    echo '<nav class="pagination" aria-label="Lapozás">';
    for ($i = 1; $i <= $pager['pages']; $i++) {
        $separator = str_contains($baseQuery, '?') ? '&' : '?';
        $href = $baseQuery . $separator . 'page=' . $i;
        if ($i === $pager['page']) {
            echo '<span aria-current="page">' . $i . '</span>';
        } else {
            echo '<a href="' . e(url($href)) . '">' . $i . '</a>';
        }
    }
    echo '</nav>';
}
