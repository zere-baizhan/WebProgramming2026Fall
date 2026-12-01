<?php
// Database settings. Default values fit XAMPP / OpenServer (user "root" with an empty password).
// Change them if your hosting gives other credentials, or set the environment variables OL_DB_*.
return [
    'db_host' => getenv('OL_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('OL_DB_PORT') ?: '3306',
    'db_name' => getenv('OL_DB_NAME') ?: 'online_library',
    'db_user' => getenv('OL_DB_USER') ?: 'root',
    'db_pass' => getenv('OL_DB_PASS') !== false ? getenv('OL_DB_PASS') : '',
    'timezone' => 'Asia/Almaty',
    'debug'    => false,   // true shows technical error details (never use on a public site)
];
