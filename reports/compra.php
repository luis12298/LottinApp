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
    <script src="/src/assets/js/compra.js"></script>

    <script>
        $(document).ready(function() {
            const idCompra = new URLSearchParams(window.location.search).get('id');

            if (!idCompra) {
                Swal.fire('Error', 'No se proporcionó un ID de compra válido.', 'error');
                return;
            }

            $.get('/controllers/NegocioController.php?action=listar', async function(empresa) {
                if (!empresa?.IdNegocio) {
                    Swal.fire('Error', 'No se pudieron cargar los datos del negocio.', 'error');
                    return;
                }

                try {
                    const url = `../controllers/CompraController.php?action=ticket&id=${idCompra}`;
                    const data = await TicketPrinter.fetchData(url);
                    new TicketPrinter(empresa, data).imprimir();
                } catch (error) {
                    Swal.fire('Error', error.message, 'error');
                }
            }, 'json').fail(() => Swal.fire('Error', 'No se pudieron cargar los datos del negocio.', 'error'));
        });
    </script>
</body>

</html>