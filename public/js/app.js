/* Sonda agroclimática — utilidades del dashboard */
(function () {
    'use strict';

    // Reloj del encabezado
    var clock = document.getElementById('reloj');

    function tick() {
        if (!clock) return;
        clock.textContent = new Date().toLocaleTimeString('es-AR', { hour12: false });
    }

    tick();
    setInterval(tick, 1000);

    // Copiar al portapapeles
    document.addEventListener('click', function (event) {
        var boton = event.target.closest('[data-copy]');
        if (!boton) return;

        var destino = document.querySelector(boton.getAttribute('data-copy'));
        if (!destino) return;

        var texto = destino.textContent.trim();

        function feedback() {
            var original = boton.textContent;
            boton.textContent = '¡Copiado!';
            setTimeout(function () { boton.textContent = original; }, 1600);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texto).then(feedback).catch(feedback);
        } else {
            var area = document.createElement('textarea');
            area.value = texto;
            document.body.appendChild(area);
            area.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(area);
            feedback();
        }
    });

    // Confirmaciones en formularios
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Estilos globales de Chart.js
    if (window.Chart) {
        window.Chart.defaults.font.family = "'Segoe UI', system-ui, -apple-system, sans-serif";
        window.Chart.defaults.font.size = 11;
        window.Chart.defaults.color = '#64748b';
    }

    // Estado en vivo
    var liveUrl = document.body.getAttribute('data-live-url');
    if (!liveUrl) return;

    function fmt(valor, decimales) {
        if (valor === null || valor === undefined) return '—';
        return Number(valor).toLocaleString('es-AR', {
            minimumFractionDigits: decimales,
            maximumFractionDigits: decimales
        });
    }

    function estadoClase(estado) {
        if (estado === 'en_linea') return 'ok';
        if (estado === 'fuera_linea') return 'bad';
        if (estado === 'sin_datos') return 'warn';
        return 'muted';
    }

    function setGlobal(texto) {
        document.querySelectorAll('.js-estado-global').forEach(function (el) {
            el.textContent = texto;
        });
    }

    function setLive(selector, valor) {
        if (valor === null || valor === undefined) return;
        document.querySelectorAll(selector).forEach(function (el) {
            el.textContent = valor;
        });
    }

    function poll() {
        fetch(liveUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' })
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                var r = data.resumen || {};

                setGlobal((r.dispositivos || 0) > 0
                    ? (r.en_linea || 0) + '/' + r.dispositivos + ' en línea'
                    : 'Sin datos');

                setLive('.js-live-total', r.dispositivos);
                setLive('.js-live-online', r.en_linea);
                setLive('.js-live-alertas', r.alertas);
                setLive('.js-live-ultima', r.ultima_lectura_hace);

                (data.dispositivos || []).forEach(function (d) {
                    var badge = document.getElementById('estado-' + d.id);
                    if (badge) {
                        badge.textContent = d.estado_etiqueta;
                        badge.className = 'badge ' + estadoClase(d.estado);
                    }

                    var hace = document.getElementById('hace-' + d.id);
                    if (hace) hace.textContent = d.ultima_lectura_hace;

                    ['alto', 'medio', 'bajo'].forEach(function (estrato) {
                        var temp = document.getElementById('temp-' + estrato + '-' + d.id);
                        if (temp) temp.textContent = fmt(d.temp[estrato], 1);

                        var hum = document.getElementById('hum-' + estrato + '-' + d.id);
                        if (hum) hum.textContent = fmt(d.hum[estrato], 1);
                    });

                    var ambiente = d.ambiente || {};
                    var tempAmbiente = document.getElementById('temp-ambiente-' + d.id);
                    if (tempAmbiente) tempAmbiente.textContent = fmt(ambiente.temp, 1);

                    var humAmbiente = document.getElementById('hum-ambiente-' + d.id);
                    if (humAmbiente) humAmbiente.textContent = fmt(ambiente.hum, 1);

                    var ratio = document.getElementById('ratio-' + d.id);
                    if (ratio) ratio.textContent = d.ratio_ir === null || d.ratio_ir === undefined ? '—' : fmt(d.ratio_ir, 3);

                    var lux = document.getElementById('lux-' + d.id);
                    if (lux) lux.textContent = fmt(d.luminosity, 0);

                    var rssi = document.getElementById('rssi-' + d.id);
                    if (rssi) rssi.textContent = d.rssi === null || d.rssi === undefined ? '—' : d.rssi;
                });

                document.querySelectorAll('.dot').forEach(function (dot) {
                    dot.classList.remove('off');
                });
            })
            .catch(function () {
                document.querySelectorAll('.dot').forEach(function (dot) {
                    dot.classList.add('off');
                });
                setGlobal('sin conexión');
            });
    }

    poll();
    setInterval(poll, 20000);
})();
