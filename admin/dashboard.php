<?php
session_start();

require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/includes/functions.php';

requireAdminSession();

$stats = getDashboardStats();
$flash = getFlash();

$adminName = h($_SESSION['admin_username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel — <?= h(ADMIN_BRAND) ?></title>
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
            --confirmed: #2ecc71;
            --declined: #e74c3c;
            --pending: #f39c12;
        }
        body { background: var(--bg); color: var(--text); font-family: 'Segoe UI', system-ui, sans-serif; }

        /* ── Navbar ── */
        .navbar-admin {
            background: var(--card-bg);
            border-bottom: 1px solid var(--border);
        }
        .navbar-brand { color: var(--gold) !important; font-weight: 700; letter-spacing: .03em; }
        .nav-link { color: var(--muted) !important; transition: color .2s; }
        .nav-link:hover, .nav-link.active { color: var(--gold) !important; }
        .nav-link i { margin-right: .3rem; }

        /* ── Page heading ── */
        .page-heading { border-bottom: 1px solid var(--border); padding-bottom: 1rem; margin-bottom: 2rem; }
        .page-heading h2 { color: var(--gold); font-size: 1.5rem; }

        /* ── Stat cards ── */
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.5rem 1.25rem;
            height: 100%;
            transition: transform .2s, box-shadow .2s;
        }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,.35); }
        .stat-icon {
            width: 52px; height: 52px;
            border-radius: .75rem;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        .icon-total    { background: rgba(201,168,76,.15);  color: var(--gold); }
        .icon-confirm  { background: rgba(46,204,113,.15);  color: var(--confirmed); }
        .icon-declined { background: rgba(231,76,60,.15);   color: var(--declined); }
        .icon-pending  { background: rgba(243,156,18,.15);  color: var(--pending); }
        .icon-comp     { background: rgba(52,152,219,.15);  color: #3498db; }

        .stat-value { font-size: 2.4rem; font-weight: 700; line-height: 1; }
        .stat-label { color: var(--muted); font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; margin-top: .35rem; }

        /* ── Quick-action cards ── */
        .action-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1rem;
            padding: 1.5rem;
            text-decoration: none;
            color: var(--text);
            display: block;
            transition: border-color .2s, transform .2s;
        }
        .action-card:hover { border-color: var(--gold); transform: translateY(-2px); color: var(--text); }
        .action-card .ac-icon { font-size: 2rem; color: var(--gold); margin-bottom: .75rem; }
        .action-card h5 { font-size: 1rem; margin-bottom: .25rem; }
        .action-card p  { font-size: .85rem; color: var(--muted); margin: 0; }

        /* ── Flash ── */
        .alert-success-custom {
            background: rgba(46,204,113,.15);
            border-color: rgba(46,204,113,.4);
            color: #7bed9f;
            border-radius: .6rem;
        }
        .alert-danger-custom {
            background: rgba(220,53,69,.15);
            border-color: rgba(220,53,69,.4);
            color: #f8a0a8;
            border-radius: .6rem;
        }
    </style>
</head>
<body>

<!-- ── Navbar ────────────────────────────────────────────── -->
<nav class="navbar navbar-expand-md navbar-admin px-3">
    <a class="navbar-brand" href="dashboard.php">
        <i class="bi bi-stars me-1"></i> <?= h(ADMIN_BRAND) ?>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" style="color:var(--muted);">
        <i class="bi bi-list fs-4"></i>
    </button>
    <div class="collapse navbar-collapse" id="adminNav">
        <ul class="navbar-nav me-auto">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php"><i class="bi bi-speedometer2"></i>Painel</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="guests.php"><i class="bi bi-people-fill"></i>Convidados</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="gifts.php"><i class="bi bi-gift-fill"></i>Presentes</a>
            </li>
        </ul>
        <ul class="navbar-nav ms-auto align-items-center">
            <li class="nav-item me-3">
                <span style="color:var(--muted);font-size:.85rem;">
                    <i class="bi bi-person-circle me-1"></i><?= $adminName ?>
                </span>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="logout.php" onclick="return confirm('Deseja sair?')">
                    <i class="bi bi-box-arrow-right"></i>Sair
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- ── Main ──────────────────────────────────────────────── -->
<main class="container-fluid py-4 px-4">

    <?php if ($flash): ?>
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success-custom' : 'alert-danger-custom' ?> d-flex align-items-center gap-2 mb-4">
            <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
            <?= h($flash['message']) ?>
        </div>
    <?php endif; ?>

    <!-- Heading -->
    <div class="page-heading d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-0"><i class="bi bi-speedometer2 me-2"></i>Painel</h2>
            <small style="color:var(--muted);">Visão geral dos confirmados</small>
        </div>
        <a href="guests.php?add=1" class="btn btn-sm" style="background:var(--gold);color:#0A0A14;font-weight:700;border-radius:.6rem;">
            <i class="bi bi-person-plus-fill me-1"></i> Novo Convidado
        </a>
    </div>

    <!-- Stat cards -->
    <div class="row g-3 mb-5">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon icon-total"><i class="bi bi-people-fill"></i></div>
                <div class="stat-value"><?= (int)($stats['total'] ?? 0) ?></div>
                <div class="stat-label">Total Convidados</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon icon-confirm"><i class="bi bi-check-circle-fill"></i></div>
                <div class="stat-value" style="color:var(--confirmed);"><?= (int)($stats['confirmed'] ?? 0) ?></div>
                <div class="stat-label">Confirmados</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon icon-declined"><i class="bi bi-x-circle-fill"></i></div>
                <div class="stat-value" style="color:var(--declined);"><?= (int)($stats['declined'] ?? 0) ?></div>
                <div class="stat-label">Recusados</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon icon-pending"><i class="bi bi-hourglass-split"></i></div>
                <div class="stat-value" style="color:var(--pending);"><?= (int)($stats['pending'] ?? 0) ?></div>
                <div class="stat-label">Pendentes</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon icon-comp"><i class="bi bi-person-plus-fill"></i></div>
                <div class="stat-value" style="color:#3498db;"><?= (int)($stats['companions'] ?? 0) ?></div>
                <div class="stat-label">Acompanhantes</div>
            </div>
        </div>
        <?php
        $totalPresentes = (int)($stats['confirmed'] ?? 0) + (int)($stats['companions'] ?? 0);
        ?>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(155,89,182,.15);color:#9b59b6;"><i class="bi bi-star-fill"></i></div>
                <div class="stat-value" style="color:#9b59b6;"><?= $totalPresentes ?></div>
                <div class="stat-label">Total Presentes</div>
            </div>
        </div>
    </div>

    <!-- Progress bar -->
    <?php if (($stats['total'] ?? 0) > 0):
        $pct = round(($stats['confirmed'] / $stats['total']) * 100);
    ?>
    <div class="mb-5">
        <div class="d-flex justify-content-between mb-1" style="font-size:.85rem;color:var(--muted);">
            <span>Taxa de confirmação</span>
            <span style="color:var(--gold);font-weight:700;"><?= $pct ?>%</span>
        </div>
        <div class="progress" style="height:10px;background:#1a1a2e;border-radius:99px;">
            <div
                class="progress-bar"
                role="progressbar"
                style="width:<?= $pct ?>%;background:linear-gradient(90deg,var(--gold),#a07a30);border-radius:99px;"
                aria-valuenow="<?= $pct ?>"
                aria-valuemin="0"
                aria-valuemax="100">
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Quick actions -->
    <h5 class="mb-3" style="color:var(--muted);font-size:.85rem;text-transform:uppercase;letter-spacing:.08em;">Ações Rápidas</h5>
    <div class="row g-3">
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="guests.php" class="action-card">
                <div class="ac-icon"><i class="bi bi-people-fill"></i></div>
                <h5>Gerenciar Convidados</h5>
                <p>Adicionar, editar e remover convidados da lista</p>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="guests.php?filter=confirmed" class="action-card">
                <div class="ac-icon" style="color:var(--confirmed);"><i class="bi bi-check-all"></i></div>
                <h5>Ver Confirmados</h5>
                <p>Lista de todos os que confirmaram presença</p>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="guests.php?filter=pending" class="action-card">
                <div class="ac-icon" style="color:var(--pending);"><i class="bi bi-clock-history"></i></div>
                <h5>Pendentes de Resposta</h5>
                <p>Convidados que ainda não responderam</p>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="gifts.php" class="action-card">
                <div class="ac-icon"><i class="bi bi-gift-fill"></i></div>
                <h5>Gerenciar Presentes</h5>
                <p>Lista de presentes e sugestões para os convidados</p>
            </a>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
