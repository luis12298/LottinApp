<?php require_once __DIR__ . '/../../../config/auth.php'; ?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LottinApp · Gestión de Inmuebles</title>
    <meta name="description" content="LottinApp, gestión de inmuebles">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="src/assets/images/logo.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --c-primario: #0d3b66;
            --c-primario-claro: #1b6ca8;
            --c-borde: #dfe4ea;
            --c-texto: #1f2933;
            --c-suave: #6b7a8c;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eceff4;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--c-texto);
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            margin: 16px;
            padding: 38px 36px 30px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 10px 35px rgba(13, 59, 102, .12), 0 2px 8px rgba(0, 0, 0, .05);
        }

        .login-logo {
            text-align: center;
            margin-bottom: 6px;
            min-height: 70px;
        }

        .login-logo img {
            max-width: 150px;
            max-height: 90px;
            object-fit: contain;
        }

        .login-logo .logo-icono {
            display: none;
            width: 72px;
            height: 72px;
            line-height: 72px;
            border-radius: 50%;
            background: var(--c-primario);
            color: #fff;
            font-size: 1.9rem;
            margin: 0 auto;
        }

        .login-title {
            text-align: center;
            font-size: 1.7rem;
            font-weight: 800;
            letter-spacing: 1px;
            color: #111;
            margin: 14px 0 2px;
        }

        .login-sub {
            text-align: center;
            font-size: .92rem;
            color: var(--c-suave);
            margin: 0 0 24px;
        }

        /* Campos con etiqueta flotante */
        .custom-floating {
            position: relative;
            margin-bottom: 16px;
        }

        .custom-floating input,
        .custom-floating select {
            width: 100%;
            height: 52px;
            padding: 18px 44px 4px 14px;
            font-size: 1rem;
            color: var(--c-texto);
            background: #fff;
            border: 1px solid var(--c-borde);
            border-radius: 12px;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .custom-floating select {
            padding-top: 12px;
            padding-bottom: 12px;
        }

        .custom-floating label {
            position: absolute;
            left: 15px;
            top: 15px;
            font-size: 1rem;
            color: var(--c-suave);
            pointer-events: none;
            transition: all .15s ease;
        }

        .custom-floating input:focus+label,
        .custom-floating input:not(:placeholder-shown)+label {
            top: 6px;
            font-size: .72rem;
            color: var(--c-primario-claro);
        }

        .custom-floating input:focus,
        .custom-floating select:focus {
            border-color: var(--c-primario-claro);
            box-shadow: 0 0 0 4px rgba(27, 108, 168, .12);
        }

        .custom-floating input.is-invalid {
            border-color: #d64545;
            box-shadow: 0 0 0 4px rgba(214, 69, 69, .1);
        }

        .toggle-pass {
            position: absolute;
            right: 8px;
            top: 8px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            cursor: pointer;
            color: #9aa7b5;
            transition: color .15s, background .15s;
        }

        .toggle-pass:hover {
            color: var(--c-primario);
            background: #f1f4f8;
        }

        .btn-ingresar {
            width: 100%;
            height: 50px;
            margin-top: 6px;
            border: 0;
            border-radius: 12px;
            background: var(--c-primario);
            color: #fff;
            font-size: 1.02rem;
            font-weight: 600;
            letter-spacing: .3px;
            cursor: pointer;
            box-shadow: none;
            transition: background .15s, transform .1s;
        }

        .btn-ingresar:hover {
            background: #0a2f52;
        }

        .btn-ingresar:active {
            transform: translateY(1px);
        }

        .btn-ingresar:disabled {
            opacity: .65;
            cursor: default;
        }

        #alertBox .alerta {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fdecec;
            color: #b42323;
            border: 1px solid #f6c9c9;
            border-radius: 12px;
            padding: 11px 14px;
            margin-bottom: 16px;
            font-size: .92rem;
        }

        .link-suave {
            display: block;
            text-align: center;
            margin-top: 14px;
            font-size: .9rem;
            color: var(--c-primario-claro);
            text-decoration: none;
        }

        .link-suave:hover {
            text-decoration: underline;
        }

        .version {
            display: block;
            text-align: center;
            margin-top: 22px;
            font-size: .78rem;
            color: #a3afbd;
        }

        .d-none {
            display: none !important;
        }

        .btn-huella {
            width: 100%;
            margin-top: 10px;
            padding: 11px;
            border: 1.5px solid var(--c-primario);
            border-radius: 8px;
            background: #fff;
            color: var(--c-primario);
            font-weight: 600;
            cursor: pointer;
        }

        .btn-huella:hover {
            background: #f0f6fc;
        }

        .btn-huella:disabled {
            opacity: .6;
            cursor: not-allowed;
        }
    </style>
</head>

<body>

    <div class="login-card">

        <div class="login-logo">
            <!-- Si no existe el logo, se muestra el ícono -->
            <img src="src/assets/images/logo.png" alt="LottinApp" id="imgLogo"
                onerror="this.style.display='none';document.getElementById('icoLogo').style.display='block';">
            <div class="logo-icono" id="icoLogo"><i class="fa-solid fa-building-columns"></i></div>
        </div>
        <h1 class="login-title">LottinApp</h1>
        <p class="login-sub">Gestión de Inmuebles</p>

        <div id="alertBox"></div>

        <!-- Paso 1: usuario y contraseña -->
        <form id="frmLogin" novalidate>
            <div class="custom-floating">
                <input type="text" id="txtUsuario" placeholder=" " autocomplete="username" maxlength="30" autofocus>
                <label for="txtUsuario">Usuario</label>
            </div>
            <div class="custom-floating">
                <input type="password" id="txtContrasena" placeholder=" " autocomplete="current-password">
                <label for="txtContrasena">Contraseña</label>
                <span class="toggle-pass" id="togglePass" title="Mostrar u ocultar la contraseña"><i class="fa fa-eye fa-sm"></i></span>
            </div>
            <button type="submit" id="btnLogin" class="btn-ingresar">
                <span id="btnText">Ingresar</span>
                <span id="btnSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
            </button>
            <button type="button" id="btnHuella" class="btn-huella d-none"><i class="fa-solid fa-fingerprint"></i> Entrar con huella</button>
            <a href="/src/views/auth/recuperar.php" class="link-suave" id="lnkOlvido">¿Olvidaste tu contraseña?</a>
        </form>

        <!-- Paso 2: proyecto (solo usuarios con acceso a todos los proyectos) -->
        <form id="frmProyecto" class="d-none" novalidate>
            <p class="text-center mb-3" style="color:var(--c-suave);">Seleccione el proyecto en el que va a trabajar</p>
            <div class="custom-floating">
                <select id="selProyecto"></select>
            </div>
            <button type="submit" id="btnProyecto" class="btn-ingresar">
                <span id="btnProyText">Continuar</span>
            </button>
            <a href="#" class="link-suave" id="lnkOtroUsuario">Entrar con otro usuario</a>
        </form>

        <span class="version">LottinApp v1.0</span>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const API = 'controllers/AuthController.php';

        function alerta(msg) {
            $('#alertBox').html('<div class="alerta"><i class="fas fa-circle-exclamation"></i><span></span></div>')
                .find('span').text(msg);
        }

        function liberarLogin() {
            $('#btnText').text('Ingresar');
            $('#btnSpinner').addClass('d-none');
            $('#btnLogin').prop('disabled', false);
        }

        function errorDe(xhr) {
            try {
                const j = JSON.parse(xhr.responseText);
                if (j && j.msg) return j.msg;
            } catch (e) {}
            return 'Error de conexión, intenta de nuevo.';
        }

        $('#togglePass').on('click', function() {
            const inp = $('#txtContrasena');
            const ver = inp.attr('type') === 'password';
            inp.attr('type', ver ? 'text' : 'password');
            $(this).find('i').toggleClass('fa-eye fa-eye-slash');
        });

        $('#txtUsuario, #txtContrasena').on('input', function() {
            $(this).removeClass('is-invalid');
        });

        // ── Paso 1 ──
        $('#frmLogin').on('submit', function(e) {
            e.preventDefault();
            const usuario = $('#txtUsuario').val().trim();
            const contrasena = $('#txtContrasena').val();
            $('#alertBox').html('');

            if (!usuario) return $('#txtUsuario').addClass('is-invalid').trigger('focus');
            if (!contrasena) return $('#txtContrasena').addClass('is-invalid').trigger('focus');

            $('#btnText').text('Verificando…');
            $('#btnSpinner').removeClass('d-none');
            $('#btnLogin').prop('disabled', true);

            $.ajax({
                url: API,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'auth',
                    usuario: usuario,
                    contrasena: contrasena
                },
                success: function(res) {
                    if (res.ok && res.elegirProyecto) {
                        // Nivel global: falta elegir el proyecto (todavía no hay sesión iniciada)
                        $('#txtContrasena').val('');
                        const $s = $('#selProyecto').empty();
                        res.proyectos.forEach(s => $s.append(new Option(s.Nombre, s.IdProyecto)));
                        $('#frmLogin').addClass('d-none');
                        $('#frmProyecto').removeClass('d-none');
                        $s.trigger('focus');
                    } else if (res.ok) {
                        $('#txtUsuario, #txtContrasena').val('');
                        window.location.href = 'index.php';
                    } else {
                        alerta(res.msg);
                        liberarLogin();
                    }
                },
                error: function(xhr) {
                    alerta(errorDe(xhr));
                    liberarLogin();
                }
            });
        });

        // ── Paso 2 ──
        function volverAlLogin() {
            $('#frmProyecto').addClass('d-none');
            $('#frmLogin').removeClass('d-none');
            liberarLogin();
            $('#txtContrasena').trigger('focus');
        }

        $('#lnkOtroUsuario').on('click', function(e) {
            e.preventDefault();
            $('#alertBox').html('');
            volverAlLogin();
        });

        $('#frmProyecto').on('submit', function(e) {
            e.preventDefault();
            $('#alertBox').html('');
            $('#btnProyecto').prop('disabled', true);
            $('#btnProyText').text('Ingresando…');

            $.ajax({
                url: API,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'proyecto',
                    idProyecto: $('#selProyecto').val()
                },
                success: function(res) {
                    if (res.ok) {
                        window.location.href = 'index.php';
                        return;
                    }
                    alerta(res.msg);
                    $('#btnProyecto').prop('disabled', false);
                    $('#btnProyText').text('Continuar');
                    // Si la sesión de inicio expiró hay que volver a escribir usuario y contraseña
                    if (/expir/i.test(res.msg || '')) volverAlLogin();
                },
                error: function(xhr) {
                    alerta(errorDe(xhr));
                    $('#btnProyecto').prop('disabled', false);
                    $('#btnProyText').text('Continuar');
                }
            });
        });

        const APIPK = 'controllers/PasskeyController.php';
        const b64uBin = s => Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/').padEnd(Math.ceil(s.length / 4) * 4, '=')), c => c.charCodeAt(0));
        const binB64u = b => btoa(String.fromCharCode.apply(null, new Uint8Array(b))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

        if (window.PublicKeyCredential && navigator.credentials && navigator.credentials.get) {
            $('#btnHuella').removeClass('d-none');
        }

        $('#btnHuella').on('click', async function() {
            const $b = $(this).prop('disabled', true);
            $('#alertBox').html('');
            try {
                const r1 = await $.ajax({
                    url: APIPK,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'reto_login'
                    }
                });
                const o = r1.opciones;
                const cred = await navigator.credentials.get({
                    publicKey: {
                        challenge: b64uBin(o.challenge),
                        rpId: o.rpId,
                        timeout: o.timeout,
                        userVerification: 'required',
                        allowCredentials: []
                    }
                });
                const a = cred.response;
                const res = await $.ajax({
                    url: APIPK,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'entrar',
                        id: cred.id,
                        clientDataJSON: binB64u(a.clientDataJSON),
                        authenticatorData: binB64u(a.authenticatorData),
                        signature: binB64u(a.signature)
                    }
                });
                if (res.ok && res.elegirProyecto) {
                    const $s = $('#selProyecto').empty();
                    res.proyectos.forEach(s => $s.append(new Option(s.Nombre, s.IdProyecto)));
                    $('#frmLogin').addClass('d-none');
                    $('#frmProyecto').removeClass('d-none');
                    $s.trigger('focus');
                } else if (res.ok) {
                    window.location.href = 'index.php';
                    return;
                } else {
                    alerta(res.msg);
                }
            } catch (err) {
                if (err && err.status) alerta(errorDe(err));
                else if (err && err.name !== 'NotAllowedError') alerta('No se pudo usar la huella en este dispositivo.');
            }
            $b.prop('disabled', false);
        });

        history.pushState(null, null, location.href);
        window.onpopstate = function() {
            history.go(1);
        };
    </script>
</body>

</html>