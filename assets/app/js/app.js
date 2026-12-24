/* Attendio · utilidades de interfaz */
(function () {
    'use strict';
    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

    // Tema claro / oscuro
    var toggle = $('#theme-toggle');
    function paintIcon() {
        if (!toggle) return;
        var dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        toggle.innerHTML = '<i class="ti ' + (dark ? 'ti-sun' : 'ti-moon') + ' fs-2"></i>';
    }
    if (toggle) {
        paintIcon();
        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            var next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem('attendio-theme', next);
            paintIcon();
        });
    }

    // Reloj en la zona horaria de la empresa
    var clock = $('#live-clock');
    if (clock) {
        var tz = clock.getAttribute('data-tz') || undefined;
        var fmt;
        try {
            fmt = new Intl.DateTimeFormat('es-MX', { timeZone: tz, weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        } catch (e) {
            fmt = new Intl.DateTimeFormat('es-MX', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
        }
        var tick = function () { clock.textContent = fmt.format(new Date()); };
        tick(); setInterval(tick, 1000);
    }

    // Cerrar sesión (POST con CSRF)
    $$('[data-logout]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); $('#logout-form').submit(); });
    });

    // Mostrar contraseña
    $$('[data-toggle-password]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            var input = $(a.getAttribute('data-toggle-password'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            a.innerHTML = '<i class="ti ' + (input.type === 'password' ? 'ti-eye' : 'ti-eye-off') + '"></i>';
        });
    });

    // Confirmación antes de enviar formularios delicados
    document.addEventListener('submit', function (e) {
        var msg = e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) e.preventDefault();
    }, true);

    // Copiar al portapapeles
    $$('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () {
            var text = b.getAttribute('data-copy');
            var done = function () {
                var old = b.innerHTML;
                b.innerHTML = '<i class="ti ti-check text-green"></i>';
                setTimeout(function () { b.innerHTML = old; }, 1200);
            };
            if (navigator.clipboard) navigator.clipboard.writeText(text).then(done);
            else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done(); }
        });
    });

    // Filtro instantáneo de tablas: <input data-table-filter="#tabla">
    $$('[data-table-filter]').forEach(function (input) {
        var table = $(input.getAttribute('data-table-filter'));
        if (!table) return;
        input.addEventListener('input', function () {
            var q = input.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            $$('tbody tr', table).forEach(function (tr) {
                var t = tr.textContent.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
                tr.style.display = t.indexOf(q) === -1 ? 'none' : '';
            });
        });
    });

    // Autoenvío de filtros: <select data-autosubmit>
    $$('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form && el.form.submit(); });
    });

    // Fin del periodo de alertas: se ocultan solas
    setTimeout(function () {
        $$('.alert-success.alert-dismissible').forEach(function (a) {
            a.style.transition = 'opacity .5s'; a.style.opacity = '0';
            setTimeout(function () { a.remove(); }, 500);
        });
    }, 6000);
})();
