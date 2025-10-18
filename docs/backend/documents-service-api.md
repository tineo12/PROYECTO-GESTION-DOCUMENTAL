# Documents Service - API (propuesta basada en esquema DB)

Este documento describe los endpoints esperados para el `documents-service` basados en el esquema SQL en `database/scripts/documents/01_documents_complete.sql`.

Base URL: por definir (ej. `http://localhost:8003`)

## Recursos principales

- `documentos_laborales` - CRUD de documentos
- `tipos_documento` - catálogo de tipos
- `tramite_documentario` - gestión de trámites
- `historial_tramites` - historial de cambios
- `acceso_documentos` - auditoría de accesos

## Endpoints sugeridos

- GET /api/documents
  - Descripción: Listar documentos (filtros: usuario_destino_id, tipo_documento_id, fecha_emision, activo)
  - Query params: usuario_destino_id, tipo_documento_id, fecha_inicio, fecha_fin, page, per_page
  - Autenticación: Sí

- GET /api/documents/{documento_id}
  - Descripción: Obtener metadatos de un documento y URL de descarga (si tiene permiso)
  - Autenticación: Sí

- POST /api/documents
  - Descripción: Crear un documento (subir archivo)
  - Body (multipart/form-data): tipo_documento_id, usuario_destino_id, titulo_documento, descripcion, archivo (file), fecha_emision, requiere_notificacion
  - Respuesta: 201 con el objeto creado
  - Autenticación: Sí (roles RRHH/Contabilidad)

- PUT /api/documents/{documento_id}
  - Descripción: Actualizar metadatos del documento
  - Autenticación: Sí

- DELETE /api/documents/{documento_id}
  - Descripción: Marcar documento como inactivo o eliminar físicamente (dependiendo de políticas)
  - Autenticación: Sí

- GET /api/documents/{documento_id}/accesses
  - Descripción: Obtener auditoría de accesos al documento
  - Autenticación: Sí (roles con permiso)

---

- GET /api/tramites
  - Descripción: Listar trámites (filtros: usuario_solicitante_id, estado_actual_id, prioridad)
  - Autenticación: Sí

- GET /api/tramites/{tramite_id}
  - Descripción: Obtener detalle del trámite y archivos adjuntos

- POST /api/tramites
  - Descripción: Crear un nuevo trámite
  - Body (application/json): tipo_tramite_id, asunto, descripcion, archivos_adjuntos (array)

- PUT /api/tramites/{tramite_id}/state
  - Descripción: Actualizar estado del trámite (genera historial)
  - Body: estado_nuevo_id, comentario

## Esquemas (resumen)

- documento:
  - documento_id, tipo_documento_id, usuario_destino_id, numero_documento, titulo_documento, descripcion, ruta_archivo, nombre_archivo, tamano_archivo, formato_archivo, hash_archivo, fecha_emision, fecha_vencimiento, es_confidencial, requiere_notificacion, usuario_creador_id, fecha_creacion, ultima_modificacion, activo

- tramite:
  - tramite_id, tipo_tramite_id, usuario_solicitante_id, numero_tramite, asunto, descripcion, estado_actual_id, porcentaje_avance, prioridad, fecha_solicitud, fecha_estimada, fecha_finalizacion, asignado_id, documento_resultante_id, observaciones, archivos_adjuntos

## Requisitos / Notas

- Base de datos: `documents_db` (ver `DOCKER-COMPOSE.yml` puerto 3308)
- Autenticación: proteger endpoints con middleware `auth` y autorizar por `rol`/`permisos` (ver `auth` DB)
- Notificaciones: cuando `requiere_notificacion` esté activado, se debe emitir evento hacia `notifications-service` para crear una notificación.

## Siguientes pasos

1. Implementar rutas y controladores siguiendo los endpoints sugeridos.
2. Implementar validaciones y control de permisos.
3. Añadir endpoints para plantillas y reportes si son necesarios.
