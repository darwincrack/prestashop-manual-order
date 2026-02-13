{**
 * Botón "Confirmar mi pedido" en la página del carrito.
 * Oculta el botón estándar de Checkout y muestra el nuestro como principal.
 *}
<style>
  #manualorder-confirm-btn {
    font-size: 1.2rem;
    padding: 14px 28px;
  }
</style>
<div class="manualorder-cart-actions card-block">
  <div class="text-xs-center">
    {if $manualorder_cart_has_products}
      <a href="{$manualorder_form_url|escape:'html':'UTF-8'}" class="btn btn-primary btn-block btn-lg" id="manualorder-confirm-btn">
        {l s='Confirmar mi pedido' d='Modules.Manualorder.Shop'}
      </a>
    {else}
      <span class="btn btn-primary btn-block btn-lg disabled" id="manualorder-confirm-btn" aria-disabled="true" style="pointer-events:none;opacity:0.7;">
        {l s='Confirmar mi pedido' d='Modules.Manualorder.Shop'}
      </span>
    {/if}
  </div>
  <script>
    (function() {
      function initManualOrderCart() {
        var standardBlock = document.querySelector('.checkout.cart-detailed-actions');
        if (standardBlock) standardBlock.style.display = 'none';
        var standardByClass = document.querySelector('.cart-detailed-actions');
        if (standardByClass) standardByClass.style.display = 'none';
        document.querySelectorAll('.cart-summary .checkout').forEach(function(el) { el.style.display = 'none'; });
        // Mover nuestro botón después de los totales (misma posición que tenía "Finalizar la compra")
        var totals = document.querySelector('.cart-detailed-totals');
        var ourBlock = document.querySelector('.manualorder-cart-actions');
        if (totals && ourBlock && totals.parentNode) {
          totals.parentNode.insertBefore(ourBlock, totals.nextSibling);
        }
        updateConfirmButtonState();
      }
      function updateConfirmButtonState() {
        var cartEmpty = document.querySelector('.js-cart .no-items');
        var btn = document.getElementById('manualorder-confirm-btn');
        if (!btn) return;
        if (cartEmpty && btn.tagName === 'A') {
          var span = document.createElement('span');
          span.className = btn.className + ' disabled';
          span.id = btn.id;
          span.setAttribute('aria-disabled', 'true');
          span.style.pointerEvents = 'none';
          span.style.opacity = '0.7';
          span.textContent = btn.textContent;
          btn.parentNode.replaceChild(span, btn);
        }
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initManualOrderCart);
      } else {
        initManualOrderCart();
      }

      // Re-inicializar TouchSpin en los inputs de cantidad para que +/- funcionen tras actualizar el HTML del carrito
      function reinitCartTouchSpin() {
        if (typeof jQuery === 'undefined' || !jQuery.fn.TouchSpin) return;
        var $ = jQuery;
        $('input[name="product-quantity-spin"]').each(function() {
          var $input = $(this);
          if ($input.parent().hasClass('bootstrap-touchspin')) return;
          $input.TouchSpin({
            verticalbuttons: true,
            verticalupclass: 'material-icons touchspin-up',
            verticaldownclass: 'material-icons touchspin-down',
            buttondown_class: 'btn btn-touchspin js-touchspin js-increase-product-quantity',
            buttonup_class: 'btn btn-touchspin js-touchspin js-decrease-product-quantity',
            min: parseInt($input.attr('min'), 10) || 1,
            max: 1000000
          });
        });
      }

      // Tras cambiar cantidad (u otro update), refrescar lista de productos, totales por línea y resumen
      if (typeof prestashop !== 'undefined' && typeof jQuery !== 'undefined') {
        var $ = jQuery;
        prestashop.on('updateCart', function() {
          var cartEl = document.querySelector('.js-cart');
          var refreshUrl = cartEl && cartEl.getAttribute('data-refresh-url');
          if (!refreshUrl) return;
          $.ajax({ url: refreshUrl, method: 'POST', data: { ajax: '1', action: 'refresh' }, dataType: 'json' }).then(function(resp) {
            if (resp.cart_detailed) {
              var cart = document.querySelector('.js-cart');
              if (cart) cart.outerHTML = resp.cart_detailed;
            }
            if (resp.cart_detailed_totals) {
              var tot = document.querySelector('.cart-detailed-totals');
              if (tot) tot.outerHTML = resp.cart_detailed_totals;
            }
            if (resp.cart_summary_top) {
              var top = document.querySelector('.cart-summary-top');
              if (top) top.outerHTML = resp.cart_summary_top;
            }
            if (resp.cart_summary_products) {
              var prod = document.querySelector('.cart-summary-products');
              if (prod) prod.outerHTML = resp.cart_summary_products;
            }
            if (resp.cart_summary_subtotals_container) {
              var sub = document.querySelector('.cart-summary-subtotals-container');
              if (sub) sub.outerHTML = resp.cart_summary_subtotals_container;
            }
            if (resp.cart_summary_totals) {
              var sum = document.querySelector('.cart-summary-totals');
              if (sum) sum.outerHTML = resp.cart_summary_totals;
            }
            if (resp.cart_voucher) {
              var vouch = document.querySelector('.cart-voucher');
              if (vouch) vouch.outerHTML = resp.cart_voucher;
            }
            reinitCartTouchSpin();
            document.body.setAttribute('data-cart-replaced', '1');
            initManualOrderCart();
          });
        });
      }

      // Interceptar mousedown en botones +/- de TouchSpin en fase de CAPTURA para evitar que TouchSpin dispare su evento y el tema haga doble POST
      (function() {
        if (typeof prestashop === 'undefined' || typeof jQuery === 'undefined') return;
        var $ = jQuery;
        var quantityRequestPending = false;

        function handleSpinButton(e) {
          // Solo actuar en botones de TouchSpin dentro del carrito
          var btn = e.target.closest && e.target.closest('.bootstrap-touchspin-up, .bootstrap-touchspin-down');
          if (!btn) return;
          var wrapper = btn.closest('.bootstrap-touchspin');
          if (!wrapper) return;
          var input = wrapper.querySelector('input[name="product-quantity-spin"]');
          if (!input) return;

          // Detener el evento para que TouchSpin no lo procese
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();

          if (quantityRequestPending) return;

          var isUp = btn.classList.contains('bootstrap-touchspin-up');
          var url = isUp ? input.getAttribute('data-up-url') : input.getAttribute('data-down-url');
          if (!url) return;

          quantityRequestPending = true;
          $.ajax({
            url: url,
            method: 'POST',
            data: { ajax: '1', action: 'update' },
            dataType: 'json'
          }).then(function(resp) {
            if (resp && typeof resp.quantity !== 'undefined') {
              input.value = resp.quantity;
              $(input).val(resp.quantity);
            }
            prestashop.emit('updateCart', { reason: input.dataset || {} });
          }).fail(function(resp) {
            prestashop.emit('handleError', { eventType: 'updateProductInCart', resp: resp, cartAction: isUp ? 'increaseProductQuantity' : 'decreaseProductQuantity' });
          }).always(function() {
            quantityRequestPending = false;
          });
        }

        // Fase de captura: se ejecuta ANTES que cualquier otro handler (incluido TouchSpin)
        document.addEventListener('mousedown', handleSpinButton, true);
        document.addEventListener('touchstart', handleSpinButton, true);
      })();

      // Corregir eliminar producto/cupón: action=refresh y actualizar DOM sin romper TouchSpin de cantidades
      document.addEventListener('click', function(e) {
        var el = e.target.closest && e.target.closest('[data-link-action="delete-from-cart"], [data-link-action="remove-voucher"]');
        if (!el) return;
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        var url = el.getAttribute('href');
        if (!url) return;
        if (typeof jQuery === 'undefined' || typeof prestashop === 'undefined') return;
        var $ = jQuery;
        var isDeleteFromCart = el.getAttribute('data-link-action') === 'delete-from-cart';
        var removedLine = isDeleteFromCart ? el.closest('.cart-item') : null;
        if (removedLine && removedLine.parentNode) removedLine.parentNode.removeChild(removedLine);
        $.ajax({
          url: url,
          method: 'POST',
          data: { ajax: '1', action: 'refresh' },
          dataType: 'json'
        }).then(function(resp) {
          var cartNowEmpty = resp.cart_detailed && (resp.cart_detailed.indexOf('no-items') !== -1 || resp.cart_detailed.indexOf('no more items') !== -1);
          if (resp.cart_detailed && (cartNowEmpty || !isDeleteFromCart)) {
            var cart = document.querySelector('.js-cart');
            if (cart) cart.outerHTML = resp.cart_detailed;
          }
          if (resp.cart_detailed_totals) {
            var tot = document.querySelector('.cart-detailed-totals');
            if (tot) tot.outerHTML = resp.cart_detailed_totals;
          }
          if (resp.cart_detailed_actions) {
            var act = document.querySelector('.cart-detailed-actions');
            if (act) {
              act.outerHTML = '<div class="cart-detailed-actions checkout" style="display:none"></div>';
            }
          }
          if (resp.cart_summary_top) {
            var top = document.querySelector('.cart-summary-top');
            if (top) top.outerHTML = resp.cart_summary_top;
          }
          if (resp.cart_summary_products) {
            var prod = document.querySelector('.cart-summary-products');
            if (prod) prod.outerHTML = resp.cart_summary_products;
          }
          if (resp.cart_summary_subtotals_container) {
            var sub = document.querySelector('.cart-summary-subtotals-container');
            if (sub) sub.outerHTML = resp.cart_summary_subtotals_container;
          }
          if (resp.cart_summary_totals) {
            var sum = document.querySelector('.cart-summary-totals');
            if (sum) sum.outerHTML = resp.cart_summary_totals;
          }
          if (resp.cart_voucher) {
            var vouch = document.querySelector('.cart-voucher');
            if (vouch) vouch.outerHTML = resp.cart_voucher;
          }
          reinitCartTouchSpin();
          document.body.setAttribute('data-cart-replaced', '1');
          initManualOrderCart();
        }).fail(function() {
          if (removedLine && removedLine.parentNode) document.querySelector('.cart-items').appendChild(removedLine);
          prestashop.emit('handleError', { eventType: 'updateProductInCart', resp: {}, cartAction: 'deleteFromCart' });
        });
      }, true);
    })();
  </script>
</div>
