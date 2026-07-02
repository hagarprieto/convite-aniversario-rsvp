<?php
require_once __DIR__ . '/db.php';

// ─── Output ───────────────────────────────────────────────────────────────────
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ─── Flash ────────────────────────────────────────────────────────────────────
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ─── CSRF ─────────────────────────────────────────────────────────────────────
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken(string $token): bool {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Telefone ─────────────────────────────────────────────────────────────────
function normalizePhone(string $phone): string {
    return preg_replace('/\D/', '', $phone);
}

function formatPhone(string $phone): string {
    $d = normalizePhone($phone);
    if (strlen($d) === 11) {
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 5) . '-' . substr($d, 7);
    }
    if (strlen($d) === 10) {
        return '(' . substr($d, 0, 2) . ') ' . substr($d, 2, 4) . '-' . substr($d, 6);
    }
    return $phone;
}

// ─── Convidados ───────────────────────────────────────────────────────────────
function findGuestByPhone(string $phone): ?array {
    $normalized = normalizePhone($phone);
    if (strlen($normalized) < 10) return null;

    $stmt = getDb()->prepare('SELECT * FROM guests WHERE phone = ?');
    $stmt->execute([$normalized]);
    return $stmt->fetch() ?: null;
}

function getGuestRsvp(int $guestId): ?array {
    $stmt = getDb()->prepare('SELECT * FROM rsvps WHERE guest_id = ?');
    $stmt->execute([$guestId]);
    return $stmt->fetch() ?: null;
}

function saveRsvp(int $guestId, string $status, int $companions): void {
    getDb()->prepare('
        INSERT INTO rsvps (guest_id, status, companions_count)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            status            = VALUES(status),
            companions_count  = VALUES(companions_count),
            updated_at        = CURRENT_TIMESTAMP
    ')->execute([$guestId, $status, $companions]);
}

function isDeadlinePassed(string $deadline): bool {
    return strtotime($deadline) < strtotime(date('Y-m-d'));
}

function requireGuestSession(): array {
    if (empty($_SESSION['guest_id'])) {
        header('Location: ../index.php');
        exit;
    }
    $stmt = getDb()->prepare('SELECT * FROM guests WHERE id = ?');
    $stmt->execute([$_SESSION['guest_id']]);
    $guest = $stmt->fetch();
    if (!$guest) {
        session_destroy();
        header('Location: ../index.php');
        exit;
    }
    return $guest;
}

// ─── Admin ────────────────────────────────────────────────────────────────────
function requireAdminSession(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: index.php');
        exit;
    }
}

function loginAdmin(string $username, string $password): bool {
    $stmt = getDb()->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([trim($username)]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id']       = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        return true;
    }
    return false;
}

// ─── Presentes ────────────────────────────────────────────────────────────────
function getAllGifts(): array {
    return getDb()->query('SELECT * FROM gifts ORDER BY value ASC')->fetchAll();
}

// ─── Dashboard stats ──────────────────────────────────────────────────────────
function getDashboardStats(): array {
    $db = getDb();
    $total     = (int) $db->query('SELECT COUNT(*) FROM guests')->fetchColumn();
    $confirmed = (int) $db->query("SELECT COUNT(*) FROM rsvps WHERE status = 'confirmed'")->fetchColumn();
    $declined  = (int) $db->query("SELECT COUNT(*) FROM rsvps WHERE status = 'declined'")->fetchColumn();
    $pending   = $total - $confirmed - $declined;
    $companions = (int) $db->query("SELECT COALESCE(SUM(companions_count),0) FROM rsvps WHERE status = 'confirmed'")->fetchColumn();
    return compact('total', 'confirmed', 'declined', 'pending', 'companions');
}

// ─── Formatação de moeda ──────────────────────────────────────────────────────
function formatBRL(float $value): string {
    return 'R$ ' . number_format($value, 2, ',', '.');
}
