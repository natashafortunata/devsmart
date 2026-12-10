<?php

return [

    /*
    | Komponen halaman React berada di resources/js/Pages (huruf P besar, sesuai resources/js/app.jsx).
    */

    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [resource_path('js/Pages')],
        'extensions' => ['jsx', 'js'],
    ],

    'testing' => [
        'ensure_pages_exist' => true,
    ],

];
