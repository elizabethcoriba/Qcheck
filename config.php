<?php
declare(strict_types=1);
session_start();

/*
 * HOSTING SETUP:
 * Replace the values below with the MySQL details from your hosting dashboard.
 * Do not use localhost/root/blank password on public hosting.
 */
define('DB_HOST', 'sql110.infinityfree.com');
define('DB_NAME', 'if0_43643032_qcheck');
define('DB_USER', 'if0_43643032');
define('DB_PASS', 'YOUR_DATABASE_PASSWORD');

// Replace with your actual public website URL. No trailing slash.
define('APP_URL', 'https://qcheckprototype.wuaze.com');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (PDOException $e) {
    http_response_code(500);
    // Avoid displaying database credentials or internal errors to public visitors.
    error_log('Qcheck database connection error: ' . $e->getMessage());
    exit('Qcheck database connection failed. Please check the hosting database settings.');
}

function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . APP_URL . '/' . ltrim($path, '/')); exit; }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_role(string $role): void {
    $u = current_user();
    if (!$u || $u['role'] !== $role) redirect('login');
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Invalid form token. Please go back and try again.');
    }
}
function get_vendor(PDO $pdo, string $slug): ?array {
    $stmt = $pdo->prepare("SELECT v.*, u.name AS account_name FROM vendors v LEFT JOIN users u ON u.id=v.user_id WHERE v.slug=?");
    $stmt->execute([$slug]); return $stmt->fetch() ?: null;
}
function computed_status(array $v): string {
    if ($v['status'] === 'Unverified') return 'Unverified';
    if ($v['status'] === 'Needs Renewal') return 'Needs Renewal';
    if (empty($v['expiry_date'])) return 'Unverified';
    $today = new DateTimeImmutable('today');
    $expiry = new DateTimeImmutable($v['expiry_date']);
    if ($expiry < $today || $expiry <= $today->modify('+30 days')) return 'Needs Renewal';
    return 'Verified';
}
function status_description(string $s): string {
    return match($s) {
        'Verified' => 'The displayed record has been reviewed and is currently within its recorded validity period.',
        'Needs Renewal' => 'The record is expired or nearing its expiry date. Please check with the vendor or responsible office for an updated record.',
        default => 'The record is pending review, missing, or not currently valid for verification.'
    };
}
function refresh_status(PDO $pdo, int $vendorId): void {
    $q=$pdo->prepare("SELECT status,expiry_date FROM vendors WHERE id=?"); $q->execute([$vendorId]); $v=$q->fetch();
    if (!$v) return;
    $s = $v['status'];
    if ($s !== 'Unverified') {
        if (!$v['expiry_date']) $s='Unverified';
        else {
            $today=new DateTimeImmutable('today'); $exp=new DateTimeImmutable($v['expiry_date']);
            $s=($exp <= $today->modify('+30 days')) ? 'Needs Renewal' : 'Verified';
        }
    }
    $pdo->prepare("UPDATE vendors SET status=? WHERE id=?")->execute([$s,$vendorId]);
}
function page_header(string $title='Qcheck'): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> · Qcheck</title><link rel="stylesheet" href="<?=APP_URL?>/assets/style.css"></head><body>
<header class="topbar"><a class="brand" href="<?=APP_URL?>/"><span class="brand-mark">Q</span> Qcheck</a><nav><a href="<?=APP_URL?>/">Home</a><a href="<?=APP_URL?>/vendor">Vendor Portal</a><a href="<?=APP_URL?>/admin">Admin</a><a href="<?=APP_URL?>/qr">QR Utility</a><?php if(current_user()): ?><a href="<?=APP_URL?>/logout">Log out</a><?php else: ?><a class="nav-login" href="<?=APP_URL?>/login">Sign in</a><?php endif; ?></nav></header><main class="container">
<?php }
function page_footer(): void { ?></main><footer>Qcheck · Pilot information platform · Records shown are not a guarantee of food safety or official endorsement.</footer></body></html><?php }
