<?php

return [
    'precio' => (float) env('RIFA_PRECIO', 5),
    'yape_numero' => env('YAPE_NUMERO', ''),
    'logo_lumina' => env('LOGO_LUMINA', 'images/logo-lumina.png'),
    'logo_ujmaya' => env('LOGO_UJMAYA', 'images/logo-ujmaya.png'),
    'qr_pago' => env('QR_PAGO', 'images/qr-pago.png'),
];
