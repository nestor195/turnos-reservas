<?php
/**
 * Configuración de la app.
 * Copiá este archivo a config.php y ajustá los valores.
 */

return [
    // Zona horaria del negocio
    'timezone' => 'America/Argentina/Cordoba',

    // Horario de atención (formato HH:MM)
    'work_start' => '09:00',
    'work_end'   => '18:00',

    // Motor de base de datos: 'mysql' o 'sqlite'
    // 'sqlite' es el modo demo: no requiere instalar nada, se crea solo en data/turnos.sqlite
    'db_driver' => 'sqlite',

    // MySQL (usado solo si db_driver = 'mysql')
    'mysql' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'dbname'  => 'turnos',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    // SQLite (usado solo si db_driver = 'sqlite')
    'sqlite_path' => __DIR__ . '/data/turnos.sqlite',

    // Clave para ver el listado de administración (cambiala en producción)
    'admin_token' => 'admin123',
];
