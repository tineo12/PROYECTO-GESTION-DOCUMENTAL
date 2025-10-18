# Especificación Backend - Gestión Documental (completa)

Documento que reúne los 5 puntos solicitados:

1) Documentación completa de endpoints
2) Sistema de autenticación
3) Configuración de CORS
4) Esquemas de datos principales
5) Endpoints prioritarios (para comenzar frontend)

Secciones enlazadas: ver también `docs/backend/auth-service-api.md`, `docs/backend/hours-service-api.md`, `docs/backend/documents-service-api.md`, `docs/backend/notifications-service-api.md`.

---

## 1) Endpoints completos (URLs, métodos, request/response)

Nota: las rutas usan prefijo `/api` cuando se indica en los `routes/web.php` de los servicios.

- Auth Service (`services/auth-service`)

  - POST /api/login
    - Descripción: autenticar usuario y devolver JWT
    - Body (application/json):
      {
        "email": "user@example.com",
        "password": "secret"
      }
    - Respuesta (200):
      {
        "success": true,
        "message": "Login exitoso",
        "token": "<jwt>",
        "user": { "id": 123, "email": "user@example.com", "nombre": "Juan Perez", "rol_id": 3, "es_docente": false }
      }
    - Errores: 401/404 según caso.

  - POST /api/register
    - Body: (application/json) ver `auth-service-api.md` (email, password, nombres, apellido_paterno, numero_documento, ...)
    - Respuesta (201): usuario creado.

  - GET /api/me
    - Descripción: devuelve datos del usuario autenticado
    - Headers: `Authorization: Bearer <token>`
    - Respuesta (200): { "user": { ... } }

- Hours Service (`services/hours-service`)

  - GET /api/hours/calculate
    - Query params: `start_date` (YYYY-MM-DD), `end_date` (YYYY-MM-DD)
    - Headers: Bearer token
    - Respuesta (200): resumen y `detalles` (array)

  - GET /api/hours/schedule
    - Devuelve arreglo `horarios` del usuario autenticado

  - POST /api/hours/attendance
    - Body (application/json):
      {
        "horario_id": 12,
        "fecha": "2025-10-11",
        "hora_entrada": "08:00",
        "hora_salida": "10:00",
        "observaciones": "" 
      }
    - Respuesta (201): objeto `asistencia` creado

- Documents Service (propuesta basada en `database/scripts/documents/01_documents_complete.sql`)

  - GET /api/documents
    - Query: usuario_destino_id, tipo_documento_id, fecha_inicio, fecha_fin, page, per_page
    - Respuesta: lista paginada de `documentos_laborales`

  - GET /api/documents/{documento_id}
    - Respuesta: metadatos + URL de descarga (si tiene permiso)

  - POST /api/documents
    - multipart/form-data: archivo + metadatos
    - Respuesta: 201 con documento creado

  - GET /api/tramites
  - POST /api/tramites
  - PUT /api/tramites/{tramite_id}/state
    - (ver `documents-service-api.md` para contratos y campos)

- Notifications Service (propuesta, ver `docs/backend/notifications-service-api.md`)

  - GET /api/notifications (lista filtrable)
  - POST /api/notifications (crear notificación desde otros servicios)
    - Body (application/json):
      {
        "usuario_id": 123,
        "tipo_notificacion": "Documento Nuevo",
        "modulo_origen": "documents",
        "referencia_id": 456,
        "titulo": "Nuevo documento",
        "mensaje": "Se ha publicado...",
        "prioridad": "Normal",
        "accion_url": "http://...",
        "expira_en": "2025-11-01T00:00:00"
      }
    - Respuesta (201): notificación creada

  - POST /api/notifications/{id}/mark-read
  - GET /api/templates
  - POST /api/queue/email
  - POST /api/broadcasts

---

## 2) Sistema de autenticación (contrato y flujo)

- Flujo principal

  1. Usuario envía POST /api/login con `email` y `password`.
  2. `auth-service` valida credenciales y, si OK, genera un JWT HS256 con payload (claims).
  3. Respuesta incluye `token` (string). El frontend guarda el token (localStorage, memory, o cookie segura según política).
  4. Para llamadas protegidas, enviar header: `Authorization: Bearer <token>`.

- Token JWT (payload - campos relevantes)

  - iss: "auth-service"
  - sub: <usuario_id> (claim usado internamente para identificar usuario)
  - email: email del usuario
  - rol_id: id del rol
  - es_docente: boolean
  - iat: issued at (timestamp)
  - exp: expiration (timestamp)

- Configuración y validación

  - Variable de entorno: `JWT_SECRET` (compartir entre servicios para validar tokens).
  - Variable: `JWT_TTL` (segundos).
  - En Lumen los middlewares `JwtMiddleware` registran y validan el token; si válido, setean `$request->auth` con los claims.

- Buenas prácticas para frontend

  - No almacenar token en localStorage si hay riesgo XSS; preferir cookie HttpOnly+Secure con SameSite si se usan credenciales.
  - En llamadas fetch/axios incluir header Authorization.

---

## 3) Configuración de CORS (para desarrollo)

- Resumen: se añadió un middleware CORS en `auth-service` y `hours-service` en `app/Http/Middleware/CorsMiddleware.php` y fue registrado globalmente en `bootstrap/app.php`.

- Variables de entorno de configuración:

  - `CORS_ALLOWED_ORIGINS` (ej.: `http://localhost:3000` o `*`)
  - `CORS_ALLOW_CREDENTIALS` (`true` o `false`)

- Ejemplo `.env` (añadir en cada servicio):

```properties
CORS_ALLOWED_ORIGINS=http://localhost:3000
CORS_ALLOW_CREDENTIALS=true
```

- El middleware responde a preflight OPTIONS con status 200 y añade los headers:
  - Access-Control-Allow-Origin
  - Access-Control-Allow-Methods
  - Access-Control-Allow-Headers
  - Access-Control-Allow-Credentials

Nota: si el frontend corre en otro puerto/origen, añadirlo en `CORS_ALLOWED_ORIGINS`.

---

## 4) Esquemas de datos principales (modelos/JSON)

Abajo se muestran las estructuras clave derivadas de los controladores y scripts SQL.

- Usuario (simplificado)

```json
{
  "usuario_id": 123,
  "nombres": "Juan",
  "apellido_paterno": "Perez",
  "email": "juan@example.com",
  "rol_id": 3,
  "es_docente": false,
  "activo": true
}
```

- Payload JWT (claims)

```json
{
  "iss": "auth-service",
  "sub": 123,
  "email": "juan@example.com",
  "rol_id": 3,
  "es_docente": false,
  "iat": 1600000000,
  "exp": 1600086400
}
```

- Documento (documentos_laborales)

```json
{
  "documento_id": 456,
  "tipo_documento_id": 3,
  "usuario_destino_id": 123,
  "numero_documento": "DOC-2025-0001",
  "titulo_documento": "Boleta de Pago Octubre",
  "descripcion": "",
  "ruta_archivo": "/storage/docs/boleta_oct.pdf",
  "nombre_archivo": "boleta_oct.pdf",
  "tamano_archivo": 23456,
  "formato_archivo": "PDF",
  "hash_archivo": "<sha256>",
  "fecha_emision": "2025-10-01",
  "es_confidencial": true,
  "requiere_notificacion": true,
  "usuario_creador_id": 10
}
```

- Trámite (tramite_documentario)

```json
{
  "tramite_id": 789,
  "tipo_tramite_id": 2,
  "usuario_solicitante_id": 123,
  "numero_tramite": "TRA-2025-00001",
  "asunto": "Solicitud de Certificado",
  "estado_actual_id": 1,
  "porcentaje_avance": 0,
  "prioridad": "Media",
  "archivos_adjuntos": ["archivo1.pdf"]
}
```

- Notificación (notificaciones)

```json
{
  "notificacion_id": 1001,
  "usuario_id": 123,
  "tipo_notificacion": "Documento Nuevo",
  "modulo_origen": "documents",
  "referencia_id": 456,
  "titulo": "Nuevo documento disponible",
  "mensaje": "Se ha publicado su boleta...",
  "leida": false,
  "fecha_notificacion": "2025-10-11T10:00:00"
}
```

- Horario / Asistencia (resumen)

Horario:
```json
{
  "horario_id": 12,
  "curso_nombre": "Matemáticas",
  "dia_semana": 1,
  "hora_inicio": "08:00",
  "hora_fin": "10:00",
  "aula": "A1"
}
```

Asistencia:
```json
{
  "asistencia_id": 555,
  "usuario_id": 123,
  "horario_id": 12,
  "fecha": "2025-10-11",
  "hora_entrada": "08:00",
  "hora_salida": "10:00",
  "horas_trabajadas": 2.0,
  "estado": "Presente"
}
```

---

## 5) Endpoints prioritarios (para empezar frontend)

Primero implemente y pruebe estos endpoints; son suficientes para construir un flujo básico de login y vista de datos.

1. POST /api/login (Auth) — obtener token
   - Request: email + password
   - Response: token + user

2. POST /api/register (Auth) — crear usuario (si se necesita registro público)

3. GET /api/me (Auth) — validar token y obtener perfil

4. GET /api/hours/schedule (Hours) — mostrar horarios del usuario

5. GET /api/hours/calculate (Hours) — mostrar resumen de horas (periodo)

6. POST /api/hours/attendance (Hours) — registrar entrada/salida

7. GET /api/documents (Documents) — listar documentos del usuario (filtro por usuario_destino_id)

8. GET /api/notifications (Notifications) — listar notificaciones del usuario

9. POST /api/notifications (Notifications) — endpoint interno para crear notificaciones (documents => notifications)

---

## Ejemplos rápidos (cURL)

- Login

```bash
curl -X POST http://localhost/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"juan@example.com","password":"secret"}'
```

- Llamada protegida (ej. schedule)

```bash
curl -X GET http://localhost:8002/api/hours/schedule \
  -H "Authorization: Bearer <token>"
```

---

Si quiere, puedo:

- Generar `.env.example` por servicio con todas las variables (DB, JWT, CORS).
- Crear ejemplos axios/fetch listos para que el frontend los importe.
- Implementar endpoints scaffold (controllers + routes) para `documents-service` y `notifications-service`.

Fin de la especificación.
