# Auth Service - API

Resumen del servicio de autenticación.

Base URL: (según `APP_URL` en el `.env` del servicio, por ejemplo `http://localhost`)

## Endpoints

- GET /
  - Descripción: health check / info del servicio.
  - Autenticación: No
  - Respuesta (200):
    {
      "service": "Auth Service",
      "status": "running",
      "version": "1.0.0"
    }

- POST /api/login
  - Descripción: Inicia sesión y devuelve un JWT.
  - Autenticación: No
  - Body (application/json):
    - email (string, requerido)
    - password (string, requerido)
  - Respuesta (200):
    {
      "success": true,
      "message": "Login exitoso",
      "token": "<jwt>",
      "user": { "id": ..., "email": "...", "nombre": "...", "rol_id": ..., "es_docente": false }
    }
  - Errores:
    - 404 Usuario no encontrado
    - 401 Contraseña incorrecta

- POST /api/register
  - Descripción: Registra un nuevo usuario.
  - Autenticación: No
  - Body (application/json):
    - email (string, requerido, único)
    - password (string, requerido, min:6)
    - nombres (string, requerido)
    - apellido_paterno (string, requerido)
    - apellido_materno (string, opcional)
    - numero_documento (string, requerido, único)
    - tipo_documento (string, opcional)
    - telefono (string, opcional)
    - es_docente (boolean, opcional)
    - rol_id (integer, opcional)
    - username (string, opcional, único)
  - Respuesta (201):
    {
      "success": true,
      "message": "Usuario registrado exitosamente",
      "user": { ... }
    }

- GET /api/me
  - Descripción: Devuelve los datos del usuario autenticado (obtenidos del token JWT).
  - Autenticación: Sí (middleware `auth`).
    - Header: `Authorization: Bearer <token>`
  - Respuesta (200):
    {
      "user": { "id": ..., "email": "...", "nombre": "...", "rol_id": ..., "es_docente": ..., "activo": true }
    }
  - Errores:
    - 404 Usuario no encontrado

## Requisitos / Dependencias

- PHP ^8.0
- `laravel/lumen-framework` ^9.0
- `firebase/php-jwt` ^6.11

Estos están declarados en `services/auth-service/composer.json`.

## Variables de entorno importantes

- APP_NAME, APP_ENV, APP_URL, APP_DEBUG
- DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
- JWT_SECRET (recomendado definirlo en `.env` y debe coincidir con el usado por otros servicios que validan tokens)
- JWT_TTL (tiempo de vida del token, en segundos)

Archivo de configuración: `services/auth-service/config/jwt.php` (lee `JWT_SECRET` y `JWT_TTL` desde env)

### Ejemplo mínimo de `.env` para `auth-service`

```properties
APP_NAME=Lumen
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=auth_db
DB_USERNAME=auth_user
DB_PASSWORD=auth_pass123

JWT_SECRET=gestion-documental-super-secret-key-2024
JWT_TTL=86400
```

## Contrato y notas

- Autenticación: el servicio emite JWT con algoritmo HS256 y payload que incluye `sub` (usuario_id), `email`, `rol_id`, `es_docente`, `iat`, `exp`.
- Para que otros microservicios validen el token deben compartir el mismo `JWT_SECRET` y configuración `ttl` coherente.

## Ejemplo rápido (login + uso)

1) POST /api/login
   - Body: { "email": "juan@example.com", "password": "secret" }
2) Usar token recibido en header: `Authorization: Bearer <token>` para llamar a rutas protegidas (`/api/me` o en otros servicios con middleware `auth`).
