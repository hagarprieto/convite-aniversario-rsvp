<?php
session_start();
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

$guest = requireGuestSession();
$deadlinePassed = isDeadlinePassed($guest['deadline']);
$rsvp  = getGuestRsvp($guest['id']);
$flash = getFlash();

// ── Processa o POST ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        setFlash('error', 'Requisição inválida. Por favor, tente novamente.');
    } elseif ($deadlinePassed) {
        setFlash('error', 'O prazo para confirmação já encerrou.');
    } else {
        $status = $_POST['status'] ?? '';

        if (!in_array($status, ['confirmed', 'declined'], true)) {
            setFlash('error', 'Selecione uma opção antes de enviar.');
        } else {
            $companions = 0;
            if ($status === 'confirmed' && $guest['max_companions'] > 0) {
                $companions = (int)($_POST['companions'] ?? 0);
                $companions = max(0, min($companions, (int)$guest['max_companions']));
            }

            saveRsvp((int)$guest['id'], $status, $companions);

            if ($status === 'confirmed') {
                $msg = 'Presença confirmada! 🎉 Será um prazer tê-lo(a) na festa.';
                if ($companions > 0) {
                    $msg .= ' ' . $companions . ' acompanhante' . ($companions > 1 ? 's' : '') . ' registrado' . ($companions > 1 ? 's' : '') . '.';
                }
                setFlash('success', $msg);
            } else {
                setFlash('info', 'Resposta registrada. Obrigado por avisar — sentiremos sua falta!');
            }
        }
    }
    header('Location: rsvp.php');
    exit;
}

// Recarrega o RSVP após eventual POST (PRG)
$rsvp  = getGuestRsvp($guest['id']);
$flash = getFlash();

$firstName = explode(' ', $guest['name'])[0];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmação — <?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="page-wrapper">
<img src="assets/img/topo.png" class="img-fluid" alt="" style="display:block; width:100%; max-width:1024px; margin:0 auto;">

    <header class="page-header">
        <div class="container">
            <a href="index.php" class="back-link" onclick="sessionClear(event)">
                ← Voltar
            </a>
            <span class="page-header-title"><?= SITE_NAME ?></span>
        </div>
    </header>

    <main class="rsvp-section">
        <div class="container">

            <!-- Saudação -->
            <div class="greeting">
                <span class="greeting-label">Olá,</span>
                <span class="greeting-name"><?= h($firstName) ?>!</span>
            </div>

            <!-- Flash -->
            <?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>" role="alert">
                <?= h($flash['message']) ?>
            </div>
            <?php endif; ?>

            <!-- Prazo expirado -->
            <?php if ($deadlinePassed): ?>
            <div class="card">
                <div class="rsvp-status declined">
                    <span class="status-icon">⏰</span>
                    <span class="status-label">Prazo encerrado</span>
                    <span class="status-text">Confirmações fechadas</span>
                    <span class="status-detail">
                        O prazo para confirmação foi <?= h(date('d/m/Y', strtotime($guest['deadline']))) ?>.
                        Para participar, entre em contato direto com o aniversariante.
                    </span>
                </div>

                <?php if ($rsvp): ?>
                <div class="divider"><span class="divider-text">Sua resposta registrada</span></div>
                <div class="rsvp-status <?= $rsvp['status'] === 'confirmed' ? 'confirmed' : 'declined' ?>">
                    <span class="status-icon"><?= $rsvp['status'] === 'confirmed' ? '✓' : '✗' ?></span>
                    <span class="status-text">
                        <?= $rsvp['status'] === 'confirmed' ? 'Presença confirmada' : 'Presença recusada' ?>
                    </span>
                    <?php if ($rsvp['status'] === 'confirmed' && $rsvp['companions_count'] > 0): ?>
                    <span class="status-detail">
                        + <?= (int)$rsvp['companions_count'] ?> acompanhante<?= $rsvp['companions_count'] > 1 ? 's' : '' ?>
                    </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="divider"></div>
                <a href="gifts.php" class="btn btn-outline">🎁 Ver Lista de Presentes</a>
            </div>

            <?php else: ?>
            <!-- ── Formulário de RSVP ────────────────────────────────── -->
            <div class="card">

                <?php if ($rsvp): ?>
                <!-- Status atual -->
                <div class="rsvp-status <?= $rsvp['status'] === 'confirmed' ? 'confirmed' : 'declined' ?> mb-2">
                    <span class="status-icon"><?= $rsvp['status'] === 'confirmed' ? '✓' : '✗' ?></span>
                    <span class="status-label">Sua resposta atual</span>
                    <span class="status-text">
                        <?= $rsvp['status'] === 'confirmed' ? 'Presença confirmada' : 'Presença recusada' ?>
                    </span>
                    <?php if ($rsvp['status'] === 'confirmed' && $rsvp['companions_count'] > 0): ?>
                    <span class="status-detail">
                        + <?= (int)$rsvp['companions_count'] ?> acompanhante<?= $rsvp['companions_count'] > 1 ? 's' : '' ?>
                    </span>
                    <?php endif; ?>
                </div>
                <p class="text-center text-muted mb-2">Você pode alterar sua resposta abaixo.</p>
                <?php else: ?>
                <h2 class="card-title">Você vai à festa?</h2>
                <p class="card-subtitle">
                    Evento: <?= EVENT_DATE_FORMATTED ?> · <?= EVENT_TIME ?>
                </p>
                <?php endif; ?>

                <form method="POST" action="rsvp.php" id="rsvp-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                    <input type="hidden" name="status"     id="status-input" value="<?= h($rsvp['status'] ?? '') ?>">

                    <!-- Botões de opção -->
                    <div class="rsvp-options" role="group" aria-label="Confirmação de presença">
                        <button type="button"
                                class="rsvp-option <?= ($rsvp['status'] ?? '') === 'confirmed' ? 'active' : '' ?>"
                                data-status="confirmed"
                                aria-pressed="<?= ($rsvp['status'] ?? '') === 'confirmed' ? 'true' : 'false' ?>">
                            <span class="option-icon">✓</span>
                            <span class="option-label">Confirmar</span>
                            <span class="option-sub">Estarei presente!</span>
                        </button>
                        <button type="button"
                                class="rsvp-option <?= ($rsvp['status'] ?? '') === 'declined' ? 'active' : '' ?>"
                                data-status="declined"
                                aria-pressed="<?= ($rsvp['status'] ?? '') === 'declined' ? 'true' : 'false' ?>">
                            <span class="option-icon">✗</span>
                            <span class="option-label">Recusar</span>
                            <span class="option-sub">Não poderei comparecer</span>
                        </button>
                    </div>

                    <?php if ((int)$guest['max_companions'] > 0): ?>
                    <!-- Acompanhantes (visível só ao confirmar) -->
                    <div id="companion-section"
                         style="display: <?= ($rsvp['status'] ?? '') === 'confirmed' ? 'block' : 'none' ?>;">
                        <div class="companion-selector">
                            <p class="companion-selector-title">Acompanhantes</p>
                            <div class="companion-counter">
                                <button type="button" class="counter-btn" id="decrement" aria-label="Diminuir">−</button>
                                <span class="counter-value" id="counter-display">
                                    <?= $rsvp ? (int)$rsvp['companions_count'] : 0 ?>
                                </span>
                                <button type="button" class="counter-btn" id="increment" aria-label="Aumentar">+</button>
                            </div>
                            <p class="counter-label">acompanhante<?= (int)$guest['max_companions'] > 1 ? 's' : '' ?></p>
                            
                            <input type="hidden"
                                   name="companions"
                                   id="companions"
                                   value="<?= $rsvp ? (int)$rsvp['companions_count'] : 0 ?>"
                                   data-max="<?= (int)$guest['max_companions'] ?>">
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="submit"
                            class="btn btn-primary mt-2"
                            id="submit-btn"
                            <?= !$rsvp ? 'disabled' : '' ?>>
                        <?= $rsvp ? 'Atualizar Resposta' : 'Enviar Resposta' ?>
                    </button>
                </form>

                <div class="divider"></div>
                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <a href="gifts.php" class="btn btn-outline">🎁 Ver Lista de Presentes</a>
                    <a href="<?= h(EVENT_MAP_URL) ?>" class="btn btn-outline" target="_blank" rel="noopener noreferrer">📍 Como Chegar</a>
                    <a href="logout.php" class="btn btn-outline">🚪 Encerrar Sessão</a>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </main>

    <footer class="site-footer">
        <p><?= h(FOOTER_MESSAGE) ?></p>
    </footer>

</div>
<script src="assets/js/main.js"></script>
<script>
function sessionClear(e) {
    // Apenas navega normalmente; a sessão permanece para o usuário volcar se quiser
}
</script>
</body>
</html>
