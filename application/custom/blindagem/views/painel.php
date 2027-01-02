<?php
/**
 * Painel inicial customizado (blindado em application/custom/blindagem/views/painel.php).
 *
 * - Opção A: consulta dados extras via $this->db usando a estrutura real do Map-OS sem modificar Mapos.php.
 * - Compatível com CSP (script-src 'self' e style-src sem unsafe-inline): sem style="" e sem JS inline; interações em assets/js/dn-painel.js e estilos próprios em assets/css/dn-painel.css.
 *
 * @var string              $hoje
 * @var array<string, bool> $pode
 * @var bool                $instalador_no_servidor
 * @var list<string>        $avisos_sistema
 */

// Cache-busting automático para CSS e JS
$dnCssPath = FCPATH . 'assets/css/dn-painel.css';
$dnJsPath = FCPATH . 'assets/js/dn-painel.js';
$dnCssVer = is_file($dnCssPath) ? (string) filemtime($dnCssPath) : (string) time();
$dnJsVer = is_file($dnJsPath) ? (string) filemtime($dnJsPath) : (string) time();

// [DOUTORNERD_HOOK] Lê flags de ocultação de Vendas
$dnOcultarVendas = false;
$dnConfigFile = APPPATH . 'config/doutornerd.php';
if (file_exists($dnConfigFile)) {
    $this->config->load('doutornerd', true, true);
    $dnModulos = $this->config->item('dn_modulos', 'doutornerd') ?: [];
    $dnOcultarVendas = ! empty($dnModulos['ocultar_vendas']);
}

// Todas as referências visíveis desta view usam "Pedido" / "Pedidos"
$dnTermoPlural = 'Pedidos';
$dnTermoPluralMin = 'pedidos';
$dnTermoCurto = 'Pedidos';
$dnTermoSing = 'Pedido';
$dnTermoNenhum = 'Nenhum pedido em aberto.';
$dnPodeVerValores = ! empty($pode['lancamentos']) || ! empty($pode['balanco']);

$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$selectNativoClasse = 'w-full rounded-md border border-border bg-surface px-3 py-2 text-sm text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-ring';

// -----------------------------------------------------------------------------
// Coleta blindada de TODOS os Pedidos (exceto etapas Cancelada e Faturada)
// -----------------------------------------------------------------------------
$dnStatusLista = [];
$dnStatusIdsExcluidos = [];
$dnStatusNomesExcluidos = [];
$dnStatusOrdemMapa = [];
$dnAgendaStatusMap = [];
$dnTodosOsPedidos = [];
$dnResumoStatus = [];
$dnTotalQtdGeral = 0;
$dnTotalValorGeral = 0.0;
$dnTemDataAlteracao = $this->db->field_exists('dataAlteracao', 'os');

if (! empty($pode['os'])) {
    $dnStatusLista = osStatusLista();
    $dnMapaCor = [];
    $dnOrdemIdx = 1;

    foreach ($dnStatusLista as $st) {
        $stId = (int) ($st->id ?? 0);
        $etapa = mb_strtolower(trim((string) ($st->etapa ?? '')));
        $nome = trim((string) $st->nome);
        $nomeMin = mb_strtolower($nome);
        $dnMapaCor[$stId] = (string) ($st->cor ?? 'neutral');
        $dnStatusOrdemMapa[$stId] = $dnOrdemIdx++;

        if (
            in_array($etapa, ['cancelada', 'cancelado', 'faturada', 'faturado', 'finalizada', 'finalizado'], true)
            || strpos($nomeMin, 'cancelad') !== false
            || strpos($nomeMin, 'faturad') !== false
        ) {
            if (isset($st->id)) {
                $dnStatusIdsExcluidos[] = $stId;
            }
            $dnStatusNomesExcluidos[] = $nome;
        }
    }

    // Subqueries de total idênticas às do Os_model::listar()
    $dnTotalProdutosSql = '(SELECT COALESCE(SUM(produtos_os.subTotal), 0) FROM produtos_os WHERE produtos_os.os_id = os.idOs)';
    $dnValorServicoSql = 'COALESCE(NULLIF(servicos_os.preco, 0), servicos.preco, 0) * COALESCE(NULLIF(servicos_os.quantidade, 0), 1)';
    if ($this->db->field_exists('desconto', 'servicos_os') && $this->db->field_exists('desconto', 'produtos_os')) {
        $dnValorServicoSql = "CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE {$dnValorServicoSql} END";
    }
    $dnTotalServicosSql = "(SELECT COALESCE(SUM({$dnValorServicoSql}), 0)"
        . ' FROM servicos_os LEFT JOIN servicos ON servicos.idServicos = servicos_os.servicos_id WHERE servicos_os.os_id = os.idOs)';

    $camposSelect = 'os.idOs, os.dataInicial, os.dataFinal, os.descricaoProduto, os.status_id, os.faturado, os.desconto, os.valor_desconto, os.clientes_id';
    if ($dnTemDataAlteracao) {
        $camposSelect .= ', os.dataAlteracao';
    }
    $this->db->select($camposSelect);
    $this->db->select(OS_STATUS_CAMPOS);
    $this->db->select('clientes.nomeCliente');
    $this->db->select($dnTotalProdutosSql . ' AS totalProdutos', false);
    $this->db->select($dnTotalServicosSql . ' AS totalServicos', false);
    $this->db->from('os');
    $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
    osStatusJuntar($this->db);

    if ($dnStatusIdsExcluidos !== []) {
        $this->db->where_not_in('os.status_id', $dnStatusIdsExcluidos);
    }

    $this->db->order_by('os.idOs', 'DESC');
    $dnQuery = $this->db->get();
    $dnTodosOsPedidos = $dnQuery ? $dnQuery->result() : [];

    $dnPorStatusId = [];
    foreach ($dnTodosOsPedidos as $p) {
        $bruto = (float) ($p->totalProdutos ?? 0) + (float) ($p->totalServicos ?? 0);
        $p->totalCalculado = (float) ($p->valor_desconto ?? 0) > 0 ? (float) $p->valor_desconto : $bruto;

        $stId = (int) ($p->status_id ?? 0);
        $stNomeTxt = trim((string) ($p->status ?? 'Sem status'));
        $dnAgendaStatusMap[(string) (int) $p->idOs] = $stNomeTxt;

        if (! isset($dnPorStatusId[$stId])) {
            $dnPorStatusId[$stId] = ['qtd' => 0, 'valor' => 0.0, 'nome' => $stNomeTxt];
        }
        $dnPorStatusId[$stId]['qtd']++;
        $dnPorStatusId[$stId]['valor'] += $p->totalCalculado;
        $dnTotalQtdGeral++;
        $dnTotalValorGeral += $p->totalCalculado;
    }

    $dnCorHexMap = [
        'success' => '#16a34a',
        'warning' => '#f59e0b',
        'danger' => '#dc2626',
        'info' => '#2563eb',
        'progress' => '#0ea5e9',
        'neutral' => '#64748b',
        'azulescuro' => '#1e3a8a',
        'roxo' => '#7c3aed',
    ];

    foreach ($dnStatusLista as $st) {
        $stId = (int) ($st->id ?? 0);
        $stNome = trim((string) $st->nome);
        if (in_array($stId, $dnStatusIdsExcluidos, true) || in_array($stNome, $dnStatusNomesExcluidos, true)) {
            continue;
        }
        $qtd = $dnPorStatusId[$stId]['qtd'] ?? 0;
        $val = $dnPorStatusId[$stId]['valor'] ?? 0.0;
        $variante = osStatusPill($stNome, $st->cor ?? null)['variant'] ?? 'neutral';
        $corRaw = trim((string) ($st->cor ?? ''));
        $corHex = (strpos($corRaw, '#') === 0) ? $corRaw : ($dnCorHexMap[$variante] ?? '#64748b');

        $dnResumoStatus[] = [
            'id' => $stId,
            'status' => $stNome,
            'cor' => $corHex,
            'variante' => $variante,
            'qtd' => $qtd,
            'valor' => $val,
        ];
        unset($dnPorStatusId[$stId]);
    }
    foreach ($dnPorStatusId as $stId => $dados) {
        $dnResumoStatus[] = [
            'id' => $stId,
            'status' => $dados['nome'],
            'cor' => '#64748b',
            'variante' => 'neutral',
            'qtd' => $dados['qtd'],
            'valor' => $dados['valor'],
        ];
    }
}

// -----------------------------------------------------------------------------
// Coleta blindada de TODOS os lançamentos pendentes (verificando colunas)
// -----------------------------------------------------------------------------
$dnLancamentosPendentes = $lancamentos_lista ?? [];
if (! empty($pode['lancamentos'])) {
    $camposLanc = ['idLancamentos', 'descricao', 'cliente_fornecedor', 'data_vencimento', 'tipo', 'valor'];
    $temValorDescontoLanc = $this->db->field_exists('valor_desconto', 'lancamentos');
    $temDescontoLanc = $this->db->field_exists('desconto', 'lancamentos');
    if ($temValorDescontoLanc) {
        $camposLanc[] = 'valor_desconto';
    }
    if ($temDescontoLanc) {
        $camposLanc[] = 'desconto';
    }

    $this->db->select(implode(', ', $camposLanc));
    $this->db->from('lancamentos');
    $this->db->where('baixado', 0);
    $this->db->order_by('data_vencimento', 'ASC');
    $dnQueryLanc = $this->db->get();
    if ($dnQueryLanc) {
        $dnLancamentosPendentes = $dnQueryLanc->result();
        foreach ($dnLancamentosPendentes as $l) {
            $vd = $temValorDescontoLanc ? (float) ($l->valor_desconto ?? 0) : 0.0;
            $l->liquido = $vd > 0 ? $vd : (float) ($l->valor ?? 0);
        }
    }
}

// -----------------------------------------------------------------------------
// Coleta blindada de TODOS os produtos com estoque crítico (verificando colunas)
// -----------------------------------------------------------------------------
$dnEstoqueCritico = $estoque_lista ?? [];
if (! empty($pode['produtos']) && $this->db->field_exists('estoqueMinimo', 'produtos')) {
    $this->db->select('idProdutos, descricao, estoque, estoqueMinimo');
    $this->db->from('produtos');
    $this->db->group_start();
    $this->db->where('estoque <= estoqueMinimo', null, false);
    $this->db->or_where('estoque <=', 0);
    $this->db->group_end();
    $this->db->order_by('estoque', 'ASC');
    $this->db->order_by('descricao', 'ASC');
    $dnQueryEst = $this->db->get();
    if ($dnQueryEst) {
        $dnEstoqueCritico = $dnQueryEst->result();
    }
}

$dadosDoModulo = [];
if (! empty($pode['balanco'])) {
    $dadosDoModulo['balanco'] = $balanco;
}
?>
<link rel="stylesheet" href="<?= e(base_url('assets/css/dn-painel.css') . '?v=' . $dnCssVer) ?>">

<div id="dn-painel-root" class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('painel/painel') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Painel</h1>
            <p class="text-caption text-muted"><?= e(ucfirst(painelDataPorExtenso($hoje))) ?></p>
        </div>
    </header>

    <?php foreach ($avisos_sistema ?? [] as $aviso) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => $aviso]) ?>
    <?php } ?>

    <?php if (! empty($instalador_no_servidor)) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'A pasta install ainda está no servidor. Ela já não funciona, mas apague-a do servidor para não deixar arquivos desnecessários expostos.']) ?>
    <?php } ?>

    <?php // 1) Agenda dos Pedidos ?>
    <?php if (! empty($pode['os'])) { ?>
        <section class="<?= e($caixa) ?> mt-4 min-w-0" aria-labelledby="titulo-agenda">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="titulo-agenda" class="text-heading-sm text-text">Agenda dos Pedidos</h2>
                <div class="sm:w-56">
                    <select id="agenda-status" name="status" data-agenda-status aria-label="Status dos Pedidos" class="<?= e($selectNativoClasse) ?>">
                        <option value="">Todos os status</option>
                        <?php foreach ($dnStatusLista as $st) { ?>
                            <option value="<?= e($st->nome) ?>"><?= e($st->nome) ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div
                class="painel-agenda mt-4 min-h-96"
                data-agenda="<?= e(site_url('mapos/calendario')) ?>"
                data-dn-status-map="<?= e(json_encode($dnAgendaStatusMap, JSON_UNESCAPED_UNICODE)) ?>"
                aria-live="polite"
            >
                <p class="text-caption text-muted" data-agenda-carregando>Carregando a agenda…</p>
            </div>
        </section>

        <?php // 2) Pedidos com Pendências ?>
        <section class="<?= e($caixa) ?> dn-sem-marcador min-w-0" aria-labelledby="titulo-lista-os">
            <div class="dn-pedidos-header">
                <h2 id="titulo-lista-os" class="text-heading-sm text-text dn-pedidos-title">Pedidos com Pendências</h2>
                <div class="dn-pedidos-controls">
                    <select id="dn-filtro-status-pedidos" data-dn-status-select aria-label="Filtrar pedidos por status" class="<?= e($selectNativoClasse) ?>">
                        <option value="__todos__"><?= e('Todos os ' . $dnTermoPlural . ' (' . $dnTotalQtdGeral . ')') ?></option>
                        <?php foreach ($dnResumoStatus as $item) { ?>
                            <option value="<?= e((string) $item['id']) ?>"><?= e($item['status'] . ' (' . $item['qtd'] . ')') ?></option>
                        <?php } ?>
                    </select>
                    <select data-dn-mobile-sort="[data-dn-pedidos-mobile]" aria-label="Ordenar pedidos" class="<?= e($selectNativoClasse) ?> dn-mobile-only">
                        <option value="num:desc">Nº ↓</option>
                        <option value="num:asc">Nº ↑</option>
                        <option value="cliente:asc">Cliente A-Z</option>
                        <option value="status-ordem:asc">Status</option>
                        <option value="atualizado:desc">Atualizado ↓</option>
                        <option value="atualizado:asc">Atualizado ↑</option>
                        <?php if ($dnPodeVerValores) { ?>
                            <option value="total:desc">Total ↓</option>
                            <option value="total:asc">Total ↑</option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div class="mt-3">
                <?php if ($dnTodosOsPedidos === []) { ?>
                    <?= component('empty-state', ['title' => $dnTermoNenhum, 'message' => 'Nenhum registro ativo encontrado.', 'icon' => 'wrench', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <?php // Versão Desktop / Tablet (tabela original) ?>
                    <div class="dn-desktop-only overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm" data-dn-tabela-pedidos data-dn-sortable>
                            <thead>
                                <tr class="border-b border-border text-caption text-muted">
                                    <th class="py-2 pr-3 font-medium" aria-sort="descending">
                                        <button type="button" data-dn-sort="num" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Nº</span>
                                            <span data-dn-sort-icon aria-hidden="true">↓</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 font-medium" aria-sort="none">
                                        <button type="button" data-dn-sort="cliente" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Cliente</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 font-medium" aria-sort="none">
                                        <button type="button" data-dn-sort="status-ordem" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Status</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 text-right font-medium" aria-sort="none">
                                        <button type="button" data-dn-sort="entrada" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Início</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 text-right font-medium" aria-sort="none">
                                        <button type="button" data-dn-sort="atualizado" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Atualizado em</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <?php if ($dnPodeVerValores) { ?>
                                        <th class="py-2 pl-3 text-right font-medium" aria-sort="none">
                                            <button type="button" data-dn-sort="total" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                                <span>Total</span>
                                                <span data-dn-sort-icon aria-hidden="true">↕</span>
                                            </button>
                                        </th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/60">
                                <?php foreach ($dnTodosOsPedidos as $p) {
                                    $stId = (int) ($p->status_id ?? 0);
                                    $stNome = trim((string) ($p->status ?? ''));
                                    $stCor = $p->status_cor ?? ($dnMapaCor[$stId] ?? null);
                                    $stOrdem = $dnStatusOrdemMapa[$stId] ?? 9999;
                                    $pill = osStatusPill($stNome !== '' ? $stNome : 'Sem status', $stCor);
                                    $clienteNome = (string) ($p->nomeCliente ?? '');
                                    $inicioIso = ! empty($p->dataInicial) ? substr((string) $p->dataInicial, 0, 10) : '';
                                    $atualizadoRaw = ($dnTemDataAlteracao && ! empty($p->dataAlteracao)) ? $p->dataAlteracao : ($p->dataFinal ?? '');
                                    $atualizadoIso = $atualizadoRaw !== '' ? substr((string) $atualizadoRaw, 0, 10) : '';
                                    $numFormatado = str_pad((string) (int) $p->idOs, 3, '0', STR_PAD_LEFT);
                                    $urlPedido = site_url('os/visualizar/' . (int) $p->idOs);
                                ?>
                                    <tr
                                        data-dn-status-id="<?= e((string) $stId) ?>"
                                        data-dn-href="<?= e($urlPedido) ?>"
                                        data-sort-num="<?= e((string) (int) $p->idOs) ?>"
                                        data-sort-cliente="<?= e(mb_strtolower($clienteNome)) ?>"
                                        data-sort-status-ordem="<?= e((string) $stOrdem) ?>"
                                        data-sort-entrada="<?= e($inicioIso) ?>"
                                        data-sort-atualizado="<?= e($atualizadoIso) ?>"
                                        data-sort-total="<?= e(number_format((float) $p->totalCalculado, 2, '.', '')) ?>"
                                        tabindex="0"
                                        role="link"
                                        aria-label="<?= e('Abrir Pedido ' . $numFormatado . ' em nova aba') ?>"
                                        class="cursor-pointer hover:bg-surface-subtle/50 focus-visible:bg-surface-subtle/50 focus-visible:outline-none"
                                    >
                                        <td class="py-2.5 pr-3 tabular-nums font-semibold text-text"><?= e($numFormatado) ?></td>
                                        <td class="py-2.5 px-3 [overflow-wrap:anywhere] text-text"><?= e($clienteNome !== '' ? $clienteNome : '—') ?></td>
                                        <td class="py-2.5 px-3 whitespace-nowrap"><?= component('pill-status', $pill) ?></td>
                                        <td class="py-2.5 px-3 text-right tabular-nums text-muted whitespace-nowrap"><?= $inicioIso !== '' ? e(dataBr($p->dataInicial)) : '—' ?></td>
                                        <td class="py-2.5 px-3 text-right tabular-nums text-muted whitespace-nowrap"><?= $atualizadoIso !== '' ? e(dataBr($atualizadoRaw)) : '—' ?></td>
                                        <?php if ($dnPodeVerValores) { ?>
                                            <td class="py-2.5 pl-3 text-right tabular-nums text-text whitespace-nowrap"><?= e(dinheiro($p->totalCalculado)) ?></td>
                                        <?php } ?>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <?php // Versão Mobile (cartões coloridos conforme status, 3 linhas, sem scroll horizontal) ?>
                    <div class="dn-mobile-only dn-mobile-list" data-dn-pedidos-mobile>
                        <?php foreach ($dnTodosOsPedidos as $p) {
                            $stId = (int) ($p->status_id ?? 0);
                            $stNome = trim((string) ($p->status ?? ''));
                            $stCor = $p->status_cor ?? ($dnMapaCor[$stId] ?? null);
                            $stOrdem = $dnStatusOrdemMapa[$stId] ?? 9999;
                            $pill = osStatusPill($stNome !== '' ? $stNome : 'Sem status', $stCor);
                            $cardVariantClass = 'dn-card-' . ($pill['variant'] ?? 'neutral');
                            $clienteNome = (string) ($p->nomeCliente ?? '');
                            $atualizadoRaw = ($dnTemDataAlteracao && ! empty($p->dataAlteracao)) ? $p->dataAlteracao : ($p->dataFinal ?? '');
                            $atualizadoIso = $atualizadoRaw !== '' ? substr((string) $atualizadoRaw, 0, 10) : '';
                            $numFormatado = str_pad((string) (int) $p->idOs, 3, '0', STR_PAD_LEFT);
                            $urlPedido = site_url('os/visualizar/' . (int) $p->idOs);
                        ?>
                            <div
                                class="dn-mobile-card <?= e($cardVariantClass) ?>"
                                data-dn-status-id="<?= e((string) $stId) ?>"
                                data-dn-href="<?= e($urlPedido) ?>"
                                data-sort-num="<?= e((string) (int) $p->idOs) ?>"
                                data-sort-cliente="<?= e(mb_strtolower($clienteNome)) ?>"
                                data-sort-status-ordem="<?= e((string) $stOrdem) ?>"
                                data-sort-atualizado="<?= e($atualizadoIso) ?>"
                                data-sort-total="<?= e(number_format((float) $p->totalCalculado, 2, '.', '')) ?>"
                                tabindex="0"
                                role="link"
                                aria-label="<?= e('Abrir Pedido ' . $numFormatado . ' em nova aba') ?>"
                            >
                                <div class="dn-card-row">
                                    <span class="dn-card-title"><?= e($clienteNome !== '' ? $clienteNome : '—') ?></span>
                                </div>
                                <div class="dn-card-row">
                                    <span class="dn-card-left dn-card-meta">
                                        <strong><?= e('Pedido ' . $numFormatado) ?></strong>
                                    </span>
                                    <span class="dn-card-right"><?= component('pill-status', $pill) ?></span>
                                </div>
                                <div class="dn-card-row">
                                    <span class="dn-card-left dn-card-meta"><?= $atualizadoIso !== '' ? e(dataBr($atualizadoRaw)) : '—' ?></span>
                                    <?php if ($dnPodeVerValores) { ?>
                                        <span class="dn-card-right dn-card-valor"><?= e(dinheiro($p->totalCalculado)) ?></span>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <p data-dn-sem-resultado hidden class="dn-oculto py-8 text-center text-caption text-muted">Nenhum pedido com este status.</p>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <?php // 3) Lançamentos Pendentes ?>
    <?php if (! empty($pode['lancamentos'])) { ?>
        <section class="<?= e($caixa) ?> dn-sem-marcador min-w-0" aria-labelledby="titulo-lista-lancamentos">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="titulo-lista-lancamentos" class="text-heading-sm text-text">Lançamentos Pendentes</h2>
                <div class="dn-mobile-only">
                    <select data-dn-mobile-sort="[data-dn-lancamentos-mobile]" aria-label="Ordenar lançamentos" class="<?= e($selectNativoClasse) ?>">
                        <option value="vencimento:asc">Vencimento ↑</option>
                        <option value="vencimento:desc">Vencimento ↓</option>
                        <option value="descricao:asc">Descrição A-Z</option>
                        <option value="tipo:asc">Tipo</option>
                        <option value="valor:desc">Valor ↓</option>
                        <option value="valor:asc">Valor ↑</option>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <?php if ($dnLancamentosPendentes === []) { ?>
                    <?= component('empty-state', ['title' => 'Nenhum lançamento pendente', 'message' => 'Receitas a receber e despesas a pagar aparecem aqui.', 'icon' => 'circle-dollar-sign', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <?php // Versão Desktop / Tablet (tabela original, vencido em vermelho, receita verde, despesa amarelo) ?>
                    <div class="dn-desktop-only overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm" data-dn-tabela-lancamentos data-dn-sortable>
                            <thead>
                                <tr class="border-b border-border text-caption text-muted">
                                    <th class="py-2 pr-3 text-left font-medium whitespace-nowrap" aria-sort="ascending">
                                        <button type="button" data-dn-sort="vencimento" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Vencimento</span>
                                            <span data-dn-sort-icon aria-hidden="true">↑</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 text-left font-medium" aria-sort="none">
                                        <button type="button" data-dn-sort="descricao" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Descrição</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 text-center font-medium whitespace-nowrap" aria-sort="none">
                                        <button type="button" data-dn-sort="tipo" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Tipo</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-2 pl-3 text-center font-medium whitespace-nowrap" aria-sort="none">
                                        <button type="button" data-dn-sort="valor" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Valor</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/60">
                                <?php foreach ($dnLancamentosPendentes as $l) {
                                    $vencIso = substr((string) $l->data_vencimento, 0, 10);
                                    $vencido = $vencIso < $hoje;
                                    $descCompleta = trim((string) $l->descricao . ((string) $l->cliente_fornecedor !== '' ? ' · ' . $l->cliente_fornecedor : ''));
                                    $urlLanc = site_url('financeiro/editar/' . (int) ($l->idLancamentos ?? 0));
                                ?>
                                    <tr
                                        data-dn-href="<?= e($urlLanc) ?>"
                                        data-sort-vencimento="<?= e($vencIso) ?>"
                                        data-sort-descricao="<?= e(mb_strtolower($descCompleta)) ?>"
                                        data-sort-tipo="<?= e(mb_strtolower((string) $l->tipo)) ?>"
                                        data-sort-valor="<?= e(number_format((float) $l->liquido, 2, '.', '')) ?>"
                                        tabindex="0"
                                        role="link"
                                        aria-label="<?= e('Editar lançamento ' . $descCompleta . ' em nova aba') ?>"
                                        class="cursor-pointer hover:bg-surface-subtle/50 focus-visible:bg-surface-subtle/50 focus-visible:outline-none"
                                    >
                                        <td class="py-2.5 pr-3 text-left tabular-nums whitespace-nowrap">
                                            <?php if ($vencido) { ?>
                                                <?= component('pill-status', ['label' => dataBr($l->data_vencimento), 'variant' => 'danger']) ?>
                                            <?php } else { ?>
                                                <span class="text-muted"><?= e(dataBr($l->data_vencimento)) ?></span>
                                            <?php } ?>
                                        </td>
                                        <td class="py-2.5 px-3 text-left min-w-40 [overflow-wrap:anywhere] text-text"><?= e($descCompleta) ?></td>
                                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                            <?= component('pill-status', $l->tipo === 'receita' ? ['label' => 'Receita', 'variant' => 'success'] : ['label' => 'Despesa', 'variant' => 'warning']) ?>
                                        </td>
                                        <td class="py-2.5 pl-3 text-center tabular-nums text-text whitespace-nowrap"><?= e(dinheiro($l->liquido)) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <?php // Versão Mobile (Receita sempre verde, Despesa sempre amarelo, data vencida em vermelho) ?>
                    <div class="dn-mobile-only dn-mobile-list" data-dn-lancamentos-mobile>
                        <?php foreach ($dnLancamentosPendentes as $l) {
                            $vencIso = substr((string) $l->data_vencimento, 0, 10);
                            $vencido = $vencIso < $hoje;
                            $descCompleta = trim((string) $l->descricao . ((string) $l->cliente_fornecedor !== '' ? ' · ' . $l->cliente_fornecedor : ''));
                            $urlLanc = site_url('financeiro/editar/' . (int) ($l->idLancamentos ?? 0));
                            $lancCardClass = $l->tipo === 'receita' ? 'dn-card-success' : 'dn-card-warning';
                        ?>
                            <div
                                class="dn-mobile-card <?= e($lancCardClass) ?>"
                                data-dn-href="<?= e($urlLanc) ?>"
                                data-sort-vencimento="<?= e($vencIso) ?>"
                                data-sort-descricao="<?= e(mb_strtolower($descCompleta)) ?>"
                                data-sort-tipo="<?= e(mb_strtolower((string) $l->tipo)) ?>"
                                data-sort-valor="<?= e(number_format((float) $l->liquido, 2, '.', '')) ?>"
                                tabindex="0"
                                role="link"
                                aria-label="<?= e('Editar lançamento ' . $descCompleta . ' em nova aba') ?>"
                            >
                                <div class="dn-card-row">
                                    <span class="dn-card-title"><?= e($descCompleta) ?></span>
                                </div>
                                <div class="dn-card-row">
                                    <span class="dn-card-left dn-card-meta">
                                        <?= component('pill-status', $l->tipo === 'receita' ? ['label' => 'Receita', 'variant' => 'success'] : ['label' => 'Despesa', 'variant' => 'warning']) ?>
                                        <?php if ($vencido) { ?>
                                            <?= component('pill-status', ['label' => dataBr($l->data_vencimento), 'variant' => 'danger']) ?>
                                        <?php } else { ?>
                                            <span><?= e(dataBr($l->data_vencimento)) ?></span>
                                        <?php } ?>
                                    </span>
                                    <?php if ($dnPodeVerValores) { ?>
                                        <span class="dn-card-right dn-card-valor"><?= e(dinheiro($l->liquido)) ?></span>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <?php // 4) Balanço ?>
    <?php if (! empty($pode['balanco'])) {
        $dnReceitasAno = array_sum($balanco['receitas']);
        $dnDespesasAno = array_sum($balanco['despesas']);
        $dnSaldoAno = array_sum($balanco['saldo']);
    ?>
        <section class="<?= e($caixa) ?> min-w-0 scroll-mt-4" aria-labelledby="titulo-balanco">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="titulo-balanco" class="text-heading-sm text-text"><?= e('Balanço de ' . $ano) ?></h2>
                <form method="get" action="<?= e(site_url('mapos') . '#titulo-balanco') ?>" class="flex items-center gap-2">
                    <div class="w-28">
                        <select id="balanco-ano" name="ano" aria-label="Ano do balanço" class="<?= e($selectNativoClasse) ?>">
                            <?php foreach ($anos as $opcaoAno) { ?>
                                <option value="<?= e((string) $opcaoAno) ?>" <?= (string) $opcaoAno === (string) $ano ? 'selected' : '' ?>><?= e((string) $opcaoAno) ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <?= component('button', ['label' => 'Ver', 'type' => 'submit', 'variant' => 'outline', 'size' => 'sm']) ?>
                </form>
            </div>

            <?php if (! empty($pode['lancamentos'])) { ?>
                <div class="mt-4 overflow-hidden rounded-lg border border-border">
                    <table class="w-full table-fixed border-collapse">
                        <tbody>
                            <tr class="divide-x divide-border">
                                <td class="dn-balanco-receita px-2 py-2.5 sm:px-5 sm:py-5 text-center align-middle">
                                    <p class="dn-balanco-label truncate">Receitas</p>
                                    <p class="dn-balanco-valor"><?= e(dinheiro($dnReceitasAno)) ?></p>
                                </td>
                                <td class="dn-balanco-despesa px-2 py-2.5 sm:px-5 sm:py-5 text-center align-middle">
                                    <p class="dn-balanco-label truncate">Despesas</p>
                                    <p class="dn-balanco-valor"><?= e(dinheiro($dnDespesasAno)) ?></p>
                                </td>
                                <td class="dn-balanco-saldo px-2 py-2.5 sm:px-5 sm:py-5 text-center align-middle">
                                    <p class="dn-balanco-label truncate"><?= e('Saldo ' . $ano) ?></p>
                                    <p class="dn-balanco-valor"><?= e(dinheiro($dnSaldoAno)) ?></p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <?php if ($dnReceitasAno + $dnDespesasAno == 0) { ?>
                <?= component('empty-state', ['title' => 'Nada pago em ' . $ano, 'message' => 'Os lançamentos pagos do ano aparecem aqui, mês a mês.', 'icon' => 'chart-column', 'class' => 'mt-3 border-0']) ?>
            <?php } else { ?>
                <div class="relative mt-4 h-72" data-valor-grafico>
                    <canvas data-grafico="balanco" role="img" aria-label="<?= e('Gráfico do balanço de ' . $ano) ?>"></canvas>
                </div>
                <div class="sr-only"><table>
                    <caption><?= e('Balanço de ' . $ano) ?></caption>
                    <thead><tr><th scope="col">Mês</th><th scope="col">Receitas</th><th scope="col">Despesas</th><th scope="col">Saldo</th></tr></thead>
                    <tbody>
                        <?php foreach ($balanco['meses'] as $i => $mesNome) { ?>
                            <tr><td><?= e($mesNome) ?></td><td><?= e(dinheiro($balanco['receitas'][$i])) ?></td><td><?= e(dinheiro($balanco['despesas'][$i])) ?></td><td><?= e(dinheiro($balanco['saldo'][$i])) ?></td></tr>
                        <?php } ?>
                    </tbody>
                </table></div>
            <?php } ?>
        </section>
    <?php } ?>

    <?php // 5) Pendências no Estoque ?>
    <?php if (! empty($pode['produtos'])) { ?>
        <section class="<?= e($caixa) ?> dn-sem-marcador min-w-0" aria-labelledby="titulo-lista-estoque">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="titulo-lista-estoque" class="text-heading-sm text-text">Pendências no Estoque</h2>
                <div class="dn-mobile-only">
                    <select data-dn-mobile-sort="[data-dn-estoque-mobile]" aria-label="Ordenar estoque" class="<?= e($selectNativoClasse) ?>">
                        <option value="produto:asc">Nome do Produto A-Z</option>
                        <option value="produto:desc">Nome do Produto Z-A</option>
                        <option value="estoque:asc">Qt Atual de Estoque ↑</option>
                        <option value="estoque:desc">Qt Atual de Estoque ↓</option>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <?php if ($dnEstoqueCritico === []) { ?>
                    <?= component('empty-state', ['title' => 'Nenhum produto com estoque baixo', 'message' => 'Produtos no estoque mínimo ou abaixo aparecem aqui.', 'icon' => 'package', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <?php // Versão Desktop / Tablet (com ordenação em Produto e Estoque Atual) ?>
                    <div class="dn-desktop-only overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm" data-dn-tabela-estoque data-dn-sortable>
                            <thead>
                                <tr class="border-b border-border text-caption text-muted">
                                    <th class="py-2 pr-3 text-left font-medium" aria-sort="none">
                                        <button type="button" data-dn-sort="produto" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Produto</span>
                                            <span data-dn-sort-icon aria-hidden="true">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 text-right font-medium whitespace-nowrap" aria-sort="ascending">
                                        <button type="button" data-dn-sort="estoque" class="inline-flex touch-manipulation cursor-pointer items-center gap-1 py-1 font-medium text-muted hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
                                            <span>Estoque Atual</span>
                                            <span data-dn-sort-icon aria-hidden="true">↑</span>
                                        </button>
                                    </th>
                                    <th class="py-2 px-3 text-right font-medium whitespace-nowrap">Estoque Recomendado</th>
                                    <th class="py-2 pl-3 text-center font-medium whitespace-nowrap">Situação</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/60">
                                <?php foreach ($dnEstoqueCritico as $p) {
                                    $urlProduto = site_url('produtos/visualizar/' . (int) $p->idProdutos);
                                    $nomeProd = (string) $p->descricao;
                                    $estAtual = (int) $p->estoque;
                                    $estMin = (int) $p->estoqueMinimo;
                                    $estVariant = $estAtual <= 0 ? 'danger' : 'warning';
                                    $estPillClass = $estAtual <= 0 ? 'dn-estoque-pill-danger' : 'dn-estoque-pill-warning';
                                ?>
                                    <tr
                                        data-dn-href="<?= e($urlProduto) ?>"
                                        data-sort-produto="<?= e(mb_strtolower($nomeProd)) ?>"
                                        data-sort-estoque="<?= e((string) $estAtual) ?>"
                                        tabindex="0"
                                        role="link"
                                        aria-label="<?= e('Visualizar produto ' . $nomeProd . ' em nova aba') ?>"
                                        class="cursor-pointer hover:bg-surface-subtle/50 focus-visible:bg-surface-subtle/50 focus-visible:outline-none"
                                    >
                                        <td class="py-2.5 pr-3 min-w-40 [overflow-wrap:anywhere] text-text font-medium"><?= e($nomeProd) ?></td>
                                        <td class="py-2.5 px-3 text-right tabular-nums text-text whitespace-nowrap"><?= e((string) $estAtual) ?></td>
                                        <td class="py-2.5 px-3 text-right tabular-nums text-muted whitespace-nowrap"><?= e((string) $estMin) ?></td>
                                        <td class="py-2.5 pl-3 text-center whitespace-nowrap <?= e($estPillClass) ?>">
                                            <?= component('pill-status', $estAtual <= 0 ? ['label' => 'Sem estoque', 'variant' => $estVariant] : ['label' => 'Baixo', 'variant' => $estVariant]) ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <?php // Versão Mobile (cartões coloridos conforme situação, pill com sombreado mais forte) ?>
                    <div class="dn-mobile-only dn-mobile-list" data-dn-estoque-mobile>
                        <?php foreach ($dnEstoqueCritico as $p) {
                            $urlProduto = site_url('produtos/visualizar/' . (int) $p->idProdutos);
                            $nomeProd = (string) $p->descricao;
                            $estAtual = (int) $p->estoque;
                            $estMin = (int) $p->estoqueMinimo;
                            $estCardClass = $estAtual <= 0 ? 'dn-card-danger' : 'dn-card-warning';
                            $estVariant = $estAtual <= 0 ? 'danger' : 'warning';
                            $estPillClass = $estAtual <= 0 ? 'dn-estoque-pill-danger' : 'dn-estoque-pill-warning';
                        ?>
                            <div
                                class="dn-mobile-card <?= e($estCardClass) ?>"
                                data-dn-href="<?= e($urlProduto) ?>"
                                data-sort-produto="<?= e(mb_strtolower($nomeProd)) ?>"
                                data-sort-estoque="<?= e((string) $estAtual) ?>"
                                tabindex="0"
                                role="link"
                                aria-label="<?= e('Visualizar produto ' . $nomeProd . ' em nova aba') ?>"
                            >
                                <div class="dn-card-row">
                                    <span class="dn-card-title"><?= e($nomeProd) ?></span>
                                </div>
                                <div class="dn-card-row">
                                    <span class="dn-card-meta"><?= e('Estoque Atual ' . $estAtual) ?></span>
                                </div>
                                <div class="dn-card-row">
                                    <span class="dn-card-meta"><?= e('Estoque Recomendado ' . $estMin) ?></span>
                                </div>
                                <div class="dn-card-row">
                                    <span class="<?= e($estPillClass) ?>"><?= component('pill-status', $estAtual <= 0 ? ['label' => 'Sem estoque', 'variant' => $estVariant] : ['label' => 'Baixo', 'variant' => $estVariant]) ?></span>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <?php if ($pode === array_fill_keys(array_keys($pode), false)) { ?>
        <?= component('empty-state', ['title' => 'Bem-vindo ao Map-OS', 'message' => 'Seu usuário ainda não tem permissão para ver os módulos do painel. Fale com o administrador.', 'icon' => 'house']) ?>
    <?php } ?>
</div>

<?php if ($dadosDoModulo !== []) { ?>
    <?= page_data('painel-dados', $dadosDoModulo) ?>
<?php } ?>

<?php if (! empty($pode['os'])) { ?>
    <?= component('modal', [
        'id' => 'agenda-os',
        'title' => 'Pedido',
        'size' => 'md',
        'body' => [
            new HtmlSeguro('<div class="flex flex-col gap-3"><div>'),
            array_map(static fn (object $s) => component('pill-status', osStatusPill($s->nome, $s->cor) + ['attrs' => ['data-agenda-pill' => $s->nome, 'hidden' => true]]), $dnStatusLista),
            new HtmlSeguro('</div>'
            . '<dl class="grid gap-3 sm:grid-cols-2">'
            . '<div class="sm:col-span-2"><dt class="text-caption text-muted">Cliente</dt><dd class="text-body-md [overflow-wrap:anywhere] text-text" data-agenda-campo="cliente"></dd></div>'
            . '<div><dt class="text-caption text-muted">Entrada</dt><dd class="text-body-md tabular-nums text-text" data-agenda-campo="dataInicial"></dd></div>'
            . '<div><dt class="text-caption text-muted">Entrega</dt><dd class="text-body-md tabular-nums text-text" data-agenda-campo="dataFinal"></dd></div>'
            . '<div class="sm:col-span-2"><dt class="text-caption text-muted">Equipamento</dt><dd class="text-body-md [overflow-wrap:anywhere] text-text" data-agenda-campo="equipamento"></dd></div>'
            . ($dnPodeVerValores ? '<div><dt class="text-caption text-muted">Total</dt><dd class="text-body-md tabular-nums text-text" data-agenda-campo="total"></dd></div>' : '')
            . '<div><dt class="text-caption text-muted">Faturado</dt><dd class="text-body-md text-text" data-agenda-campo="faturado"></dd></div>'
            . '</dl></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Editar Pedido', 'icon' => 'pencil', 'variant' => 'outline', 'href' => site_url('os'), 'attrs' => ['data-agenda-link' => 'urlEditar', 'hidden' => true]]),
            component('button', ['label' => 'Ver Pedido', 'icon' => 'eye', 'variant' => 'outline', 'href' => site_url('os'), 'attrs' => ['data-agenda-link' => 'url']]),
        ],
    ]) ?>
<?php } ?>

<script src="<?= e(base_url('assets/js/dn-painel.js') . '?v=' . $dnJsVer) ?>" defer></script>
