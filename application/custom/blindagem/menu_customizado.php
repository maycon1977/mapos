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

$normalizar = static function (string $texto): string {
    $texto = function_exists('mb_strtolower') ? mb_strtolower(trim($texto), 'UTF-8') : strtolower(trim($texto));
    $mapa = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
    ];
    return strtr($texto, $mapa);
};

$todosItens = [];

foreach ($layout['grupos'] as $gIdx => $grupo) {
    if (! isset($grupo['itens']) || ! is_array($grupo['itens'])) {
        continue;
    }

    $itensFiltrados = [];
    foreach ($grupo['itens'] as $item) {
        $url = isset($item['url']) ? trim(strtolower((string) $item['url']), '/') : '';
        $label = isset($item['label']) ? trim((string) $item['label']) : '';
        $labelNorm = $normalizar($label);

        // 1. Ocultar Vendas no menu principal
        if ($ocultarVendas && ($url === 'vendas' || strpos($url, 'vendas/') === 0 || $labelNorm === 'vendas')) {
            continue;
        }

        // 2. Ocultar Cobranças no menu principal
        if ($bloquearCobrancas && ($url === 'cobrancas' || strpos($url, 'cobrancas/') === 0 || strpos($labelNorm, 'cobran') !== false)) {
            continue;
        }

        // 3. Filtrar e renomear subitens (ex.: dentro de Relatórios)
        if (isset($item['itens']) && is_array($item['itens'])) {
            $subFiltrados = [];
            foreach ($item['itens'] as $sub) {
                $subUrl = isset($sub['url']) ? trim(strtolower((string) $sub['url']), '/') : '';
                $subLabel = isset($sub['label']) ? trim((string) $sub['label']) : '';
                $subLabelNorm = $normalizar($subLabel);

                if ($ocultarVendas && (strpos($subUrl, 'venda') !== false || strpos($subLabelNorm, 'venda') !== false)) {
                    continue;
                }
                if ($bloquearCobrancas && (strpos($subUrl, 'cobranca') !== false || strpos($subLabelNorm, 'cobran') !== false)) {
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
        if ($renomearOsPedido && ($url === 'os' || strpos($url, 'os/') === 0 || $labelNorm === 'os' || strpos($labelNorm, 'ordens de servi') !== false)) {
            $item['label'] = 'Pedidos';
        }

        // 5. Padronizar rótulo de Clientes para "Clientes / Fornecedores"
        if ($reordenarMenu && ($url === 'clientes' || strpos($url, 'clientes/') === 0)) {
            $item['label'] = 'Clientes e<br>Fornecedores';
        }

        $itensFiltrados[] = $item;
        $todosItens[] = $item;
    }

    $layout['grupos'][$gIdx]['itens'] = $itensFiltrados;
}

// 6. Reordenar todo o menu na sequência definida
if ($reordenarMenu && $todosItens !== []) {
    $ordemPrioridade = static function (array $item) use ($normalizar): int {
        $url = isset($item['url']) ? trim(strtolower((string) $item['url']), '/') : '';
        $labelNorm = $normalizar((string) ($item['label'] ?? ''));

        if ($url === '' || $url === 'mapos' || $labelNorm === 'inicio') {
            return 1;
        }
        if ($url === 'os' || strpos($url, 'os/') === 0 || $labelNorm === 'pedidos') {
            return 2;
        }
        if (strpos($url, 'Lançamentos') !== false || strpos($url, 'lancamento') !== false || strpos($labelNorm, 'lancamento') !== false) {
            return 3;
        }
        if ($url === 'clientes' || strpos($url, 'clientes/') === 0 || strpos($labelNorm, 'cliente') !== false) {
            return 4;
        }
        if ($url === 'produtos' || strpos($url, 'produtos/') === 0 || $labelNorm === 'produtos') {
            return 5;
        }
        if ($url === 'servicos' || strpos($url, 'servicos/') === 0 || $labelNorm === 'servicos') {
            return 6;
        }
        if (strpos($labelNorm, 'relatorio') !== false) {
            return 7;
        }
        if (strpos($url, 'garantia') !== false || strpos($labelNorm, 'garantia') !== false) {
            return 8;
        }
        if ($url === 'arquivos' || strpos($url, 'arquivos/') === 0 || $labelNorm === 'arquivos') {
            return 9;
        }
        if (strpos($labelNorm, 'configurac') !== false) {
            return 10;
        }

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
