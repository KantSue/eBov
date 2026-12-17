<?php

return [

    'crypto' => [
        'pilote' => env('EBOV_CRYPTO_PILOTE', 'python'),
        'url' => env('EBOV_CRYPTO_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('EBOV_CRYPTO_TIMEOUT', 5),
        'jeton' => env('EBOV_CRYPTO_JETON'),
        'cle_maitre_publique' => env('EBOV_CLE_MAITRE_PUBLIQUE', storage_path('app/cles/maitre_public.pem')),
        'cle_maitre_privee' => env('EBOV_CLE_MAITRE_PRIVEE', storage_path('app/cles/maitre_prive.pem')),

        'taille_rsa' => (int) env('EBOV_TAILLE_RSA', 2048),

        'openssl_conf' => env('EBOV_OPENSSL_CONF', resource_path('crypto/openssl.cnf')),

    ],

    'cache_tableau_bord' => (int) env('EBOV_CACHE_TABLEAU_BORD', 300),
];
