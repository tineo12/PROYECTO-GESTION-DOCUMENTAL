# Hours Service - API

Resumen del servicio de horas/asistencias.

Base URL: según `APP_URL` en `services/hours-service/.env` (ej. `http://localhost:8002`).

## Endpoints (todas las rutas están bajo el prefijo `api` y protegiadas con middleware `auth`)

- GET /
  - Descripción: health check / info del servicio.
  - Autenticación: No
  - Respuesta (200):
    {
      "service": "Hours Service",
      "status": "running",
      "version": "1.0.0"
    }

- GET /api/hours/calculate
  - Descripción: Calcula horas trabajadas en un rango para el usuario autenticado.
  - Autenticación: Sí (Bearer token)
  - Query params (opcionales):
    - start_date (YYYY-MM-DD) - inicio del periodo (por defecto inicio del mes)
    - end_date (YYYY-MM-DD) - fin del periodo (por defecto fin del mes)
  - Respuesta (200):
    {
      "success": true,
      "periodo": {"inicio": "2025-10-01", "fin": "2025-10-31"},
      "resumen": {"total_horas": 40.0, "dias_trabajados": 10, "promedio_diario": 4.0},
      "detalles": [ ... ]
    }

- GET /api/hours/schedule
  - Descripción: Devuelve el horario activo del usuario autenticado.
  - Autenticación: Sí
  - Respuesta (200):
    { "success": true, "horarios": [ {"id":..., "curso":"...", "dia":1, "hora_inicio":"08:00", "hora_fin":"10:00", "aula":"A1"} ] }

- POST /api/hours/attendance
  - Descripción: Registra una asistencia (entrada/salida) para un horario.
  - Autenticación: Sí
  - Body (application/json):
    - horario_id (integer, requerido)
    - fecha (date, requerido)
    - hora_entrada (string, requerido)
    - hora_salida (string, requerido)
    - observaciones (string, opcional)
  - Respuesta (201):
    { "success": true, "message": "Asistencia registrada correctamente", "asistencia": { ... } }

## Requisitos / Dependencias

- PHP ^8.0
- `laravel/lumen-framework` ^9.0
- `firebase/php-jwt` ^6.11
- `nesbot/carbon` ^2.73

Declarados en `services/hours-service/composer.json`.

## Variables de entorno importantes

- APP_NAME, APP_ENV, APP_URL, APP_DEBUG, APP_TIMEZONE
- DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
- JWT_SECRET (debe coincidir con el `auth-service` para validar tokens)
- JWT_TTL

Ejemplo de `.env`: ver `services/hours-service/.env` en el repo.

### Ejemplo mínimo de `.env` para `hours-service`

```properties
APP_NAME=HoursService
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8002
APP_TIMEZONE=America/Lima

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=hours_db
DB_USERNAME=hours_user
DB_PASSWORD=hours_pass123

JWT_SECRET=gestion-documental-super-secret-key-2024
JWT_TTL=86400
```

## Notas

- Todas las rutas principales están protegidas con middleware `auth` (se asume que valida JWT y setea `$request->auth`).
- `calculateHours` devuelve un resumen con `total_horas`, `dias_trabajados` y `promedio_diario`, además de un arreglo `detalles` por día.
- `registerAttendance` valida que `horario_id` exista en la tabla `horarios`.
