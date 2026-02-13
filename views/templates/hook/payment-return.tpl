{**
 * Mensaje de confirmación en la página de confirmación del pedido.
 * Ocultamos el formulario de registro invitado y movemos este bloque arriba de los detalle del pedido.
 *}
<style>
  #registration-form {
    display: none !important;
  }
  /* El mensaje se mueve arriba con JS; ocultar el contenedor vacío para quitar el espacio */
  #content-hook_payment_return {
    display: none !important;
  }
</style>
<div class="manualorder-payment-return card" id="manualorder-confirmation-message-block">
  <div class="card-body text-center py-5">
    <h2 class="h1 manualorder-confirmation-message mb-4">
      {$manualorder_confirmation_message|escape:'html':'UTF-8' nofilter}
    </h2>
  </div>
</div>
<script>
  (function() {
    var block = document.getElementById('manualorder-confirmation-message-block');
    var content = document.getElementById('content');
    if (block && content && content.parentNode) {
      content.parentNode.insertBefore(block, content);
    }
  })();
</script>
