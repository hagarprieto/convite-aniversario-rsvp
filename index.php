<?php
session_start();
ini_set('display_errors', '1');
error_reporting(E_ALL);
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/donation.php';

// Se já identificado, redireciona
if (isset($_SESSION['guest_id'])) {
    header('Location: rsvp.php');
    exit;
}

$error          = '';
$submittedPhone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        $error = 'Requisição inválida. Por favor, tente novamente.';
    } else {
        $rawPhone  = $_POST['phone'] ?? '';
        $submittedPhone = $rawPhone;
        $normalized = normalizePhone($rawPhone);

        if (strlen($normalized) < 10) {
            $error = 'Por favor, informe um número de telefone válido.';
        } else {
            $guest = findGuestByPhone($normalized);

            if (!$guest) {
                $error = 'Número não encontrado na lista de convidados. '
                       . 'Verifique o número ou entre em contato com o aniversariante.';
            } else {
                $_SESSION['guest_id'] = $guest['id'];
                header('Location: rsvp.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="page-wrapper">
<img src="assets/img/topo.png" class="img-fluid" alt="" style="display:block; width:100%; max-width:1024px; margin:0 auto;">

    <!-- ===== HERO ===== -->
    <header class="hero">
        <div class="hero-inner">
            <span class="hero-badge">Você está convidado(a)</span>

            <h1 class="hero-title"><?= h(OWNER_NAME) ?></h1>
            <p class="hero-age"><em><?= h(OWNER_AGE_LABEL) ?></em></p>

            <div class="hero-details">
                <div class="detail-item">
                    <span class="detail-icon">📅</span>
                    <span><?= EVENT_DATE_FORMATTED ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-icon">🕒</span>
                    <span><?= EVENT_TIME ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-icon">📍</span>
                    <a href="<?= EVENT_MAP_URL ?>" target="_blank" rel="noopener" class="location-link">
                        <?= EVENT_VENUE ?>
                        <small><?= EVENT_ADDRESS ?></small>
                    </a>
                </div>
            </div>

            <div class="hero-emojis" aria-hidden="true">🎈&nbsp;🎂&nbsp;🎊</div>
        </div>
    </header>

    <!-- ===== IDENTIFICAÇÃO ===== -->
    <main class="identification-section">
        <div class="container">
            <div class="card">
                <h2 class="card-title">Confirmar Presença</h2>
                <p class="card-subtitle">
                    Digite seu número de telefone para verificar seu convite
                </p>

                <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <?= h($error) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="index.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">

                    <div class="form-group">
                        <label for="phone">Número de Telefone</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="(21) 99999-9999"
                            value="<?= h($submittedPhone) ?>"
                            autocomplete="tel"
                            required
                            inputmode="numeric"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Verificar Convite
                    </button>
                </form>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <p><?= h(FOOTER_MESSAGE) ?></p>
        <p class="footer-donation">
            💛 Este sistema é gratuito e open-source.
            Curtiu? Considere apoiar novos projetos gratuitos via PIX:
            <strong><?= h(DONATION_PIX_KEY) ?></strong>
        </p>
    </footer>

</div><!-- .page-wrapper -->
<script src="assets/js/main.js"></script>
</body>
</html>
