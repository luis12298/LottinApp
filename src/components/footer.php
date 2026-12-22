<!-- footer.php -->
<!-- Scripts -->
<!-- 1) jQuery primero -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="/src/assets/table/MyTable.js"></script>

<!-- 2) Materialize (reemplaza bootstrap.bundle). Con jQuery cargado antes,
        también expone $('#id').modal('open'), $('.x').dropdown(), etc. -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.12.2/sweetalert2.all.min.js"></script>

<!-- 3) jQuery UI DESPUÉS de Materialize: así $.fn.datepicker / tooltip / autocomplete / tabs
        siguen siendo los de jQuery UI (los dos definen esos nombres).
        Para componentes de Materialize usa siempre M.Xxx.init(...) -->
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

<!-- 4) Inicialización de Materialize (antes del router para que exista initMaterialize) -->
<script>
    /**
     * Inicializa los componentes de Materialize dentro de `root`.
     * Llamarla cada vez que el router inyecte un módulo nuevo en #page-content.
     */
    window.initMaterialize = function(root) {
        root = root || document;

        // Solo elementos que el módulo NO haya inicializado ya por su cuenta
        // (si no, se perderían sus callbacks onOpenEnd / onCloseEnd)
        const sinIniciar = (sel, Comp) => Array.from(root.querySelectorAll(sel)).filter(el => !Comp.getInstance(el));

        // Modales de los módulos (el de apertura de caja se inicia aparte)
        M.Modal.init(sinIniciar('.modal:not(#modalAbrirCaja)', M.Modal));

        // Dropdowns dentro de los módulos
        M.Dropdown.init(sinIniciar('.dropdown-trigger', M.Dropdown), {
            coverTrigger: false,
            constrainWidth: false
        });

        M.Tooltip.init(root.querySelectorAll('.tooltipped'));
        M.Collapsible.init(root.querySelectorAll('.collapsible'));
        M.Tabs.init(root.querySelectorAll('.tabs'));
        M.CharacterCounter.init(root.querySelectorAll('[data-length]'));

        // NO se inicializa M.FormSelect porque usas Select2.
        // Los <select> sin Select2 deben llevar class="browser-default".

        // Reposiciona labels de inputs que ya traen valor
        M.updateTextFields();
    };

    document.addEventListener('DOMContentLoaded', function() {
        // Dropdown del perfil (alineado a la derecha, debajo del avatar)
        M.Dropdown.init(document.querySelectorAll('.topbar .dropdown-trigger'), {
            alignment: 'right',
            coverTrigger: false,
            constrainWidth: false
        });

        // Modal de apertura de caja: equivalente a data-bs-backdrop="static" + data-bs-keyboard="false"
        const modalCaja = document.getElementById('modalAbrirCaja');
        if (modalCaja) {
            M.Modal.init(modalCaja, {
                dismissible: false
            });
        }

        initMaterialize(document.getElementById('page-content'));
    });
</script>

<script src="/src/assets/js/router.js"></script>
<script src="/src/assets/js/utils.js"></script>
<script src="/src/assets/js/floating.js"></script>
<script src="/src/assets/js/cache-manager.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>