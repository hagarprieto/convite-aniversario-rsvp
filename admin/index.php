<?php
session_start();

require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/includes/donation.php';

// Já autenticado → redireciona para o painel
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de segurança inválido. Tente novamente.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Preencha usuário e senha.';
        } elseif (loginAdmin($username, $password)) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Usuário ou senha inválidos.';
        }
    }
}

$csrf = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — <?= h(ADMIN_BRAND) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --bg: #0A0A14;
            --card-bg: #12121F;
            --border: #2a2a3d;
            --gold: #C9A84C;
            --gold-hover: #e0bc6a;
            --text: #e8e8f0;
            --muted: #7a7a9a;
        }
        body {
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .login-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 0 40px rgba(201,168,76,.12);
        }
        .brand-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--gold), #a07a30);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
            font-size: 1.75rem;
            color: #0A0A14;
        }
        h1 { color: var(--gold); font-size: 1.4rem; }
        .form-label { color: var(--muted); font-size: .85rem; letter-spacing: .04em; text-transform: uppercase; }
        .form-control {
            background: #1a1a2e;
            border: 1px solid var(--border);
            color: var(--text);
            border-radius: .6rem;
        }
        .form-control:focus {
            background: #1a1a2e;
            border-color: var(--gold);
            color: var(--text);
            box-shadow: 0 0 0 .2rem rgba(201,168,76,.2);
        }
        .btn-gold {
            background: linear-gradient(135deg, var(--gold), #a07a30);
            color: #0A0A14;
            font-weight: 700;
            border: none;
            border-radius: .6rem;
            padding: .65rem 1.5rem;
            transition: filter .2s;
        }
        .btn-gold:hover { filter: brightness(1.15); color: #0A0A14; }
        .alert-danger {
            background: rgba(220,53,69,.15);
            border-color: rgba(220,53,69,.4);
            color: #f8a0a8;
            border-radius: .6rem;
        }
        .footer-donation {
            text-align: center;
            font-size: .75rem;
            color: var(--muted);
            margin-top: 1.5rem;
            opacity: .8;
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="brand-icon"><i class="bi bi-shield-lock-fill"></i></div>
    <h1 class="text-center mb-1">Área Administrativa</h1>
    <p class="text-center mb-4" style="color:var(--muted);font-size:.9rem;"><?= h(ADMIN_BRAND) ?></p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">

        <div class="mb-3">
            <label for="username" class="form-label">Usuário</label>
            <div class="input-group">
                <span class="input-group-text" style="background:#1a1a2e;border-color:var(--border);color:var(--muted);">
                    <i class="bi bi-person-fill"></i>
                </span>
                <input
                    type="text"
                    class="form-control"
                    id="username"
                    name="username"
                    value="<?= h($_POST['username'] ?? '') ?>"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label">Senha</label>
            <div class="input-group">
                <span class="input-group-text" style="background:#1a1a2e;border-color:var(--border);color:var(--muted);">
                    <i class="bi bi-lock-fill"></i>
                </span>
                <input
                    type="password"
                    class="form-control"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>
        </div>

        <button type="submit" class="btn btn-gold w-100">
            <i class="bi bi-box-arrow-in-right me-1"></i> Entrar
        </button>
    </form>

    <p class="footer-donation">
        💛 Sistema gratuito e open-source.
        Apoie novos projetos via PIX: <strong><?= h(DONATION_PIX_KEY) ?></strong>
    </p>
</div>
</body>
</html>
