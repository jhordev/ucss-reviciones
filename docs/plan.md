# Plan de implementación — Sistema de Monitoreo de Aulas Digitales (UCSS)

> Documento vivo. Fuente del objetivo: `info.md`. Actualizar el estado de cada fase al avanzar.
> Las guías para agentes están resumidas en `.ai/guidelines/proyecto.md` (se incluyen en `AGENTS.md`).

## 1. Stack y convenciones

- Laravel 13 · PHP 8.4 · Inertia v3 + React 19 · Tailwind 4 · Fortify · Wayfinder · Pest 5 · MySQL 8 (`db_ucss_revisiones`).
- **Código en inglés** (tablas, modelos, rutas, variables). **Interfaz en español.**
- Enums PHP respaldados por string para estados, roles y tipos (`app/Enums`).
- Validación en Form Requests; autorización con Policies; rutas con nombre + Wayfinder en el frontend.
- Sin dependencias nuevas sin aprobación del usuario.
- Cada fase incluye tests de Pest (feature) para permisos y reglas de negocio.

## 2. Roles y seguridad

| Rol               | Enum       | Alcance                                                                                |
| ----------------- | ---------- | -------------------------------------------------------------------------------------- |
| Administrador     | `admin`    | Todo: gestión académica, usuarios, criterios, etapas, reportes, auditoría.             |
| Revisor académico | `reviewer` | Ejecuta revisiones de las aulas de sus sedes, califica, observa, verifica subsanaciones. |
| Docente           | `teacher`  | (Fase posterior) consulta sus resultados y registra evidencias de subsanación.         |

- Columna `role` + `is_active` en `users`; Gates/Policies por recurso; middleware `role:admin`.
- Sin registro público (los usuarios los crea el administrador). Usuarios inactivos no pueden iniciar sesión.
- Login con throttle (Fortify), 2FA disponible, contraseñas hasheadas, uploads validados y guardados en disco privado (`local`) servidos por ruta autorizada.
- Seeder: usuario administrador con credenciales tomadas de `.env` (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`).

## 3. Modelo de datos

### Gestión académica

- `programs` (programas de estudio): code, name, is_active. Se registran primero.
- `campuses` (sedes): code, name, is_active. Al crear/editar una sede se seleccionan los programas que se dictan en ella.
- `campus_program` (pivot): campus_id, program_id. Un curso solo puede usar un programa ofrecido en su sede.
- `campus_user` (pivot): campus_id, user_id. Revisores asignados a la sede; revisan todas sus aulas.
- `academic_periods` (semestres): code (`2026-I`), name, starts_on, ends_on, total_weeks (17), status (`planned|active|closed`).
- `subjects` (asignaturas reutilizables): program_id, code, name, cycle, credits, is_active.
- `teachers` (docentes; pueden no tener cuenta): user_id nullable, document_number, first_name, last_name, email, phone, is_active.
- `courses` (aula digital = asignatura en un semestre): academic_period_id, subject_id, campus_id, program_id, teacher_id, section, enrolled_students, moodle_course_id, moodle_url. Único: (period, subject, campus, section).

### Sílabos y planificación

- `syllabi`: course_id, version, file_path, original_name, notes, uploaded_by, is_current. Cada actualización crea una versión nueva; la anterior se conserva.
- `learning_units` (unidades didácticas): syllabus_id, number, name, learning_outcome, start_week, end_week.
- `weekly_contents`: syllabus_id, learning_unit_id, week_number, topic, planned_activities, expected_resources.

### Criterios e instrumentos (reemplaza al Google Form)

- `rating_scales` (escalas reutilizables): name, description, is_active.
- `rating_scale_options`: rating_scale_id, label, value, sort_order. Escala inicial **Frecuencia**: Nunca 0 · Casi nunca 1 · A veces 2 · Casi siempre 3 · Siempre 4. El % de cumplimiento de un criterio = valor / valor máximo.
- `criterion_categories`: code, name, sort_order (ej. `2.1 Actividades y recursos del aula digital`).
- `criteria`: criterion_category_id, rating_scale_id, code, name, description, weight (default 1), verification_mode (`automatic|manual|mixed`), compliance_conditions, required_evidence, is_required, sort_order, is_active. Soft deletes.
- El administrador puede crear nuevas preguntas, escalas y categorías sin afectar revisiones anteriores.
- Las revisiones guardan una **copia (snapshot)** del criterio (código, nombre, peso, escala), así editar criterios no altera revisiones históricas.

### Planificación por etapas

- `review_stages`: academic_period_id, number, name, start_week, end_week, opens_on, closes_on.
- `criterion_review_stage` (pivot): qué criterios se evalúan por completo en cada etapa. Los criterios fuera de la etapa solo se revisan vía seguimiento de observaciones pendientes.

### Revisiones

- `reviews`: course_id, review_stage_id, reviewer_id (par observador), learning_unit_id (nullable), learning_unit_name, learning_outcome, reviewed_at (fecha y hora), enrolled_students (copia), general_observation (observaciones para el docente, obligatoria al cerrar), status (`pending|in_progress|completed`), started_at, completed_at, score, compliance_percentage. Único: (course, stage). Una revisión `completed` queda inmutable.
- Cada revisión permite **adjuntar uno o más archivos** (evidencias a nivel de revisión, ej. capturas o informe firmado).
- `review_items`: review_id, criterion_id + snapshot, automatic_value, automatic_details (json), manual_value, final_value, source (`automatic|manual|validated`), comment, justification, evaluated_by, evaluated_at.
- `evidences` (polimórfica: review, review_item, observation, follow-up): type (`file|link|moodle_resource|note`), file_path, original_name, url, description, week_number, uploaded_by.

### Observaciones

- `observations`: course_id, review_id (origen), criterion_id, week_number, description, status (`pending|in_progress|partially_resolved|resolved|not_resolved`), created_by, resolved_at, resolved_in_review_id.
- `observation_follow_ups`: observation_id, review_id, previous_status, new_status, comment, verified_by.

### Auditoría e integración

- `audit_logs`: user_id, event, auditable_type/id, old_values, new_values (json), ip_address, user_agent, created_at. Trait `Auditable` en los modelos relevantes.
- `moodle_sync_runs` (fase Moodle): course_id, review_id, status, started_at, finished_at, summary (json), error.

## 4. Fases

| #   | Fase              | Contenido                                                                                       | Estado                     |
| --- | ----------------- | ----------------------------------------------------------------------------------------------- | -------------------------- |
| 0   | Base              | Plan, roles, enums, policies, middleware, auditoría base, navegación lateral, seeder admin      | ✅ Completada (2026-10-29) |
| 1   | Gestión académica | CRUD sedes, programas, semestres, asignaturas, docentes, usuarios, cursos                       | ✅ Completada (2026-10-29) |
| 2   | Sílabos           | Carga versionada, unidades didácticas, contenidos semanales                                     | ✅ Completada (2026-10-29) |
| 3   | Criterios         | CRUD categorías y criterios, activar/desactivar, orden, seed de los 9 criterios institucionales | ✅ Completada (2026-10-29) |
| 4   | Etapas            | Etapas por semestre y criterios por etapa (plantilla 1–6, 7–12, 13–17)                          | ✅ Completada (2026-10-29) |
| 5   | Revisiones        | Abrir, calificar, comentar, adjuntar evidencias, cerrar; cálculo de cumplimiento                | ✅ Completada (2026-10-29) |
| 6   | Observaciones     | Registro, seguimiento entre etapas, historial de estados                                        | ✅ Completada (2026-10-29) |
| 7   | Dashboard         | Indicadores por docente, sede, programa, semestre, etapa y criterio                             | ✅ Completada (2026-10-29) |
| 8   | Informes          | Individuales y consolidados; exportación Excel/PDF (requiere aprobar paquetes)                  | ✅ Completada (2026-10-29) |
| 9   | Moodle            | Cliente Web Services, sincronización por curso/etapa, resultados preliminares                   | ✅ Completada (2026-10-29) |
| 10  | Docente           | Portal del docente: resultados, observaciones, evidencias de subsanación                        | Pendiente                  |
| 11  | Despliegue        | Apache/Ubuntu en subruta `/sistema-revision/`, HTTPS, cron del programador de tareas            | Pendiente                  |

> Nota (2026-10-29): las migraciones de TODO el modelo de datos (fases 0–6) ya están creadas y aplicadas; los seeders cargan admin, catálogo 2026-II, escala Frecuencia y los 9 criterios.

## 5. Instrumento institucional inicial (seed)

Fuente: `Monitoreo de Aulas Digitales – Semestre Académico 2026-II.pdf`. Escala: Frecuencia (5 niveles).

| Categoría                                                         | Código               | Criterio                                                                                                                                                                  | Etapas sugeridas |
| ----------------------------------------------------------------- | -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| 2.1 Actividades y recursos del aula digital                       | R1                   | Publica la bienvenida a los estudiantes y presenta la asignatura.                                                                                                         | 1                |
| 2.1                                                               | R2                   | Publica el sílabo.                                                                                                                                                        | 1                |
| 2.1                                                               | R3                   | Publica los lineamientos sobre las estrategias pedagógicas y didácticas.                                                                                                  | 1                |
| 2.1                                                               | R4                   | Publica los lineamientos para la evaluación de los estudiantes.                                                                                                           | 1                |
| 2.2 Calidad de los contenidos de recursos y actividades del curso | C1 Contenido         | Publica el contenido del tema semanal de acuerdo al avance silábico en el formato del semestre en forma puntual (ppt, Word, pdf, entre otros).                            | 1, 2, 3          |
| 2.2                                                               | C2 Lecturas          | Agrega las lecturas adicionales sugeridas según los contenidos de la semana.                                                                                              | 1, 2, 3          |
| 2.2                                                               | C3 Videos/TIC        | Los contenidos interactivos (videos u otras herramientas TIC) están relacionados al tema de cada semana y dirigidos a alcanzar los resultados de aprendizaje u objetivos. | 1, 2, 3          |
| 2.2                                                               | C4 Actividades       | Las tareas y actividades encomendadas (tareas, cuestionarios, foros o wikis) son claras y dirigidas a alcanzar los resultados de aprendizaje u objetivos.                 | 1, 2, 3          |
| 2.2                                                               | C5 Retroalimentación | Publica el solucionario de los exámenes y realiza la retroalimentación a las actividades encomendadas.                                                                    | 2, 3             |

Datos generales que captura cada revisión (sección I del formulario): programa, sede, semestre, asignatura, unidad didáctica, resultado de aprendizaje, ciclo, sección, fecha, hora, docente, par observador, total de matriculados, observaciones para el docente.

Catálogo inicial: programas Ingeniería de Sistemas e Ingeniería Informática; sede Nueva Cajamarca; semestre 2026-II.

## 6. Reglas de negocio clave

1. Una asignatura se reutiliza entre semestres; el curso (aula) es por semestre y conserva su historial.
2. Un criterio solo se califica en las etapas asignadas; las semanas aún no alcanzadas no cuentan como incumplimiento.
3. En etapas posteriores, las observaciones pendientes de etapas anteriores aparecen para verificar su subsanación.
4. Resultados automáticos y manuales se distinguen (`source`); todo cambio de calificación queda auditado.
5. Revisiones cerradas no se editan; correcciones posteriores requieren reapertura auditada por un administrador.
6. Los sílabos se versionan: nunca se sobrescribe ni elimina un archivo anterior.

## 7. Decisiones tomadas (2026-10-29)

- Administrador por defecto: `Administrador` / `admin@ucss.edu.pe`, contraseña en `ADMIN_PASSWORD` del `.env`.
- Sedes y programas: relación muchos a muchos (se eligen los programas al crear la sede).
- Aprobados para la fase 8: `maatwebsite/excel` y `barryvdh/laravel-dompdf`.
- Roles sin paquetes: columna `role` + Policies.
- Cada revisión admite archivos adjuntos.
- Interfaz y mensajes del sistema en español (`APP_LOCALE=es`, `lang/es`), zona horaria `America/Lima`. La raíz `/` redirige al login o al panel.
- Sílabos (fase 2): cada carga crea una versión nueva; las unidades y contenidos semanales de la versión vigente se copian a la nueva. Solo se edita la versión vigente. Archivos en disco privado; descarga permitida a administrador, revisor asignado y docente del aula (`CoursePolicy@view`).
- Criterios (fase 3): eliminar un criterio es borrado lógico (`SoftDeletes`) y lo quita de todas las etapas; su código no se puede reutilizar. Una escala o categoría con criterios no se elimina. Solo las escalas activas se asignan a criterios nuevos. El orden se cambia con subir/bajar dentro de la categoría.
- Etapas (fase 4): se gestionan desde Semestres → Etapas. Las semanas de las etapas no se cruzan y las fechas quedan dentro del semestre. "Generar etapas sugeridas" crea 3 etapas que dividen las semanas (17 → 1–6, 7–12, 13–17) y copia los criterios por número de etapa del semestre anterior más reciente; si no hay, asigna todos los criterios activos. Los cambios de la matriz criterio × etapa quedan en `audit_logs` (`criteria_synced`). Una etapa con revisiones no se elimina.
- Revisiones (fase 5): menú "Revisiones" para administrador y revisor (`perform-reviews`); el revisor solo ve sus aulas. Abrir la revisión (`App\Actions\Reviews\OpenReview`) copia los criterios activos de la etapa con su escala (snapshot) y propone la unidad didáctica del sílabo que cubre la etapa. Cumplimiento = Σ(peso × valor) / Σ(peso × valor máximo) de los criterios calificados. Para cerrar se exigen los criterios obligatorios calificados, fecha/hora y observaciones para el docente; cerrada es inmutable (`ReviewPolicy`). Solo el administrador reabre, con motivo auditado (`reopened`). Evidencias (archivo o enlace) en `storage/app/private/reviews/{id}`, descargables solo por quien puede ver la revisión. Los revisores solo abren etapas dentro de sus fechas; el administrador siempre.
- Observaciones (fase 6): se registran en la ficha de la revisión (criterio de la revisión opcional, semana, descripción) mientras está abierta; se editan o eliminan solo si aún no tienen seguimiento. La revisión de una etapa posterior del mismo curso lista las observaciones abiertas de etapas anteriores (`Review::observationsToVerify`) y exige registrar su seguimiento para cerrarse. Cada seguimiento guarda estado anterior → nuevo, comentario (obligatorio si no queda subsanada) y verificador en `observation_follow_ups`; repetirlo en la misma revisión corrige el registro. "Subsanada" fija `resolved_at` y `resolved_in_review_id`; "No subsanada" sigue abierta para la etapa siguiente. Menú "Observaciones" con filtros por semestre, estado y sede (el revisor ve solo sus aulas).
- Generación automática de revisiones (2026-10-29): cada etapa exige fecha de apertura y de cierre (la plantilla las calcula: primer día de su primera semana → último día de su última semana). La tarea `reviews:generate` corre a diario a las 00:10 (America/Lima) y crea una revisión **Pendiente** por aula para cada etapa cuya apertura llegó, en semestres no cerrados y con criterios asignados (`App\Actions\Reviews\GenerateStageReviews`). Los criterios se copian cuando el revisor pulsa **Comenzar** (`OpenReview`), no al generarse. El revisor solo puede comenzar dentro de las fechas de la etapa; después del cierre la revisión pendiente figura como **Vencida** (solo el administrador puede iniciarla). El administrador puede adelantar la generación con "Generar revisiones ahora". Si cambia el revisor de un aula, sus revisiones pendientes pasan al nuevo revisor; las ya iniciadas no.
- Despliegue: en el servidor se debe agregar al cron `* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1` para que corra la generación diaria.
- Panel de control (fase 7, `DashboardController`): filtros por semestre (y sede/programa para el administrador). El administrador ve todas las aulas; el revisor solo las suyas; el docente aún no tiene indicadores (fase 10). Indicadores: cumplimiento promedio, avance de revisiones, vencidas, observaciones por verificar; avance por etapa (finalizadas, en proceso, pendientes, vencidas); revisiones por hacer; cumplimiento por sede y programa; criterios con menor cumplimiento (calificación / máximo de la escala copiada); evolución por docente entre etapas; avance por revisor. Los promedios de cumplimiento usan solo revisiones cerradas. Meta de referencia 80 % (verde ≥ 80, ámbar 60–79, rojo < 60). Gráficos sin dependencias nuevas (barras HTML con la paleta de referencia).
- Informes (fase 8, paquetes `barryvdh/laravel-dompdf` 3.1 y `maatwebsite/excel` 4.0): (1) **Informe para el docente**, un PDF por revisión (`reviews.report`), con datos generales, resumen (cumplimiento y cantidad de criterios que cumple / cumple parcialmente / no cumple), resultado por criterio con comentario, aspectos a mejorar, observaciones a subsanar, seguimiento de observaciones anteriores, observaciones para el docente, evidencias y firmas; si la revisión sigue en proceso sale como BORRADOR. Clasificación (`ReviewItem::complianceLevel`): máximo de la escala = Cumple, mínimo = No cumple, intermedio = Cumple parcialmente. (2) **Análisis en Excel**: libro con hojas Revisiones, Calificaciones (una fila por criterio calificado), Observaciones, Docentes y Criterios. (3) **Consolidado en PDF** (horizontal) con los mismos indicadores del panel (`App\Actions\Reports\BuildMonitoringSummary`, compartido con el panel) y el detalle por aula. Pantalla "Informes" con filtros por semestre, etapa, sede y programa; el revisor solo obtiene sus aulas.
- Moodle (fase 9): Moodle institucional en `https://auladigital.ucss.edu.pe` (servicio REST habilitado, verificado). Configuración en `.env`: `MOODLE_URL`, `MOODLE_TOKEN` (token de un usuario de servicio con lectura de cursos; nunca en el código). Cada criterio puede tener una **verificación en Moodle** (`criteria.moodle_check`): bienvenida, sílabo, lineamientos pedagógicos, lineamientos de evaluación (búsqueda en el aula), y contenido, lecturas, videos/TIC, actividades y retroalimentación (semana por semana). En la ficha de la revisión, "Analizar aula en Moodle" lee `core_course_get_contents` del curso (ID del aula o `?id=` de su enlace), considera solo recursos visibles y solo las semanas ya alcanzadas de la etapa (las secciones "Semana N" o numeradas son las semanas; la 0 es la general) y guarda `automatic_value` + detalle (semanas encontradas/faltantes, recursos). El valor se ajusta a la opción más cercana de la escala (en empate, la menor). Criterios automáticos: se califican solos salvo que el revisor ya los haya calificado; mixtos y manuales: solo sugerencia (preseleccionada) que el revisor confirma; si elige otro valor debe justificarlo. Fallos de conexión o del servidor se reintentan hasta 3 veces y luego la ejecución se detiene y se informa; errores de Moodle (token inválido, curso inexistente) no se reintentan. Cada ejecución queda en `moodle_sync_runs`. Comando `php artisan moodle:check {curso?}` para probar el token.
- Moodle con la cuenta del revisor (2026-10-29): el Moodle de la UCSS tiene habilitado el servicio de la app móvil (`enablemobilewebservice`). En la ficha de la revisión el revisor pulsa "Conectar mi cuenta de Moodle" e ingresa su usuario y contraseña del Aula Digital; el sistema los envía solo a `/login/token.php` (servicio `moodle_mobile_app`) y guarda únicamente la llave que devuelve Moodle, cifrada en `users.moodle_token` (oculta y excluida de la auditoría); la contraseña nunca se guarda ni se registra. El análisis usa esa llave (permisos del propio revisor) y, si no hay, el `MOODLE_TOKEN` institucional opcional. Además del contenido del aula, lee el nombre del curso, los docentes y la cantidad de estudiantes matriculados (`core_enrol_get_enrolled_users`; de los estudiantes solo se guarda el conteo) y actualiza "Total de matriculados" de la revisión. Tras 3 inicios de sesión fallidos se detiene 15 minutos y lo informa (evita bloquear la cuenta de Moodle). Si la llave vence, se desconecta y se pide volver a conectar.
- Revisores por sede (2026-11-02): el administrador ya no asigna un revisor a cada aula; en **Sedes → Editar** marca los revisores de la sede (`campus_user`, cambio auditado como `reviewers_synced`). Cada revisor ve y trabaja todas las aulas de sus sedes (`Course::reviewableBy`, `CoursePolicy`, `ReviewPolicy`). Una sede puede tener varios revisores: comparten **una sola revisión por aula y etapa** y el avance de cualquiera queda guardado para todos. El par observador (`reviews.reviewer_id`) es quien pulsa **Comenzar**; las revisiones generadas quedan sin revisor hasta entonces. Se eliminó `courses.reviewer_id`; la migración pasó las asignaciones existentes a la sede del aula. El panel y el consolidado muestran el avance por sede y sus revisores.
- Excel en formato del formulario (2026-11-02): Informes → "Respuestas en formato del formulario" (`reports.responses`, `BuildFormResponseRows`) exporta una fila por revisión **finalizada** con las mismas columnas y orden del Google Form (marca temporal = cierre, correo y nombre del par observador, puntuación "obtenido / máximo" ponderada, datos generales, respuesta de R1–R4 y C1–C5 con la etiqueta de la escala, observaciones para el docente y semestre). Criterios que no están en el formulario se agregan al final. Filtro "Par observador" (el administrador ve todos; el revisor, los de sus sedes) y botón de exportación por revisor en Usuarios.
- Importación y exportación en Excel (2026-11-02): **Aulas digitales → Importar Excel** (`admin.courses.import`, `App\Actions\Courses\ImportCourses`) con plantilla descargable (`admin.courses.import-template`: hojas Aulas, Instrucciones y Códigos). Columnas: Semestre*, Sede* (código o nombre), Programa* (código o nombre, debe dictarse en la sede), Código asignatura*, Asignatura, Ciclo, Créditos, Sección*, DNI docente, Apellidos/Nombres/Correo docente, Matriculados, ID Moodle, Enlace del aula. Se validan todas las filas antes de guardar: si alguna falla no se importa nada y se informa cada error con su número de fila. Un aula existente (semestre + asignatura + sede + sección) se actualiza; las celdas opcionales vacías conservan el valor actual. Asignaturas y docentes que no existen se registran con los datos de la fila. **Exportar Excel** en Aulas (mismas columnas que la plantilla, reimportable, más los revisores de la sede), Docentes y Asignaturas, respetando los filtros de cada lista. Solo el administrador (`manage-academic`).
- Importación de docentes y asignaturas (2026-11-02): **Docentes → Importar Excel** (`admin.teachers.import`, `App\Actions\Imports\ImportTeachers`; columnas DNI*, Apellidos*, Nombres*, Correo, Teléfono, Estado) identifica al docente por DNI; **Asignaturas → Importar Excel** (`admin.subjects.import`, `ImportSubjects`; columnas Programa* (código o nombre), Código*, Asignatura*, Ciclo*, Créditos, Estado) identifica la asignatura por programa + código. Ambas tienen plantilla descargable, crean o actualizan, conservan los valores actuales cuando una celda opcional está vacía, aceptan Estado Activo/Inactivo (vacío = activo si es nuevo) y no guardan nada si alguna fila falla. Lo que se exporta de Docentes y Asignaturas usa las mismas columnas, así que se puede editar y volver a importar. Lectura común de las plantillas en `App\Actions\Imports\SpreadsheetReader`; la importación de aulas se movió a `App\Actions\Imports\ImportCourses`.
