<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cryptographie
    |--------------------------------------------------------------------------
    |
    | Le pilote « python » delegue toutes les primitives au microservice
    | FastAPI du projet, qui est l'implementation de reference exigee par le
    | cahier des charges. Le pilote « local » refait les memes operations avec
    | l'extension openssl de PHP : il sert aux tests automatises et de repli
    | si le service Python est indisponible.
    |
    | Les deux pilotes partagent le meme format de message, si bien qu'une
    | donnee chiffree par l'un se dechiffre avec l'autre.
    |
    */

    'crypto' => [

        'pilote' => env('EBOV_CRYPTO_PILOTE', 'python'),

        'url' => env('EBOV_CRYPTO_URL', 'http://127.0.0.1:8001'),

        'timeout' => (int) env('EBOV_CRYPTO_TIMEOUT', 5),

        'jeton' => env('EBOV_CRYPTO_JETON'),

        /*
        | Paire RSA maitre de l'application. Elle n'est utilisee que pour
        | enfermer la cle AES de chaque exploitation (RSA-OAEP) : c'est la
        | « cle du coffre, rangee dans un autre coffre ». La cle privee ne
        | doit jamais etre versionnee.
        */
        'cle_maitre_publique' => env('EBOV_CLE_MAITRE_PUBLIQUE', storage_path('app/cles/maitre_public.pem')),

        'cle_maitre_privee' => env('EBOV_CLE_MAITRE_PRIVEE', storage_path('app/cles/maitre_prive.pem')),

        /*
        | Taille des cles RSA generees pour chaque exploitation.
        */
        'taille_rsa' => (int) env('EBOV_TAILLE_RSA', 2048),

        /*
        | Fichier de configuration openssl utilise par le pilote local.
        | Les installations PHP sous Windows n'en fournissent pas, et sans
        | lui la generation de cles echoue : le projet en embarque donc un.
        */
        'openssl_conf' => env('EBOV_OPENSSL_CONF', resource_path('crypto/openssl.cnf')),

    ],

    /*
    |--------------------------------------------------------------------------
    | Apprentissage automatique
    |--------------------------------------------------------------------------
    |
    | Service FastAPI distinct, qui entraine et sert les modeles de prevision
    | de production, de detection d'anomalie et de rupture de stock.
    | Tant que « actif » est faux, les jobs de prediction se terminent sans
    | rien faire : l'application reste utilisable sans le service.
    |
    */

    'ml' => [

        'actif' => (bool) env('EBOV_ML_ACTIF', false),

        'url' => env('EBOV_ML_URL', 'http://127.0.0.1:8002'),

        'timeout' => (int) env('EBOV_ML_TIMEOUT', 15),

        'jeton' => env('EBOV_ML_JETON'),

        /*
        | Ecart relatif a partir duquel une production observee en dessous de
        | la prevision est signalee comme anomalie. 0.25 = 25 % sous la
        | prevision.
        */
        'seuil_anomalie' => (float) env('EBOV_SEUIL_ANOMALIE', 0.25),

        /*
        | Nombre de jours d'avance sur lequel on previent d'une rupture.
        */
        'horizon_rupture_jours' => (int) env('EBOV_HORIZON_RUPTURE', 7),

    ],

    /*
    |--------------------------------------------------------------------------
    | Tableau de bord
    |--------------------------------------------------------------------------
    |
    | Duree de mise en cache des indicateurs, en secondes. Le cache est
    | invalide par cle d'exploitation des qu'une production, une recette ou
    | une depense change.
    |
    */

    'cache_tableau_bord' => (int) env('EBOV_CACHE_TABLEAU_BORD', 300),

];
