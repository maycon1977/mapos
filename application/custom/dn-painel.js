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

    // 2) Troca automática do ano no Balanço (delegado no document para funcionar em qualquer cenário)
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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initTabs();
            initBalancoAno();
        });
    } else {
        initTabs();
        initBalancoAno();
    }
})();
