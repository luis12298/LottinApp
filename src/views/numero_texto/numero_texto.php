<style>
    #nlWrap select {
        display: none !important;
    }

    #nlWrap .nl-res {
        background: #f5f7f9;
        border: 1px solid #e0e6ea;
        border-radius: 6px;
        min-height: 110px;
        padding: 16px 18px;
        font-size: 1.15em;
        line-height: 1.7;
        font-weight: 600;
        color: #263238;
        word-break: break-word;
    }

    #nlWrap .nl-res.vacio {
        color: #90a4ae;
        font-weight: 400;
    }

    #nlWrap .nl-res.error {
        color: #c62828;
        font-weight: 400;
    }

    #nlWrap .nl-ej {
        background: #eff6ff;
        border-radius: 4px;
        padding: 10px 14px;
        color: #1d4ed8;
        min-height: 44px;
    }

    #nlWrap .nl-ej small {
        display: block;
        color: #64748b;
    }

    #nlWrap .nl-acc .btn,
    #nlWrap .nl-acc .btn-flat {
        margin-right: 6px;
    }

    #nlWrap .nl-opts {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 24px;
        margin: 6px 0 10px;
    }
</style>

<div class="row" id="nlWrap">
    <div class="col s12 m10 l8">
        <div class="card card-top-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-header-title"><i class="bi bi-123 me-2"></i>Número a letras</h3>
            </div>
            <div class="card-content">
                <div class="row">
                    <div class="input-field col s12 m6">
                        <input type="text" id="nlNumero" autocomplete="off" inputmode="decimal" placeholder="Ej: 1250.01">
                        <label for="nlNumero" class="active">Número</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <select id="nlUnidad">
                            <option value="nada">Sin unidad</option>
                            <option value="lempiras" selected>Lempiras (L)</option>
                            <option value="dolares">Dólares ($)</option>
                            <option value="metros">Metros</option>
                            <option value="metros2">Metros cuadrados</option>
                            <option value="varas">Varas</option>
                            <option value="varas2">Varas cuadradas</option>
                        </select>
                        <label>Unidad</label>
                    </div>
                    <div class="input-field col s12 m6">
                        <select id="nlDecimales">
                            <option value="letras">Con letras (con cincuenta centavos)</option>
                            <option value="fraccion">Fracción (con 50/100)</option>
                        </select>
                        <label>Decimales</label>
                    </div>
                    <div class="col s12 m6">
                        <div class="nl-ej">
                            <small>Ejemplo</small>
                            1,250.01
                        </div>
                    </div>
                </div>

                <div class="nl-opts">
                    <label><input type="checkbox" id="nlMayus" checked><span>Mayúsculas</span></label>
                    <label><input type="checkbox" id="nlCifra"><span>Incluir la cifra antes del texto</span></label>
                </div>

                <div id="nlRes" class="nl-res vacio">El resultado aparecerá aquí...</div>

                <div class="nl-acc" style="margin-top:14px">
                    <button type="button" class="btn blue darken-2" id="nlCopiar"><i class="bi bi-clipboard"></i> Copiar</button>
                    <button type="button" class="btn-flat" id="nlLimpiar"><i class="bi bi-x-lg"></i> Limpiar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const NL_UN = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
    const NL_ESP = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve'];
    const NL_DEC = ['', '', '', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
    const NL_CEN = ['', 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos', 'seiscientos', 'setecientos', 'ochocientos', 'novecientos'];

    const NL_UNIDADES = {
        nada: {
            s: '',
            p: '',
            fem: false,
            dinero: false,
            corto: '',
            antes: false
        },
        lempiras: {
            s: 'lempira',
            p: 'lempiras',
            fem: false,
            dinero: true,
            cent: ['centavo', 'centavos'],
            corto: 'L',
            antes: true
        },
        dolares: {
            s: 'dólar',
            p: 'dólares',
            fem: false,
            dinero: true,
            cent: ['centavo', 'centavos'],
            corto: '$',
            antes: true
        },
        metros: {
            s: 'metro',
            p: 'metros',
            fem: false,
            dinero: false,
            corto: 'm',
            antes: false
        },
        metros2: {
            s: 'metro cuadrado',
            p: 'metros cuadrados',
            fem: false,
            dinero: false,
            corto: 'm²',
            antes: false
        },
        varas: {
            s: 'vara',
            p: 'varas',
            fem: true,
            dinero: false,
            corto: 'v',
            antes: false
        },
        varas2: {
            s: 'vara cuadrada',
            p: 'varas cuadradas',
            fem: true,
            dinero: false,
            corto: 'v²',
            antes: false
        }
    };

    function nlMenor1000(n, fem) {
        if (n === 100) return 'cien';
        const c = Math.floor(n / 100);
        const r = n % 100;
        const partes = [];
        if (c) {
            let t = NL_CEN[c];
            if (fem && c !== 1) t = t.replace(/ientos$/, 'ientas');
            partes.push(t);
        }
        if (r) {
            if (r < 30) partes.push(NL_ESP[r]);
            else {
                const d = Math.floor(r / 10);
                const u = r % 10;
                partes.push(u ? NL_DEC[d] + ' y ' + NL_UN[u] : NL_DEC[d]);
            }
        }
        return partes.join(' ');
    }

    function nlApocope(t, fem) {
        if (/veintiuno$/.test(t)) return t.replace(/veintiuno$/, fem ? 'veintiuna' : 'veintiún');
        if (/uno$/.test(t)) return t.replace(/uno$/, fem ? 'una' : 'un');
        return t;
    }

    function nlEntero(n, fem) {
        if (n === 0n) return 'cero';
        return nlConv(n, fem);
    }

    function nlConv(n, fem) {
        if (n === 0n) return '';
        if (n < 1000n) return nlMenor1000(Number(n), fem);
        let t;
        if (n < 1000000n) {
            const m = n / 1000n;
            const r = n % 1000n;
            t = m === 1n ? 'mil' : nlApocope(nlConv(m, fem), false) + ' mil';
            if (r) t += ' ' + nlConv(r, fem);
            return t;
        }
        if (n < 1000000000000n) {
            const m = n / 1000000n;
            const r = n % 1000000n;
            t = m === 1n ? 'un millón' : nlApocope(nlConv(m, false), false) + ' millones';
            if (r) t += ' ' + nlConv(r, fem);
            return t;
        }
        const m = n / 1000000000000n;
        const r = n % 1000000000000n;
        t = m === 1n ? 'un billón' : nlApocope(nlConv(m, false), false) + ' billones';
        if (r) t += ' ' + nlConv(r, fem);
        return t;
    }

    function nlParse(txt) {
        let s = String(txt).replace(/[,\s]/g, '');
        if (s === '') return null;
        if (!/^-?\d+(\.\d*)?$/.test(s) && !/^-?\.\d+$/.test(s)) return {
            error: 'Ingrese un número válido.'
        };
        let neg = false;
        if (s[0] === '-') {
            neg = true;
            s = s.slice(1);
        }
        const p = s.split('.');
        const ent = (p[0] || '0').replace(/^0+(?=\d)/, '');
        if (ent.length > 18) return {
            error: 'El número es demasiado grande.'
        };
        const frac = (p[1] || '').padEnd(3, '0');
        let cents = BigInt(ent + frac.slice(0, 2));
        if (frac[2] >= '5') cents += 1n;
        return {
            neg: neg && cents !== 0n,
            entero: cents / 100n,
            cent: Number(cents % 100n)
        };
    }

    function nlFormato(entero, cent) {
        const e = entero.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return e + '.' + String(cent).padStart(2, '0');
    }

    function nlTexto(txt, unidad, decimales, mayus, cifra) {
        const p = nlParse(txt);
        if (p === null) return null;
        if (p.error) return p;
        const u = NL_UNIDADES[unidad] || NL_UNIDADES.nada;
        const hayNombre = u.s !== '';
        let letras = p.entero === 0n ? 'cero' : nlConv(p.entero, u.fem);
        if (hayNombre) letras = p.entero === 0n ? letras : nlApocope(letras, u.fem);
        const de = hayNombre && p.entero >= 1000000n && p.entero % 1000000n === 0n ? ' de' : '';
        let t = letras;
        if (hayNombre) t += de + ' ' + (p.entero === 1n ? u.s : u.p);
        if (decimales === 'fraccion') {
            t += ' con ' + String(p.cent).padStart(2, '0') + '/100';
        } else if (p.cent > 0) {
            if (u.dinero) {
                t += ' con ' + nlApocope(nlMenor1000(p.cent, false), false) + ' ' + (p.cent === 1 ? u.cent[0] : u.cent[1]);
            } else {
                t += ' con ' + nlApocope(nlMenor1000(p.cent, true), true) + ' ' + (p.cent === 1 ? 'centésima' : 'centésimas');
            }
        } else if (u.dinero) {
            t += p.entero === 1n ? ' exacto' : ' exactos';
        }
        if (p.neg) t = 'menos ' + t;
        if (mayus) t = t.toUpperCase();
        if (cifra) {
            const num = (p.neg ? '-' : '') + nlFormato(p.entero, p.cent);
            const c = u.corto ? (u.antes ? u.corto + ' ' + num : num + ' ' + u.corto) : num;
            t = c + ' (' + t + ')';
        }
        return {
            texto: t
        };
    }

    window.__moduleInit = function() {
        const $res = $('#nlRes');
        const VACIO = 'El resultado aparecerá aquí...';
        let ultimo = '';

        M.FormSelect.init(document.querySelectorAll('#nlWrap select'));

        function generar() {
            const r = nlTexto($('#nlNumero').val(), $('#nlUnidad').val(), $('#nlDecimales').val(), $('#nlMayus').prop('checked'), $('#nlCifra').prop('checked'));
            ultimo = '';
            if (r === null) {
                $res.attr('class', 'nl-res vacio').text(VACIO);
                return;
            }
            if (r.error) {
                $res.attr('class', 'nl-res error').text(r.error);
                return;
            }
            ultimo = r.texto;
            $res.attr('class', 'nl-res').text(r.texto);
        }

        function copiar(texto) {
            if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(texto);
            return new Promise((ok, fail) => {
                const ta = document.createElement('textarea');
                ta.value = texto;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy') ? ok() : fail();
                } catch (e) {
                    fail(e);
                }
                document.body.removeChild(ta);
            });
        }

        $('#nlNumero').on('input', function() {
            const el = this;
            const pos = el.selectionStart;
            const antes = el.value.slice(0, pos).replace(/[^\d.]/g, '').length;
            let v = el.value.replace(/[^\d.-]/g, '');
            const neg = v[0] === '-' ? '-' : '';
            v = v.replace(/-/g, '');
            const i = v.indexOf('.');
            let ent = i === -1 ? v : v.slice(0, i);
            const dec = i === -1 ? '' : '.' + v.slice(i + 1).replace(/\./g, '').slice(0, 10);
            ent = ent.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            const nuevo = neg + ent + dec;
            if (nuevo !== el.value) {
                el.value = nuevo;
                let c = 0,
                    n = neg.length;
                while (n < nuevo.length && c < antes) {
                    if (/[\d.]/.test(nuevo[n])) c++;
                    n++;
                }
                el.setSelectionRange(n, n);
            }
            generar();
        });
        $('#nlUnidad, #nlDecimales, #nlMayus, #nlCifra').on('change', generar);

        $('#nlCopiar').on('click', function() {
            if (!ultimo) return M.toast({
                html: 'No hay resultado para copiar.',
                classes: 'toast-dark'
            });
            copiar(ultimo).then(() => M.toast({
                html: 'Copiado al portapapeles.',
                classes: 'toast-dark'
            })).catch(() => M.toast({
                html: 'No se pudo copiar. Seleccione el texto y copie manualmente.',
                classes: 'toast-dark'
            }));
        });

        $('#nlLimpiar').on('click', function() {
            $('#nlNumero').val('');
            M.updateTextFields();
            generar();
            $('#nlNumero').trigger('focus');
        });

        generar();
        $('#nlNumero').trigger('focus');
    };
</script>