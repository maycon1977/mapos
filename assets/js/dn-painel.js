(function () {
    // 1) Renomeia "OS X" -> "Pedido 001 - Nome - Etapa" na Agenda (Mês e Lista)
    function initAgendaRename() {
        var agenda = document.querySelector('.painel-agenda');
        if (!agenda) return;

        var statusMap = {};
        try {
            var rawMap = agenda.getAttribute('data-dn-status-map');
            if (rawMap) statusMap = JSON.parse(rawMap) || {};
        } catch (err) {
            statusMap = {};
        }

        function pad3(numStr) {
            var n = parseInt(numStr, 10);
            if (isNaN(n)) return numStr;
            var s = String(n);
            return s.length < 3 ? ('000' + s).slice(-3) : s;
        }

        function formatarTextoAgenda(txt) {
            // Se ainda estiver como "OS X..." ou "Pedido X..."
            var match = txt.match(/\b(?:O\.?\s*S\.?|Pedido)\s*[:#-]?\s*(\d+)/i);
            if (!match) return txt;

            var numOriginal = match[1];
            var numFormatado = pad3(numOriginal);
            var idKey = String(parseInt(numOriginal, 10));
            var novoTexto = txt.replace(/\b(?:O\.?\s*S\.?|Pedido)\s*[:#-]?\s*(\d+)/i, 'Pedido ' + numFormatado);

            var etapa = statusMap[idKey];
            if (etapa && novoTexto.indexOf(etapa) === -1) {
                novoTexto = novoTexto.trim() + ' - ' + etapa;
            }
            return novoTexto;
        }

        function trocarOsPorPedido(root) {
            var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
            var node;
            while ((node = walker.nextNode())) {
                var txt = node.nodeValue;
                if (!txt) continue;
                if (/\b(?:O\.?\s*S\.?|Pedido)\s*[:#-]?\s*\d+/i.test(txt)) {
                    var atualizado = formatarTextoAgenda(txt);
                    if (atualizado !== txt) {
                        node.nodeValue = atualizado;
                    }
                }
            }
        }

        trocarOsPorPedido(agenda);

        var observer = new MutationObserver(function () {
            observer.disconnect();
            trocarOsPorPedido(agenda);
            observer.observe(agenda, { childList: true, subtree: true, characterData: true });
        });
        observer.observe(agenda, { childList: true, subtree: true, characterData: true });
    }

    // 2) Filtro instantâneo pelo dropdown de status em Pedidos com Pendências
    function initStatusFilter() {
        function aplicarFiltro(select) {
            if (!select) return;
            var target = String(select.value || '__todos__').trim();
            var tabela = document.querySelector('table[data-dn-tabela-pedidos]');
            if (!tabela) return;

            var rows = tabela.querySelectorAll('tbody tr[data-dn-status-id]');
            var visiveis = 0;

            rows.forEach(function (row) {
                var id = String(row.getAttribute('data-dn-status-id') || '').trim();
                var mostrar = (target === '__todos__' || target === '' || id === target);
                row.classList.toggle('dn-oculto', !mostrar);
                row.hidden = !mostrar;
                if (mostrar) visiveis++;
            });

            var vazio = document.querySelector('[data-dn-sem-resultado]');
            if (vazio) {
                vazio.classList.toggle('dn-oculto', visiveis > 0);
                vazio.hidden = visiveis > 0;
            }
        }

        document.addEventListener('change', function (e) {
            var target = e.target;
            if (!target || target.tagName !== 'SELECT') return;
            if (target.id !== 'dn-filtro-status-pedidos' && !target.hasAttribute('data-dn-status-select')) return;
            aplicarFiltro(target);
        });

        document.addEventListener('input', function (e) {
            var target = e.target;
            if (!target || target.tagName !== 'SELECT') return;
            if (target.id !== 'dn-filtro-status-pedidos' && !target.hasAttribute('data-dn-status-select')) return;
            aplicarFiltro(target);
        });
    }

    // 3) Ordenação genérica ascendente/descendente (Pedidos com Pendências + Lançamentos Pendentes)
    function initSort() {
        var estadoPorTabela = new WeakMap();
        var lastSortTs = 0;

        function applySort(btn) {
            var now = Date.now();
            if (now - lastSortTs < 250) return;
            lastSortTs = now;

            var table = btn.closest('table[data-dn-sortable]');
            var tbody = table ? table.querySelector('tbody') : null;
            if (!table || !tbody) return;

            var key = btn.getAttribute('data-dn-sort');
            if (!key) return;

            var estado = estadoPorTabela.get(table) || { key: '', dir: 'asc' };
            if (estado.key === key) {
                estado.dir = estado.dir === 'asc' ? 'desc' : 'asc';
            } else {
                estado.key = key;
                estado.dir = 'asc';
            }
            estadoPorTabela.set(table, estado);

            table.querySelectorAll('thead th').forEach(function (th) {
                th.setAttribute('aria-sort', 'none');
                var icon = th.querySelector('[data-dn-sort-icon]');
                if (icon) icon.textContent = '↕';
            });

            var activeTh = btn.closest('th');
            if (activeTh) {
                activeTh.setAttribute('aria-sort', estado.dir === 'asc' ? 'ascending' : 'descending');
            }
            var activeIcon = btn.querySelector('[data-dn-sort-icon]');
            if (activeIcon) {
                activeIcon.textContent = estado.dir === 'asc' ? '↑' : '↓';
            }

            var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
            var isNumeric = (key === 'num' || key === 'total' || key === 'status-ordem' || key === 'valor');
            var isDate = (key === 'entrada' || key === 'atualizado' || key === 'vencimento');

            rows.sort(function (a, b) {
                var valA = a.getAttribute('data-sort-' + key) || '';
                var valB = b.getAttribute('data-sort-' + key) || '';

                if (isNumeric) {
                    var numA = parseFloat(valA) || 0;
                    var numB = parseFloat(valB) || 0;
                    return estado.dir === 'asc' ? numA - numB : numB - numA;
                }

                if (isDate) {
                    if (!valA && valB) return 1;
                    if (valA && !valB) return -1;
                }

                var cmp = valA.localeCompare(valB, 'pt-BR');
                return estado.dir === 'asc' ? cmp : -cmp;
            });

            rows.forEach(function (row) {
                tbody.appendChild(row);
            });
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('table[data-dn-sortable] thead button[data-dn-sort]');
            if (!btn) return;
            e.preventDefault();
            applySort(btn);
        });

        document.addEventListener('pointerup', function (e) {
            if (e.pointerType !== 'touch') return;
            var btn = e.target.closest('table[data-dn-sortable] thead button[data-dn-sort]');
            if (!btn) return;
            applySort(btn);
        });
    }

    // 4) Linha inteira clicável em Pedidos, Lançamentos Pendentes e Pendências no Estoque (abre em nova aba)
    function initRowClick() {
        document.addEventListener('click', function (e) {
            if (e.target.closest('thead') || e.target.closest('a, button, select, input')) return;
            var row = e.target.closest('tr[data-dn-href]');
            if (!row) return;
            var url = row.getAttribute('data-dn-href');
            if (url) {
                window.open(url, '_blank', 'noopener,noreferrer');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            var row = e.target.closest('tr[data-dn-href]');
            if (!row) return;
            e.preventDefault();
            var url = row.getAttribute('data-dn-href');
            if (url) {
                window.open(url, '_blank', 'noopener,noreferrer');
            }
        });
    }

    // 5) Troca automática do ano no Balanço
    function initBalancoAno() {
        document.addEventListener('change', function (e) {
            var target = e.target;
            if (!target || target.tagName !== 'SELECT') return;
            if (target.id !== 'balanco-ano' && target.name !== 'ano') return;

            var form = target.form || target.closest('form');
            if (!form) return;

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }

    initAgendaRename();
    initStatusFilter();
    initSort();
    initRowClick();
    initBalancoAno();
})();
