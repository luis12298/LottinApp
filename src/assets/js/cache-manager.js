// ════════════════════════════════════════════════════════
// cache-manager.js  —  uso: CacheManager.init({ ... })
// ════════════════════════════════════════════════════════
const CacheManager = (() => {

    let _config = {};

    // ── Guardar ──────────────────────────────────────────
    function guardar() {
        const estado = {};

        // Inputs, selects, textareas
        _config.campos?.forEach(selector => {
            const el = document.querySelector(selector);
            if (el) estado[selector] = el.value;
        });

        // Tablas
        _config.tablas?.forEach(({ selector, columnas, dataKeys }) => {
            const filas = [];
            document.querySelectorAll(`${selector} tr`).forEach(tr => {
                const fila = {};

                // Celdas por índice
                columnas?.forEach(({ key, index, prefix }) => {
                    let texto = tr.querySelector(`td:nth-child(${index + 1})`)?.innerText ?? '';
                    if (prefix) texto = texto.replace(prefix, '').trim();
                    fila[key] = texto;
                });

                // .data() de jQuery
                dataKeys?.forEach(key => {
                    fila[`__data_${key}`] = $(tr).data(key);
                });

                if (Object.keys(fila).length) filas.push(fila);
            });
            estado[selector] = filas;
        });

        localStorage.setItem(_config.key, JSON.stringify(estado));
    }

    // ── Restaurar ────────────────────────────────────────
    function restaurar() {
        const raw = localStorage.getItem(_config.key);
        if (!raw) return;

        try {
            const estado = JSON.parse(raw);

            // Restaurar campos
            _config.campos?.forEach(selector => {
                if (estado[selector] !== undefined) {
                    const el = document.querySelector(selector);
                    if (el) {
                        // Si el select aún no tiene options, reintentar
                        if (el.tagName === 'SELECT' && !el.value) {
                            const iv = setInterval(() => {
                                el.value = estado[selector];
                                if (el.value) clearInterval(iv);
                            }, 100);
                        } else {
                            el.value = estado[selector];
                        }
                    }
                }
            });

            // Restaurar tablas
            _config.tablas?.forEach(({ selector, onRestaurar }) => {
                const filas = estado[selector];
                if (!filas?.length) return;

                document.querySelector(selector).innerHTML = '';

                filas.forEach(fila => {
                    // Separar data keys del resto
                    const data = {};
                    const campos = {};
                    Object.entries(fila).forEach(([k, v]) => {
                        if (k.startsWith('__data_')) data[k.replace('__data_', '')] = v;
                        else campos[k] = v;
                    });
                    onRestaurar?.({ ...campos, ...data, _data: data });
                });
            });

            _config.onRestaurado?.();

        } catch (e) {
            console.warn('[CacheManager] Error al restaurar:', e);
            limpiar();
        }
    }

    // ── Limpiar ──────────────────────────────────────────
    function limpiar() {
        localStorage.removeItem(_config.key);
    }

    // ── Observer automático ──────────────────────────────
    function iniciarObserver() {
        // Vigilar tablas
        _config.tablas?.forEach(({ selector }) => {
            const el = document.querySelector(selector);
            if (!el) return;
            new MutationObserver(() => guardar()).observe(el, {
                childList: true,
                subtree: true,
                characterData: true
            });
        });

        // Vigilar campos
        _config.campos?.forEach(selector => {
            document.querySelector(selector)
                ?.addEventListener('change', () => guardar());
        });
    }

    // ── Init ─────────────────────────────────────────────
    function init(config) {
        _config = config;
        restaurar();
        iniciarObserver();
    }

    return { init, guardar, restaurar, limpiar };

})();