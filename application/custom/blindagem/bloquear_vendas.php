<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Bloqueia o acesso direto às rotas de /vendas quando ativo em config/doutornerd.php.
 */
$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (! empty($dnModulos['ocultar_vendas'])) {
    $viewBloqueio = APPPATH . 'custom/blindagem/views/modulo_desativado.php';
    http_response_code(404);
    if (file_exists($viewBloqueio)) {
        $dn_titulo_bloqueio = 'Módulo de Vendas Desativado';
        $dn_mensagem_bloqueio = 'O acesso ao módulo de vendas está ocultado e bloqueado nesta instalação.';
        include $viewBloqueio;
        exit;
    }
    show_404();
}
