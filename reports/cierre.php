<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SystemPos - Visor de Ticket</title>
    <link rel="shortcut icon" href="Assets/imgs/logo.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.12.2/sweetalert2.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.12.2/sweetalert2.all.min.js"></script>

    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            height: 100%;
            background: #1a1a1a;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #estado {
            color: #fff;
            font-family: Arial, sans-serif;
            font-size: 16px;
            text-align: center;
        }

        #estado .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(255, 255, 255, 0.2);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 16px;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>

    <div id="estado">
        <div class="spinner"></div>
        <p>Preparando impresión...</p>
    </div>
    <script src="/src/assets/js/cierre.js"></script>

    <script>
        async function fetchData(idCaja) {
            const base = `/controllers/ReportesCajaController.php?idCaja=${idCaja}&action=`;

            const [
                apertura, ventas, vendido, efectivo,
                tarjeta, transferencia, compras,
                gastos, ingresos, productos, metodos
            ] = await Promise.all([
                $.get(base + 'montoApertura'),
                $.get(base + 'contarVentasPorCaja'),
                $.get(base + 'totalVendidoPorCaja'),
                $.get(base + 'totalEfectivoPorCaja'),
                $.get(base + 'totalTarjetaPorCaja'),
                $.get(base + 'totalTransferenciaPorCaja'),
                $.get(base + 'totalComprasPorCaja'),
                $.get(base + 'totalGastosPorCaja'),
                $.get(base + 'totalIngresosPorCaja'),
                $.get(base + 'productosMasVendidosPorCaja'),
                $.get(base + 'metodosPagoPorCaja'),
            ]);

            return {
                montoApertura: apertura.montoApertura,
                contarVentasPorCaja: ventas.total,
                totalVendidoPorCaja: vendido.totalVendido,
                totalEfectivoPorCaja: efectivo.totalEfectivo,
                totalTarjetaPorCaja: tarjeta.totalTarjeta,
                totalTransferenciaPorCaja: transferencia.totalTransferencia,
                totalComprasPorCaja: compras.totalCompras,
                totalGastosPorCaja: gastos.totalGastos,
                totalIngresosPorCaja: ingresos.totalIngresos,
                productosMasVendidosPorCaja: productos.productos,
                metodosPagoPorCaja: metodos.metodosPago,
            };
        }

        $(document).ready(function() {

            const idCaja = new URLSearchParams(window.location.search).get('id');

            if (!idCaja) {
                Swal.fire('Error', 'No se proporcionó un ID de caja válido.', 'error');
                return;
            }

            $.get(
                '/controllers/NegocioController.php?action=listar',
                async function(empresa) {

                        if (!empresa || !empresa.IdNegocio) {
                            Swal.fire('Error', 'No se pudieron cargar los datos del negocio.', 'error');
                            return;
                        }

                        try {

                            // CORREGIDO
                            const data = await fetchData(idCaja);
                            console.log(data);

                            // Armás la estructura que espera el ticket
                            const ticketData = {
                                encabezado: {
                                    IdCaja: idCaja,
                                    Usuario: empresa.Usuario || empresa.Nombre || '',
                                    Fecha: new Date().toLocaleString('es-HN')
                                },
                                resumen: data // ← el objeto plano ya tiene los nombres correctos
                            };

                            new TicketCierreCaja(empresa, idCaja, ticketData).imprimir();

                        } catch (error) {

                            console.error(error);

                            Swal.fire(
                                'Error',
                                'No se pudieron cargar los datos del cierre.',
                                'error'
                            );
                        }
                    },
                    'json'
            ).fail(function() {

                Swal.fire(
                    'Error',
                    'No se pudieron cargar los datos del negocio.',
                    'error'
                );

            });

        });
    </script>
</body>

</html>