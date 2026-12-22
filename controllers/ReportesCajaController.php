<?php
require_once __DIR__ . '/../models/ReportesCajaModel.php';

class ReportesCajaController
{
    public static function handle(): void
    {
        header('Content-Type: application/json');
        $action = $_POST['action'] ?? $_GET['action'] ?? '';

        match ($action) {
            'montoApertura' => self::montoApertura(),
            'contarVentasPorCaja'  => self::contarVentasPorCaja(),
            'totalVendidoPorCaja'  => self::totalVendidoPorCaja(),
            'totalEfectivoPorCaja' => self::totalEfectivoPorCaja(),
            'totalTarjetaPorCaja'   => self::totalTarjetaPorCaja(),
            'totalTransferenciaPorCaja' => self::totalTransferenciaPorCaja(),
            'productosMasVendidosPorCaja' => self::productosMasVendidosPorCaja(),
            'metodosPagoPorCaja' => self::metodosPagoPorCaja(),
            'totalComprasPorCaja' => self::totalComprasPorCaja(),
            'totalGastosPorCaja' => self::totalGastosPorCaja(),
            'totalIngresosPorCaja' => self::totalIngresosPorCaja(),
            

            default    => self::responder(['error' => 'Acción no válida.']),
        };
    }

    public static function contarVentasPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['total' => ReportesCajaModel::contarVentasPorCaja((int)$idCaja)]);
    }
    public static function totalVendidoPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalVendido' => ReportesCajaModel::totalVendidoPorCaja((int)$idCaja)]);
    }
    public static function totalEfectivoPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalEfectivo' => ReportesCajaModel::totalEfectivoPorCaja((int)$idCaja)]);
    }
    public static function totalTarjetaPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalTarjeta' => ReportesCajaModel::totalTarjetaPorCaja((int)$idCaja)]);
    }
    public static function totalTransferenciaPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalTransferencia' => ReportesCajaModel::totalTransferenciaPorCaja((int)$idCaja)]);
    }
    public static function productosMasVendidosPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['productos' => ReportesCajaModel::productosMasVendidosPorCaja((int)$idCaja)]);
    }
    public static function metodosPagoPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['metodosPago' => ReportesCajaModel::metodosPagoPorCaja((int)$idCaja)]);
    }
    public static function totalComprasPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalCompras' => ReportesCajaModel::totalComprasPorCaja((int)$idCaja)]);
    }
    public static function totalGastosPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalGastos' => ReportesCajaModel::totalGastosPorCaja((int)$idCaja)]);
    }
    public static function totalIngresosPorCaja(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['totalIngresos' => ReportesCajaModel::totalIngresosPorCaja((int)$idCaja)]);
    }
    public static function montoApertura(): void
    {
        $idCaja = $_POST['idCaja'] ?? $_GET['idCaja'] ?? null;
        if (!$idCaja) {
            self::responder(['error' => 'ID de caja no proporcionado.']);
            return;
        }
        self::responder(['montoApertura' => ReportesCajaModel::montoApertura((int)$idCaja)]);
    }
    private static function responder(array $data): void
    {
        echo json_encode($data);
        exit;
    }
}
ReportesCajaController::handle();
