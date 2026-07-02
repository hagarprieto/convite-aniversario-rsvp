<?php
/**
 * Instalador do Banco de Dados
 * Acesse uma única vez pelo navegador: http://localhost/SEU_PROJETO/setup/install.php
 */
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$errors   = [];
$success  = false;
$alreadyExists = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Conecta sem banco para poder criá-lo
        $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // Cria o banco se não existir
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . DB_NAME . "`");

        // ── Tabela admins ────────────────────────────────────────────────────
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admins (
                id            INT AUTO_INCREMENT PRIMARY KEY,
                username      VARCHAR(50)  NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── Tabela guests ────────────────────────────────────────────────────
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS guests (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                name             VARCHAR(100)        NOT NULL,
                phone            VARCHAR(20)         NOT NULL UNIQUE
                                 COMMENT 'Somente dígitos',
                max_companions   TINYINT UNSIGNED    NOT NULL DEFAULT 0,
                deadline         DATE                NOT NULL,
                created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── Tabela rsvps ─────────────────────────────────────────────────────
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rsvps (
                id               INT AUTO_INCREMENT PRIMARY KEY,
                guest_id         INT NOT NULL,
                status           ENUM('confirmed','declined') NOT NULL,
                companions_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
                updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_guest (guest_id),
                FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── Tabela gifts ─────────────────────────────────────────────────────
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS gifts (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                name       VARCHAR(200)  NOT NULL,
                value      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    image      VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

            $giftColumns = $pdo->query("SHOW COLUMNS FROM gifts LIKE 'image'")->fetch();
            if (!$giftColumns) {
                $pdo->exec("ALTER TABLE gifts ADD COLUMN image VARCHAR(255) NULL AFTER value");
            }

        // ── Tabela gift_clicks ───────────────────────────────────────────────
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS gift_clicks (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                gift_id    INT NULL,
                guest_id   INT NOT NULL,
                clicked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ip_address VARCHAR(45),
                FOREIGN KEY (gift_id)  REFERENCES gifts(id)  ON DELETE SET NULL,
                FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE,
                INDEX idx_gift_id (gift_id),
                INDEX idx_guest_id (guest_id),
                INDEX idx_clicked_at (clicked_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── Admin padrão (somente se não existir) ────────────────────────────
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = 'admin'");
        $stmt->execute();
        $adminExists = (bool) $stmt->fetchColumn();

        if (!$adminExists) {
            $hash = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO admins (username, password_hash) VALUES ('admin', ?)"
            );
            $stmt->execute([$hash]);
        } else {
            $alreadyExists = true;
        }

        $success = true;

    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação — <?= h(SITE_NAME) ?></title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: #0f0f1a; color: #f0ede4; font-family: system-ui, sans-serif; }
        .card  { background: #1a1a2e; border: 1px solid rgba(201,168,76,.25); }
        .badge-gold { background: rgba(201,168,76,.15); color: #e8c56b;
                      border: 1px solid rgba(201,168,76,.3); }
        pre { background: #0a0a14; color: #c9a84c; border-radius: 6px;
              padding: 1rem; font-size: .875rem; }
        .step { border-left: 3px solid #c9a84c; padding-left: 1rem; margin-bottom: .75rem; }
    </style>
</head>
<body class="py-5">
<div class="container" style="max-width:640px">

    <div class="text-center mb-4">
        <span class="badge rounded-pill badge-gold px-3 py-2 mb-3">Instalação</span>
        <h1 class="fw-bold" style="color:#c9a84c"><?= h(SITE_NAME) ?></h1>
        <p class="text-secondary">Configuração inicial do banco de dados</p>
    </div>

    <?php if ($success): ?>
    <!-- ── Sucesso ─────────────────────────────────────────────────── -->
    <div class="card rounded-3 p-4 mb-4">
        <h5 class="mb-3" style="color:#4caf82">
            <i class="bi bi-check-circle-fill me-2"></i>Instalação concluída!
        </h5>

        <?php if ($alreadyExists): ?>
        <div class="alert alert-warning py-2 mb-3">
            <i class="bi bi-info-circle me-1"></i>
            O banco já estava instalado. Tabelas atualizadas / criadas se faltavam.
        </div>
        <?php endif; ?>

        <p class="mb-3">O banco <strong class="text-warning"><?= DB_NAME ?></strong>
           e todas as tabelas foram criados com sucesso.</p>

        <div class="mb-3">
            <p class="text-secondary small mb-1">
                <i class="bi bi-shield-lock me-1"></i>Credenciais do administrador
                <?= $alreadyExists ? '(já existentes — não foram alteradas)' : 'padrão' ?>:
            </p>
            <pre class="mb-0">Usuário : admin
Senha   : admin123</pre>
            <?php if (!$alreadyExists): ?>
            <div class="alert alert-warning py-2 mt-2 mb-0 small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <strong>Altere a senha</strong> após o primeiro acesso ao painel admin.
            </div>
            <?php endif; ?>
        </div>

        <hr class="border-secondary">
        <p class="text-secondary small mb-3">Próximos passos:</p>
        <div class="step small">Acesse o painel admin e adicione convidados e presentes</div>
        <div class="step small">Compartilhe o link <code>index.php</code> com os convidados</div>
        <div class="step small text-danger">
            <strong>Delete ou bloqueie este arquivo</strong>
            (<code>setup/install.php</code>) após instalar
        </div>

        <div class="d-flex gap-2 mt-3">
            <a href="../admin/index.php" class="btn btn-warning btn-sm">
                <i class="bi bi-gear me-1"></i>Ir para o Admin
            </a>
            <a href="../index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-house me-1"></i>Ver Site
            </a>
        </div>
    </div>

    <?php elseif (!empty($errors)): ?>
    <!-- ── Erros ──────────────────────────────────────────────────── -->
    <div class="card rounded-3 p-4 mb-4">
        <h5 class="mb-3 text-danger">
            <i class="bi bi-x-circle-fill me-2"></i>Erro na instalação
        </h5>
        <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
        <p class="small text-secondary mt-2">
            Verifique se o XAMPP está rodando, se o usuário/senha do MySQL estão
            corretos em <code>config.php</code> e tente novamente.
        </p>
        <button onclick="location.reload()" class="btn btn-outline-danger btn-sm mt-2">
            <i class="bi bi-arrow-clockwise me-1"></i>Tentar novamente
        </button>
    </div>

    <?php else: ?>
    <!-- ── Formulário inicial ─────────────────────────────────────── -->
    <div class="card rounded-3 p-4 mb-4">
        <h5 class="mb-1" style="color:#c9a84c">
            <i class="bi bi-database-add me-2"></i>Pronto para instalar
        </h5>
        <p class="text-secondary small mb-4">
            Serão criados o banco <strong class="text-warning"><?= DB_NAME ?></strong>,
            as quatro tabelas e um admin padrão.
        </p>

        <div class="mb-3">
            <p class="small text-secondary mb-2">Configuração detectada:</p>
            <table class="table table-dark table-sm table-borderless small mb-0">
                <tr><td class="text-secondary">Host</td>
                    <td><code><?= DB_HOST ?></code></td></tr>
                <tr><td class="text-secondary">Banco</td>
                    <td><code><?= DB_NAME ?></code></td></tr>
                <tr><td class="text-secondary">Usuário</td>
                    <td><code><?= DB_USER ?></code></td></tr>
            </table>
        </div>

        <form method="POST">
            <button type="submit" class="btn btn-warning w-100">
                <i class="bi bi-play-circle me-2"></i>Executar Instalação
            </button>
        </form>
    </div>
    <?php endif; ?>

</div>
</body>
</html>
