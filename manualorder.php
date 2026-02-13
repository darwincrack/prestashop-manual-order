<?php
/**
 * Módulo Manual Order - Flujo de captura de datos sin pasarela de pago.
 * Redirige desde carrito a formulario de contacto y crea pedido para cierre manual.
 *
 * @author    Custom
 * @copyright 2025
 * @license   AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ManualOrder extends PaymentModule
{
    public function __construct()
    {
        $this->name = 'manualorder';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.0';
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => '1.7.99.99'];
        $this->author = 'Custom';
        $this->controllers = ['form', 'submit'];
        $this->is_eu_compatible = 1;
        $this->currencies = true;
        $this->currencies_mode = 'checkbox';

        parent::__construct();

        $this->displayName = $this->trans('Pedido manual (sin pasarela)', [], 'Modules.Manualorder.Admin');
        $this->description = $this->trans('Captura datos de contacto desde el carrito y crea el pedido para cierre manual por el equipo de ventas.', [], 'Modules.Manualorder.Admin');
        $this->confirmUninstall = $this->trans('¿Desinstalar el módulo de pedido manual?', [], 'Modules.Manualorder.Admin');
    }

    const CONFIG_RECAPTCHA_SITE_KEY = 'MANUALORDER_RECAPTCHA_SITE_KEY';
    const CONFIG_RECAPTCHA_SECRET_KEY = 'MANUALORDER_RECAPTCHA_SECRET_KEY';

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayShoppingCart')
            && $this->registerHook('displayPaymentReturn')
            && $this->registerHook('paymentOptions')
            && Configuration::updateValue(self::CONFIG_RECAPTCHA_SITE_KEY, '')
            && Configuration::updateValue(self::CONFIG_RECAPTCHA_SECRET_KEY, '');
    }

    public function uninstall()
    {
        Configuration::deleteByName(self::CONFIG_RECAPTCHA_SITE_KEY);
        Configuration::deleteByName(self::CONFIG_RECAPTCHA_SECRET_KEY);
        return parent::uninstall();
    }

    /**
     * Página de configuración del módulo (reCAPTCHA).
     */
    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitManualOrderRecaptcha')) {
            $siteKey = trim(Tools::getValue(self::CONFIG_RECAPTCHA_SITE_KEY));
            $secretKey = trim(Tools::getValue(self::CONFIG_RECAPTCHA_SECRET_KEY));
            Configuration::updateValue(self::CONFIG_RECAPTCHA_SITE_KEY, $siteKey);
            Configuration::updateValue(self::CONFIG_RECAPTCHA_SECRET_KEY, $secretKey);
            $output .= $this->displayConfirmation($this->trans('Configuración guardada.', [], 'Modules.Manualorder.Admin'));
        }

        $formUrl = $this->context->link->getAdminLink('AdminModules', true, [], [
            'configure' => $this->name,
            'module_name' => $this->name,
        ]);
        $siteKey = Configuration::get(self::CONFIG_RECAPTCHA_SITE_KEY);
        $secretKey = Configuration::get(self::CONFIG_RECAPTCHA_SECRET_KEY);

        $output .= '<form action="' . htmlspecialchars($formUrl) . '" method="post" class="form-horizontal">';
        $output .= '<div class="panel"><h3><i class="icon-shield"></i> ' . $this->trans('Google reCAPTCHA', [], 'Modules.Manualorder.Admin') . '</h3>';
        $output .= '<p class="help-block">' . $this->trans('Protege el formulario de pedido manual contra envíos automatizados. Obtén las claves en https://www.google.com/recaptcha/admin (tipo reCAPTCHA v2 - "No soy un robot").', [], 'Modules.Manualorder.Admin') . '</p>';
        $output .= '<div class="form-group"><label class="control-label col-lg-3">' . $this->trans('Clave del sitio (Site Key)', [], 'Modules.Manualorder.Admin') . '</label>';
        $output .= '<div class="col-lg-6"><input type="text" name="' . self::CONFIG_RECAPTCHA_SITE_KEY . '" value="' . htmlspecialchars($siteKey) . '" class="form-control" /></div></div>';
        $output .= '<div class="form-group"><label class="control-label col-lg-3">' . $this->trans('Clave secreta (Secret Key)', [], 'Modules.Manualorder.Admin') . '</label>';
        $output .= '<div class="col-lg-6"><input type="text" name="' . self::CONFIG_RECAPTCHA_SECRET_KEY . '" value="' . htmlspecialchars($secretKey) . '" class="form-control" /></div></div>';
        $output .= '<div class="panel-footer"><button type="submit" name="submitManualOrderRecaptcha" class="btn btn-default"><i class="process-icon-save"></i> ' . $this->trans('Guardar', [], 'Admin.Actions') . '</button></div>';
        $output .= '</div></form>';
        return $output;
    }

    /**
     * Hook en el carrito: siempre muestra "Confirmar mi pedido" (activo o desactivado si carrito vacío).
     * Oculta el botón estándar "Finalizar la compra".
     */
    public function hookDisplayShoppingCart($params)
    {
        $cart = $this->context->cart;
        $hasProducts = $cart && $cart->nbProducts() >= 1;
        $minimalNotMet = isset($params['cart']) && property_exists($params['cart'], 'minimalPurchaseRequired') && $params['cart']->minimalPurchaseRequired;

        $formUrl = $this->context->link->getModuleLink($this->name, 'form', [], true);
        $this->context->smarty->assign([
            'manualorder_form_url' => $formUrl,
            'manualorder_checkout_url' => $this->context->link->getPageLink('order', true),
            'manualorder_cart_has_products' => $hasProducts && !$minimalNotMet,
        ]);

        return $this->fetch('module:manualorder/views/templates/hook/cart-button.tpl');
    }

    /**
     * Opción de pago en checkout (por si alguien llega al checkout): redirigir al formulario.
     */
    public function hookPaymentOptions($params)
    {
        if (!$this->active) {
            return [];
        }
        if (!$this->checkCurrency($params['cart'])) {
            return [];
        }

        $formUrl = $this->context->link->getModuleLink($this->name, 'form', [], true);
        $newOption = new PrestaShop\PrestaShop\Core\Payment\PaymentOption();
        $newOption->setModuleName($this->name)
            ->setCallToActionText($this->trans('Confirmar mi pedido (contacto manual)', [], 'Modules.Manualorder.Shop'))
            ->setAction($formUrl);

        return [$newOption];
    }

    /**
     * Mensaje de confirmación personalizado en la página de confirmación del pedido.
     */
    public function hookDisplayPaymentReturn($params)
    {
        if (!isset($params['order']) || $params['order']->module !== $this->name) {
            return '';
        }

        $this->context->smarty->assign('manualorder_confirmation_message', $this->getConfirmationMessage());

        return $this->fetch('module:manualorder/views/templates/hook/payment-return.tpl');
    }

    public function checkCurrency($cart)
    {
        $currency_order = new Currency($cart->id_currency);
        $currencies_module = $this->getCurrency($cart->id_currency);
        if (is_array($currencies_module)) {
            foreach ($currencies_module as $currency_module) {
                if ($currency_order->id == $currency_module['id_currency']) {
                    return true;
                }
            }
        }
        return false;
    }

    protected function getConfirmationMessage()
    {
        return $this->trans(
            'Tu pedido ha sido enviado a uno de nuestros asesores comerciales y pronto te contactarán de nuestra tienda para culminar el proceso de compra y coordinar la entrega de los productos.',
            [],
            'Modules.Manualorder.Shop'
        );
    }
}
