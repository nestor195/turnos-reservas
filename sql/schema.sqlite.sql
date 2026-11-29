-- Esquema SQLite (modo demo local, sin instalar MySQL)
CREATE TABLE IF NOT EXISTS services (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    name             TEXT NOT NULL,
    description      TEXT,
    duration_minutes INTEGER NOT NULL,
    price            REAL NOT NULL DEFAULT 0,
    active           INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS bookings (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id     INTEGER NOT NULL REFERENCES services(id),
    customer_name  TEXT NOT NULL,
    customer_email TEXT NOT NULL,
    customer_phone TEXT,
    booking_date   TEXT NOT NULL,   -- YYYY-MM-DD
    start_time     TEXT NOT NULL,   -- HH:MM
    end_time       TEXT NOT NULL,   -- HH:MM
    status         TEXT NOT NULL DEFAULT 'confirmed',  -- confirmed | cancelled
    cancel_token   TEXT NOT NULL UNIQUE,
    created_at     TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX IF NOT EXISTS idx_bookings_date ON bookings(booking_date);
CREATE INDEX IF NOT EXISTS idx_bookings_email ON bookings(customer_email);
