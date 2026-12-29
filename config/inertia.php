<?php

return [

    /*
     * The package looks in resources/js/pages by default. Our directory is
     * called Pages, which matters on case-sensitive filesystems like Linux.
     */
    'pages' => [

        'ensure_pages_exist' => false,

        'paths' => [
            resource_path('js/Pages'),
        ],

        'extensions' => ['vue'],

    ],

];
