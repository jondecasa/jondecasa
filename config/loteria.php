<?php

return [

    // Interruptor general de la venta de packs.
    'venta_activa' => env('LOTERIA_VENTA_ACTIVA', false),

    // Precio del pack en céntimos (500 = 5,00 €).
    'precio_centimos' => (int) env('LOTERIA_PRECIO_CENTIMOS', 500),

    'moneda' => 'eur',

    'codigos_por_pack' => 5,

    // Cifras de los números que se consultan en el histórico.
    'cifras' => 5,

    // Destinatario por defecto de "php artisan loteria:prueba".
    'email_prueba' => env('LOTERIA_EMAIL_PRUEBA'),

];
