(function () {
    // 1) Agenda: formata para "Nome do Cliente | Pedido 001 | Etapa" + modo Lista (primeiros 5 dias expandidos)
    // Funciona igualmente em celular, tablet e PC
    function initAgendaEnhancements() {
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
            // Se já estiver formatado no padrão "Nome | Pedido 001 | Etapa", não altera novamente
            if (txt.indexOf(' | Pedido ') !== -1) return txt;

            var match = txt.match(/\b(?:O\.?\s*S\.?|Pedido)\s*[:#-]?\s*(\d+)/i);
            if (!match) return txt;

            var numOriginal = match[1];
            var numFormatado = pad3(numOriginal);
            var idKey = String(parseInt(numOriginal, 10));

            // Extrai o nome do cliente removendo o trecho "OS 123" / "Pedido 123" e separadores soltos
            var restante = txt
                .replace(/\b(?:O\.?\s*S\.?|Pedido)\s*[:#-]?\s*\d+/i, '')
                .replace(/^\s*[-·|:]+\s*/, '')
                .replace(/\s*[-·|:]+\s*$/, '')
                .trim();

            var etapa = (statusMap[idKey] || '').trim();
            if (etapa && restante.toLowerCase().endsWith(etapa.toLowerCase())) {
                restante = restante
                    .slice(0, restante.length - etapa.length)
                    .replace(/\s*[-·|:]+\s*$/, '')
                    .trim();
            }

            var partes = [];
            if (restante) partes.push(restante);
            partes.push('Pedido ' + numFormatado);
            if (etapa) partes.push(etapa);

            return partes.join(' | ');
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

        function prepararModoListaRecolhido() {
            var listTable = agenda.querySelector('.fc-list-table');
            if (!listTable) return;

            var rows = listTable.querySelectorAll('tbody > tr');
            var diaAtual = null;
            var diaIndex = -1;

            rows.forEach(function (tr) {
                if (tr.classList.contains('fc-list-day')) {
                    diaAtual = tr;
                    diaIndex++;
                    if (!tr.hasAttribute('data-dn-day-init')) {
                        var expandirPorPadrao = diaIndex < 5;
                        tr.setAttribute('data-dn-day-init', '1');
                        tr.setAttribute('data-dn-expanded', expandirPorPadrao ? '1' : '0');

                        var cushion = tr.querySelector('.fc-list-day-cushion');
                        if (cushion && !cushion.querySelector('.dn-agenda-toggle-icon')) {
                            var icon = document.createElement('span');
                            icon.className = 'dn-agenda-toggle-icon';
                            icon.setAttribute('aria-hidden', 'true');
                            icon.textContent = expandirPorPadrao ? '−' : '+';
                            cushion.appendChild(icon);
                        }
                    }
                } else if (tr.classList.contains('fc-list-event') && diaAtual) {
                    var expandido = diaAtual.getAttribute('data-dn-expanded') === '1';
                    tr.classList.toggle('dn-agenda-recolhido', !expandido);
                }
            });
        }

        function atualizarAgenda() {
            trocarOsPorPedido(agenda);
            prepararModoListaRecolhido();
        }

        atualizarAgenda();

        var observer = new MutationObserver(function () {
            observer.disconnect();
            atualizarAgenda();
            observer.observe(agenda, { childList: true, subtree: true, characterData: true });
        });
        observer.observe(agenda, { childList: true, subtree: true, characterData: true });

        // Clique no dia (modo Lista) expande ou recolhe somente aquele dia
        agenda.addEventListener('click', function (e) {
            var dayRow = e.target.closest('tr.fc-list-day');
            if (!dayRow) return;

            var expandido = dayRow.getAttribute('data-dn-expanded') === '1';
            var novoEstado = !expandido;
            dayRow.setAttribute('data-dn-expanded', novoEstado ? '1' : '0');

            var icon = dayRow.querySelector('.dn-agenda-toggle-icon');
            if (icon) icon.textContent = novoEstado ? '−' : '+';

            var next = dayRow.nextElementSibling;
            while (next && !next.classList.contains('fc-list-day')) {
                if (next.classList.contains('fc-list-event')) {
                    next.classList.toggle('dn-agenda-recolhido', !novoEstado);
                }
                next = next.nextElementSibling;
            }
        });
    }

    // 2) Filtro instantâneo pelo dropdown de status em Pedidos com Pendências (Desktop + Mobile)
    function initStatusFilter() {
        function aplicarFiltro(select) {
            if (!select) return;
            var target = String(select.value || '__todos__').trim();

            var tabela = document.querySelector('table[data-dn-tabela-pedidos]');
            var visiveisDesk = 0;
            if (tabela) {
                tabela.querySelectorAll('tbody tr[data-dn-status-id]').forEach(function (row) {
                    var id = String(row.getAttribute('data-dn-status-id') || '').trim();
                    var mostrar = (target === '__todos__' || target === '' || id === target);
                    row.classList.toggle('dn-oculto', !mostrar);
                    row.hidden = !mostrar;
                    if (mostrar) visiveisDesk++;
                });
            }

            var listaMob = document.querySelector('[data-dn-pedidos-mobile]');
            var visiveisMob = 0;
            if (listaMob) {
                listaMob.querySelectorAll('[data-dn-status-id]').forEach(function (card) {
                    var id = String(card.getAttribute('data-dn-status-id') || '').trim();
                    var mostrar = (target === '__todos__' || target === '' || id === target);
                    card.classList.toggle('dn-oculto', !mostrar);
                    card.hidden = !mostrar;
                    if (mostrar) visiveisMob++;
                });
            }

            var vazio = document.querySelector('[data-dn-sem-resultado]');
            if (vazio) {
                var temAlgum = (visiveisDesk > 0 || visiveisMob > 0);
                vazio.classList.toggle('dn-oculto', temAlgum);
                vazio.hidden = temAlgum;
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

    // 3) Ordenação (Desktop por clique no cabeçalho + Mobile por dropdown)
    function initSort() {
        var estadoPorTabela = new WeakMap();
        var lastSortTs = 0;

        function compararElementos(a, b, key, dir) {
            var isNumeric = (key === 'num' || key === 'total' || key === 'status-ordem' || key === 'valor' || key === 'estoque');
            var isDate = (key === 'entrada' || key === 'atualizado' || key === 'vencimento');

            var valA = a.getAttribute('data-sort-' + key) || '';
            var valB = b.getAttribute('data-sort-' + key) || '';

            if (isNumeric) {
                var numA = parseFloat(valA) || 0;
                var numB = parseFloat(valB) || 0;
                return dir === 'asc' ? numA - numB : numB - numA;
            }

            if (isDate) {
                if (!valA && valB) return 1;
                if (valA && !valB) return -1;
            }

            var cmp = valA.localeCompare(valB, 'pt-BR');
            return dir === 'asc' ? cmp : -cmp;
        }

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
            rows.sort(function (a, b) {
                return compararElementos(a, b, key, estado.dir);
            });
            rows.forEach(function (row) {
                tbody.appendChild(row);
            });
        }

        document.addEventListener('change', function (e) {
            var select = e.target;
            if (!select || select.tagName !== 'SELECT') return;
            var targetSelector = select.getAttribute('data-dn-mobile-sort');
            if (!targetSelector) return;

            var container = document.querySelector(targetSelector);
            if (!container) return;

            var parts = String(select.value || '').split(':');
            var key = parts[0];
            var dir = parts[1] || 'asc';
            if (!key) return;

            var cards = Array.prototype.slice.call(container.querySelectorAll('.dn-mobile-card'));
            cards.sort(function (a, b) {
                return compararElementos(a, b, key, dir);
            });
            cards.forEach(function (card) {
                container.appendChild(card);
            });
        });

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

    // 4) Linha/cartão clicável em Pedidos, Lançamentos Pendentes e Estoque (abre em nova aba)
    function initRowClick() {
        document.addEventListener('click', function (e) {
            if (e.target.closest('thead') || e.target.closest('a, button, select, input')) return;
            var item = e.target.closest('[data-dn-href]');
            if (!item) return;
            var url = item.getAttribute('data-dn-href');
            if (url) {
                window.open(url, '_blank', 'noopener,noreferrer');
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            var item = e.target.closest('[data-dn-href]');
            if (!item) return;
            e.preventDefault();
            var url = item.getAttribute('data-dn-href');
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

    initAgendaEnhancements();
    initStatusFilter();
    initSort();
    initRowClick();
    initBalancoAno();
})();
