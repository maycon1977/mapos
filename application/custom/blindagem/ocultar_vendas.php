<?php
/**
 * Ajustes de visibilidade e rótulos do menu lateral
 * @author DoutorNerd (https://doutornerd.com.br)
 */
defined('BASEPATH') or exit('No direct script access allowed');

$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (isset($layout['grupos']) && is_array($layout['grupos'])) {
    foreach ($layout['grupos'] as $gIdx => $grupo) {
        if (! isset($grupo['itens']) || ! is_array($grupo['itens'])) {
            continue;
        }

        // 1. Remove o item "Vendas" quando ativo
        if (! empty($dnModulos['ocultar_vendas'])) {
            $layout['grupos'][$gIdx]['itens'] = array_values(array_filter(
                $grupo['itens'],
                static function ($item) {
                    $url = isset($item['url']) ? strtolower((string) $item['url']) : '';
                    $label = isset($item['label']) ? strtolower(trim((string) $item['label'])) : '';
                    return $url !== 'vendas' && strpos($url, 'vendas/') !== 0 && $label !== 'vendas';
                }
            ));
        }

        // 2. Renomeia o item "OS / Ordens de Serviço" para "Pedidos" quando ativo
        if (! empty($dnModulos['renomear_os_pedido'])) {
            foreach ($layout['grupos'][$gIdx]['itens'] as $iIdx => $item) {
                $url = isset($item['url']) ? strtolower((string) $item['url']) : '';
                if ($url === 'os' || strpos($url, 'os/') === 0) {
                    $layout['grupos'][$gIdx]['itens'][$iIdx]['label'] = 'Pedidos';
                }
            }
        }
    }
}
