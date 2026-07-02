<?php
/**
 * Chave PIX do autor original do projeto, usada apenas na nota de apoio
 * exibida no rodapé (página pública e login do admin).
 *
 * Isso é independente do PIX_KEY do config.php, que é a chave do
 * dono do evento/lista de presentes. Sinta-se à vontade para editar
 * ou remover esta nota no seu fork.
 */
if (!defined('DONATION_PIX_KEY')) {
    define('DONATION_PIX_KEY', 'herminio.prieto@gmail.com');
}
