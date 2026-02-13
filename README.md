# Manual Order - Pedido manual sin pasarela de pago

Módulo para PrestaShop 1.7 que sustituye el proceso de pago estándar por un flujo de captura de datos: el cliente confirma el pedido desde el carrito, rellena un formulario de contacto y el sistema crea el pedido para que el equipo de ventas cierre la compra de forma manual.

## Características

1. **Carrito**: Botón prominente «Confirmar mi pedido» que redirige al formulario (el botón estándar «Finalizar la compra» se oculta).
2. **Formulario**: Campos obligatorios: País, Ciudad, Nombre completo, Correo electrónico, Número de celular. El botón «Enviar» se habilita solo cuando todos están completos.
3. **reCAPTCHA**: Protección opcional contra envíos automatizados mediante Google reCAPTCHA v2.
4. **Confirmación**: Tras enviar, el cliente ve la página de confirmación de PrestaShop con el mensaje: *«Tu pedido ha sido enviado a uno de nuestros asesores comerciales y pronto te contactarán de nuestra tienda para culminar el proceso de compra y coordinar la entrega de los productos.»*
5. **Notificación**: Se crea el pedido en el back office y se envían los correos y notificaciones habituales. Los datos del formulario quedan en la dirección de envío del pedido (nombre, ciudad, país, teléfono, email).

No se integra ninguna pasarela de pago.

## Requisitos

- PrestaShop 1.7.x (compatible con 1.7.0.0 – 1.7.99.99)
- Tema con hook `displayShoppingCart` en la página del carrito (habitual en temas estándar)

## Instalación

1. Copiar la carpeta del módulo en `modules/` de tu instalación PrestaShop.
2. En el back office: **Módulos** → buscar «Manual Order» o «Pedido manual» → **Instalar**.
3. Opcional: Configurar **Google reCAPTCHA** en la página de configuración del módulo (ver sección siguiente).

## Configuración

### Google reCAPTCHA (opcional)

El módulo permite proteger el formulario contra envíos automatizados mediante reCAPTCHA v2 («No soy un robot»):

1. En el back office: **Módulos** → **Configurar** el módulo Manual Order.
2. Obtén las claves en [Google reCAPTCHA Admin](https://www.google.com/recaptcha/admin) (tipo reCAPTCHA v2 – casilla «No soy un robot»).
3. Introduce la **Clave del sitio (Site Key)** y la **Clave secreta (Secret Key)**.
4. Guarda los cambios.

Si no configuras reCAPTCHA, el formulario funcionará sin verificación.

### Estado de los pedidos

Los pedidos creados por este módulo usan el estado «Awaiting bank wire payment» (`PS_OS_BANKWIRE`). Puedes crear un estado personalizado (ej. «Pendiente de contacto») y modificar la lógica en `controllers/front/submit.php` si lo deseas.

## Uso

1. El cliente añade productos al carrito.
2. En la página del carrito hace clic en **Confirmar mi pedido**.
3. Rellena el formulario (país, ciudad, nombre, email, teléfono) y pulsa **Enviar**.
4. Si reCAPTCHA está activo, debe completar la verificación.
5. Ve la pantalla de confirmación y recibe el email de confirmación (si está configurado).
6. En el back office aparece el pedido con la dirección y datos de contacto; el equipo puede contactar al cliente para cerrar la venta y coordinar la entrega.

## Estructura del módulo

| Archivo | Descripción |
|---------|-------------|
| `manualorder.php` | Clase principal del módulo, hooks (`displayShoppingCart`, `displayPaymentReturn`, `paymentOptions`) |
| `controllers/front/form.php` | Muestra el formulario de datos de contacto |
| `controllers/front/submit.php` | Valida el formulario, crea cliente/dirección, asocia al carrito y ejecuta `validateOrder` |
| `views/templates/hook/cart-button.tpl` | Botón «Confirmar mi pedido» en el carrito |
| `views/templates/front/form.tpl` | Plantilla del formulario |
| `views/templates/hook/payment-return.tpl` | Mensaje de confirmación personalizado |
| `translations/` | Traducciones del módulo |

## Notas técnicas

- Si el cliente no está logueado, se crea un cliente invitado (guest) con el email del formulario para poder generar el pedido y mostrar la confirmación.
- Los datos del formulario se guardan en la dirección de envío del pedido (ciudad, país, teléfono, nombre), visibles en el detalle del pedido en el back office.
- Los correos electrónicos y notificaciones de PrestaShop se envían con normalidad; solo se sustituye el método de pago por uno manual.
- Si alguien llega directamente al checkout estándar, verá la opción «Confirmar mi pedido (contacto manual)» que redirige al formulario.

## Licencia

AFL-3.0
