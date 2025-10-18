# Notifications Service - API (propuesta basada en esquema DB)

Este documento describe los endpoints esperados para `notifications-service` basados en `database/scripts/notifications/01_notifications_complete.sql`.

Base URL: por definir (ej. `http://localhost:8004`)

## Recursos principales

- `notificaciones` - notificaciones por usuario
- `plantillas_notificacion` - plantillas para construir mensajes
- `cola_emails` - cola de envío de correos
- `notificaciones_masivas` - broadcast
- `configuracion_notificaciones` - preferencias por usuario

## Endpoints sugeridos

- GET /api/notifications
  - Descripción: Listar notificaciones del usuario autenticado (filtros: leida, tipo_notificacion, fecha_inicio, fecha_fin)
  - Autenticación: Sí

- GET /api/notifications/{notificacion_id}
  - Descripción: Obtener detalle de notificación

- POST /api/notifications
  - Descripción: Crear una notificación (usado por otros servicios vía interna)
  - Body: usuario_id, tipo_notificacion, modulo_origen, referencia_id, titulo, mensaje, prioridad, accion_url, expira_en
  - Autenticación: Sí (servicios internos o clave de servicio)

- POST /api/notifications/{notificacion_id}/mark-read
  - Descripción: Marcar como leída
  - Autenticación: Sí (usuario dueño)

- GET /api/templates
  - Descripción: Listar plantillas

- POST /api/queue/email
  - Descripción: Añadir correo a la cola (interno)

- POST /api/broadcasts
  - Descripción: Crear notificación masiva
  - Body: titulo, mensaje, filtro_roles, filtro_departamentos, prioridad, fecha_programado

- GET /api/configuration
  - Descripción: Obtener la configuración de notificaciones del usuario autenticado

- PUT /api/configuration
  - Descripción: Actualizar preferencias del usuario

## Requisitos / Notas

- Base de datos: `notifications_db` (ver `DOCKER-COMPOSE.yml` puerto 3309)
- Debe existir una cola (Redis) y workers para procesar `cola_emails` y enviar notificaciones push/SMS según `preferencias_notificacion`.
- Integración: Exponer un endpoint interno protegido para que otros servicios (documents, hours, auth) creen notificaciones.

## Ejemplo de flujo (documento nuevo)

1. `documents-service` crea un documento con `requiere_notificacion = true`.
2. `documents-service` llama a `POST /api/notifications` con `tipo_notificacion='Documento Nuevo'`, `usuario_id` y `referencia_id`.
3. `notifications-service` inserta la notificación y crea entradas en `cola_emails` según las `preferencias_notificacion`.
