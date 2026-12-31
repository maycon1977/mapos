<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Bloqueia o acesso direto à Área do Cliente (/mine) quando ativo em config/doutornerd.php.
 */
$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (! empty($dnModulos['bloquear_mine'])) {
    show_404();
}
