<?php

declare(strict_types=1);

/**
 * Configuración de conexión.
 *
 * No se incluye creación automática de base de datos porque el ejercicio solo solicita
 * referencias a consultas, inserciones y actualizaciones.
 *
 * Ajustar estos valores al ambiente donde se vaya a probar el CRUD.
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'qualitypost_crud',
        'user' => 'root',
        'password' => 'root',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug' => false,
    ],
];
