<?php
/**
 * Painel inicial customizado (blindado em application/custom/blindagem/views/painel.php).
 *
 * - Opção A: consulta dados extras via $this->db usando a estrutura real do Os_model (status_id, osStatusJuntar,
 *   cálculo de total via produtos_os + servicos_os + valor_desconto) sem modificar Mapos.php.
 * - Ordem customizada DoutorNerd (todos os blocos em largura total):
 *   1) Agenda de entregas
 *   2) Pedidos por status (Gráfico Chart.js + legenda com Qtd. e R$ juntos, todos os meses, exceto Cancelada/Faturada)
 *   3) Pedidos (aba "Todos os Pedidos" aberta por padrão, filtro instantâneo por status_id, sem botão "Ver todos")
 *   4) Lançamentos a vencer (somente permissão financeira)
 *   5) Balanço (com faixa horizontal de Saldo do mês e A receber; troca de ano automática sem botão Ver)
 *   6) Estoque baixo
 *
 * @var string              $hoje
 * @var array<string, bool> $pode
 * @var bool                $instalador_no_servidor
 * @var list<string>        $avisos_sistema
 */

// [DOUTORNERD_HOOK] Lê flags de ocultação de Vendas e renomeação OS -> Pedidos
$dnOcultarVendas = false;
$dnRenomearOsPedido = false;
$dnConfigFile = APPPATH . 'config/doutornerd.php';
if (file_exists($dnConfigFile)) {
    $this->config->load('doutornerd', true, true);
    $dnModulos = $this->config->item('dn_modulos', 'doutornerd') ?: [];
    $dnOcultarVendas = ! empty($dnModulos['ocultar_vendas']);
    $dnRenomearOsPedido = ! empty($dnModulos['renomear_os_pedido']);
}
$dnTermoPlural = $dnRenomearOsPedido ? 'Pedidos' : 'Ordens de serviço';
$dnTermoPluralMin = $dnRenomearOsPedido ? 'pedidos' : 'ordens de serviço';
$dnTermoCurto = $dnRenomearOsPedido ? 'Pedidos' : 'OS';
$dnTermoSing = $dnRenomearOsPedido ? 'Pedido' : 'OS';
$dnTermoSingArt = $dnRenomearOsPedido ? 'um pedido' : 'uma OS';
$dnTermoNenhum = $dnRenomearOsPedido ? 'Nenhum pedido em aberto.' : 'Nenhuma OS em aberto.';
$dnPodeVerValores = ! empty($pode['lancamentos']) || ! empty($pode['balanco']);

$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';

// Cor da bolinha de contagem de cada aba, na variante do status.
$contagemAbaCor = [
    'success' => 'bg-success-soft text-success-ink',
    'warning' => 'bg-warning-soft text-warning-ink',
    'danger' => 'bg-danger-soft text-danger-ink',
    'info' => 'bg-info-soft text-info-ink',
    'progress' => 'bg-progress-soft text-progress-ink',
    'neutral' => 'bg-neutral-soft text-neutral-ink',
    'azulescuro' => 'bg-azulescuro-soft text-azulescuro-ink',
    'roxo' => 'bg-roxo-soft text-roxo-ink',
];
$contagemAbaClasse = static fn (string $variante): string => 'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 text-xs font-semibold leading-5 tabular-nums ' . ($contagemAbaCor[$variante] ?? $contagemAbaCor['neutral']);

// -----------------------------------------------------------------------------
// Coleta blindada de TODOS os Pedidos/OS (exceto etapas Cancelada e Faturada)
// Usa exatamente a mesma estrutura e cálculo de total do Os_model::listar()
// -----------------------------------------------------------------------------
$dnStatusLista = [];
$dnStatusIdsExcluidos = [];
$dnStatusNomesExcluidos = [];
$dnTodosOsPedidos = [];
$dnResumoStatus = [];
$dnTotalQtdGeral = 0;
$dnTotalValorGeral = 0.0;
$dnOsGraficoCustom = [
    'labels' => [],
    'qtd' => [],
    'valor' => [],
    'cores' => [],
];

if (! empty($pode['os'])) {
    $dnStatusLista = osStatusLista();
    $dnMapaCor = [];

    foreach ($dnStatusLista as $st) {
        $etapa = mb_strtolower(trim((string) ($st->etapa ?? '')));
        $nome = trim((string) $st->nome);
        $nomeMin = mb_strtolower($nome);
        $dnMapaCor[(int) ($st->id ?? 0)] = (string) ($st->cor ?? 'neutral');

        if (
            in_array($etapa, ['cancelada', 'cancelado', 'faturada', 'faturado', 'finalizada', 'finalizado'], true)
            || strpos($nomeMin, 'cancelad') !== false
            || strpos($nomeMin, 'faturad') !== false
        ) {
            if (isset($st->id)) {
                $dnStatusIdsExcluidos[] = (int) $st->id;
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

    $this->db->select('os.idOs, os.dataInicial, os.dataFinal, os.descricaoProduto, os.status_id, os.faturado, os.desconto, os.valor_desconto, os.clientes_id');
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

    // Agrupa por status_id (mais seguro que comparar string com acento/espaço)
    $dnPorStatusId = [];
    foreach ($dnTodosOsPedidos as $p) {
        $bruto = (float) ($p->totalProdutos ?? 0) + (float) ($p->totalServicos ?? 0);
        $p->totalCalculado = (float) ($p->valor_desconto ?? 0) > 0 ? (float) $p->valor_desconto : $bruto;

        $stId = (int) ($p->status_id ?? 0);
        if (! isset($dnPorStatusId[$stId])) {
            $dnPorStatusId[$stId] = ['qtd' => 0, 'valor' => 0.0, 'nome' => trim((string) ($p->status ?? 'Sem status'))];
        }
        $dnPorStatusId[$stId]['qtd']++;
        $dnPorStatusId[$stId]['valor'] += $p->totalCalculado;
        $dnTotalQtdGeral++;
        $dnTotalValorGeral += $p->totalCalculado;
    }

    // Mapeia paleta padrão caso a cor do status no banco venha como nome de variante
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

    // Monta resumo ordenado pelas etapas do sistema (colocando "Aguarda Aprovação" / Orçamento na sequência natural)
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

        if ($qtd > 0) {
            $dnOsGraficoCustom['labels'][] = $stNome;
            $dnOsGraficoCustom['qtd'][] = $qtd;
            $dnOsGraficoCustom['valor'][] = round($val, 2);
            $dnOsGraficoCustom['cores'][] = $corHex;
        }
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
        if ($dados['qtd'] > 0) {
            $dnOsGraficoCustom['labels'][] = $dados['nome'];
            $dnOsGraficoCustom['qtd'][] = $dados['qtd'];
            $dnOsGraficoCustom['valor'][] = round($dados['valor'], 2);
            $dnOsGraficoCustom['cores'][] = '#64748b';
        }
    }
}

$dadosDoModulo = [];
if (! empty($pode['balanco'])) {
    $dadosDoModulo['balanco'] = $balanco;
}
?>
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

    <?php // 1) Agenda de entregas (largura total, com respiro abaixo da data) ?>
    <?php if (! empty($pode['os'])) { ?>
        <section class="<?= e($caixa) ?> mt-4 min-w-0" aria-labelledby="titulo-agenda">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="titulo-agenda" class="text-heading-sm text-text">Agenda de entregas</h2>
                    <p class="text-caption text-muted"><?= e($dnTermoCurto . ' pela data final. Clique em ' . $dnTermoSingArt . ' para ver os detalhes.') ?></p>
                </div>
                <div class="sm:w-56">
                    <?= component('select', [
                        'name' => 'status',
                        'id' => 'agenda-status',
                        'label' => 'Status',
                        'placeholder' => 'Todos os status',
                        'options' => array_column(array_map(static fn (object $s): array => ['nome' => $s->nome], $dnStatusLista), 'nome', 'nome'),
                        'attrs' => ['data-agenda-status' => true],
                    ]) ?>
                </div>
            </div>
            <div class="painel-agenda mt-4 min-h-96" data-agenda="<?= e(site_url('mapos/calendario')) ?>" aria-live="polite">
                <p class="text-caption text-muted" data-agenda-carregando>Carregando a agenda…</p>
            </div>
        </section>

        <?php // 2) Pedidos por status (Gráfico Chart.js + legenda lateral com Qtd. e R$ juntos) ?>
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-os-status">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="titulo-os-status" class="text-heading-sm text-text"><?= e($dnTermoCurto . ' por status') ?></h2>
                    <p class="text-caption text-muted">Todos os <?= e($dnTermoPluralMin) ?> ativos (exceto Cancelados e Faturados).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-subtle px-3 py-1 text-caption font-semibold text-text tabular-nums">
                        Total: <?= e((string) $dnTotalQtdGeral) ?>
                    </span>
                    <?php if ($dnPodeVerValores) { ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-tint px-3 py-1 text-caption font-semibold text-text tabular-nums">
                            <?= e(dinheiro($dnTotalValorGeral)) ?>
                        </span>
                    <?php } ?>
                </div>
            </div>

            <?php if ($dnTotalQtdGeral === 0) { ?>
                <?= component('empty-state', ['title' => $dnTermoNenhum, 'message' => 'Os ' . $dnTermoPluralMin . ' ativos aparecerão aqui.', 'icon' => 'wrench', 'class' => 'mt-3 border-0']) ?>
            <?php } else { ?>
                <div class="mt-4 grid gap-6 md:grid-cols-[minmax(0,18rem)_minmax(0,1fr)] md:items-center">
                    <div class="relative mx-auto aspect-square w-full max-w-64">
                        <canvas id="dn-grafico-os" role="img" aria-label="<?= e('Gráfico de ' . $dnTermoCurto . ' por status') ?>"></canvas>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <?php foreach ($dnResumoStatus as $item) { ?>
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-border bg-surface-subtle/40 px-3 py-2.5">
                                <div class="min-w-0">
                                    <?= component('pill-status', ['label' => $item['status'], 'variant' => $item['variante']]) ?>
                                </div>
                                <div class="shrink-0 text-right leading-tight tabular-nums">
                                    <div class="text-sm font-semibold text-text"><?= e((string) $item['qtd']) ?> <?= $item['qtd'] === 1 ? 'pedido' : 'pedidos' ?></div>
                                    <?php if ($dnPodeVerValores) { ?>
                                        <div class="text-caption text-muted"><?= e(dinheiro($item['valor'])) ?></div>
                                    <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </section>

        <?php // 3) Lista de Pedidos (largura total, aba "Todos os Pedidos" aberta por padrão, sem botão Ver todos) ?>
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-os">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="titulo-lista-os" class="text-heading-sm text-text"><?= e($dnTermoPlural) ?></h2>
            </div>

            <div role="tablist" aria-label="<?= e('Status dos ' . $dnTermoPluralMin) ?>" data-dn-tabs class="mt-3 flex gap-1 overflow-x-auto shadow-[inset_0_-1px_0_var(--color-border)] [scrollbar-width:none]">
                <button type="button" role="tab" aria-selected="true" data-dn-tab="__todos__" class="relative inline-flex cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-md px-3.5 py-3 text-[0.9375rem] leading-tight font-medium text-muted hover:text-text aria-selected:font-semibold aria-selected:text-text after:absolute after:inset-x-2.5 after:bottom-0 after:h-0.5 after:rounded-full after:bg-transparent aria-selected:after:bg-primary focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">
                    Todos os <?= e($dnTermoPlural) ?>
                    <span class="<?= e($contagemAbaClasse('info')) ?>"><?= e((string) $dnTotalQtdGeral) ?></span>
                </button>
                <?php foreach ($dnResumoStatus as $item) { ?>
                    <button type="button" role="tab" aria-selected="false" data-dn-tab="<?= e((string) $item['id']) ?>" class="relative inline-flex cursor-pointer items-center gap-2 whitespace-nowrap rounded-t-md px-3.5 py-3 text-[0.9375rem] leading-tight font-medium text-muted hover:text-text aria-selected:font-semibold aria-selected:text-text after:absolute after:inset-x-2.5 after:bottom-0 after:h-0.5 after:rounded-full after:bg-transparent aria-selected:after:bg-primary focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">
                        <?= e($item['status']) ?>
                        <span class="<?= e($contagemAbaClasse($item['variante'])) ?>"><?= e((string) $item['qtd']) ?></span>
                    </button>
                <?php } ?>
            </div>

            <div class="mt-3 overflow-x-auto">
                <?php if ($dnTodosOsPedidos === []) { ?>
                    <?= component('empty-state', ['title' => $dnTermoNenhum, 'message' => 'Nenhum registro ativo encontrado.', 'icon' => 'wrench', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <table class="w-full border-collapse text-left text-sm" data-dn-tabela-pedidos>
                        <thead>
                            <tr class="border-b border-border text-caption text-muted">
                                <th class="py-2 pr-3 font-medium">Nº</th>
                                <th class="py-2 px-3 font-medium">Cliente</th>
                                <th class="py-2 px-3 font-medium">Status</th>
                                <th class="py-2 px-3 text-right font-medium">Entrada</th>
                                <th class="py-2 px-3 text-right font-medium">Entrega</th>
                                <?php if ($dnPodeVerValores) { ?>
                                    <th class="py-2 px-3 text-right font-medium">Total</th>
                                <?php } ?>
                                <th class="py-2 pl-3 text-right font-medium">Ação</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <?php foreach ($dnTodosOsPedidos as $p) {
                                $stId = (int) ($p->status_id ?? 0);
                                $stNome = trim((string) ($p->status ?? ''));
                                $stCor = $p->status_cor ?? ($dnMapaCor[$stId] ?? null);
                                $pill = osStatusPill($stNome !== '' ? $stNome : 'Sem status', $stCor);
                            ?>
                                <tr data-dn-status-id="<?= e((string) $stId) ?>" class="hover:bg-surface-subtle/50">
                                    <td class="py-2.5 pr-3 tabular-nums font-semibold text-text">#<?= e((string) (int) $p->idOs) ?></td>
                                    <td class="py-2.5 px-3 [overflow-wrap:anywhere] text-text"><?= e((string) ($p->nomeCliente ?? '—')) ?></td>
                                    <td class="py-2.5 px-3 whitespace-nowrap"><?= component('pill-status', $pill) ?></td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-muted whitespace-nowrap"><?= ! empty($p->dataInicial) ? e(dataBr($p->dataInicial)) : '—' ?></td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-muted whitespace-nowrap"><?= ! empty($p->dataFinal) ? e(dataBr($p->dataFinal)) : '—' ?></td>
                                    <?php if ($dnPodeVerValores) { ?>
                                        <td class="py-2.5 px-3 text-right tabular-nums text-text whitespace-nowrap"><?= e(dinheiro($p->totalCalculado)) ?></td>
                                    <?php } ?>
                                    <td class="py-2.5 pl-3 text-right whitespace-nowrap">
                                        <?= component('button', ['label' => 'Ver', 'icon' => 'eye', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $p->idOs)]) ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                    <p data-dn-sem-resultado hidden class="py-8 text-center text-caption text-muted">Nenhum <?= e(mb_strtolower($dnTermoSing)) ?> com este status.</p>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <?php // 4) Lançamentos a vencer (somente permissão financeira) ?>
    <?php if (! empty($pode['lancamentos'])) { ?>
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-lancamentos">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="titulo-lista-lancamentos" class="text-heading-sm text-text">Lançamentos a vencer</h2>
                <?= component('button', ['label' => 'Ver todos', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('financeiro/lancamentos') . listagemQuery(['periodo' => 'ano', 'status' => 'pendente'])]) ?>
            </div>
            <div class="mt-3">
                <?= component('data-table', [
                    'caption' => 'Lançamentos em aberto, do vencimento mais recente',
                    'dense' => true,
                    'rows' => $lancamentos_lista,
                    'columns' => [
                        ['label' => 'Vencimento', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => substr((string) $l->data_vencimento, 0, 10) < $hoje
                            ? component('pill-status', ['label' => 'Vencido · ' . dataBr($l->data_vencimento), 'variant' => 'warning'])
                            : dataBr($l->data_vencimento)],
                        ['label' => 'Descrição', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($l) => trim((string) $l->descricao . ((string) $l->cliente_fornecedor !== '' ? ' · ' . $l->cliente_fornecedor : ''))],
                        ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($l) => component('pill-status', $l->tipo === 'receita' ? ['label' => 'Receita', 'variant' => 'info'] : ['label' => 'Despesa', 'variant' => 'neutral'])],
                        ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => dinheiro($l->liquido)],
                    ],
                    'empty' => component('empty-state', ['title' => 'Nenhum lançamento em aberto', 'message' => 'Receitas a receber e despesas a pagar aparecem aqui.', 'icon' => 'circle-dollar-sign', 'class' => 'border-0']),
                ]) ?>
            </div>
        </section>
    <?php } ?>

    <?php // 5) Balanço com faixa limpa de Saldo do mês e A receber (troca de ano automática, sem botão Ver) ?>
    <?php if (! empty($pode['balanco'])) { ?>
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-balanco">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="titulo-balanco" class="text-heading-sm text-text"><?= e('Balanço de ' . $ano) ?></h2>
                    <p class="text-caption text-muted">Receitas e despesas pagas, pelo mês do pagamento.</p>
                </div>
                <form method="get" action="<?= e(site_url('mapos')) ?>" class="flex items-end">
                    <div class="w-32">
                        <?= component('select', [
                            'name' => 'ano',
                            'id' => 'balanco-ano',
                            'label' => 'Ano',
                            'options' => array_combine(array_map('strval', $anos), array_map('strval', $anos)),
                            'selected' => (string) $ano,
                        ]) ?>
                    </div>
                </form>
            </div>

            <?php if (! empty($pode['lancamentos']) && (isset($mes['saldo']) || isset($visao_geral['a_receber']))) { ?>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <?php if (isset($mes['saldo'])) { ?>
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-border bg-surface-subtle/50 px-4 py-3">
                            <div>
                                <p class="text-caption text-muted">Saldo do mês</p>
                                <p class="text-heading-md font-semibold tabular-nums text-text"><?= e(dinheiro($mes['saldo'])) ?></p>
                            </div>
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-info-soft text-info-ink">
                                <?= icon('circle-dollar-sign', ['class' => 'size-5']) ?>
                            </span>
                        </div>
                    <?php } ?>
                    <?php if (isset($visao_geral['a_receber'])) { ?>
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-border bg-surface-subtle/50 px-4 py-3">
                            <div>
                                <p class="text-caption text-muted">A receber</p>
                                <p class="text-heading-md font-semibold tabular-nums text-text"><?= e(dinheiro($visao_geral['a_receber'])) ?></p>
                            </div>
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-success-soft text-success-ink">
                                <?= icon('circle-dollar-sign', ['class' => 'size-5']) ?>
                            </span>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <?php if (array_sum($balanco['receitas']) + array_sum($balanco['despesas']) == 0) { ?>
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

    <?php // 6) Estoque baixo (largura total) ?>
    <?php if (! empty($pode['produtos'])) { ?>
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-estoque">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="titulo-lista-estoque" class="text-heading-sm text-text">Estoque baixo</h2>
                <?= component('button', ['label' => 'Ver todos', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('produtos') . listagemQuery(['estoque' => 'baixo'])]) ?>
            </div>
            <div class="mt-3">
                <?= component('data-table', [
                    'caption' => 'Produtos no estoque mínimo ou abaixo',
                    'dense' => true,
                    'rows' => $estoque_lista,
                    'columns' => [
                        ['label' => 'Produto', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($p) => component('link', ['label' => (string) $p->descricao, 'href' => site_url('produtos/visualizar/' . (int) $p->idProdutos)])],
                        ['label' => 'Estoque', 'align' => 'right', 'nowrap' => true, 'render' => fn ($p) => (string) (int) $p->estoque],
                        ['label' => 'Mínimo', 'align' => 'right', 'nowrap' => true, 'render' => fn ($p) => (string) (int) $p->estoqueMinimo],
                        ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($p) => component('pill-status', (int) $p->estoque <= 0 ? ['label' => 'Sem estoque', 'variant' => 'warning'] : ['label' => 'Baixo', 'variant' => 'warning'])],
                    ],
                    'empty' => component('empty-state', ['title' => 'Nenhum produto com estoque baixo', 'message' => 'Produtos no estoque mínimo ou abaixo aparecem aqui.', 'icon' => 'package', 'class' => 'border-0']),
                ]) ?>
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
        'title' => $dnTermoSing,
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
            . '<div><dt class="text-caption text-muted">Faturada</dt><dd class="text-body-md text-text" data-agenda-campo="faturado"></dd></div>'
            . '</dl></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Editar ' . $dnTermoSing, 'icon' => 'pencil', 'variant' => 'outline', 'href' => site_url('os'), 'attrs' => ['data-agenda-link' => 'urlEditar', 'hidden' => true]]),
            component('button', ['label' => 'Ver ' . $dnTermoSing, 'icon' => 'eye', 'variant' => 'outline', 'href' => site_url('os'), 'attrs' => ['data-agenda-link' => 'url']]),
        ],
    ]) ?>
<?php } ?>

<script>
(function () {
    // 1) Filtro instantâneo das abas da Lista de Pedidos
    function initTabs() {
        var container = document.querySelector('[data-dn-tabs]');
        if (!container) return;
        container.addEventListener('click', function (e) {
            var tab = e.target.closest('[data-dn-tab]');
            if (!tab) return;

            var target = String(tab.getAttribute('data-dn-tab') || '');
            container.querySelectorAll('[data-dn-tab]').forEach(function (t) {
                t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
            });

            var rows = document.querySelectorAll('table[data-dn-tabela-pedidos] tbody tr[data-dn-status-id]');
            var visiveis = 0;
            rows.forEach(function (row) {
                var id = String(row.getAttribute('data-dn-status-id') || '');
                var mostrar = (target === '__todos__' || id === target);
                row.style.display = mostrar ? '' : 'none';
                if (mostrar) visiveis++;
            });

            var vazio = document.querySelector('[data-dn-sem-resultado]');
            if (vazio) vazio.hidden = visiveis > 0;
        });
    }

    // 2) Gráfico de rosca "Pedidos por status" (independente do painel/painel.js)
    function initGraficoOs() {
        var canvas = document.getElementById('dn-grafico-os');
        if (!canvas) return;

        var dados = <?= json_encode([
            'labels' => $dnOsGraficoCustom['labels'],
            'qtd' => $dnOsGraficoCustom['qtd'],
            'valor' => $dnOsGraficoCustom['valor'],
            'cores' => $dnOsGraficoCustom['cores'],
            'podeValor' => $dnPodeVerValores,
        ], JSON_UNESCAPED_UNICODE) ?>;

        if (!dados.labels || !dados.labels.length) return;

        var tentativas = 0;
        function render() {
            if (typeof window.Chart !== 'function') {
                tentativas++;
                if (tentativas < 40) {
                    setTimeout(render, 150);
                }
                return;
            }
            new window.Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: dados.labels,
                    datasets: [{
                        data: dados.qtd,
                        backgroundColor: dados.cores,
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    cutout: '62%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) {
                                    var i = ctx.dataIndex;
                                    var q = dados.qtd[i] || 0;
                                    var txt = q + (q === 1 ? ' pedido' : ' pedidos');
                                    if (dados.podeValor) {
                                        var v = Number(dados.valor[i] || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
                                        txt += ' · ' + v;
                                    }
                                    return ' ' + ctx.label + ': ' + txt;
                                }
                            }
                        }
                    }
                }
            });
        }
        render();
    }

    // 3) Recarrega o balanço automaticamente ao trocar o ano (sem atributo inline onchange)
    function initBalancoAno() {
        var selectAno = document.getElementById('balanco-ano');
        if (selectAno && selectAno.form) {
            selectAno.addEventListener('change', function () {
                selectAno.form.submit();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initTabs();
            initGraficoOs();
            initBalancoAno();
        });
    } else {
        initTabs();
        initGraficoOs();
        initBalancoAno();
    }
})();
</script>
