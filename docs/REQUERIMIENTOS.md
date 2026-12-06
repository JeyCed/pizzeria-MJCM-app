# Requerimientos funcionales (propuesta)

Borrador basado en el documento del Proyecto Integrador y en los diagramas de actividades y casos de uso.
**Ajústalo al documento de requerimientos consensuado con el profesor**: «ningún equipo podrá eliminar o
modificar unilateralmente los requerimientos comunes aprobados».

Prioridad: **O** = obligatorio · **C** = complementario.
La columna «Dónde» te dice en qué archivo del proyecto vive cada requerimiento.

| ID | Nombre | Actor | Descripción | Prior. | Criterio de aceptación | Dónde |
|----|--------|-------|-------------|:-----:|------------------------|-------|
| RF-01 | Inicio y cierre de sesión | Admin, Cocinero | Ingresa con correo y contraseña y puede cerrar sesión. | O | Credenciales válidas abren su panel; inválidas muestran error; tras salir no se puede volver a entrar sin autenticarse. | `Auth/LoginController`, `resources/views/auth/login.blade.php` |
| RF-02 | Control de acceso por rol | Admin, Cocinero | Cada rol solo accede a su interfaz y a sus operaciones. | O | El cocinero recibe 403 en `/admin/*`; el admin recibe 403 en `/cocina`; sin sesión se redirige a `/login`; las transiciones no permitidas se rechazan en el servidor. | `Middleware/EnsureRole`, `routes/web.php`, `OrderService::advance` |
| RF-03 | Gestión de productos | Admin | Alta, edición de nombre, categoría y **tamaños con precio**; activar, desactivar y eliminar. | O | Un producto activo aparece en Nueva orden; uno inactivo no; precios inválidos se rechazan. | `Admin/ProductController`, `ProductRequest` |
| RF-04 | Registrar orden | Admin | Seleccionar productos, tamaño, cantidades, notas y nombre de cliente opcional. | O | Una orden con ≥ 1 producto se guarda con folio; sin productos no se puede confirmar. | `Admin/OrderController@store`, `StoreOrderRequest`, `OrderService::create` |
| RF-05 | Calcular importe | Sistema | Total = suma de precio × cantidad, calculado en el servidor con los precios de la base de datos. | O | El total mostrado coincide con el guardado y con el cálculo manual. | `OrderService::create`, `Support/Money` |
| RF-06 | Registrar forma de pago | Admin | Elegir efectivo, tarjeta o transferencia. No procesa transacciones. | O | Solo se aceptan esas tres formas; es obligatoria para confirmar. | `Enums/PaymentMethod` |
| RF-07 | Imprimir dos tickets | Sistema | Al confirmar se generan el ticket del cliente (con precios) y la comanda de cocina (sin precios). | O | Se muestran 2 tickets de 80 mm con el mismo folio y se abre la impresión. | `admin/orders/ticket.blade.php` |
| RF-08 | Enviar orden a pendientes | Sistema | La orden confirmada aparece en la bandeja de pendientes de cocina. | O | Aparece en `/cocina` sin recargar (máx. ~4 s). | `Kitchen/BoardController@live`, `resources/js/live.js` |
| RF-09 | Consultar pendientes y detalle | Cocinero | Ver las órdenes por atender con productos, tamaños, cantidades y notas. | O | La tarjeta muestra folio, tiempo, productos y notas. | `kitchen/_board.blade.php` |
| RF-10 | Iniciar preparación | Cocinero | Cambiar de «Pendiente» a «En preparación». | O | El estado cambia y es visible para el admin. | `OrderStatusController`, `OrderService::advance` |
| RF-11 | Marcar orden terminada | Cocinero | Cambiar de «En preparación» a «Lista para entregar». | O | El estado cambia. | ídem |
| RF-12 | Notificar orden lista | Sistema | Avisar al administrador cuando una orden queda lista. | O | El admin ve un aviso con el folio y suena una alerta, sin recargar. | `Admin/OrderController@live` |
| RF-13 | Entregar y retirar de pendientes | Admin / Cocinero | Registrar la entrega; la orden sale de los listados de pendientes. | O | La orden queda «Entregada» y deja de aparecer en pendientes. | `OrderService::advance` |
| RF-14 | Consultar órdenes registradas | Admin, Cocinero | Admin: todas las órdenes con filtros por estado, fechas y búsqueda. Cocina: historial de entregadas. | O | Los filtros muestran solo lo elegido. | `Admin/OrderController@history`, `Kitchen/BoardController@history` |
| RF-15 | Historial de ventas | Admin | Ventas totales, por periodo y por día, con desglose por forma de pago y más vendidos. | O | Las cifras coinciden con las órdenes entregadas del rango. | `Admin/SalesController` |
| RF-16 | Persistencia | Sistema | La información se conserva al cerrar sesión, recargar o reiniciar. | O | Tras volver a entrar, órdenes y estados siguen iguales. | `database/database.sqlite` |
| RF-17 | Validación y manejo de errores | Sistema | Valida entradas y muestra mensajes claros en español. | O | Datos inválidos se rechazan con mensaje; no hay pantallas en blanco ni errores técnicos crudos. | `lang/es/validation.php`, Form Requests |
| RF-18 | Sitio público | Cliente | Página sin inicio de sesión con portada, menú por categorías, promociones, tamaños, reservaciones, «Conócenos» y datos de contacto y sucursales, adaptada a celular y computadora. | O | `/` y `/menu/{categoría}` abren sin sesión; el menú, precios y promociones salen de la base de datos; producto inactivo no aparece. | `Site/HomeController`, `Site/MenuController`, `resources/views/site/*` |
| RF-19 | Pedido en línea | Cliente | Armar un carrito (se conserva al recargar), capturar nombre, teléfono y forma de pago al recoger, y enviar el pedido. | O | El pedido llega a cocina y al admin con la etiqueta WEB; el total lo calcula el servidor; el cliente ve su seguimiento con enlace firmado. | `Site/OrderController`, `StorefrontOrderRequest`, `resources/js/site.js` |
| RF-20 | Reservaciones | Cliente, Admin | El cliente solicita mesa (fecha, hora, personas); el admin la confirma o cancela. | O | La solicitud se guarda como «pendiente»; fechas pasadas u horarios inválidos se rechazan; el admin cambia el estado. | `Site/ReservationController`, `Admin/ReservationController` |
| RF-21 | Gestión de promociones | Admin | Crear, editar, ocultar y eliminar promociones; opcionalmente enlazarlas a un producto para que el cliente las agregue al carrito. | O | Una promoción activa aparece en la página; una oculta no. | `Admin/PromotionController`, `Promotion` |
| RF-22 | Etiquetas de producto | Admin | Marcar productos como favorito, vegetariano, picante o saludable. | D | La etiqueta aparece en el menú público. | `ProductRequest`, `components/site/badge` |
| RF-23 | Inicio de sesión dentro de la página | Admin, Cocinero | Entrar desde una ventana emergente del sitio público y llegar directo al panel de su rol. | O | Error → la ventana se reabre con el mensaje; acierto → panel según rol. | `components/site/login-modal` |

## Requerimientos particulares (pizzería)

| ID | Nombre | Descripción | Prior. |
|----|--------|-------------|:-----:|
| RP-01 | Catálogo por categorías | Pizzas, complementos, bebidas y postres agrupados en la pantalla de venta. | O |
| RP-02 | Notas por producto | Indicaciones como «sin cebolla» que viajan a cocina y a su comanda. | C |
| RP-03 | Nombre de cliente opcional | Se imprime en los tickets cuando existe. | C |
| RP-04 | Producto con varios tamaños | Un producto (p. ej. Pepperoni) tiene tamaños Chica / Mediana / Grande, cada uno con su precio. Productos simples usan el tamaño «Único». | O |

## Decisiones de diseño que conviene mencionar en la presentación

- **Una «venta» es una orden entregada**; el reporte agrupa por la fecha en que se creó la orden.
- **Snapshots:** cada renglón de una orden guarda nombre, tamaño y precio del momento de la venta, así editar o borrar un producto no altera el historial.
- **Tiempo real por _polling_** (consulta cada 4 s) en lugar de websockets: más simple y suficiente para una cocina. Es una mejora natural pasarlo a Laravel Reverb.
- **Dinero en centavos enteros** en los cálculos para evitar errores de redondeo.

## Puntos abiertos a confirmar con el profesor

1. **Roles:** el documento menciona Administrador, Cocinero y Parrillero; los diagramas, Administrador (Tableta 1),
   Supervisor (Tableta 2) y Cocinero. La app implementa **dos interfaces**: Administrador y Cocinero
   (el Cocinero equivale al «Supervisor» del diagrama; el parrillero no usa pantalla).
2. **Quién entrega al cliente:** el documento dice que el administrador; el diagrama, el supervisor.
   Se permiten **ambos** (cambiar en `App\Enums\OrderStatus::rolesAllowedToEnter()`).
3. **Quién consulta el historial:** el diagrama lo asigna al supervisor; el documento pide ventas totales,
   por periodo y por día. Aquí las **ventas** son del admin y el **historial de entregadas** es de cocina.
4. **Cancelar órdenes** no está especificado; no se implementó (queda como mejora).
