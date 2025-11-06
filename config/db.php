<?php
// MySQL connection configuration for PSI DB (edit for your environment)
// This file returns an associative array used by App\Db to create a PDO connection.
return [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'psi_demo',
    'username' => 'root',
    'password' => '1234',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
];
?>
