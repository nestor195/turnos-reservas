<?php
/**
 * Helpers de respuesta JSON y validación.
 */

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $status < 400, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Lee el body JSON del request. */
function request_json(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

/** Valida fecha YYYY-MM-DD. Devuelve la fecha normalizada o null. */
function valid_date(?string $date): ?string
{
    if (!$date) return null;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return ($d && $d->format('Y-m-d') === $date) ? $date : null;
}

/** Valida hora HH:MM. Devuelve la hora normalizada o null. */
function valid_time(?string $time): ?string
{
    if (!$time) return null;
    $t = DateTime::createFromFormat('H:i', $time);
    return ($t && $t->format('H:i') === $time) ? $time : null;
}

/** Suma minutos a una hora HH:MM y devuelve HH:MM. */
function time_add(string $time, int $minutes): string
{
    return date('H:i', strtotime($time) + $minutes * 60);
}
