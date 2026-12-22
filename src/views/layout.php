<?php
date_default_timezone_set('America/Tegucigalpa');

$licenciaBloqueada = false;
$licenciaTitulo = '';
$licenciaTexto = '';

if (!empty($_SESSION['IdEmpresa'])) {
    try {
        require_once __DIR__ . '/../../config/conexion.php';
        $stLic = Conexion::conectar()->prepare("SELECT estado, fecha_proximo_cobro, mensaje FROM licencia WHERE IdEmpresa = :e");
        $stLic->execute([':e' => (int) $_SESSION['IdEmpresa']]);
        $fLic = $stLic->fetch();

        if (!$fLic) {
            $licenciaBloqueada = true;
            $licenciaTitulo = 'Licencia no registrada';
            $licenciaTexto = 'Esta empresa no tiene una licencia registrada.';
        } elseif ($fLic['estado'] !== 'pagada') {
            $licenciaBloqueada = true;
            $licenciaTitulo = 'Licencia inactiva';
            $licenciaTexto = trim((string) $fLic['mensaje']) !== '' ? $fLic['mensaje'] : 'La licencia de uso del sistema está inactiva.';
        } elseif ($fLic['fecha_proximo_cobro'] !== null && $fLic['fecha_proximo_cobro'] < date('Y-m-d')) {
            $licenciaBloqueada = true;
            $licenciaTitulo = 'Licencia vencida';
            $licenciaTexto = trim((string) $fLic['mensaje']) !== '' ? $fLic['mensaje'] : 'La licencia de uso del sistema venció el ' . date('d/m/Y', strtotime($fLic['fecha_proximo_cobro'])) . '.';
        }
    } catch (Throwable $e) {
        error_log('[layout] licencia: ' . $e->getMessage());
    }
}

$currentRoute = $currentRoute ?? 'dashboard';

include_once __DIR__ . '/../components/items_menu.php';
include_once __DIR__ . '/../components/header.php';

if ($licenciaBloqueada):
?>

    <body style="margin:0;background:#eceff1;">
        <div style="position:fixed;inset:0;background:rgba(0,0,0,.65);display:flex;align-items:center;justify-content:center;z-index:99999;font-family:Arial,Helvetica,sans-serif;">
            <div style="background:#fff;width:calc(100% - 32px);max-width:440px;border-radius:10px;padding:32px 28px;text-align:center;border-top:5px solid #e53935;box-shadow:0 10px 40px rgba(0,0,0,.35);">
                <div style="font-size:52px;line-height:1;">&#128274;</div>
                <h5 style="margin:12px 0 6px;font-size:22px;color:#c62828;"><?= htmlspecialchars($licenciaTitulo, ENT_QUOTES, 'UTF-8') ?></h5>
                <div style="color:#78909c;font-size:14px;margin-bottom:14px;"><?= htmlspecialchars($_SESSION['empresa'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                <p style="margin:0 0 10px;color:#37474f;line-height:1.5;"><?= htmlspecialchars($licenciaTexto, ENT_QUOTES, 'UTF-8') ?></p>
                <p style="margin:0 0 22px;color:#37474f;line-height:1.5;">El acceso al sistema está suspendido. Comuníquese con su proveedor para reactivar la licencia.</p>
                <button type="button" onclick="location.reload()" style="background:#1565c0;color:#fff;border:0;border-radius:6px;padding:10px 18px;cursor:pointer;font-size:15px;">Reintentar</button>
                <a href="/logout.php" style="display:inline-block;background:#eceff1;color:#37474f;border-radius:6px;padding:10px 18px;text-decoration:none;font-size:15px;margin-left:8px;">Cerrar sesión</a>
            </div>
        </div>
    </body>

    </html>
<?php
    return;
endif;
?>

<body data-route="<?= e($currentRoute) ?>">

    <aside class="sidebar" id="sidebar">

        <div class="sidebar-header">
            <div class="brand">
                <div class="brand-icon"><img src="src/assets/images/logo.ico" alt="" height="30" width="30"></div>
                <div class="brand-text">
                    <strong>LOTTIN V2 L&G</strong>
                    <small id="negocio"><?= e($_SESSION['sucursal'] ?? 'Control de Pagos') ?></small>
                </div>
            </div>
        </div>

        <div class="sidebar-nav" role="navigation">
            <?php foreach ($menuOrganizado as $nombreSeccion => $items): ?>

                <span class="nav-section-label"><?= $nombreSeccion ?></span>
                <ul>
                    <?php foreach ($items as $item): ?>
                        <li>
                            <?php if (!empty($item['dropdown'])): ?>

                                <?php
                                $dpActive = isDropdownActive($item, $currentRoute);
                                $dpOpen   = isSubmenuOpen($item, $currentRoute);
                                ?>
                                <a href="#"
                                    class="nav-link waves-effect <?= $dpActive ?> <?= $dpOpen ?>"
                                    data-dropdown="<?= e($item['route']) ?>">
                                    <i class="<?= e($item['icon']) ?>"></i>
                                    <span class="nav-label"><?= e($item['label']) ?></span>
                                    <i class="fas fa-chevron-right nav-arrow"></i>
                                </a>

                                <ul class="nav-submenu <?= $dpOpen ?>" id="sub-<?= e($item['route']) ?>">
                                    <?php foreach ($item['children'] as $child): ?>
                                        <li>
                                            <a href="#"
                                                class="nav-sublink waves-effect <?= isChildActive($child['route'], $currentRoute) ?>"
                                                data-route="<?= e($child['route']) ?>">
                                                <?= e($child['label']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                            <?php else: ?>

                                <a href="#"
                                    class="nav-link waves-effect <?= activeRoute($item['route'], $currentRoute) ?>"
                                    data-route="<?= e($item['route']) ?>">
                                    <i class="<?= e($item['icon']) ?>"></i>
                                    <span class="nav-label"><?= e($item['label']) ?></span>
                                </a>

                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($nombreSeccion !== $lastSectionKey): ?>
                    <div class="section-divider"></div>
                <?php endif; ?>

            <?php endforeach; ?>
        </div>

        <div class="sidebar-footer">
            <div class="user-card">
                <div class="user-avatar">
                    <?= strtoupper(substr($_SESSION['usuario'] ?? 'U', 0, 1)) ?>
                </div>
                <div class="user-info">
                    <strong><?= e($_SESSION['usuario'] ?? 'Usuario') ?></strong>
                    <small><?= e($_SESSION['rol'] ?? '') ?><?= !empty($_SESSION['sucursal']) ? ' · ' . e($_SESSION['sucursal']) : '' ?></small>
                </div>
            </div>
            <a href="/logout.php" class="logout-btn waves-effect waves-red">
                <i class="fas fa-sign-out-alt"></i>
                <span class="nav-label">Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <div class="main-wrapper" id="mainWrapper">

        <?php include_once __DIR__ . '/../components/navbar.php'; ?>

        <main class="page-content" id="page-content">
            <div class="spa-loader">
                <div class="loader-ring"></div>
                <p>Cargando módulo…</p>
            </div>
        </main>

    </div>

    <div id="modalAbrirCaja" class="modal modal-caja">
        <div class="modal-content">
            <h5 class="modal-title">
                <i class="fas fa-cash-register"></i> Apertura de Caja
            </h5>

            <form id="formAbrirCaja" onsubmit="return false;">
                <table class="caja-info">
                    <tr>
                        <td><strong>Usuario:</strong></td>
                        <td><?= e($_SESSION['usuario'] ?? 'Desconocido') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Sucursal:</strong></td>
                        <td><?= e($_SESSION['sucursal'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Fecha y hora:</strong></td>
                        <td><?= date('Y-m-d H:i:s') ?></td>
                    </tr>
                    <tr>
                        <td><strong>Día:</strong></td>
                        <td>
                            <?php
                            $dias = [
                                'Sunday'    => 'Domingo',
                                'Monday'    => 'Lunes',
                                'Tuesday'   => 'Martes',
                                'Wednesday' => 'Miércoles',
                                'Thursday'  => 'Jueves',
                                'Friday'    => 'Viernes',
                                'Saturday'  => 'Sábado'
                            ];
                            echo $dias[date('l')];
                            ?>
                        </td>
                    </tr>
                </table>

                <div class="select-field">
                    <label for="turnoCaja">Turno</label>
                    <select class="browser-default" id="turnoCaja"></select>
                </div>

                <div class="input-field">
                    <input type="number" step="0.01" min="0" id="montoInicial" class="validate" required>
                    <label for="montoInicial">Monto inicial</label>
                </div>

                <div id="alertAbrirCaja" class="alert-box alert-danger" style="display:none;"></div>
            </form>
        </div>

        <div class="modal-footer">
            <a href="../../logout.php" class="btn-flat waves-effect">
                <i class="fas fa-sign-out-alt"></i> Cancelar
            </a>
            <button type="button" class="btn waves-effect waves-light" id="btnAbrirCaja">
                <i class="fas fa-cash-register"></i> Abrir Caja
            </button>
        </div>
    </div>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <?php include_once __DIR__ . '/../components/footer.php'; ?>
</body>

</html>