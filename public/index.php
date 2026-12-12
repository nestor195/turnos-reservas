<?php
/**
 * Front controller: API REST + servidor de archivos estáticos.
 * Correr con: php -S localhost:8000 -t public public/index.php
 */

declare(strict_types=1);

// En el servidor embebido (php -S) el docroot es public/ y src/ vive un nivel
// arriba. En hosting compartido no se puede escribir fuera de htdocs, así que
// todo queda plano en el mismo directorio: se detecta solo.
$base = is_dir(__DIR__ . '/../src') ? dirname(__DIR__) : __DIR__;

$config = file_exists($base . '/config.php')
    ? require $base . '/config.php'
    : require $base . '/config.example.php';

date_default_timezone_set($config['timezone']);

require $base . '/src/Database.php';
require $base . '/src/helpers.php';

$path   = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

// Archivos estáticos (index.html, app.js, styles.css, admin.html...)
if (!str_starts_with($path, '/api') && $path !== '/' && file_exists(__DIR__ . $path)) {
    // Solo el servidor embebido sirve estáticos así; con Apache el .htaccess
    // deja pasar los archivos reales sin llegar hasta acá.
    if (PHP_SAPI === 'cli-server') {
        return false;
    }
}
if ($path === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

try {
    $pdo = Database::pdo($config);
    route($pdo, $config, $method, $path);
} catch (PDOException $e) {
    json_error('Error de base de datos.', 500);
}

function route(PDO $pdo, array $config, string $method, string $path): void
{
    switch (true) {
        case $method === 'GET' && $path === '/api/services':
            api_services($pdo);
            break;
        case $method === 'GET' && $path === '/api/availability':
            api_availability($pdo, $config);
            break;
        case $method === 'POST' && $path === '/api/bookings':
            api_create_booking($pdo, $config);
            break;
        case $method === 'GET' && $path === '/api/my-bookings':
            api_my_bookings($pdo);
            break;
        case $method === 'POST' && $path === '/api/cancel':
            api_cancel($pdo);
            break;
        case $method === 'GET' && $path === '/api/admin/bookings':
            api_admin_bookings($pdo, $config);
            break;
        default:
            json_error('Endpoint no encontrado.', 404);
    }
}

/** GET /api/services - servicios activos */
function api_services(PDO $pdo): void
{
    $stmt = $pdo->query(
        'SELECT id, name, description, duration_minutes, price FROM services WHERE active = 1 ORDER BY id'
    );
    json_response($stmt->fetchAll());
}

/**
 * GET /api/availability?service_id=N&date=YYYY-MM-DD
 * Devuelve los horarios del día con disponibilidad para ese servicio.
 */
function api_availability(PDO $pdo, array $config): void
{
    $serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
    $date = valid_date($_GET['date'] ?? null);
    if (!$serviceId) json_error('service_id inválido.');
    if (!$date) json_error('date inválida (formato YYYY-MM-DD).');

    $service = find_service($pdo, $serviceId);
    if (!$service) json_error('Servicio no encontrado.', 404);

    $duration = (int) $service['duration_minutes'];

    // Turnos confirmados de ese día
    $stmt = $pdo->prepare(
        "SELECT start_time, end_time FROM bookings
         WHERE booking_date = ? AND status = 'confirmed'"
    );
    $stmt->execute([$date]);
    $booked = $stmt->fetchAll();

    $today = date('Y-m-d');
    $now   = date('H:i');

    $slots = [];
    $t = $config['work_start'];
    while (time_add($t, $duration) <= $config['work_end']) {
        $end = time_add($t, $duration);
        $available = true;

        // No ofrecer horarios pasados si el turno es para hoy
        if ($date === $today && $t <= $now) {
            $available = false;
        }

        // Conflicto con otro turno: los rangos se superponen
        foreach ($booked as $b) {
            $bStart = substr($b['start_time'], 0, 5);
            $bEnd   = substr($b['end_time'], 0, 5);
            if ($t < $bEnd && $bStart < $end) {
                $available = false;
                break;
            }
        }

        $slots[] = ['time' => $t, 'available' => $available];
        $t = $end;
    }

    json_response([
        'date'    => $date,
        'service' => $service['name'],
        'slots'   => $slots,
    ]);
}

/**
 * POST /api/bookings
 * Body: { service_id, date, time, name, email, phone? }
 */
function api_create_booking(PDO $pdo, array $config): void
{
    $in = request_json();

    $serviceId = filter_var($in['service_id'] ?? null, FILTER_VALIDATE_INT);
    $date  = valid_date($in['date'] ?? null);
    $time  = valid_time($in['time'] ?? null);
    $name  = trim((string) ($in['name'] ?? ''));
    $email = trim((string) ($in['email'] ?? ''));
    $phone = trim((string) ($in['phone'] ?? ''));

    if (!$serviceId) json_error('service_id inválido.');
    if (!$date) json_error('Fecha inválida (formato YYYY-MM-DD).');
    if (!$time) json_error('Hora inválida (formato HH:MM).');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        json_error('El nombre debe tener entre 2 y 100 caracteres.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        json_error('Email inválido.');
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-() ]{6,30}$/', $phone)) {
        json_error('Teléfono inválido.');
    }
    if ($date < date('Y-m-d')) {
        json_error('No se pueden reservar turnos en fechas pasadas.');
    }

    $service = find_service($pdo, $serviceId);
    if (!$service) json_error('Servicio no encontrado.', 404);

    $duration = (int) $service['duration_minutes'];
    $end = time_add($time, $duration);

    // El horario tiene que estar dentro del horario de atención
    if ($time < $config['work_start'] || $end > $config['work_end']) {
        json_error('El horario está fuera del horario de atención.');
    }
    if ($date === date('Y-m-d') && $time <= date('H:i')) {
        json_error('Ese horario ya pasó.');
    }

    // Verificar que el horario siga libre (los rangos no se superpongan)
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM bookings
         WHERE booking_date = ? AND status = 'confirmed'
           AND start_time < ? AND end_time > ?"
    );
    $stmt->execute([$date, $end, $time]);
    if ((int) $stmt->fetchColumn() > 0) {
        json_error('Ese horario ya está reservado. Elegí otro.', 409);
    }

    $token = bin2hex(random_bytes(16));

    $stmt = $pdo->prepare(
        'INSERT INTO bookings
            (service_id, customer_name, customer_email, customer_phone,
             booking_date, start_time, end_time, cancel_token)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $serviceId, $name, $email, $phone !== '' ? $phone : null,
        $date, $time, $end, $token,
    ]);

    json_response([
        'id'           => (int) $pdo->lastInsertId(),
        'service'      => $service['name'],
        'date'         => $date,
        'time'         => $time,
        'cancel_token' => $token,
        'message'      => 'Turno reservado. Guardá tu código de cancelación.',
    ], 201);
}

/** GET /api/my-bookings?email=... - turnos de un cliente */
function api_my_bookings(PDO $pdo): void
{
    $email = trim((string) ($_GET['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('Email inválido.');
    }

    $stmt = $pdo->prepare(
        "SELECT b.id, s.name AS service, b.booking_date, b.start_time, b.end_time,
                b.status, b.cancel_token
         FROM bookings b JOIN services s ON s.id = b.service_id
         WHERE b.customer_email = ? AND b.booking_date >= ?
         ORDER BY b.booking_date, b.start_time"
    );
    $stmt->execute([$email, date('Y-m-d')]);
    json_response($stmt->fetchAll());
}

/** POST /api/cancel - Body: { token } */
function api_cancel(PDO $pdo): void
{
    $in = request_json();
    $token = trim((string) ($in['token'] ?? ''));
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
        json_error('Código de cancelación inválido.');
    }

    $stmt = $pdo->prepare(
        "UPDATE bookings SET status = 'cancelled'
         WHERE cancel_token = ? AND status = 'confirmed'"
    );
    $stmt->execute([$token]);

    if ($stmt->rowCount() === 0) {
        json_error('No se encontró un turno activo con ese código.', 404);
    }
    json_response(['message' => 'Turno cancelado.']);
}

/**
 * GET /api/admin/bookings?date=YYYY-MM-DD (opcional, por defecto hoy)
 * Requiere header X-Admin-Token.
 */
function api_admin_bookings(PDO $pdo, array $config): void
{
    $token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    if (!hash_equals((string) $config['admin_token'], (string) $token)) {
        json_error('No autorizado.', 401);
    }

    $date = valid_date($_GET['date'] ?? null) ?: date('Y-m-d');

    $stmt = $pdo->prepare(
        'SELECT b.id, s.name AS service, b.customer_name, b.customer_email,
                b.customer_phone, b.booking_date, b.start_time, b.end_time,
                b.status, b.created_at
         FROM bookings b JOIN services s ON s.id = b.service_id
         WHERE b.booking_date = ?
         ORDER BY b.start_time'
    );
    $stmt->execute([$date]);
    json_response(['date' => $date, 'bookings' => $stmt->fetchAll()]);
}

function find_service(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ? AND active = 1');
    $stmt->execute([$id]);
    $service = $stmt->fetch();
    return $service ?: null;
}
