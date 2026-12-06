<?php

/*
|--------------------------------------------------------------------------
| Configuración propia de pizzería en web
|--------------------------------------------------------------------------
| Aquí vive todo lo que quieras cambiar sin tocar código: nombre del negocio,
| zona horaria, límites de captura, etc. Los valores con env() se pueden
| sobreescribir desde el archivo .env.
*/

return 
[
    'name' => env('PIZZERIA_NAME', 'Pizza Manolo'),
    'tagline' => env('PIZZERIA_TAGLINE', 'UNA PASION DE UN NIÑO'),
    'address' => env('PIZZERIA_ADDRESS', 'Naranjo 234, Col Santa Maria La Ribera, CDMX'),
    'phone' => env('PIZZERIA_PHONE', '551007 8207'),
    'email' => env('PIZZERIA_EMAIL', 'jesusmartz205@gmail.com'),
    // Solo dígitos con lada de país, para el enlace de WhatsApp (52 = México).
    'whatsapp' => env('PIZZERIA_WHATSAPP', '525526314282'),

    // Redes sociales: pega aquí tus enlaces reales (o déjalos en null para ocultar el ícono).
    'social' => [
        'instagram' => env('PIZZERIA_INSTAGRAM', 'https://instagram.com/manolocm.4?'),
        'facebook' => env('PIZZERIA_FACEBOOK', 'https://facebook.com/Manuelcedillo05'),
        'tiktok' => env('PIZZERIA_TIKTOK', 'https://tiktok.com/@eskema04'),
    ],

    // Horario que se muestra en la página (texto libre).
    'hours' => 'Todos los días · 1:00 pm a 10:00 pm',

    // Sucursales del pie de página. Los pedidos en línea se recogen en la primera.
    'branches' => [
        ['name' => 'Sucursal Napoles', 'address' => 'Crisantema 124, Centro, Ciudad de México', 'phone' => '55 1233 4567', 'hours' => 'Todos los días · 12:00 pm a 10:00 pm'],
        ['name' => 'Sucursal Roma', 'address' => 'Falcio 200, Col. Roma, Ciudad de México', 'phone' => '55 2311 4567', 'hours' => 'Todos los dias · 12:00 pm a 10:00 pm'],
    ],

    // Etiquetas que se pueden poner a cada producto (clave => texto). El ícono se elige en el componente site/badge.
    'badges' => [
        'favorito' => 'Favorito',
        'vegetariano' => 'Vegetariano',
        'picante' => 'Picante',
        'saludable' => 'Saludable',
    ],

    // Tamaños de pizza para la sección «Tamaños y especificaciones».
    // El nombre debe coincidir con el tamaño en Productos para mostrar el precio «desde».
    'sizes_info' => [
        ['name' => 'Chica', 'cm' => 20, 'slices' => 4, 'serves' => '1 persona'],
        ['name' => 'Mediana', 'cm' => 30, 'slices' => 6, 'serves' => '2 personas'],
        ['name' => 'Grande', 'cm' => 35, 'slices' => 8, 'serves' => '3 a 4 personas'],
    ],

    // Reservaciones: horarios disponibles cada `step` minutos entre `first` y `last`.
    'reservations' => [
        'first' => '13:00',
        'last' => '21:00',
        'step' => 30,
        'max_party' => 12,
        'days_ahead' => 60,
    ],

    // Letrero superior de la pantalla de login (nombre · fecha · grupo).
    // 'date' en null = fecha de hoy. Se cambia con PIZZERIA_BANNER_NAME, _DATE, _GROUP o se apaga con PIZZERIA_BANNER=false.
    'banner' => [
        'enabled' => env('PIZZERIA_BANNER', true),
        'name' => env('PIZZERIA_BANNER_NAME', 'Manuel Jesús Cedillo Martínez'),
        'date' => env('PIZZERIA_BANNER_DATE'),
        'group' => env('PIZZERIA_BANNER_GROUP', 'Ingenieria en requerimientos'),
    ],

    'timezone' => env('PIZZERIA_TIMEZONE', 'America/Mexico_City'),
    'locale' => 'es',
    'currency' => 'MXN',

    // Límites de captura (RF de validación).
    'max_quantity' => 50,
    'max_note' => 120,
    'max_customer' => 60,

    // Tiempo real por "polling": cada cuántos milisegundos se consulta el servidor.
    'poll_interval_ms' => 4000,

    // Minutos después de los cuales una orden se marca como "tardada".
    'late_after_minutes' => 15,

    // Contraseña de los usuarios de ejemplo (solo para `php artisan db:seed`).
    'seed_password' => env('PIZZERIA_SEED_PASSWORD', 'Pizza2026!'),

    // Al confirmar una orden, abrir directamente el diálogo de impresión de los tickets.
    'auto_print' => env('PIZZERIA_AUTO_PRINT', true),

    'ticket_footer' => '¡Gracias por tu preferencia, Pizza Manolo, te volvera a ver!',
];
