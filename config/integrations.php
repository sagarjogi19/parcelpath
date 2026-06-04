<?php

return [
    'shopify' => [
        'webhook_secret' => env('SHOPIFY_WEBHOOK_SECRET', ''),
        'hmac_header' => 'X-Shopify-Hmac-Sha256',
    ],
    'woocommerce' => [
        'webhook_secret' => env('WOOCOMMERCE_WEBHOOK_SECRET', ''),
        'hmac_header' => 'X-WC-Webhook-Signature',
    ],
];
