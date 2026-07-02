<?php
session_start();
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/pix.php';

$guest = requireGuestSession();

$db    = getDb();
$stmt  = $db->query('SELECT * FROM gifts ORDER BY value ASC, name ASC');
$gifts = $stmt->fetchAll();

// Pré-calcula o payload PIX para cada presente
foreach ($gifts as &$gift) {
    $gift['pix_payload'] = generatePixPayload(
        PIX_KEY,
        PIX_MERCHANT_NAME,
        PIX_MERCHANT_CITY,
        (float)$gift['value'],
        'Presente'
    );
}
unset($gift);

// Payload genérico (sem valor fixo) para "contribuição livre"
$pixPayloadFree = generatePixPayload(PIX_KEY, PIX_MERCHANT_NAME, PIX_MERCHANT_CITY, null, 'Presente');
$firstName = explode(' ', $guest['name'])[0];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Presentes — <?= SITE_NAME ?></title>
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
            <a href="rsvp.php" class="back-link">← Confirmação</a>
            <span class="page-header-title"><?= SITE_NAME ?></span>
        </div>
    </header>

    <main class="gifts-section">
        <div class="container">

            <div class="gifts-header">
                <h1 class="gifts-title">Lista de Presentes</h1>
                <p class="gifts-subtitle">
                    Olá, <?= h($firstName) ?>! Se quiser presentear, escolha um item abaixo
                    e use o PIX para enviar seu Presente. Este recurso é apenas um facilitador, o mais importante é sua presença.💛
                </p>
            </div>

            <!-- Guest ID for logging -->
            <input type="hidden" id="guest-id" value="<?= (int)$guest['id'] ?>">

            <?php if (empty($gifts)): ?>
            <div class="card text-center">
                <p style="font-size:2.5rem; margin-bottom:.75rem;">🎁</p>
                <p class="text-muted">A lista de presentes ainda está sendo preparada.<br>Volte em breve!</p>
            </div>
            <?php else: ?>

            <div class="card gifts-card">
                <div class="gift-grid">
                    <?php foreach ($gifts as $gift): ?>
                    <div class="gift-item">
                        <?php if (!empty($gift['image'])): ?>
                        <img
                            src="assets/uploads/gifts/<?= h($gift['image']) ?>"
                            alt="<?= h($gift['name']) ?>"
                            class="gift-image">
                        <?php endif; ?>
                        <div class="gift-info">
                            <div class="gift-name"><?= h($gift['name']) ?></div>
                            <div class="gift-value">
                                R$ <?= number_format((float)$gift['value'], 2, ',', '.') ?>
                            </div>
                        </div>
                        <button
                            class="gift-pix-btn"
                            data-gift-id="<?= (int)$gift['id'] ?>"
                            data-pix="<?= h($gift['pix_payload']) ?>"
                            data-name="<?= h($gift['name']) ?>"
                            data-value="<?= h(number_format((float)$gift['value'], 2, ',', '.')) ?>"
                            aria-label="Ver QR Code PIX para <?= h($gift['name']) ?>">
                            PIX QR
                        </button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php endif; ?>

            <!-- Contribuição livre -->
            <div class="card free-pix-card">
                <div class="free-pix-inner">
                    <div>
                        <p class="free-pix-title">Presente que tocar seu coração</p>
                        <p class="free-pix-desc">
                            Prefere enviar qualquer valor? Use o QR abaixo
                            e defina o valor diretamente no seu app de pagamento.
                        </p>
                    </div>
                    <button
                        class="gift-pix-btn btn-sm"
                        data-gift-id="0"
                        data-pix="<?= h($pixPayloadFree) ?>"
                        data-name="Presente que tocar seu coração"
                        data-value=""
                        aria-label="Ver QR Code PIX para presente que tocar seu coração">
                        PIX QR
                    </button>
                </div>
            </div>

            <div class="pix-info">
                <p>🔒 Todos os pagamentos vão direto para a chave PIX do aniversariante.</p>
                <p class="text-muted">Chave: <strong><?= h(PIX_KEY) ?></strong></p>
            </div>

        </div>
    </main>

    <footer class="site-footer">
        <p><?= h(FOOTER_MESSAGE) ?></p>
    </footer>

</div>

<!-- ── Modal QR Code ────────────────────────────────────────────────────── -->
<div class="modal-overlay" id="qr-modal" role="dialog" aria-modal="true" aria-labelledby="modal-gift-name">
    <div class="modal-box">
        <h2 class="modal-title" id="modal-gift-name">Presente</h2>
        <p class="modal-subtitle" id="modal-gift-value"></p>

        <canvas id="qrcode-canvas" width="220" height="220" aria-label="QR Code PIX"></canvas>

        <div class="pix-key-display">
            <strong>Chave PIX</strong>
            <?= h(PIX_KEY) ?>
        </div>

        <p style="font-size:.8rem; color:var(--text-muted); margin-bottom:1rem;">
            Escaneie com o aplicativo do seu banco.
        </p>

        <button class="modal-close" id="modal-close" type="button">Fechar</button>
    </div>
</div>

<!-- qrcode (node-qrcode browser build — exposes QRCode.toCanvas) -->
<script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
