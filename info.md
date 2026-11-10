# Sistema Integral de Monitoreo y Seguimiento de Aulas Digitales

## 1. Descripci¢n general del proyecto

El proyecto consiste en desarrollar una plataforma web para **automatizar, gestionar y supervisar el proceso de monitoreo de las aulas digitales universitarias**, permitiendo evaluar el cumplimiento de las actividades acad‚micas, recursos educativos y responsabilidades docentes durante cada semestre acad‚mico.

El sistema integrar  mecanismos de evaluaci¢n autom tica y manual, permitiendo que los revisores analicen las aulas digitales de Moodle, registren calificaciones, identifiquen incumplimientos, formulen observaciones y realicen un seguimiento continuo de las acciones correctivas implementadas por los docentes.

La plataforma estar  orientada a una gesti¢n acad‚mica organizada, transparente y auditable, conservando el historial de todas las revisiones, modificaciones, evidencias y resultados obtenidos.

## 2. Objetivo general

Desarrollar un sistema web integral que optimice el monitoreo y seguimiento de las aulas digitales universitarias mediante la automatizaci¢n de evaluaciones, la gesti¢n configurable de criterios acad‚micos, el registro de observaciones y la verificaci¢n de su subsanaci¢n, garantizando la trazabilidad de los procesos y la mejora continua de la calidad educativa.

## 3. Funcionalidades principales

### 3.1. Gesti¢n acad‚mica

El sistema permitir  administrar la informaci¢n institucional necesaria para realizar los monitoreos:

- Sedes universitarias y programas de estudios.
- Semestres acad‚micos.
- Asignaturas, ciclos y secciones.
- Docentes, revisores y administradores.
- Cursos asociados a sus respectivas aulas digitales.
- Cantidad de estudiantes matriculados.
- Unidades did cticas y resultados de aprendizaje.

Las asignaturas podr n reutilizarse en diferentes semestres, conservando el historial independiente de cada periodo acad‚mico.

### 3.2. Gesti¢n de s¡labos y planificaci¢n acad‚mica

Cada curso contar  con un s¡labo asociado que ser  cargado durante su registro o configuraci¢n inicial.

El sistema permitir  gestionar las unidades did cticas, resultados de aprendizaje, contenidos semanales y planificaci¢n acad‚mica establecidos en el s¡labo.

Esta informaci¢n servir  como referencia para verificar que los recursos, actividades y contenidos publicados en Moodle correspondan al avance acad‚mico previsto.

Las actualizaciones de los s¡labos ser n versionadas, conservando el documento anterior, la fecha de modificaci¢n y el responsable del cambio.

### 3.3. Administraci¢n din mica de criterios de evaluaci¢n

El administrador podr  crear, editar, organizar, activar y desactivar los criterios utilizados durante las evaluaciones.

Cada criterio podr  tener:

- C¢digo, nombre y descripci¢n.
- Categor¡a de evaluaci¢n.
- Tipo de respuesta o escala de calificaci¢n.
- Peso o ponderaci¢n, cuando corresponda.
- Modalidad de verificaci¢n: autom tica, manual o mixta.
- Etapas de revisi¢n en las que deber  evaluarse.
- Condiciones de cumplimiento y evidencias requeridas.

El sistema incluir  inicialmente los nueve criterios del formulario institucional de monitoreo, pero permitir  agregar nuevas preguntas y actualizar los instrumentos de evaluaci¢n sin afectar las revisiones hist¢ricas.

### 3.4. Planificaci¢n de revisiones por etapas

El administrador podr  configurar las etapas de evaluaci¢n correspondientes a cada semestre acad‚mico.

Por ejemplo:

**Primera revisi¢n:** semanas 1 a 6. Se evaluar  la configuraci¢n inicial del aula, publicaci¢n del s¡labo, bienvenida, lineamientos institucionales y recursos correspondientes a las primeras semanas.

**Segunda revisi¢n:** semanas 7 a 12. Se evaluar n los contenidos y actividades correspondientes al nuevo periodo, adem s de verificar la subsanaci¢n de las observaciones registradas en la primera revisi¢n.

**Tercera revisi¢n:** semanas 13 a 17. Se comprobar  el cumplimiento de las actividades finales, retroalimentaci¢n acad‚mica y resoluci¢n de las observaciones pendientes.

Los rangos, cantidades de revisiones y criterios ser n completamente configurables.

Los criterios que corresponden exclusivamente al inicio del semestre no ser n evaluados nuevamente de manera innecesaria. En las revisiones posteriores £nicamente se comprobar  la subsanaci¢n de las observaciones pendientes relacionadas con dichos criterios.

### 3.5. Monitoreo automatizado de Moodle

El sistema permitir  obtener informaci¢n de las aulas digitales mediante mecanismos de acceso autorizados, con el prop¢sito de identificar y analizar:

- Publicaci¢n del s¡labo y documentos institucionales.
- Recursos educativos en PDF, Word, PowerPoint y otros formatos.
- Lecturas complementarias.
- Videos y herramientas TIC.
- Tareas, cuestionarios, foros y wikis.
- Organizaci¢n de materiales por semana.
- Evidencias de retroalimentaci¢n y solucionarios.

La automatizaci¢n generar  resultados preliminares, identificando evidencias, posibles incumplimientos y criterios que requieren validaci¢n humana.

La evaluaci¢n considerar  las semanas correspondientes a cada etapa y evitar  calificar como incumplimientos las semanas que todav¡a no deban evaluarse.

### 3.6. Evaluaci¢n manual y validaci¢n del revisor

Los revisores podr n intervenir en cualquier evaluaci¢n cuando la automatizaci¢n no disponga de informaci¢n suficiente o cuando sea necesaria una valoraci¢n acad‚mica.

Podr n asignar o modificar calificaciones, incorporar comentarios, adjuntar evidencias y justificar sus decisiones.

El sistema distinguir  los resultados obtenidos autom ticamente de aquellos validados manualmente, manteniendo un historial de los cambios efectuados.

### 3.7. Registro y seguimiento de observaciones

Cada revisi¢n permitir  registrar observaciones espec¡ficas asociadas a un curso, docente, semana y criterio evaluado.

Las observaciones mantendr n un estado de seguimiento:

- Pendiente de subsanaci¢n.
- En proceso.
- Parcialmente subsanada.
- Subsanada.
- No subsanada.

Durante las revisiones posteriores, el revisor podr  consultar las observaciones anteriores, verificar las acciones correctivas del docente y registrar nuevas evidencias.

Las observaciones subsanadas permanecer n en el historial del sistema, permitiendo conocer su origen, evoluci¢n y resoluci¢n.

### 3.8. Historial acad‚mico y auditor¡a

El sistema contar  con mecanismos de trazabilidad para registrar las operaciones relevantes realizadas por los usuarios.

Se conservar n los historiales de:

- Creaci¢n y modificaci¢n de registros acad‚micos.
- Versiones de cursos y s¡labos por semestre.
- Configuraci¢n de criterios e instrumentos de evaluaci¢n.
- Calificaciones originales y modificaciones posteriores.
- Resultados autom ticos y validaciones manuales.
- Observaciones y acciones de subsanaci¢n.
- Apertura, ejecuci¢n y cierre de revisiones.
- Usuarios responsables y fechas de cada operaci¢n.

Las revisiones finalizadas conservar n sus resultados y evidencias originales, garantizando la integridad del historial institucional.

### 3.9. Panel de control e indicadores

La plataforma incluir  un dashboard administrativo para visualizar el estado general del monitoreo acad‚mico.

Permitir  consultar indicadores como:

- Total de cursos registrados y evaluados.
- Cursos pendientes de revisi¢n.
- Nivel de cumplimiento por docente.
- Cumplimiento por sede, programa y semestre.
- Observaciones pendientes y subsanadas.
- Evoluci¢n del cumplimiento entre revisiones.
- Criterios con mayor frecuencia de incumplimiento.

Los indicadores facilitar n la identificaci¢n de oportunidades de mejora y el seguimiento de los compromisos docentes.

### 3.10. Generaci¢n de informes

El sistema permitir  generar informes individuales y consolidados por curso, docente, sede, programa, semestre y etapa de evaluaci¢n.

Los reportes contendr n calificaciones, evidencias encontradas, observaciones formuladas, subsanaciones verificadas y resultados del monitoreo.

Se habilitar  la exportaci¢n a Excel y PDF, facilitando la elaboraci¢n de informes institucionales y la recopilaci¢n de evidencias para los procesos de acreditaci¢n y aseguramiento de la calidad educativa.

## 4. Roles del sistema

**Administrador:** gestiona la informaci¢n acad‚mica, usuarios, criterios de evaluaci¢n, planificaci¢n de revisiones, configuraciones institucionales y reportes generales.

**Revisor acad‚mico:** ejecuta las evaluaciones, verifica los resultados autom ticos, registra calificaciones manuales, formula observaciones y valida las subsanaciones.

**Docente:** en una etapa de implementaci¢n que habilite su participaci¢n, podr  consultar sus resultados, revisar observaciones y registrar evidencias de subsanaci¢n.

Los permisos estar n definidos seg£n las responsabilidades de cada rol.

## 5. Tecnolog¡as propuestas

El sistema se desarrollar  utilizando:

- **Laravel:** l¢gica de negocio, autenticaci¢n, evaluaci¢n, auditor¡a y generaci¢n de reportes.
- **React con Inertia.js:** interfaz web administrativa, din mica y adaptable.
- **MySQL:** almacenamiento de la informaci¢n acad‚mica, evaluaciones, evidencias y registros hist¢ricos.
- **Apache sobre Ubuntu:** alojamiento y publicaci¢n de la aplicaci¢n.
- **Integraci¢n con Moodle:** consulta autorizada de los contenidos y actividades de las aulas digitales.

La aplicaci¢n estar  preparada para funcionar mediante una ruta p£blica del servidor institucional, por ejemplo:

`http://IP_PUBLICA:8080/sistema-revision/`

Para su funcionamiento en producci¢n se implementar  acceso seguro mediante HTTPS y controles de autorizaci¢n.

## 6. Resultado esperado

Se espera disponer de una plataforma que permita transformar el monitoreo tradicional de aulas digitales en un proceso sistem tico, automatizado y continuo.

El sistema reducir  el trabajo repetitivo de los revisores, facilitar  la identificaci¢n de incumplimientos, permitir  verificar oportunamente las acciones correctivas de los docentes y proporcionar  informaci¢n confiable para la toma de decisiones acad‚micas.

Asimismo, contribuir  al fortalecimiento de los mecanismos de supervisi¢n, seguimiento docente, acreditaci¢n y mejora continua de la calidad educativa.

**En esencia, el sistema permitir  conocer qu‚ se evalu¢, cu ndo se evalu¢, qu‚ incumplimientos se identificaron, qu‚ acciones correctivas se realizaron y cu l fue el resultado final de cada revisi¢n, conservando toda la evidencia y trazabilidad del proceso.**
