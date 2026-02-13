<?php
/**
 * Módulo Manual Order - Controlador del formulario de datos de contacto.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ManualorderFormModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function init()
    {
        parent::init();
        $cart = $this->context->cart;
        if (!$cart || $cart->nbProducts() < 1) {
            Tools::redirect($this->context->link->getPageLink('cart'));
        }
    }

    public function initContent()
    {
        parent::initContent();

        $countries = Country::getCountries($this->context->language->id, true);
        $moduleName = $this->module->name ?? 'manualorder';
        $submitUrl = $this->context->link->getModuleLink($moduleName, 'submit', [], true);

        $customer = $this->context->customer;
        $defaultEmail = $customer->isLogged() ? $customer->email : '';
        $defaultName = $customer->isLogged() ? trim($customer->firstname . ' ' . $customer->lastname) : '';

        $errors = [];
        if (isset($this->context->cookie->manualorder_errors) && $this->context->cookie->manualorder_errors) {
            $decoded = json_decode($this->context->cookie->manualorder_errors, true);
            if (is_array($decoded)) {
                $errors = $decoded;
            }
            $this->context->cookie->__unset('manualorder_errors');
            $this->context->cookie->write();
        }

        $recaptchaSiteKey = trim(Configuration::get($this->module::CONFIG_RECAPTCHA_SITE_KEY));
        $recaptchaEnabled = $recaptchaSiteKey !== '';

        $this->context->smarty->assign([
            'manualorder_errors' => $errors,
            'manualorder_submit_url' => $submitUrl,
            'manualorder_countries' => $countries,
            'manualorder_default_email' => $defaultEmail,
            'manualorder_default_name' => $defaultName,
            'manualorder_cart_url' => $this->context->link->getPageLink('cart', true),
            'manualorder_recaptcha_enabled' => $recaptchaEnabled,
            'manualorder_recaptcha_site_key' => $recaptchaSiteKey,
        ]);

        $this->setTemplate('module:manualorder/views/templates/front/form.tpl');
    }

    public function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        $breadcrumb['links'][] = [
            'title' => $this->trans('Confirmar mi pedido', [], 'Modules.Manualorder.Shop'),
            'url' => $this->context->link->getModuleLink($this->module->name ?? 'manualorder', 'form', [], true),
        ];
        return $breadcrumb;
    }
}
