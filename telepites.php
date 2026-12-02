<?php

require __DIR__ . '/includes/bootstrap.php';

if (app_installed()) {
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="hu"><meta charset="utf-8"><title>Telepítés kész</title><body><h1>A telepítés már megtörtént.</h1><p>A biztonság érdekében törölje a telepites.php fájlt a szerverről.</p><p><a href="' . e(url('belepes.php')) . '">Belépés</a></p></body></html>';
    exit;
}

function installer_connect(array $config, bool $withDatabase): PDO
{
    $dsn = 'mysql:host=' . $config['db_host'] . ';charset=utf8mb4';
    if ($withDatabase) {
        $dsn .= ';dbname=' . $config['db_name'];
    }
    return new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

$extensions = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'session'];
$error = '';
$step = 'config';
if (defined('EXMOUNT_VERCEL')) {
    $step = 'admin';
} elseif (is_array($GLOBALS['exmount_config'] ?? null)) {
    $step = 'schema';
    try {
        $pdo = installer_connect($GLOBALS['exmount_config'], true);
        $table = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
        if ($table) {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $step = $count > 0 ? 'lock' : 'admin';
        }
    } catch (Throwable $exception) {
        $error = 'Az adatbázishoz nem sikerült csatlakozni. Ellenőrizze a config/config.php adatait.';
        $step = 'config';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        csrf_verify();
        $postedStep = (string) ($_POST['step'] ?? '');
        if (defined('EXMOUNT_VERCEL')) {
            $token = getenv('SETUP_TOKEN');
            if ($postedStep !== 'admin' || !$token || !hash_equals($token, (string) ($_POST['setup_token'] ?? ''))) {
                throw new AppException('Érvénytelen telepítési kulcs.');
            }
            db_transaction(static function (PDO $pdo): void {
                $pdo->query("SELECT setting_key FROM site_settings WHERE setting_key = 'mail_from_name' FOR UPDATE")->fetch();
                if (app_installed()) {
                    throw new AppException('A telepítés már megtörtént.');
                }
                create_staff_user('admin', (string) $_POST['full_name'], (string) $_POST['email'], (string) $_POST['password'], null);
            });
            redirect('belepes.php');
        }
        if ($postedStep === 'config') {
            $config = [
                'db_host' => trim((string) ($_POST['db_host'] ?? 'localhost')),
                'db_name' => trim((string) ($_POST['db_name'] ?? '')),
                'db_user' => trim((string) ($_POST['db_user'] ?? '')),
                'db_pass' => (string) ($_POST['db_pass'] ?? ''),
                'base_path' => rtrim(trim((string) ($_POST['base_path'] ?? '')), '/'),
                'app_url' => rtrim(trim((string) ($_POST['app_url'] ?? '')), '/'),
                'app_key' => bin2hex(random_bytes(32)),
            ];
            if ($config['db_name'] === '' || $config['db_user'] === '' || !preg_match('#^https?://#', $config['app_url'])) {
                throw new RuntimeException('Az adatbázis neve, a felhasználó és a webcím kötelező.');
            }
            installer_connect($config, true);
            $written = file_put_contents(ROOT_PATH . '/config/config.php', "<?php\n\nreturn " . var_export($config, true) . ";\n");
            if ($written === false) {
                throw new RuntimeException('A config/config.php nem írható.');
            }
            $GLOBALS['exmount_config'] = $config;
            header('Location: ' . url('telepites.php'));
            exit;
        }
        if ($postedStep === 'schema') {
            $pdo = installer_connect($GLOBALS['exmount_config'], true);
            import_sql_file($pdo, ROOT_PATH . '/database/install.sql');
            foreach (['uploads/content', 'uploads/instructors', 'uploads/programs', 'storage'] as $directory) {
                $full = ROOT_PATH . '/' . $directory;
                if (!is_dir($full)) {
                    mkdir($full, 0755, true);
                }
            }
            header('Location: ' . url('telepites.php'));
            exit;
        }
        if ($postedStep === 'admin') {
            $GLOBALS['exmount_config'] = require ROOT_PATH . '/config/config.php';
            create_staff_user('admin', trim((string) $_POST['full_name']), trim((string) $_POST['email']), (string) $_POST['password'], null, 1);
            file_put_contents(ROOT_PATH . '/storage/installed.lock', sql_now());
            header('Location: ' . url('belepes.php'));
            exit;
        }
        if ($postedStep === 'lock') {
            file_put_contents(ROOT_PATH . '/storage/installed.lock', sql_now());
            header('Location: ' . url('belepes.php'));
            exit;
        }
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$guessUrl = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$guessBase = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$guessBase = ($guessBase === '/' || $guessBase === '.') ? '' : rtrim($guessBase, '/');
header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Exmount telepítés</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="site-public">
<main class="section">
    <div class="wrap">
        <h1>Exmount telepítés</h1>
        <p>Szükséges PHP bővítmények:</p>
        <ul>
            <?php foreach ($extensions as $extension): ?>
                <li><?= e($extension) ?>: <?= extension_loaded($extension) ? 'rendben' : 'hiányzik' ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($error !== ''): ?><div class="form-errors" role="alert"><p><?= e($error) ?></p></div><?php endif; ?>
        <?php if ($step === 'config'): ?>
            <form class="form-panel stack" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="config">
                <label class="field"><span>Adatbázis kiszolgáló</span><input name="db_host" value="localhost" required></label>
                <label class="field"><span>Adatbázis neve</span><input name="db_name" required></label>
                <label class="field"><span>Adatbázis felhasználó</span><input name="db_user" required></label>
                <label class="field"><span>Adatbázis jelszó</span><input type="password" name="db_pass"></label>
                <label class="field"><span>Webcím</span><input name="app_url" value="<?= e($guessUrl) ?>" required></label>
                <label class="field"><span>Alkönyvtár, ha nem a domain gyökerében fut</span><input name="base_path" value="<?= e($guessBase) ?>"></label>
                <button type="submit">Kapcsolat mentése</button>
            </form>
        <?php elseif ($step === 'schema'): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="schema">
                <p>Az adatbázis elérhető, a táblák még hiányoznak. A telepítő a database/install.sql fájlt futtatja.</p>
                <button type="submit">Adatbázis létrehozása</button>
            </form>
        <?php elseif ($step === 'admin'): ?>
            <form class="form-panel stack" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="admin">
                <?php if (defined('EXMOUNT_VERCEL')): ?>
                    <label class="field"><span>Telepítési kulcs (SETUP_TOKEN)</span><input type="password" name="setup_token" required></label>
                <?php endif; ?>
                <label class="field"><span>Adminisztrátor neve</span><input name="full_name" required></label>
                <label class="field"><span>E-mail cím</span><input type="email" name="email" required></label>
                <label class="field"><span>Jelszó</span><input type="password" name="password" required></label>
                <p class="help">Legalább 10 karakter, betűvel és számmal. Nyilvános oktatói regisztráció nincs.</p>
                <button type="submit">Adminisztrátor létrehozása</button>
            </form>
        <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="step" value="lock">
                <p>A felhasználók már léteznek. Zárja le a telepítőt.</p>
                <button type="submit">Telepítés lezárása</button>
            </form>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
