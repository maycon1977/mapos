<?php
/**
 * Bloqueia o acesso direto às rotas de /cobrancas quando ativo em config/doutornerd.php.
 * @author DoutorNerd (https://doutornerd.com.br)
 */
defined('BASEPATH') or exit('No direct script access allowed');

$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (! empty($dnModulos['bloquear_cobrancas'])) {
    $viewBloqueio = APPPATH . 'custom/blindagem/views/modulo_desativado.php';
    http_response_code(404);
    if (file_exists($viewBloqueio)) {
        $dn_titulo_bloqueio = 'Módulo de Cobranças Desativado';
        $dn_mensagem_bloqueio = 'O acesso ao módulo de cobranças está ocultado e bloqueado nesta instalação.';
        include $viewBloqueio;
        exit;
    }
    show_404();
}
