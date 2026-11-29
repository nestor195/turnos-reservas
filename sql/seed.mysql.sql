-- Datos de ejemplo - API de turnos y reservas
USE turnos;

INSERT INTO services (name, description, duration_minutes, price) VALUES
('Corte de pelo', 'Corte clásico o moderno, incluye lavado.', 30, 8000.00),
('Corte + barba', 'Corte de pelo más arreglo de barba.', 45, 11000.00),
('Coloración', 'Color completo, consultar tono al reservar.', 90, 25000.00),
('Manicura', 'Esmaltado semipermanente o tradicional.', 60, 9500.00);
