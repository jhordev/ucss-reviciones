# Proyecto: Sistema de Monitoreo de Aulas Digitales (UCSS)

- Objetivo funcional: `info.md`. Plan, modelo de datos, fases y estado: `docs/plan.md`. Léelos antes de crear migraciones, modelos o pantallas, y actualiza el estado de la fase al terminarla.
- Código en inglés (tablas, modelos, rutas); interfaz y mensajes al usuario en español.
- Roles: `admin`, `reviewer`, `teacher` (enum `App\Enums\Role` en `users.role`). Toda acción protegida usa Policies o Gates; no basta con estar autenticado.
- Las revisiones guardan un snapshot del criterio evaluado; editar criterios nunca altera revisiones históricas. Las revisiones cerradas son inmutables.
- Los sílabos se versionan; nunca se sobrescribe un archivo anterior. Los archivos subidos van al disco privado y se sirven por rutas autorizadas.
- Los cambios relevantes (calificaciones, observaciones, criterios, cierres) se registran en `audit_logs`.
- No agregar dependencias de Composer o npm sin aprobación del usuario.
