<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Remove o item "Vendas" da exibição do menu lateral quando ativo em config/doutornerd.php.
 * Espera a variável $layout['grupos'] já preenchida no menu.php.
 */
$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (! empty($dnModulos['ocultar_vendas']) && isset($layout['grupos']) && is_array($layout['grupos'])) {
    foreach ($layout['grupos'] as $gIdx => $grupo) {
        if (! isset($grupo['itens']) || ! is_array($grupo['itens'])) {
            continue;
        }
        $layout['grupos'][$gIdx]['itens'] = array_values(array_filter(
            $grupo['itens'],
            static function ($item) {
                $url = isset($item['url']) ? strtolower((string) $item['url']) : '';
                $label = isset($item['label']) ? strtolower(trim((string) $item['label'])) : '';
                return $url !== 'vendas' && strpos($url, 'vendas/') !== 0 && $label !== 'vendas';
            }
        ));
    }
}
