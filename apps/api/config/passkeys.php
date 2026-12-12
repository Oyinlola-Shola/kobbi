<?php

declare(strict_types=1);

return [
    'rp_id' => env('PASSKEY_RP_ID'),
    'rp_name' => env('PASSKEY_RP_NAME', 'Kobbi'),
    'origins' => array_filter(explode(',', env('PASSKEY_ALLOWED_ORIGINS', ''))),
];
