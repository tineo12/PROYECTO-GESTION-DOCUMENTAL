# Documentación Backend - Gestión Documental

Este documento consolida los endpoints y requisitos de los microservicios backend incluidos en el repositorio.

Servicios documentados:

- `auth-service` - autenticación y gestión de usuarios. Ver `auth-service-api.md`.
- `hours-service` - gestión de horarios y registro de asistencias. Ver `hours-service-api.md`.

## Requisitos globales

- PHP 8.0+
- Composer
- Bases de datos MySQL (cada servicio tiene su propia BD según `.env`)
- Compartir `JWT_SECRET` entre servicios para validación de tokens.

### Infra y puertos (docker-compose)

- auth-db: MySQL (auth_db) -> puerto host 3306
  - usuario/clave inicial: `auth_user` / `auth_pass123` (root: root123)
- hours-db: MySQL (hours_db) -> puerto host 3307
  - usuario/clave inicial: `hours_user` / `hours_pass123`
- documents-db: MySQL (documents_db) -> puerto host 3308
  - usuario/clave inicial: `docs_user` / `docs_pass123`
- notifications-db: MySQL (notifications_db) -> puerto host 3309
  - usuario/clave inicial: `notify_user` / `notify_pass123`
- phpMyAdmin expuesto en host 8080 (conectar como `root` / `root123`)
- Redis expuesto en host 6379 (utilizado para colas y caching)

> Nota: cambiar credenciales por defecto en entornos de producción.

## Variables de entorno (por servicio)

- Cada servicio tiene un archivo `.env` en `services/<service>/.env` con su configuración específica (DB, APP_URL, JWT_SECRET, etc.).

## Autenticación

- El `auth-service` emite JWT con HS256. Otros servicios usan middleware `auth` para validar el token y exponer `$request->auth` con los claims.
- Header requerido para rutas protegidas:
  - `Authorization: Bearer <token>`

## Siguientes pasos recomendados

1. Documentar `documents-service` y `notifications-service` de forma similar (buscar `routes/web.php` y controladores).
2. Añadir ejemplos de request/response con cURL o Postman collections.
3. Añadir pruebas automáticas básicas por servicio para cubrir rutas críticas.

## Cómo arrancar (local con docker-compose)

1. Levantar infra:

```powershell
docker compose up -d
```

2. Comprobar phpMyAdmin en http://localhost:8080 y los puertos MySQL indicados.

3. Configurar `.env` de cada servicio con las credenciales y `JWT_SECRET` común.

## CORS (Cross-Origin Resource Sharing)

Se añadió un middleware CORS básico en `auth-service` y `hours-service`. Dos variables de entorno permiten configurar el comportamiento:

- `CORS_ALLOWED_ORIGINS` - Orígenes permitidos (por ejemplo `http://localhost:3000` o `*` para permitir todos).
- `CORS_ALLOW_CREDENTIALS` - `true` o `false` (por defecto `true`).

Ejemplo (añadir al `.env` de cada servicio):

```properties
CORS_ALLOWED_ORIGINS=http://localhost:3000
CORS_ALLOW_CREDENTIALS=true
```

Con esto el frontend que corre en `http://localhost:3000` podrá consumir las APIs protegidas con JWT.

