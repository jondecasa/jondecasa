{{-- Pide confirmación antes de enviar cualquier formulario con data-confirmar="la factura 123". --}}
<div class="modal fade" id="confirmar-borrado" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-aviso">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body text-center">
                <span class="confirmar-icono" aria-hidden="true"><i class="fas fa-trash-alt"></i></span>
                <h2 id="confirmar-titulo"></h2>
                <p id="confirmar-aviso">Esta acción no se puede deshacer.</p>
                <div class="confirmar-botones">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="confirmar-si">Borrar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    #confirmar-borrado .modal-dialog { max-width: 400px; margin-left: auto; margin-right: auto; padding: 0 12px; }
    #confirmar-borrado .modal-content { border: 0; border-radius: 18px; box-shadow: 0 24px 60px rgba(0, 0, 0, .28); }
    #confirmar-borrado .modal-body { padding: 30px 26px 24px; }
    .confirmar-icono { display: inline-flex; align-items: center; justify-content: center; width: 60px; height: 60px; margin-bottom: 16px; border-radius: 50%; background: #fdecec; color: #c62f2f; font-size: 1.5rem; }
    #confirmar-titulo { font-size: 1.2rem; font-weight: 700; line-height: 1.35; margin-bottom: 8px; overflow-wrap: anywhere; }
    #confirmar-aviso { color: #6b6772; margin-bottom: 22px; }
    .confirmar-botones { display: flex; gap: 12px; }
    .confirmar-botones .btn { flex: 1; padding: 10px 0; border-radius: 10px; font-weight: 600; }
</style>

<script>
    $(function () {
        var pendiente = null;
        var modal = $('#confirmar-borrado');

        // Delegado en el documento: DataTables quita y pone filas al paginar.
        $(document).on('submit', 'form[data-confirmar]', function (evento) {
            evento.preventDefault();
            pendiente = this;
            $('#confirmar-titulo').text('¿Borrar ' + this.getAttribute('data-confirmar') + '?');
            $('#confirmar-si').prop('disabled', false);
            modal.modal('show');
        });

        // El foco empieza en "Cancelar": un Intro de más no borra nada.
        modal.on('shown.bs.modal', function () {
            modal.find('[data-dismiss="modal"]').trigger('focus');
        });

        $('#confirmar-si').on('click', function () {
            this.disabled = true;
            pendiente.submit();
        });
    });
</script>
