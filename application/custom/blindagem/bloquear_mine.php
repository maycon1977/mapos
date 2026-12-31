<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Bloqueia o acesso direto à Área do Cliente (/mine) quando ativo em config/doutornerd.php.
 */
$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (! empty($dnModulos['bloquear_mine'])) {
    $viewBloqueio = APPPATH . 'custom/blindagem/views/modulo_desativado.php';
    http_response_code(404);
    if (file_exists($viewBloqueio)) {
        $dn_titulo_bloqueio = 'Área do Cliente Indisponível';
        $dn_mensagem_bloqueio = 'A área externa do cliente está desativada nesta instalação do sistema.';
        include $viewBloqueio;
        exit;
    }
    show_404();
}
