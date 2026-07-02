<?php
/**
 * Modelo de configuração.
 *
 * 1. Copie este arquivo para "config.php" (na raiz do projeto).
 * 2. Preencha os dados do seu banco de dados e do seu evento.
 * 3. "config.php" está no .gitignore — suas credenciais nunca serão commitadas.
 */

// ─── Banco de Dados ──────────────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'convidados_aniversario');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ─── Evento ──────────────────────────────────────────────────────────────────
// Textos exibidos nas páginas públicas — personalize à vontade.
define('SITE_NAME',             'Minha Festa');
define('OWNER_NAME',            'Aniversariante');      // nome exibido no hero da home
define('OWNER_AGE_LABEL',       'Vamos comemorar!');    // subtítulo abaixo do nome
define('EVENT_DATE_FORMATTED',  'Sábado, 01 de Janeiro de 2027');
define('EVENT_TIME',            '19h às 23h');
define('EVENT_VENUE',           'Nome do Local');
define('EVENT_ADDRESS',         'Endereço completo do local');
define('EVENT_CEP',             '00000-000');
define('EVENT_MAP_URL',         'https://maps.app.goo.gl/');
define('FOOTER_MESSAGE',        'Feito com ❤️ para ' . OWNER_NAME);
define('ADMIN_BRAND',           SITE_NAME);             // título exibido no painel administrativo

// ─── PIX (chave que recebe os presentes da lista) ─────────────────────────────
define('PIX_KEY',           'sua-chave-pix@exemplo.com');
define('PIX_MERCHANT_NAME', 'Seu Nome');
define('PIX_MERCHANT_CITY', 'Sua Cidade');
