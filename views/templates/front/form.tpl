{extends file='page.tpl'}

{block name='page_title'}
  {l s='Confirmar mi pedido' d='Modules.Manualorder.Shop'}
{/block}

{block name='page_content_container'}
  <style>
    form#manualorder-form {
      padding: 40px 40px;
    }
  </style>
  <section class="manualorder-form-container px-3 px-md-4 py-4">
    {if isset($manualorder_errors) && $manualorder_errors|count > 0}
      <div class="alert alert-danger">
        <ul class="mb-0">
          {foreach from=$manualorder_errors item=err}
            <li>{$err|escape:'html':'UTF-8'}</li>
          {/foreach}
        </ul>
      </div>
    {/if}

    <p class="mb-4">{l s='Complete sus datos de contacto. Un asesor se pondrá en contacto para coordinar la compra y la entrega.' d='Modules.Manualorder.Shop'}</p>

    <form action="{$manualorder_submit_url|escape:'html':'UTF-8'}" method="post" id="manualorder-form" class="card">
      <div class="card-body p-4">
        <input type="hidden" name="submitManualOrder" value="1" />

        <div class="form-group row">
          <label class="col-form-label col-md-4 required" for="manualorder_country">{l s='País' d='Modules.Manualorder.Shop'}</label>
          <div class="col-md-8">
            <select name="manualorder_country" id="manualorder_country" class="form-control form-control-select required" required>
              <option value="">{l s='-- Seleccione --' d='Modules.Manualorder.Shop'}</option>
              {foreach from=$manualorder_countries item=country}
                <option value="{$country.id_country|intval}">{$country.name|escape:'html':'UTF-8'}</option>
              {/foreach}
            </select>
          </div>
        </div>

        <div class="form-group row">
          <label class="col-form-label col-md-4 required" for="manualorder_city">{l s='Ciudad' d='Modules.Manualorder.Shop'}</label>
          <div class="col-md-8">
            <input type="text" name="manualorder_city" id="manualorder_city" class="form-control required" required
                   value="" maxlength="64" placeholder="{l s='Ciudad' d='Modules.Manualorder.Shop'}" />
          </div>
        </div>

        <div class="form-group row">
          <label class="col-form-label col-md-4 required" for="manualorder_fullname">{l s='Nombre completo' d='Modules.Manualorder.Shop'}</label>
          <div class="col-md-8">
            <input type="text" name="manualorder_fullname" id="manualorder_fullname" class="form-control required" required
                   value="{$manualorder_default_name|escape:'html':'UTF-8'}" maxlength="128" placeholder="{l s='Nombre completo' d='Modules.Manualorder.Shop'}" />
          </div>
        </div>

        <div class="form-group row">
          <label class="col-form-label col-md-4 required" for="manualorder_email">{l s='Correo electrónico' d='Modules.Manualorder.Shop'}</label>
          <div class="col-md-8">
            <input type="email" name="manualorder_email" id="manualorder_email" class="form-control required" required
                   value="{$manualorder_default_email|escape:'html':'UTF-8'}" placeholder="{l s='correo@ejemplo.com' d='Modules.Manualorder.Shop'}" />
          </div>
        </div>

        <div class="form-group row">
          <label class="col-form-label col-md-4 required" for="manualorder_phone">{l s='Número de celular' d='Modules.Manualorder.Shop'}</label>
          <div class="col-md-8">
            <input type="tel" name="manualorder_phone" id="manualorder_phone" class="form-control required" required
                   pattern="^\+?[0-9\s\-\(\)]*$" title="{l s='Solo números; puede incluir + al inicio' d='Modules.Manualorder.Shop'}"
                   value="" maxlength="32" placeholder="{l s='Número de celular' d='Modules.Manualorder.Shop'}" />
          </div>
        </div>

        {if $manualorder_recaptcha_enabled && $manualorder_recaptcha_site_key}
        <div class="form-group row">
          <div class="col-md-8 offset-md-4">
            <div class="g-recaptcha" id="manualorder-recaptcha" data-sitekey="{$manualorder_recaptcha_site_key|escape:'html':'UTF-8'}" data-callback="manualorderRecaptchaSuccess"></div>
            <p class="help-block text-muted small mt-1">{l s='Completa la verificación para continuar.' d='Modules.Manualorder.Shop'}</p>
          </div>
        </div>
        {/if}

        <div class="form-group row mb-0">
          <div class="col-md-8 offset-md-4">
            <button type="submit" class="btn btn-primary btn-lg" id="manualorder-submit-btn" disabled>
              {l s='Enviar' d='Modules.Manualorder.Shop'}
            </button>
            <a href="{$manualorder_cart_url|escape:'html':'UTF-8'}" class="btn btn-link text-muted ml-3 align-middle">{l s='Volver al carrito' d='Modules.Manualorder.Shop'}</a>
          </div>
        </div>
      </div>
    </form>
  </section>

  {if $manualorder_recaptcha_enabled && $manualorder_recaptcha_site_key}
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <script>
    window.manualorderRecaptchaSuccess = function() {
      var btn = document.getElementById('manualorder-submit-btn');
      if (btn) btn.disabled = false;
    };
  </script>
  {/if}
  <script>
    (function() {
      var form = document.getElementById('manualorder-form');
      var btn = document.getElementById('manualorder-submit-btn');
      if (!form || !btn) return;
      var fields = form.querySelectorAll('input.required, select.required, textarea.required');
      var recaptchaEnabled = !!document.getElementById('manualorder-recaptcha');

      function checkFields() {
        var ok = true;
        fields.forEach(function(f) {
          if ((f.value || '').trim() === '') ok = false;
        });
        return ok;
      }

      function checkRecaptcha() {
        if (!recaptchaEnabled) return true;
        var el = form.querySelector('[name="g-recaptcha-response"]');
        return el && (el.value || '').length > 0;
      }

      function updateButton() {
        btn.disabled = !(checkFields() && checkRecaptcha());
      }

      fields.forEach(function(f) {
        f.addEventListener('input', updateButton);
        f.addEventListener('change', updateButton);
      });
      updateButton();
    })();
  </script>
{/block}
