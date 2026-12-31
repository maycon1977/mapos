<?php
/**
 * Retorna true se o acesso à Área do Cliente (/mine) estiver bloqueado em config/doutornerd.php
 * @author DoutorNerd (https://doutornerd.com.br)
 */
defined('BASEPATH') or exit('No direct script access allowed');

$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];
$dnBloquearMine = ! empty($dnModulos['bloquear_mine']);
