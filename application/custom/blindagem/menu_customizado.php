<?php
/**
 * Ajustes de visibilidade, rótulos e ordenação do menu lateral
 * @author DoutorNerd (https://doutornerd.com.br)
 */
defined('BASEPATH') or exit('No direct script access allowed');

$ci = &get_instance();
$ci->config->load('doutornerd', true, true);
$dnModulos = $ci->config->item('dn_modulos', 'doutornerd') ?: [];

if (! isset($layout['grupos']) || ! is_array($layout['grupos'])) {
    return;
}

$ocultarVendas = ! empty($dnModulos['ocultar_vendas']);
$bloquearCobrancas = ! empty($dnModulos['bloquear_cobrancas']);
$renomearOsPedido = ! empty($dnModulos['renomear_os_pedido']);
$reordenarMenu = ! empty($dnModulos['reordenar_menu']);

$todosItens = [];

foreach ($layout['grupos'] as $gIdx => $grupo) {
    if (! isset($grupo['itens']) || ! is_array($grupo['itens'])) {
        continue;
    }

    $itensFiltrados = [];
    foreach ($grupo['itens'] as $item) {
        $url = isset($item['url']) ? strtolower((string) $item['url']) : '';
        $label = isset($item['label']) ? trim((string) $item['label']) : '';
        $labelLower = strtolower($label);

        // 1. Ocultar Vendas no menu principal
        if ($ocultarVendas && ($url === 'vendas' || strpos($url, 'vendas/') === 0 || $labelLower === 'vendas')) {
            continue;
        }

        // 2. Ocultar Cobranças no menu principal
        if ($bloquearCobrancas && ($url === 'cobrancas' || strpos($url, 'cobrancas/') === 0 || strpos($labelLower, 'cobran') !== false)) {
            continue;
        }

        // 3. Filtrar e renomear subitens (ex.: dentro de Relatórios)
        if (isset($item['itens']) && is_array($item['itens'])) {
            $subFiltrados = [];
            foreach ($item['itens'] as $sub) {
                $subUrl = isset($sub['url']) ? strtolower((string) $sub['url']) : '';
                $subLabel = isset($sub['label']) ? trim((string) $sub['label']) : '';
                $subLabelLower = strtolower($subLabel);

                if ($ocultarVendas && (strpos($subUrl, 'venda') !== false || strpos($subLabelLower, 'venda') !== false)) {
                    continue;
                }
                if ($bloquearCobrancas && (strpos($subUrl, 'cobranca') !== false || strpos($subLabelLower, 'cobran') !== false)) {
                    continue;
                }
                if ($renomearOsPedido) {
                    if (strpos($subUrl, '/os') !== false || preg_match('/\b(os|o\.s\.|ordens de servi[çc]o)\b/iu', $subLabel)) {
                        $sub['label'] = preg_replace('/ordens de servi[çc]o|\bo\.s\.|\bos\b/iu', 'Pedidos', $subLabel);
                    }
                }
                $subFiltrados[] = $sub;
            }
            $item['itens'] = $subFiltrados;
        }

        // 4. Renomear item principal "OS / Ordens de Serviço" -> "Pedidos"
        if ($renomearOsPedido && ($url === 'os' || strpos($url, 'os/') === 0 || $labelLower === 'os' || strpos($labelLower, 'ordens de servi') !== false)) {
            $item['label'] = 'Pedidos';
        }

        // 5. Padronizar rótulo de Clientes para "Clientes / Fornecedores"
        if ($reordenarMenu && ($url === 'clientes' || strpos($url, 'clientes/') === 0)) {
            $item['label'] = 'Clientes / Fornecedores';
        }

        $itensFiltrados[] = $item;
        $todosItens[] = $item;
    }

    $layout['grupos'][$gIdx]['itens'] = $itensFiltrados;
}

// 6. Reordenar todo o menu na sequência definida pela PressãoRio
if ($reordenarMenu && $todosItens !== []) {
    $ordemPrioridade = static function (array $item): int {
        $url = isset($item['url']) ? strtolower((string) $item['url']) : '';
        $label = isset($item['label']) ? strtolower((string) $item['label']) : '';

        if ($url === '' || $url === 'mapos' || $label === 'início' || $label === 'inicio') return 1;
        if ($url === 'os' || strpos($url, 'os/') === 0 || $label === 'pedidos') return 2;
        if (strpos($url, 'financeiro') !== false || strpos($url, 'lancamentos') !== false || strpos($label, 'lanç') !== false || strpos($label, 'lanc') !== false) return 3;
        if ($url === 'clientes' || strpos($url, 'clientes/') === 0 || strpos($label, 'cliente') !== false) return 4;
        if ($url === 'produtos' || strpos($url, 'produtos/') === 0 || $label === 'produtos') return 5;
        if ($url === 'servicos' || strpos($url, 'servicos/') === 0 || $label === 'servi') return 6;
        if (strpos($label, 'relat') !== false) return 7;
        if (strpos($url, 'garantia') !== false || strpos($label, 'garantia') !== false) return 8;
        if ($url === 'arquivos' || strpos($url, 'arquivos/') === 0 || $label === 'arquivos') return 9;
        if (strpos($label, 'config') !== false) return 10;

        return 99;
    };

    usort($todosItens, static fn ($a, $b) => $ordemPrioridade($a) <=> $ordemPrioridade($b));

    $layout['grupos'] = [
        [
            'label' => '',
            'itens' => $todosItens,
        ],
    ];
}
