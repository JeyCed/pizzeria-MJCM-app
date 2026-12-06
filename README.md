# Pizzería · Proyecto Integrador (Laravel + SQLite)

Aplicación web de pedidos para una pizzería con **dos interfaces** que comparten la misma base de datos:

- **Administrador:** captura órdenes (con tamaños, notas y forma de pago), imprime 2 tickets, ve las órdenes en curso, el historial, administra productos y consulta ventas.
- **Cocina:** tablero con órdenes pendientes / en preparación / listas, que se actualiza solo y avisa con sonido.

Todo corre **en tu computadora**: sin Supabase, sin servicios externos, sin planes que se pausen. El login es propio (sesiones de Laravel, contraseñas con bcrypt), como el que hiciste en PHP, pero con el framework haciendo el trabajo pesado.

## ¿Qué es Laravel y por qué sirve aquí?

Laravel es un _framework_ de PHP: una carpeta con las piezas que todo sistema web necesita ya resueltas (rutas, login, validación, base de datos, plantillas, pruebas). Tú escribes la parte del negocio. Si en tu proyecto de PHP escribías a mano `session_start()`, `password_hash()` y consultas con `mysqli`, aquí eso lo hacen `Auth::attempt()`, `Hash::make()` y los modelos de Eloquent. Django es lo mismo pero en Python.

## Instalación (Lubuntu)

### 1. Requisitos

Revisa tus versiones:

```bash
php -v        # necesitas 8.2 o superior (8.3+ recomendado)
composer -V
node -v       # necesitas 20.19 o superior (o 22)
```

Lo que falte:

```bash
sudo apt update
sudo apt install php-cli php-mbstring php-xml php-curl php-zip php-sqlite3 unzip git curl composer
```

- Si `php -v` da **8.1 o menor** (Lubuntu 22.04), instala uno más nuevo con el repositorio de Ondřej Surý: `sudo add-apt-repository ppa:ondrej/php && sudo apt update && sudo apt install php8.3-cli php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-sqlite3`.
- Si `node -v` da **menos de 20** (lo normal con `apt install nodejs`), instala Node 22 con nvm:
  `curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/master/install.sh | bash`, cierra y abre la terminal y luego `nvm install 22`.

### 2. Instalar el proyecto

```bash
unzip pizzeria-proyecto.zip
cd pizzeria-proyecto
bash instalar.sh
```

El script descarga Laravel, copia los archivos de la pizzería encima, crea la base de datos, carga el menú y los usuarios de ejemplo, compila el frontend y corre las pruebas. Tarda unos minutos (necesita internet **solo** en este paso).

### 3. Usarlo

```bash
cd pizzeria-app
./iniciar.sh            # http://localhost:8000
code .                  # abrir en VS Code para editar
```

| Rol | Correo | Contraseña |
|-----|--------|------------|
| Administrador | `admin@pizzeria.test` | `Pizza2026!` |
| Cocina | `cocina@pizzeria.test` | `Pizza2026!` |

**Prueba rápida de todo el flujo:** abre dos ventanas (o un navegador normal y uno privado). En una entra como administrador y captura una orden en _Nueva orden_; en la otra entra como cocina y verás aparecer la orden sola. Avánzala con los botones; el administrador recibirá el aviso cuando esté lista y podrá entregarla.

Para usar una **tableta o celular** como pantalla de cocina en la misma red wifi: `./iniciar.sh --red` y abre `http://IP-DE-TU-PC:8000` en la tableta.

### El sitio público

La raíz **`/`** ya no es el login: es la página pública de la pizzería (portada, categorías, carrusel, promociones, tamaños, reservaciones, «Conócenos» y pie con contacto y sucursales). El menú completo está en **`/menu`** y cada categoría tiene su propia dirección (`/menu/pizzas`, `/menu/bebidas`…).

- **Pedido en línea:** el cliente arma su carrito, escribe nombre y teléfono, elige cómo pagará al recoger y envía. El pedido aparece solo en cocina y en Órdenes del administrador con la etiqueta **WEB**. No se cobra nada en línea. El cliente recibe un enlace de seguimiento firmado.
- **Reservaciones:** llegan como «pendiente» y el administrador las confirma o cancela en _Reservaciones_.
- **Promociones y etiquetas:** el administrador las edita en _Promociones_ y en el formulario de cada producto.
- **Login dentro de la página:** el ícono de usuario abre una ventana; cada rol llega a su panel. `/login` sigue existiendo.
- **Textos y datos del negocio** (teléfono, correo, redes, sucursales, horario, tamaños, horarios de reservación): `config/pizzeria.php`.

### Crear tus propios usuarios

```bash
php artisan pizzeria:usuario maria@correo.com admin --nombre="María"
php artisan pizzeria:usuario luis@correo.com cocinero
```

Pide la contraseña en pantalla. Si el usuario ya existe, lo actualiza. Antes de presentar, cambia o borra los usuarios de ejemplo.

## Ver la base de datos en DBeaver

1. _Database → New Database Connection → SQLite_.
2. En **Path** elige `pizzeria-app/database/database.sqlite`.
3. Si DBeaver pide descargar el _driver_, acepta. Listo: verás `users`, `categories`, `products`, `product_sizes`, `orders` y `order_items`.

Puedes hacer consultas libres para tus pruebas, p. ej. `SELECT status, count(*) FROM orders GROUP BY status;`. Para empezar de cero: `php artisan migrate:fresh --seed`.

## Mapa del código (dónde está cada cosa)

```
routes/web.php                      Todas las URL y quién puede entrar a cada una
app/Http/Middleware/EnsureRole.php  "Solo admin" / "solo cocinero"
app/Http/Controllers/
  Site/HomeController, MenuController   Página pública y menú por categoría
  Site/OrderController              Pedidos en línea y seguimiento (enlace firmado)
  Site/ReservationController        Solicitudes de reservación
  PanelController                   /panel: manda a cada rol a su pantalla
  Admin/ReservationController       Confirmar o cancelar reservaciones
  Admin/PromotionController         Promociones de la página
  Auth/LoginController              Iniciar y cerrar sesión (con freno a intentos repetidos)
  Admin/OrderController             Órdenes: nueva, detalle, historial, tickets
  Admin/ProductController           Productos y sus tamaños con precio
  Admin/SalesController             Reporte de ventas
  Kitchen/BoardController           Tablero de cocina
  OrderStatusController             Botones de cambio de estado (admin y cocina)
app/Services/OrderService.php       ★ Reglas de negocio: crear orden, calcular total, flujo de estados
app/Services/CatalogService.php     Menú que se muestra al capturar una orden
app/Models/                         Order, OrderItem, Product, ProductSize, Category, Promotion, Reservation
app/Support/FoodArt.php             Ilustraciones SVG de pizzas, bebidas y postres (sustituibles por fotos)
app/Enums/                          Estados de la orden, roles, formas de pago
app/Http/Requests/                  Reglas de validación de los formularios
database/migrations/                Estructura de las tablas
database/seeders/                   Menú y usuarios de ejemplo
config/pizzeria.php                 Nombre del negocio, límites, zona horaria…
lang/es/                            Mensajes en español
resources/views/                    Pantallas (Blade = HTML con superpoderes)
resources/css/app.css               Colores y estilos (Tailwind)
resources/js/                       Carrito del admin (order-form.js), tiempo real (live.js), sonido (ui.js),
                                    carrito y seguimiento de la página pública (site.js)
tests/                              Pruebas automáticas (php artisan test)
docs/                               Requerimientos, casos de prueba y registro de defectos
```

**Si quieres entender Laravel, lee en este orden:** `routes/web.php` → `OrderController` → `OrderService` → `Order` (modelo) → una migración → una vista Blade. Así sigues el camino de una petición.

### Cómo funciona el «tiempo real»

Cada pantalla de cocina y de órdenes pregunta al servidor cada ~4 s (`/cocina/en-vivo`, `/admin/ordenes/en-vivo`). El servidor responde con una _huella_ de las órdenes y el HTML ya armado; si la huella cambió, el navegador reemplaza el tablero, y si apareció una orden nueva muestra un aviso y suena. Es más simple que los websockets y suficiente aquí. Se cambia el intervalo en `config/pizzeria.php` (`poll_interval_ms`).

### Reglas de negocio importantes

- El **total se calcula en el servidor** con los precios de la base de datos; el navegador solo lo muestra.
- Flujo de estados: `pendiente → en_preparación → terminada → entregada`. **Cocina** hace los dos primeros pasos; **admin o cocina** entregan. Se valida en `OrderService::advance()` y no se pueden saltar pasos ni regresar.
- Cada renglón guarda **nombre, tamaño y precio del momento** (si cambias un precio después, las órdenes viejas no cambian).
- Una **venta** es una orden _entregada_.

## Pruebas

```bash
php artisan test
```

Hay pruebas de login, permisos por rol, creación de órdenes, validaciones, flujo de estados, tablero, productos con tamaños, ventas y el comando de usuarios. `docs/casos-de-prueba.csv` lista 47 casos de prueba y, en la columna «Prueba automatizada», cuál de ellas lo cubre; las columnas _Resultado obtenido_, _Estado_ y _Evidencia_ están vacías a propósito para que las llenes al ejecutar. Los defectos que encuentres van en `docs/registro-de-defectos.csv`.

## Cambiar la identidad

- **Logo:** reemplaza `public/img/logo-manolo.png` (se ve en el login, el menú y la pestaña del navegador; conviene un PNG cuadrado con fondo transparente).
- **Fondo del login:** reemplaza `public/img/fondo-ciudad.jpg`.
- **Letrero superior del login** (nombre ——— fecha ——— grupo): se edita en `config/pizzeria.php`, bloque `banner`, o con `PIZZERIA_BANNER_NAME`, `PIZZERIA_BANNER_DATE`, `PIZZERIA_BANNER_GROUP` en `.env`. Se apaga con `PIZZERIA_BANNER=false`. Para mostrarlo también dentro del sistema, pon `<x-banner />` arriba del `<header>` en `resources/views/components/layouts/app.blade.php`.

- **Nombre, dirección, teléfono:** `config/pizzeria.php` o variables `PIZZERIA_NAME`, `PIZZERIA_ADDRESS`… en `.env`.
- **Colores:** bloque `@theme` en `resources/css/app.css`. Después `npm run build` (o `npm run dev` mientras editas).
- **Menú:** pantalla _Productos_, o `database/seeders/CatalogSeeder.php` + `php artisan migrate:fresh --seed`.

## Mientras desarrollas

```bash
composer run dev        # servidor + Vite con recarga automática (Ctrl+C para salir)
php artisan test        # pruebas
php artisan migrate:fresh --seed   # reiniciar la base con datos de ejemplo
```

## Problemas comunes

| Síntoma | Solución |
|---------|----------|
| `Vite manifest not found` | Falta compilar: `npm run build` (o deja `npm run dev` abierto). |
| `could not find driver` | Falta `php-sqlite3`: `sudo apt install php-sqlite3`. |
| Página sin estilos | Mismo caso de Vite: `npm run build`. |
| Cambié `.env` y no pasa nada | `php artisan config:clear`. |
| La orden nueva tarda en salir en cocina | Usa `./iniciar.sh` (4 _workers_) en lugar de `php artisan serve` a secas. |
| Olvidé la contraseña | `php artisan pizzeria:usuario correo rol` la restablece. |

## Ideas para seguir mejorándolo

Cancelar órdenes con motivo · administrar categorías y usuarios desde la pantalla · tiempo real con websockets (Laravel Reverb) · exportar ventas a CSV · fotos reales por producto · «Crea tu pizza» con ingredientes · aviso por WhatsApp al terminar el pedido · tiempos promedio de preparación · modo oscuro.

## Lo que no se pudo verificar al generar este paquete

Se generó en un entorno sin acceso a internet, así que **no se pudo ejecutar `composer`, `npm` ni `php artisan test`**. Sí se revisó la sintaxis de todo el PHP y JavaScript, y se probaron por separado la lógica de dinero, los estados de la orden y el carrito. La primera ejecución de `instalar.sh` es la verdadera prueba: si algo falla (una vista, una prueba, una versión de Laravel), copia el mensaje exacto y se corrige.
