<?php
/**
 * Módulo Manual Order - Procesa el envío del formulario, crea dirección, pedido y redirige.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ManualorderSubmitModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function postProcess()
    {
        if (!Tools::isSubmit('submitManualOrder')) {
            Tools::redirect($this->context->link->getModuleLink($this->name, 'form', [], true));
            return;
        }

        $cart = $this->context->cart;
        if (!$cart || $cart->nbProducts() < 1) {
            $this->errors[] = $this->trans('Tu carrito está vacío.', [], 'Modules.Manualorder.Shop');
            Tools::redirect($this->context->link->getPageLink('cart'));
            return;
        }

        $countryId = (int) Tools::getValue('manualorder_country');
        $city = trim(Tools::getValue('manualorder_city'));
        $fullName = trim(Tools::getValue('manualorder_fullname'));
        $email = trim(Tools::getValue('manualorder_email'));
        $phone = trim(Tools::getValue('manualorder_phone'));

        $errors = [];

        $recaptchaSecretKey = trim(Configuration::get($this->module::CONFIG_RECAPTCHA_SECRET_KEY));
        if ($recaptchaSecretKey !== '') {
            $recaptchaResponse = trim(Tools::getValue('g-recaptcha-response'));
            if ($recaptchaResponse === '' || !$this->verifyRecaptcha($recaptchaResponse, $recaptchaSecretKey)) {
                $errors[] = $this->trans('Por favor, completa la verificación de seguridad (reCAPTCHA).', [], 'Modules.Manualorder.Shop');
            }
        }
        if (!$countryId || !Validate::isUnsignedId($countryId)) {
            $errors[] = $this->trans('El país es obligatorio.', [], 'Modules.Manualorder.Shop');
        } else {
            $countryObj = new Country($countryId);
            if (!Validate::isLoadedObject($countryObj) || !$countryObj->active) {
                $errors[] = $this->trans('El país seleccionado no está disponible para envíos.', [], 'Modules.Manualorder.Shop');
            }
        }
        if (!Validate::isCityName($city) || $city === '') {
            $errors[] = $this->trans('La ciudad es obligatoria.', [], 'Modules.Manualorder.Shop');
        }
        if (!Validate::isName($fullName) || $fullName === '') {
            $errors[] = $this->trans('El nombre completo es obligatorio.', [], 'Modules.Manualorder.Shop');
        }
        if (!Validate::isEmail($email)) {
            $errors[] = $this->trans('El correo electrónico no es válido.', [], 'Modules.Manualorder.Shop');
        }
        $phone = preg_replace('/\s+/', '', $phone);
        if ($phone === '' || !preg_match('/^\+?[0-9\-\(\)]+$/', $phone)) {
            $errors[] = $this->trans('El número de celular es obligatorio y solo puede contener números y el signo + al inicio.', [], 'Modules.Manualorder.Shop');
        }

        if (!empty($errors)) {
            $this->context->cookie->manualorder_errors = json_encode($errors);
            Tools::redirect($this->context->link->getModuleLink($this->name, 'form', [], true));
            return;
        }

        $nameParts = $this->splitFullName($fullName);
        $firstName = $nameParts['first'];
        $lastName = $nameParts['last'];

        $customer = $this->ensureCustomer($email, $firstName, $lastName);
        if (!$customer) {
            $this->errors[] = $this->trans('No se pudo crear o recuperar el cliente. Intenta de nuevo.', [], 'Modules.Manualorder.Shop');
            Tools::redirect($this->context->link->getModuleLink($this->name, 'form', [], true));
            return;
        }

        $idAddress = $this->createOrUpdateAddress($customer->id, $countryId, $city, $firstName, $lastName, $email, $phone);
        if (!$idAddress) {
            $this->errors[] = $this->trans('No se pudo guardar la dirección.', [], 'Modules.Manualorder.Shop');
            Tools::redirect($this->context->link->getModuleLink($this->name, 'form', [], true));
            return;
        }

        $cart->id_customer = (int) $customer->id;
        $cart->id_address_delivery = (int) $idAddress;
        $cart->id_address_invoice = (int) $idAddress;
        $cart->secure_key = $customer->secure_key;
        $cart->save();

        // Si el cliente era nuevo (guest), actualizar cookie para que order-confirmation le reconozca
        if ($this->context->customer->id != $customer->id) {
            $this->context->cookie->id_customer = (int) $customer->id;
            $this->context->cookie->customer_lastname = $customer->lastname;
            $this->context->cookie->customer_firstname = $customer->firstname;
            $this->context->cookie->email = $customer->email;
            $this->context->cookie->logged = 1;
            $this->context->cookie->is_guest = (int) $customer->is_guest;
            $this->context->cookie->write();
        }

        $currency = $this->context->currency;
        $total = (float) $cart->getOrderTotal(true, Cart::BOTH);

        $mailVars = [
            '{manualorder_country}' => (new Country($countryId))->name[$this->context->language->id] ?? (int) $countryId,
            '{manualorder_city}' => $city,
            '{manualorder_fullname}' => $fullName,
            '{manualorder_email}' => $email,
            '{manualorder_phone}' => $phone,
        ];

        // PaymentModule::validateOrder comprueba $this->context->country->active; hay que fijar el país de la dirección
        $this->context->country = new Country($countryId);

        // Estado "Awaiting bank wire payment" (id 10) y texto de pago como el resto de pedidos manuales
        $idOrderState = (int) Configuration::get('PS_OS_BANKWIRE');
        if ($idOrderState <= 0) {
            $idOrderState = 10;
        }
        $paymentMethodName = $this->trans('Acordaremos el pago vía telefónica.', [], 'Modules.Manualorder.Shop');

        // amount_paid = 0: no se registra pago, el pedido se queda en "Awaiting bank wire payment"
        // (si se pasara el total, se registraría el pago y el estado pasaría a "Payment remotely accepted")
        // El estado 10 debe tener "Logable" desactivado en Pedidos > Estados para que no se fuerce "Payment error"
        $this->module->validateOrder(
            (int) $cart->id,
            $idOrderState,
            0,
            $paymentMethodName,
            null,
            $mailVars,
            (int) $currency->id,
            false,
            $customer->secure_key
        );

        $confirmationUrl = 'index.php?controller=order-confirmation&id_cart=' . (int) $cart->id
            . '&id_module=' . (int) $this->module->id
            . '&id_order=' . (int) $this->module->currentOrder
            . '&key=' . $customer->secure_key;

        Tools::redirect($confirmationUrl);
    }

    /**
     * Verifica el token de reCAPTCHA con la API de Google.
     *
     * @param string $responseToken Valor de g-recaptcha-response
     * @param string $secretKey     Clave secreta de reCAPTCHA
     * @return bool
     */
    protected function verifyRecaptcha($responseToken, $secretKey)
    {
        if ($responseToken === '' || $secretKey === '') {
            return false;
        }
        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => $secretKey,
            'response' => $responseToken,
            'remoteip' => Tools::getRemoteAddr(),
        ];
        $opts = [
            'http' => [
                'method' => 'POST',
                'header' => 'Content-type: application/x-www-form-urlencoded',
                'content' => http_build_query($data),
                'timeout' => 10,
            ],
        ];
        $context = stream_context_create($opts);
        $result = @file_get_contents($url, false, $context);
        if ($result === false) {
            return false;
        }
        $json = json_decode($result, true);
        return isset($json['success']) && $json['success'] === true;
    }

    protected function splitFullName($fullName)
    {
        $fullName = preg_replace('/\s+/', ' ', trim($fullName));
        $parts = explode(' ', $fullName, 2);
        if (count($parts) === 1) {
            return ['first' => $parts[0], 'last' => $parts[0]];
        }
        return ['first' => $parts[0], 'last' => $parts[1]];
    }

    protected function ensureCustomer($email, $firstName, $lastName)
    {
        if ($this->context->customer->isLogged() && $this->context->customer->email === $email) {
            return $this->context->customer;
        }

        $idCustomer = (int) Customer::customerExists($email, true, false);
        if ($idCustomer) {
            return new Customer($idCustomer);
        }

        $customer = new Customer();
        $customer->email = $email;
        $customer->firstname = $firstName;
        $customer->lastname = $lastName;
        $customer->is_guest = 1;
        $customer->active = 1;
        $customer->passwd = password_hash(Tools::passwdGen(16), PASSWORD_BCRYPT);
        $customer->id_default_group = (int) Configuration::get('PS_GUEST_GROUP');
        $customer->id_shop_group = (int) $this->context->shop->id_shop_group;
        $customer->id_shop = (int) $this->context->shop->id;
        $customer->id_lang = (int) $this->context->language->id;
        $customer->secure_key = md5(uniqid((string) mt_rand(), true));

        if (!$customer->add()) {
            return null;
        }

        return $customer;
    }

    protected function createOrUpdateAddress($idCustomer, $idCountry, $city, $firstName, $lastName, $email, $phone)
    {
        $address = new Address();
        $address->id_customer = (int) $idCustomer;
        $address->id_country = (int) $idCountry;
        $address->city = $city;
        $address->firstname = $firstName;
        $address->lastname = $lastName;
        $address->address1 = $city;
        $address->alias = 'Manual order ' . date('Y-m-d H:i');
        $address->phone = $phone;
        $address->phone_mobile = $phone;

        if (!$address->add()) {
            return false;
        }

        return (int) $address->id;
    }
}
