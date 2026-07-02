-- ============================================================================
-- Estrutura do banco de dados — Sistema de Convite e RSVP de Aniversário
--
-- Este arquivo contém apenas a ESTRUTURA (tabelas, chaves, índices).
-- Nenhum dado pessoal (convidados, presentes, senhas) é incluído aqui.
--
-- Como usar:
--   mysql -u seu_usuario -p seu_banco < database/schema.sql
-- Ou importe pelo phpMyAdmin.
--
-- Alternativa: acesse setup/install.php pelo navegador para criar
-- o banco e as tabelas automaticamente (e um admin padrão).
-- ============================================================================

SET NAMES utf8mb4;

-- ── admins ──────────────────────────────────────────────────────────────────
-- Usuários com acesso ao painel administrativo.
CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── guests ──────────────────────────────────────────────────────────────────
-- Lista de convidados cadastrados pelo administrador.
CREATE TABLE IF NOT EXISTS guests (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100)     NOT NULL,
    phone            VARCHAR(20)      NOT NULL UNIQUE COMMENT 'Somente dígitos',
    max_companions   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    deadline         DATE             NOT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── rsvps ───────────────────────────────────────────────────────────────────
-- Resposta de confirmação de presença de cada convidado (1:1 com guests).
CREATE TABLE IF NOT EXISTS rsvps (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    guest_id         INT NOT NULL,
    status           ENUM('confirmed','declined') NOT NULL,
    companions_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_guest (guest_id),
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── gifts ───────────────────────────────────────────────────────────────────
-- Lista de presentes sugeridos, cada um com um QR Code PIX gerado dinamicamente.
CREATE TABLE IF NOT EXISTS gifts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(200)  NOT NULL,
    value      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image      VARCHAR(255)  NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── gift_clicks ─────────────────────────────────────────────────────────────
-- Log de cliques no botão "PIX QR" de cada presente (estatística simples,
-- não confirma se o pagamento foi realizado).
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
