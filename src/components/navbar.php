<!-- navbar.php -->
<style>
    .topbar-bell-wrap {
        position: relative;
        display: inline-block;
        vertical-align: middle;
        margin-right: 8px;
    }

    .topbar-bell {
        position: relative;
        background: transparent;
        border: 0;
        cursor: pointer;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        font-size: 1.15rem;
        color: inherit;
    }

    .topbar-bell:hover {
        background: rgba(0, 0, 0, .06);
    }

    .bell-badge {
        position: absolute;
        top: 2px;
        right: 0;
        min-width: 18px;
        height: 18px;
        line-height: 18px;
        padding: 0 4px;
        border-radius: 9px;
        background: #e53935;
        color: #fff;
        font-size: .68rem;
        font-weight: 700;
        text-align: center;
        box-sizing: border-box;
    }

    .bell-panel {
        position: absolute;
        right: 0;
        top: 46px;
        width: 330px;
        max-width: 92vw;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 6px 24px rgba(0, 0, 0, .22);
        z-index: 2000;
        overflow: hidden;
        color: #263238;
        text-align: left;
    }

    .bell-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 14px;
        border-bottom: 1px solid #eceff1;
    }

    .bell-head button {
        background: none;
        border: 0;
        color: #1976d2;
        cursor: pointer;
        font-size: .8rem;
    }

    .bell-list {
        max-height: 360px;
        overflow-y: auto;
    }

    .bell-item {
        display: flex;
        gap: 10px;
        padding: 10px 14px;
        border-bottom: 1px solid #f3f5f6;
        cursor: pointer;
    }

    .bell-item:hover {
        background: #f5f9ff;
    }

    .bell-item.nuevo {
        background: #fff8e1;
    }

    .bell-item i {
        color: #c2185b;
        margin-top: 3px;
    }

    .bell-item b {
        display: block;
        font-size: .9rem;
    }

    .bell-item small {
        color: #78909c;
        display: block;
    }

    .bell-vacio {
        padding: 26px 14px;
        text-align: center;
        color: #90a4ae;
        font-size: .9rem;
    }

    .bell-foot {
        display: block;
        text-align: center;
        padding: 10px;
        font-size: .85rem;
        border-top: 1px solid #eceff1;
        color: #1976d2;
    }

    .pk-fondo {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .45);
        z-index: 3000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 12px;
    }

    .pk-caja {
        background: #fff;
        border-radius: 10px;
        width: 520px;
        max-width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        padding: 20px 22px;
        color: #263238;
        box-shadow: 0 10px 40px rgba(0, 0, 0, .3);
    }

    .pk-caja h5 {
        margin: 0 0 4px;
        font-size: 1.2rem;
    }

    .pk-caja p {
        margin: 0 0 12px;
        color: #607d8b;
        font-size: .9rem;
    }

    .pk-fila {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 0;
        border-bottom: 1px solid #eceff1;
    }

    .pk-fila div {
        flex: 1;
        min-width: 0;
    }

    .pk-fila small {
        display: block;
        color: #90a4ae;
    }

    .pk-fila button {
        background: none;
        border: 0;
        color: #c62828;
        cursor: pointer;
        font-size: .85rem;
    }

    .pk-pie {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        margin-top: 16px;
    }

    .pk-btn {
        border: 0;
        border-radius: 6px;
        padding: 9px 16px;
        cursor: pointer;
        font-weight: 600;
        background: #1976d2;
        color: #fff;
    }

    .pk-btn.sec {
        background: #eceff1;
        color: #455a64;
    }

    .pk-msg {
        margin-top: 10px;
        font-size: .88rem;
        min-height: 18px;
    }

    .pk-sub {
        margin: 16px 0 4px;
        font-weight: 700;
        font-size: .9rem;
    }
</style>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" title="Colapsar sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <button type="button" class="mobile-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="page-title" id="pageTitle">Dashboard</h1>
    </div>

    <div class="topbar-right">
        <span id="statusCaja" class="status-chip"></span>

        <span class="topbar-time hide-on-small-only" id="topbarTime"></span>

        <div class="topbar-bell-wrap" id="bellWrap">
            <button type="button" class="topbar-bell" id="bellBtn" title="Notificaciones" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-bell"></i>
                <span class="bell-badge" id="bellBadge" style="display:none;">0</span>
            </button>
            <div class="bell-panel" id="bellPanel" style="display:none;">
                <div class="bell-head">
                    <b>Notificaciones</b>
                    <button type="button" id="bellMarcar">Marcar como leídas</button>
                </div>
                <div class="bell-list" id="bellList"></div>
                <a href="#!" class="bell-foot" id="bellVer">Ver recordatorios</a>
            </div>
        </div>

        <a class="topbar-profile dropdown-trigger" href="#!" data-target="dropdownPerfil">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nombre'] ?? 'U', 0, 1)) ?>
            </div>
        </a>

        <ul id="dropdownPerfil" class="dropdown-content topbar-dropdown">
            <li class="dropdown-user-header" tabindex="-1">
                <strong><?= e($_SESSION['nombre'] ?? '') ?></strong>
                <small><?= e($_SESSION['rol'] ?? '') ?></small>
            </li>
            <li class="divider" tabindex="-1"></li>
            <li>
                <a href="#!" onclick="irAEditar('editar_perfil', <?= (int)($_SESSION['IdUsuario'] ?? 0) ?>)">
                    <i class="fas fa-user-cog"></i> Editar Perfil
                </a>
            </li>
            <li id="liHuella" style="display:none;">
                <a href="#!" id="lnkHuella">
                    <i class="fas fa-fingerprint"></i> Huella de acceso
                </a>
            </li>
            <li>
                <a class="item-danger" href="/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</header>

<script>
    (function() {
        const API = '/controllers/RecordatorioController.php';
        const RUTA = 'recordatorios';
        const CADA_MS = 60000;
        const btn = document.getElementById('bellBtn');
        const panel = document.getElementById('bellPanel');
        const badge = document.getElementById('bellBadge');
        const lista = document.getElementById('bellList');
        let previo = null,
            abierto = false,
            datos = [];

        const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const hora12 = h => {
            const p = h.split(':').map(Number);
            return (p[0] % 12 || 12) + ':' + String(p[1]).padStart(2, '0') + (p[0] < 12 ? ' a. m.' : ' p. m.');
        };

        function cuando(fe, ahora) {
            const f = fe.slice(0, 10),
                h = hora12(fe.slice(11, 16));
            const hoy = ahora.slice(0, 10);
            const man = new Date(new Date(hoy + 'T12:00:00').getTime() + 86400000).toISOString().slice(0, 10);
            const ayer = new Date(new Date(hoy + 'T12:00:00').getTime() - 86400000).toISOString().slice(0, 10);
            if (f === hoy) return 'Hoy · ' + h;
            if (f === man) return 'Mañana · ' + h;
            if (f === ayer) return 'Ayer · ' + h;
            return f.slice(8, 10) + '/' + f.slice(5, 7) + '/' + f.slice(0, 4) + ' · ' + h;
        }

        function pintar(r) {
            datos = r.data || [];
            const n = r.pendientes || 0;
            badge.style.display = n > 0 ? '' : 'none';
            badge.textContent = n > 99 ? '99+' : n;
            lista.innerHTML = datos.length ? datos.map(a => `<div class="bell-item ${a.Visto ? '' : 'nuevo'}" data-id="${a.IdAviso}" data-tipo="${esc(a.Tipo || '')}"><i class="fas ${a.Tipo === 'RECLAMO' ? 'fa-comment-dots' : 'fa-bell'}"></i><div><b>${esc(a.Titulo)}</b><small>${esc(cuando(a.FechaEvento, r.ahora))}</small></div></div>`).join('') :
                '<div class="bell-vacio">No tienes notificaciones.</div>';
            if (previo !== null && n > previo && typeof M !== 'undefined' && M.toast) {
                const nuevo = datos.find(a => !a.Visto);
                if (nuevo) M.toast({
                    html: (nuevo.Tipo === 'RECLAMO' ? '' : 'Recordatorio: ') + esc(nuevo.Titulo),
                    displayLength: 5000
                });
            }
            previo = n;
        }

        function cargar() {
            if (document.hidden) return;
            fetch(API + '?action=avisos', {
                    credentials: 'same-origin'
                })
                .then(r => r.ok ? r.json() : null)
                .then(r => {
                    if (r && r.success) pintar(r);
                })
                .catch(() => {});
        }

        function marcar(id) {
            const fd = new FormData();
            fd.append('action', 'marcarVisto');
            fd.append('id', id || 0);
            return fetch(API, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            }).catch(() => {});
        }

        function ir(ruta) {
            panel.style.display = 'none';
            abierto = false;
            btn.setAttribute('aria-expanded', 'false');
            ruta = ruta || RUTA;
            if (typeof irA === 'function') irA(ruta);
            else window.location.href = ruta;
        }

        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            abierto = !abierto;
            panel.style.display = abierto ? '' : 'none';
            btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            if (abierto) cargar();
        });
        panel.addEventListener('click', e => e.stopPropagation());
        document.addEventListener('click', function() {
            if (abierto) {
                abierto = false;
                panel.style.display = 'none';
                btn.setAttribute('aria-expanded', 'false');
            }
        });
        document.getElementById('bellMarcar').addEventListener('click', function() {
            marcar(0).then(cargar);
        });
        document.getElementById('bellVer').addEventListener('click', function(e) {
            e.preventDefault();
            ir();
        });
        lista.addEventListener('click', function(e) {
            const it = e.target.closest('.bell-item');
            if (!it) return;
            marcar(parseInt(it.dataset.id, 10)).then(() => ir(it.dataset.tipo === 'RECLAMO' ? 'reclamos' : RUTA));
        });
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) cargar();
        });
        cargar();
        setInterval(cargar, CADA_MS);
    })();
</script>

<div class="pk-fondo" id="pkFondo">
    <div class="pk-caja">
        <h5><i class="fas fa-fingerprint"></i> Huella de acceso</h5>
        <p>Registre este dispositivo para entrar con su huella, rostro o PIN del equipo, sin escribir la contraseña.</p>
        <div id="pkMias"></div>
        <div id="pkAdmin" style="display:none;">
            <div class="pk-sub">Huellas de todos los usuarios</div>
            <div id="pkTodas"></div>
        </div>
        <div class="pk-msg" id="pkMsg"></div>
        <div class="pk-pie">
            <button type="button" class="pk-btn" id="pkAgregar"><i class="fas fa-plus"></i> Registrar este dispositivo</button>
            <button type="button" class="pk-btn sec" id="pkCerrar">Cerrar</button>
        </div>
    </div>
</div>

<script>
    (function() {
        const API = '/controllers/PasskeyController.php';
        const li = document.getElementById('liHuella');
        if (!(window.PublicKeyCredential && navigator.credentials && navigator.credentials.create)) return;
        li.style.display = '';
        const fondo = document.getElementById('pkFondo');
        const msg = document.getElementById('pkMsg');
        const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [c]));
        const bin = s => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(s.length / 4) * 4, '=')), c => c.charCodeAt(0));
        const b64u = b => btoa(String.fromCharCode.apply(null, new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

        function post(data) {
            const fd = new URLSearchParams(data);
            return fetch(API, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin'
            }).then(r => r.json().catch(() => ({
                ok: false,
                msg: 'Error del servidor.'
            })));
        }

        function fecha(f) {
            return f ? f.slice(0, 16).replace('T', ' ') : 'nunca';
        }

        function nombreDispositivo() {
            const u = navigator.userAgent;
            const so = /Android/.test(u) ? 'Android' : /iPhone|iPad/.test(u) ? 'iPhone/iPad' : /Windows/.test(u) ? 'Windows' : /Mac/.test(u) ? 'Mac' : /Linux/.test(u) ? 'Linux' : 'Equipo';
            const nav = /Edg\//.test(u) ? 'Edge' : /Chrome\//.test(u) ? 'Chrome' : /Safari\//.test(u) ? 'Safari' : /Firefox\//.test(u) ? 'Firefox' : 'Navegador';
            return nav + ' en ' + so;
        }

        function cargar() {
            fetch(API + '?action=listar', {
                credentials: 'same-origin'
            }).then(r => r.json()).then(d => {
                if (!d.ok) {
                    msg.textContent = d.msg || '';
                    return;
                }
                document.getElementById('pkMias').innerHTML = d.mias.length ?
                    d.mias.map(x => `<div class="pk-fila"><i class="fas fa-mobile-alt"></i><div><b>${esc(x.Nombre)}</b><small>Registrada ${esc(fecha(x.Creado))} · Último uso ${esc(fecha(x.UltimoUso))}</small></div><button data-id="${x.IdPasskey}">Quitar</button></div>`).join('') :
                    '<p>No tiene dispositivos registrados.</p>';
                const adm = document.getElementById('pkAdmin');
                adm.style.display = d.todas.length ? '' : 'none';
                document.getElementById('pkTodas').innerHTML = d.todas.map(x => `<div class="pk-fila"><i class="fas fa-user"></i><div><b>${esc(x.Usuario)}</b> · ${esc(x.Nombre)}<small>${esc(x.NombreUsuario || '')} · Último uso ${esc(fecha(x.UltimoUso))}</small></div><button data-id="${x.IdPasskey}">Quitar</button></div>`).join('');
            });
        }

        document.getElementById('lnkHuella').addEventListener('click', function(e) {
            e.preventDefault();
            msg.textContent = '';
            fondo.style.display = 'flex';
            cargar();
        });
        document.getElementById('pkCerrar').addEventListener('click', () => {
            fondo.style.display = 'none';
        });
        fondo.addEventListener('click', e => {
            if (e.target === fondo) fondo.style.display = 'none';
        });

        fondo.addEventListener('click', function(e) {
            const b = e.target.closest('button[data-id]');
            if (!b || !confirm('¿Quitar esta huella? Ese dispositivo deberá entrar con contraseña.')) return;
            post({
                action: 'quitar',
                id: b.dataset.id
            }).then(r => {
                msg.style.color = r.ok ? '#2e7d32' : '#c62828';
                msg.textContent = r.ok ? 'Huella quitada.' : (r.msg || 'No se pudo quitar.');
                cargar();
            });
        });

        document.getElementById('pkAgregar').addEventListener('click', async function() {
            const btn = this;
            btn.disabled = true;
            msg.style.color = '#455a64';
            msg.textContent = 'Siga las indicaciones de su dispositivo…';
            try {
                const r1 = await post({
                    action: 'reto_registro'
                });
                if (!r1.ok) throw new Error(r1.msg || 'No se pudo iniciar.');
                const o = r1.opciones;
                const cred = await navigator.credentials.create({
                    publicKey: {
                        challenge: bin(o.challenge),
                        rp: o.rp,
                        user: {
                            id: bin(o.user.id),
                            name: o.user.name,
                            displayName: o.user.displayName
                        },
                        pubKeyCredParams: o.pubKeyCredParams,
                        authenticatorSelection: o.authenticatorSelection,
                        attestation: 'none',
                        timeout: o.timeout,
                        excludeCredentials: o.excludeCredentials.map(c => ({
                            type: 'public-key',
                            id: bin(c.id)
                        }))
                    }
                });
                const a = cred.response;
                if (!a.getPublicKey || !a.getPublicKeyAlgorithm) throw new Error('Este navegador es muy antiguo para registrar la huella. Actualícelo.');
                const r2 = await post({
                    action: 'registrar',
                    id: cred.id,
                    clientDataJSON: b64u(a.clientDataJSON),
                    publicKey: b64u(a.getPublicKey()),
                    alg: a.getPublicKeyAlgorithm(),
                    nombre: nombreDispositivo()
                });
                if (!r2.ok) throw new Error(r2.msg || 'No se pudo registrar.');
                msg.style.color = '#2e7d32';
                msg.textContent = 'Listo: este dispositivo ya puede entrar con huella.';
                cargar();
            } catch (err) {
                msg.style.color = '#c62828';
                msg.textContent = err && err.name === 'NotAllowedError' ? 'Se canceló o venció el tiempo.' : (err && err.name === 'InvalidStateError' ? 'Este dispositivo ya está registrado.' : (err.message || 'No se pudo registrar.'));
            }
            btn.disabled = false;
        });
    })();
</script>