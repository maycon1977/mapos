(function () {
    // 1) Filtro instantâneo das abas da Lista de Pedidos (sem inline style, 100% compatível com CSP)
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
                row.hidden = !mostrar;
                if (mostrar) visiveis++;
            });

            var vazio = document.querySelector('[data-dn-sem-resultado]');
            if (vazio) vazio.hidden = visiveis > 0;
        });
    }

    // 2) Ordenação ascendente/descendente em cada coluna da Lista de Pedidos
    function initSort() {
        var table = document.querySelector('table[data-dn-tabela-pedidos]');
        if (!table) return;

        var tbody = table.querySelector('tbody');
        var sortButtons = table.querySelectorAll('th button[data-dn-sort]');
        if (!tbody || !sortButtons.length) return;

        var currentKey = 'num';
        var currentDir = 'desc';

        sortButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-dn-sort');
                if (!key) return;

                if (currentKey === key) {
                    currentDir = currentDir === 'asc' ? 'desc' : 'asc';
                } else {
                    currentKey = key;
                    currentDir = 'asc';
                }

                // Atualiza ícones e aria-sort
                table.querySelectorAll('thead th').forEach(function (th) {
                    th.setAttribute('aria-sort', 'none');
                    var icon = th.querySelector('[data-dn-sort-icon]');
                    if (icon) icon.textContent = '↕';
                });

                var activeTh = btn.closest('th');
                if (activeTh) {
                    activeTh.setAttribute('aria-sort', currentDir === 'asc' ? 'ascending' : 'descending');
                }
                var activeIcon = btn.querySelector('[data-dn-sort-icon]');
                if (activeIcon) {
                    activeIcon.textContent = currentDir === 'asc' ? '↑' : '↓';
                }

                var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-dn-status-id]'));
                var isNumeric = (key === 'num' || key === 'total');

                rows.sort(function (a, b) {
                    var valA = a.getAttribute('data-sort-' + key) || '';
                    var valB = b.getAttribute('data-sort-' + key) || '';

                    if (isNumeric) {
                        var numA = parseFloat(valA) || 0;
                        var numB = parseFloat(valB) || 0;
                        return currentDir === 'asc' ? numA - numB : numB - numA;
                    }

                    // Datas vazias ficam sempre por último
                    if (key === 'entrada' || key === 'entrega') {
                        if (!valA && valB) return 1;
                        if (valA && !valB) return -1;
                    }

                    var cmp = valA.localeCompare(valB, 'pt-BR');
                    return currentDir === 'asc' ? cmp : -cmp;
                });

                rows.forEach(function (row) {
                    tbody.appendChild(row);
                });
            });
        });
    }

    // 3) Linha inteira clicável na Lista de Pedidos (abre em nova aba)
    function initRowClick() {
        var tbody = document.querySelector('table[data-dn-tabela-pedidos] tbody');
        if (!tbody) return;

        tbody.addEventListener('click', function (e) {
            var row = e.target.closest('tr[data-dn-href]');
            if (!row) return;
            var url = row.getAttribute('data-dn-href');
            if (url) {
                window.open(url, '_blank', 'noopener,noreferrer');
            }
        });

        tbody.addEventListener('keydown', function (e) {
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

    // 4) Troca automática do ano no Balanço (delegado no document)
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

    function init() {
        initTabs();
        initSort();
        initRowClick();
        initBalancoAno();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
