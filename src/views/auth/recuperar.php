<?php
date_default_timezone_set('America/Tegucigalpa');
ini_set('display_errors', '0');

require_once __DIR__ . '/../../../config/conexion.php';
require_once __DIR__ . '/../../../models/CorreoService.php';

const REC_MIN_CLAVE = 8;
const REC_VIGENCIA = 900;
const REC_MAX_INTENTOS = 5;
const REC_MAX_SOLICITUDES = 3;
const REC_MAX_SOLICITUDES_IP = 10;
const REC_MAX_FALLOS_IP = 15;
const REC_VENTANA = 3600;

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('RECUP');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

function pdo(): PDO
{
    return Conexion::conectar();
}

function ahora(int $delta = 0): string
{
    return date('Y-m-d H:i:s', time() + $delta);
}

function ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function salir_json(array $d, int $http = 200): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fallar(string $m, int $http = 422): void
{
    salir_json(['ok' => false, 'error' => $m], $http);
}

function campo(string $k, int $max = 200): string
{
    $v = trim((string) ($_POST[$k] ?? ''));
    return preg_match('/^.{0,' . $max . '}/us', $v, $m) ? $m[0] : '';
}

function largo(string $s): int
{
    return (int) preg_match_all('/./us', $s);
}

function claveIdent(string $ident): string
{
    return 'R' . substr(md5(strtolower($ident)), 0, 30);
}

function contar(string $col, string $valor, string $prefijo, int $ventana): int
{
    $st = pdo()->prepare("SELECT COUNT(*) FROM PortalIntento WHERE $col = :v AND Ident LIKE :p AND Fecha > :d");
    $st->execute([':v' => $valor, ':p' => $prefijo . '%', ':d' => ahora(-$ventana)]);
    return (int) $st->fetchColumn();
}

function marcar(string $ident): void
{
    pdo()->prepare('INSERT INTO PortalIntento (Ip, Ident, Fecha) VALUES (:p, :i, :f)')->execute([':p' => ip(), ':i' => $ident, ':f' => ahora()]);
    pdo()->prepare('DELETE FROM PortalIntento WHERE Fecha < :d')->execute([':d' => ahora(-86400)]);
}

function bitacora(?int $idEmpresa, ?int $idUsuario, string $accion, string $detalle): void
{
    try {
        pdo()->prepare("INSERT INTO Bitacora (IdEmpresa, IdUsuario, Accion, Tabla, IdRegistro, Detalle, Ip) VALUES (:e, :u, :a, 'Usuario', :r, :d, :ip)")
            ->execute([':e' => $idEmpresa, ':u' => $idUsuario, ':a' => $accion, ':r' => $idUsuario, ':d' => substr($detalle, 0, 500), ':ip' => ip()]);
    } catch (Throwable $e) {
    }
}

function buscarUsuario(string $ident): ?array
{
    if ($ident === '' || largo($ident) < 3) {
        return null;
    }
    $sql = "SELECT u.IdUsuario, u.IdEmpresa, u.Usuario, u.Nombre, u.Correo FROM Usuario u
              JOIN Empresa e ON e.IdEmpresa = u.IdEmpresa
             WHERE u.Activo = 1 AND u.deleted_at IS NULL AND e.Estado = 1
               AND u.Correo IS NOT NULL AND u.Correo <> '' AND ";
    $st = pdo()->prepare($sql . 'u.Usuario = :i LIMIT 1');
    $st->execute([':i' => $ident]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) {
        return $u;
    }
    if (strpos($ident, '@') === false) {
        return null;
    }
    $st = pdo()->prepare($sql . 'LOWER(u.Correo) = :i LIMIT 2');
    $st->execute([':i' => strtolower($ident)]);
    $f = $st->fetchAll(PDO::FETCH_ASSOC);
    return count($f) === 1 ? $f[0] : null;
}

function enviarCorreo(string $para, string $asunto, string $html, string $texto): void
{
    try {
        (new CorreoService())->enviar([$para], $asunto, $html, $texto);
    } catch (Throwable $e) {
        error_log('recuperar.php correo: ' . $e->getMessage());
    }
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = (string) ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals($_SESSION['csrf'], $tok)) {
        fallar('Sesión vencida. Recargue la página.', 403);
    }
    $a = (string) ($_GET['a'] ?? '');
    try {
        if ($a === 'solicitar') {
            $ident = campo('ident', 150);
            if ($ident === '') {
                fallar('Escriba su usuario o correo.');
            }
            $k = claveIdent($ident);
            if (contar('Ident', $k, 'R', REC_VENTANA) >= REC_MAX_SOLICITUDES || contar('Ip', ip(), 'R', REC_VENTANA) >= REC_MAX_SOLICITUDES_IP) {
                fallar('Demasiadas solicitudes. Espere una hora e intente de nuevo.', 429);
            }
            marcar($k);
            $u = buscarUsuario($ident);
            if ($u) {
                $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                pdo()->prepare('UPDATE RecuperarClave SET Usado = 1 WHERE IdUsuario = :u AND Usado = 0')->execute([':u' => $u['IdUsuario']]);
                pdo()->prepare('INSERT INTO RecuperarClave (IdUsuario, CodigoHash, Expira, Ip) VALUES (:u, :h, :x, :ip)')
                    ->execute([':u' => $u['IdUsuario'], ':h' => password_hash($codigo, PASSWORD_DEFAULT), ':x' => ahora(REC_VIGENCIA), ':ip' => ip()]);
                $nombre = $u['Nombre'] ?: $u['Usuario'];
                $min = (int) (REC_VIGENCIA / 60);
                $html = '<div style="font-family:Arial,sans-serif;max-width:480px"><h2 style="color:#0d47a1">LottinApp</h2><p>Hola ' . h($nombre) . ',</p><p>Su código para restablecer la contraseña es:</p><p style="font-size:32px;letter-spacing:6px;font-weight:bold;color:#0d47a1">' . $codigo . '</p><p>Vence en ' . $min . ' minutos. Si usted no lo solicitó, ignore este mensaje: su contraseña no ha cambiado.</p></div>';
                $texto = "Hola $nombre,\n\nSu código para restablecer la contraseña de LottinApp es: $codigo\nVence en $min minutos.\nSi usted no lo solicitó, ignore este mensaje.";
                enviarCorreo($u['Correo'], 'Código para restablecer su contraseña', $html, $texto);
                bitacora((int) $u['IdEmpresa'], (int) $u['IdUsuario'], 'RECUPERAR_SOLICITUD', 'Código de recuperación enviado al correo registrado');
            }
            salir_json(['ok' => true]);
        }

        if ($a === 'cambiar') {
            $ident = campo('ident', 150);
            $codigo = preg_replace('/\D+/', '', campo('codigo', 12));
            $clave = (string) ($_POST['clave'] ?? '');
            $confirma = (string) ($_POST['confirma'] ?? '');
            if (contar('Ip', ip(), 'F', 900) >= REC_MAX_FALLOS_IP) {
                fallar('Demasiados intentos. Espere 15 minutos e intente de nuevo.', 429);
            }
            if (strlen($codigo) !== 6) {
                fallar('Escriba el código de 6 dígitos que recibió en su correo.');
            }
            if (largo($clave) < REC_MIN_CLAVE) {
                fallar('La contraseña debe tener al menos ' . REC_MIN_CLAVE . ' caracteres.');
            }
            if (largo($clave) > 72) {
                fallar('La contraseña admite hasta 72 caracteres.');
            }
            if ($clave !== $confirma) {
                fallar('La confirmación de la contraseña no coincide.');
            }
            $generico = 'El código es incorrecto o ya venció. Solicite uno nuevo.';
            $u = buscarUsuario($ident);
            $r = null;
            if ($u) {
                $st = pdo()->prepare('SELECT * FROM RecuperarClave WHERE IdUsuario = :u AND Usado = 0 AND Expira > :n ORDER BY IdRecuperar DESC LIMIT 1');
                $st->execute([':u' => $u['IdUsuario'], ':n' => ahora()]);
                $r = $st->fetch(PDO::FETCH_ASSOC);
            }
            if (!$u || !$r || (int) $r['Intentos'] >= REC_MAX_INTENTOS) {
                marcar('F' . substr(md5($ident), 0, 30));
                fallar($generico);
            }
            if (!password_verify($codigo, $r['CodigoHash'])) {
                pdo()->prepare('UPDATE RecuperarClave SET Intentos = Intentos + 1 WHERE IdRecuperar = :id')->execute([':id' => $r['IdRecuperar']]);
                marcar('F' . substr(md5($ident), 0, 30));
                bitacora((int) $u['IdEmpresa'], (int) $u['IdUsuario'], 'RECUPERAR_FALLIDO', 'Código de recuperación incorrecto');
                fallar($generico);
            }
            pdo()->beginTransaction();
            pdo()->prepare('UPDATE Usuario SET Contrasena = :k WHERE IdUsuario = :u')->execute([':k' => password_hash($clave, PASSWORD_DEFAULT), ':u' => $u['IdUsuario']]);
            pdo()->prepare('UPDATE RecuperarClave SET Usado = 1 WHERE IdUsuario = :u')->execute([':u' => $u['IdUsuario']]);
            pdo()->commit();
            bitacora((int) $u['IdEmpresa'], (int) $u['IdUsuario'], 'RECUPERAR_CLAVE', 'Contraseña restablecida con código enviado al correo');
            $fecha = date('d/m/Y H:i');
            enviarCorreo(
                $u['Correo'],
                'Su contraseña fue cambiada',
                '<div style="font-family:Arial,sans-serif;max-width:480px"><h2 style="color:#0d47a1">LottinApp</h2><p>La contraseña de su usuario <b>' . h($u['Usuario']) . '</b> fue cambiada el ' . $fecha . '.</p><p>Si usted no hizo este cambio, comuníquese de inmediato con su administrador.</p></div>',
                "La contraseña de su usuario {$u['Usuario']} fue cambiada el $fecha. Si usted no hizo este cambio, comuníquese de inmediato con su administrador."
            );
            salir_json(['ok' => true]);
        }
        fallar('Acción no válida.', 400);
    } catch (Throwable $e) {
        if (pdo()->inTransaction()) {
            pdo()->rollBack();
        }
        error_log('recuperar.php: ' . $e->getMessage());
        fallar('No se pudo completar la operación. Intente más tarde.', 500);
    }
}

$csrf = $_SESSION['csrf'];
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Recuperar contraseña · LottinApp</title>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
            background: #eef2f7;
            color: #263238;
            font-size: 15px
        }

        .oculto {
            display: none !important
        }

        .caja {
            max-width: 420px;
            margin: 8vh auto 0;
            padding: 16px
        }

        .tarjeta {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(13, 71, 161, .1);
            padding: 24px
        }

        h1 {
            margin: 0 0 4px;
            font-size: 24px;
            color: #0d47a1
        }

        p.sub {
            margin: 0 0 6px;
            color: #607d8b;
            line-height: 1.5
        }

        label {
            display: block;
            font-size: 13px;
            color: #546e7a;
            margin: 14px 0 4px
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #b0bec5;
            border-radius: 8px;
            font-size: 16px;
            background: #fff
        }

        input:focus {
            outline: 2px solid #1976d2;
            border-color: #1976d2
        }

        input.cod {
            letter-spacing: 8px;
            text-align: center;
            font-size: 22px;
            font-weight: 700
        }

        .btn {
            width: 100%;
            margin-top: 18px;
            padding: 12px;
            border: 0;
            border-radius: 8px;
            background: #0d47a1;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer
        }

        .btn:disabled {
            opacity: .6;
            cursor: wait
        }

        .msg {
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px
        }

        .msg.err {
            background: #ffebee;
            color: #b71c1c
        }

        .msg.ok {
            background: #e8f5e9;
            color: #1b5e20
        }

        .link {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #1976d2;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer
        }

        .nota {
            font-size: 12px;
            color: #78909c;
            margin-top: 14px;
            line-height: 1.5
        }
    </style>
</head>

<body>
    <div class="caja">
        <div class="tarjeta">
            <h1>LottinApp</h1>
            <p class="sub">Recuperar contraseña</p>

            <form id="f1" autocomplete="off">
                <p class="sub">Escriba su usuario o el correo registrado y le enviaremos un código de 6 dígitos.</p>
                <label for="ident">Usuario o correo</label>
                <input id="ident" maxlength="150" autocapitalize="none" autocomplete="username" required>
                <button class="btn" id="b1" type="submit">Enviar código</button>
                <p class="nota">Si su usuario no tiene un correo registrado, pida a su administrador que le restablezca la contraseña.</p>
            </form>

            <form id="f2" class="oculto" autocomplete="off">
                <div class="msg ok">Si los datos son correctos, enviamos un código a su correo. Revise también la carpeta de correo no deseado. Vence en 15 minutos.</div>
                <label for="codigo">Código de 6 dígitos</label>
                <input id="codigo" class="cod" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                <label for="clave">Nueva contraseña</label>
                <input id="clave" type="password" maxlength="72" autocomplete="new-password" required>
                <label for="confirma">Repita la nueva contraseña</label>
                <input id="confirma" type="password" maxlength="72" autocomplete="new-password" required>
                <button class="btn" id="b2" type="submit">Cambiar contraseña</button>
                <a class="link" id="otro">Enviar un código nuevo</a>
            </form>

            <div id="listo" class="oculto">
                <div class="msg ok">Su contraseña fue cambiada. Ya puede iniciar sesión.</div>
                <a class="btn" style="display:block;text-align:center;text-decoration:none" href="login.php">Ir a iniciar sesión</a>
            </div>

            <div id="msg"></div>
            <a class="link" id="volver" href="/">Volver al inicio de sesión</a>
        </div>
    </div>
    <script>
        (function() {
            var CSRF = <?= json_encode($csrf) ?>;
            var $ = function(id) {
                return document.getElementById(id);
            };

            function aviso(t, ok) {
                $('msg').innerHTML = t ? '<div class="msg ' + (ok ? 'ok' : 'err') + '"></div>' : '';
                if (t) $('msg').firstChild.textContent = t;
            }

            function enviar(a, datos, boton) {
                aviso('');
                boton.disabled = true;
                var cuerpo = new URLSearchParams(datos);
                return fetch('recuperar.php?a=' + a, {
                        method: 'POST',
                        headers: {
                            'X-CSRF': CSRF
                        },
                        body: cuerpo,
                        credentials: 'same-origin'
                    })
                    .then(function(r) {
                        return r.json().catch(function() {
                            return {
                                ok: false,
                                error: 'Error del servidor.'
                            };
                        });
                    })
                    .then(function(d) {
                        boton.disabled = false;
                        if (!d.ok) {
                            aviso(d.error || 'No se pudo completar.');
                        }
                        return d;
                    })
                    .catch(function() {
                        boton.disabled = false;
                        aviso('Sin conexión. Intente de nuevo.');
                        return {
                            ok: false
                        };
                    });
            }
            $('f1').addEventListener('submit', function(e) {
                e.preventDefault();
                enviar('solicitar', {
                    ident: $('ident').value.trim()
                }, $('b1')).then(function(d) {
                    if (d.ok) {
                        $('f1').classList.add('oculto');
                        $('f2').classList.remove('oculto');
                        $('codigo').focus();
                    }
                });
            });
            $('f2').addEventListener('submit', function(e) {
                e.preventDefault();
                enviar('cambiar', {
                    ident: $('ident').value.trim(),
                    codigo: $('codigo').value,
                    clave: $('clave').value,
                    confirma: $('confirma').value
                }, $('b2')).then(function(d) {
                    if (d.ok) {
                        $('f2').classList.add('oculto');
                        $('listo').classList.remove('oculto');
                        $('volver').classList.add('oculto');
                        aviso('');
                    }
                });
            });
            $('otro').addEventListener('click', function() {
                aviso('');
                $('f2').classList.add('oculto');
                $('f1').classList.remove('oculto');
                $('ident').focus();
            });
        })();
    </script>
</body>

</html>