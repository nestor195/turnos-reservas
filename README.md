# API REST de Turnos y Reservas

Proyecto personal de demostración: una API REST en **PHP + MySQL** para reservar
turnos online, con un front simple en **JavaScript vanilla** (sin frameworks).
Los clientes ven servicios, consultan horarios disponibles, reservan y cancelan
su turno con un código. Incluye un listado básico de administración.

> Proyecto demo construido como pieza de portfolio. No es un producto en
> producción ni contiene código de terceros / clientes.

**Demo online:** [turnos-reservas.great-site.net](https://turnos-reservas.great-site.net) —
PHP + MySQL corriendo en un hosting gratuito. Los datos que cargues quedan
guardados, así que no uses datos personales reales.

## Stack

- **PHP 8+** (sin framework), PDO con consultas preparadas
- **MySQL 8** / MariaDB (modo demo opcional con **SQLite**, sin instalar nada)
- **JavaScript vanilla** + HTML/CSS en el front
- Servidor embebido de PHP para correrlo local, sin Apache/Nginx

## Estructura

```
turnos-reservas/
├── public/            # Front + front controller (única carpeta pública)
│   ├── index.php      # Router de la API y servidor de estáticos
│   ├── index.html     # Front del cliente (reservar / cancelar)
│   ├── admin.html     # Listado de administración
│   ├── app.js
│   └── styles.css
├── src/
│   ├── Database.php   # Conexión PDO (MySQL o SQLite)
│   └── helpers.php    # Respuestas JSON y validaciones
├── sql/
│   ├── schema.mysql.sql
│   ├── seed.mysql.sql
│   ├── schema.sqlite.sql
│   └── seed.sqlite.sql
├── config.example.php # Copiar a config.php
└── data/              # Se crea solo en modo SQLite
```

## Cómo correrlo

### Opción A: demo rápida con SQLite (cero instalación)

No requiere MySQL. La base se crea sola con datos de ejemplo la primera vez.

```bash
php -S localhost:8000 -t public public/index.php
```

Abrí http://localhost:8000 y listo.

### Opción B: con MySQL

```bash
mysql -u root -p < sql/schema.mysql.sql
mysql -u root -p < sql/seed.mysql.sql
cp config.example.php config.php
# editar config.php: db_driver => 'mysql' y credenciales
php -S localhost:8000 -t public public/index.php
```

### Administración

Entrá a http://localhost:8000/admin.html con la clave de `admin_token`
(por defecto `admin123`, cambiala en `config.php`).

## Endpoints

| Método | Ruta | Descripción | Auth |
|--------|------|-------------|------|
| GET | `/api/services` | Lista servicios activos | - |
| GET | `/api/availability?service_id=N&date=YYYY-MM-DD` | Horarios del día y su disponibilidad | - |
| POST | `/api/bookings` | Crea un turno (`service_id`, `date`, `time`, `name`, `email`, `phone?`) | - |
| GET | `/api/my-bookings?email=...` | Próximos turnos de un cliente | - |
| POST | `/api/cancel` | Cancela un turno (`token`) | código de cancelación |
| GET | `/api/admin/bookings?date=YYYY-MM-DD` | Turnos del día (administración) | header `X-Admin-Token` |

### Ejemplo: crear un turno

```bash
curl -X POST http://localhost:8000/api/bookings \
  -H 'Content-Type: application/json' \
  -d '{"service_id":1,"date":"2026-12-01","time":"10:00","name":"Ana Pérez","email":"ana@example.com"}'
```

Respuesta `201`:

```json
{
  "ok": true,
  "data": {
    "id": 1,
    "service": "Corte de pelo",
    "date": "2026-12-01",
    "time": "10:00",
    "cancel_token": "c81c...",
    "message": "Turno reservado. Guardá tu código de cancelación."
  }
}
```

## Reglas de negocio

- Horario de atención configurable (`work_start` / `work_end` en `config.php`).
- La grilla de horarios se genera según la duración de cada servicio.
- No se permiten turnos superpuestos (se valida al consultar y al reservar).
- No se pueden reservar fechas u horarios pasados.
- La cancelación es con un código único por turno (no requiere cuenta).
- Todas las consultas usan sentencias preparadas (PDO) y se valida toda la
  entrada del cliente.

## Capturas

| Front del cliente | Mis turnos | Administración |
|---|---|---|
| ![Front](screenshots/front.png) | ![Mis turnos](screenshots/turnos.png) | ![Admin](screenshots/admin.png) |

## Licencia

MIT. Ver [LICENSE](LICENSE).
