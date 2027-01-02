(function () {
    // 0) Oculta botão "+ Nova OS" e item "Área do Cliente" no topo/menu do usuário (sem mexer no core)
    function initHideTopbarItems() {
        function esconderItens() {
            var elementos = document.querySelectorAll('header a, header button, nav a, nav button, [role="menu"] a, [role="menu"] button, [data-menu] a');
            elementos.forEach(function (el) {
                var txt = (el.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
                var href = (el.getAttribute('href') || '').toLowerCase();
                if (
                    txt === '+ nova os' ||
                    txt === 'nova os' ||
                    txt === 'área do cliente' ||
                    txt === 'area do cliente' ||
                    href.indexOf('mine') !== -1 && txt.indexOf('cliente') !== -1
                ) {
                    el.classList.add('dn-oculto');
                }
            });
        }

        esconderItens();
        var obs = new MutationObserver(esconderItens);
        obs.observe(document.body, { childList: true, subtree: true });
    }

    // 1) Agenda: renomeia "OS X" -> "Pedido 001 - Nome - Etapa" + modo Lista recolhido por dia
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

        function prepararModoListaRecolhido() {
            var listTable = agenda.querySelector('.fc-list-table');
            if (!listTable) return;

            var rows = listTable.querySelectorAll('tbody > tr');
            var diaAtual = null;

            rows.forEach(function (tr) {
                if (tr.classList.contains('fc-list-day')) {
                    diaAtual = tr;
                    if (!tr.hasAttribute('data-dn-day-init')) {
                        tr.setAttribute('data-dn-day-init', '1');
                        tr.setAttribute('data-dn-expanded', '0');

                        var cushion = tr.querySelector('.fc-list-day-cushion');
                        if (cushion && !cushion.querySelector('.dn-agenda-toggle-icon')) {
                            var icon = document.createElement('span');
                            icon.className = 'dn-agenda-toggle-icon';
                            icon.setAttribute('aria-hidden', 'true');
                            icon.textContent = '+';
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

            // Filtra tabela desktop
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

            // Filtra cartões mobile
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
            var isNumeric = (key === 'num' || key === 'total' || key === 'status-ordem' || key === 'valor');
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

        // Ordenação mobile via dropdown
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

    initHideTopbarItems();
    initAgendaEnhancements();
    initStatusFilter();
    initSort();
    initRowClick();
    initBalancoAno();
})();
