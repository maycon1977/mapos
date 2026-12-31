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
$layout['relatorios_rodape'] = null;
$layout['configuracoes_rodape'] = null;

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

        // 3. Filtrar, renomear e ordenar subitens de Relatórios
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

            if (strpos($labelNorm, 'relatorio') !== false) {
                $ordemSub = static function (array $sub) use ($normalizar): int {
                    $sNorm = $normalizar((string) ($sub['label'] ?? ''));
                    if (strpos($sNorm, 'financeiro') !== false) return 1;
                    if (strpos($sNorm, 'pedido') !== false || $sNorm === 'os') return 2;
                    if (strpos($sNorm, 'cliente') !== false) return 3;
                    if (strpos($sNorm, 'produto') !== false) return 4;
                    if (strpos($sNorm, 'servico') !== false) return 5;
                    if (strpos($sNorm, 'sku') !== false) return 6;
                    if (strpos($sNorm, 'receita') !== false || strpos($sNorm, 'mei') !== false) return 7;
                    return 99;
                };
                usort($subFiltrados, static fn ($a, $b) => $ordemSub($a) <=> $ordemSub($b));
            }

            $item['itens'] = $subFiltrados;
        }

        // 4. Renomear item principal "OS / Ordens de Serviço" -> "Pedidos"
        if ($renomearOsPedido && ($url === 'os' || strpos($url, 'os/') === 0 || $labelNorm === 'os' || strpos($labelNorm, 'ordens de servi') !== false)) {
            $item['label'] = 'Pedidos';
        }

        // 5. Quebra de linha em "Clientes e Fornecedores" e "Termos de Garantias"
        if ($url === 'clientes' || strpos($url, 'clientes/') === 0) {
            $item['label'] = "Clientes e\nFornecedores";
        }
        if (strpos($url, 'garantia') !== false || strpos($labelNorm, 'garantia') !== false) {
            $item['label'] = "Termos de\nGarantias";
        }

        // 6. Separar "Relatórios" e "Configurações" para fixar no rodapé, acima do usuário
        if (strpos($labelNorm, 'relatorio') !== false) {
            $layout['relatorios_rodape'] = $item;
            continue;
        }
        if (strpos($labelNorm, 'configurac') !== false) {
            $layout['configuracoes_rodape'] = $item;
            continue;
        }

        $itensFiltrados[] = $item;
        $todosItens[] = $item;
    }

    $layout['grupos'][$gIdx]['itens'] = $itensFiltrados;
}

// 7. Reordenar o menu principal na sequência exata
if ($reordenarMenu && $todosItens !== []) {
    $ordemPrioridade = static function (array $item) use ($normalizar): int {
        $url = isset($item['url']) ? trim(strtolower((string) $item['url']), '/') : '';
        $labelNorm = $normalizar((string) ($item['label'] ?? ''));

        if ($url === '' || $url === 'mapos' || $labelNorm === 'inicio') return 1;
        if (strpos($url, 'financeiro') !== false || strpos($url, 'lancamento') !== false || strpos($labelNorm, 'lancamento') !== false) return 2;
        if ($url === 'os' || strpos($url, 'os/') === 0 || $labelNorm === 'pedidos') return 3;
        if ($url === 'clientes' || strpos($url, 'clientes/') === 0 || strpos($labelNorm, 'cliente') !== false) return 4;
        if ($url === 'produtos' || strpos($url, 'produtos/') === 0 || $labelNorm === 'produtos') return 5;
        if ($url === 'servicos' || strpos($url, 'servicos/') === 0 || $labelNorm === 'servicos') return 6;
        if (strpos($url, 'garantia') !== false || strpos($labelNorm, 'garantia') !== false) return 7;
        if ($url === 'arquivos' || strpos($url, 'arquivos/') === 0 || $labelNorm === 'arquivos') return 8;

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
