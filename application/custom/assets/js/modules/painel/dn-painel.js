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

    // 2) Troca automática do ano no Balanço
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
            initBalancoAno();
        });
    } else {
        initTabs();
        initBalancoAno();
    }
})();
