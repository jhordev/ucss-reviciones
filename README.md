<div align="center">

<img src="public/icono_logo.png" alt="UCSS" width="110" />

# Sistema de Monitoreo de Aulas Digitales

**Universidad Católica Sedes Sapientiae**

Plataforma institucional para planificar, ejecutar y dar seguimiento a las revisiones de las aulas virtuales por semestre académico.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![Inertia](https://img.shields.io/badge/Inertia-v3-9553E9)
![Tailwind](https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Tests](https://img.shields.io/badge/Tests-Pest-F28D1A)

</div>

---

## Descripción

El sistema centraliza el monitoreo de calidad de las aulas digitales: gestión académica, sílabos versionados, instrumento de evaluación por criterios, revisiones por etapas, observaciones con seguimiento, indicadores e informes. Su objetivo funcional está descrito en [`info.md`](info.md) y el plan de implementación en [`docs/plan.md`](docs/plan.md).

## Módulos

| Módulo | Qué permite |
| --- | --- |
| **Gestión académica** | Sedes, programas, semestres, asignaturas, docentes y cursos, con importación y exportación en Excel. |
| **Sílabos** | Carga versionada (nunca se sobrescribe un archivo anterior), unidades didácticas y contenidos semanales. |
| **Criterios y etapas** | Categorías, criterios, escalas de calificación y etapas por semestre. |
| **Revisiones** | Apertura, calificación, comentarios, evidencias y cierre, con cálculo de cumplimiento. |
| **Observaciones** | Registro, seguimiento entre etapas e historial de estados. |
| **Dashboard e informes** | Indicadores por docente, sede, programa, semestre, etapa y criterio; informes individuales y consolidados. |
| **Moodle** | Sincronización por curso y etapa con resultados preliminares. |
| **Auditoría** | Registro de cambios relevantes: calificaciones, observaciones, criterios y cierres. |

## Seguridad y reglas de negocio

- **Roles:** `admin`, `reviewer` y `teacher`. Cada acción protegida pasa por Policies o Gates.
- **Sin registro público:** las cuentas las crea el administrador; los usuarios inactivos no pueden ingresar.
- **Historial íntegro:** las revisiones guardan un snapshot del criterio evaluado y las revisiones cerradas son inmutables.
- **Archivos privados:** los archivos subidos van a un disco privado y se sirven por rutas autorizadas.
- **Cuentas protegidas a nivel de base de datos:** un trigger impide eliminar administradores o usuarios con revisiones registradas; solo se pueden desactivar.

## Tecnologías

Laravel 13 · PHP 8.4 · Inertia v3 · React 19 · TypeScript · Tailwind CSS 4 · Laravel Fortify · Laravel Wayfinder · MySQL 8 · Pest.

## Instalación

Requisitos: PHP 8.4, Composer, Node.js, npm y MySQL 8.

```bash
git clone <url-del-repositorio>
cd ucss-revisiones

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configura la base de datos y el administrador inicial en `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_ucss_revisiones
DB_USERNAME=root
DB_PASSWORD=

ADMIN_NAME="Administrador"
ADMIN_EMAIL=admin@ucss.edu.pe
ADMIN_PASSWORD=una-contraseña-segura

MOODLE_URL=https://auladigital.ucss.edu.pe
MOODLE_TOKEN=
```

Crea la base de datos `db_ucss_revisiones` y ejecuta:

```bash
php artisan migrate --seed
```

## Ejecución

```bash
composer run dev
```

Levanta el servidor, la cola, los logs y Vite. Luego abre `http://localhost:8000`.

## Calidad

```bash
php artisan test          # pruebas con Pest
composer lint             # formato con Pint
npm run types:check       # tipos de TypeScript
```

## Estructura

```
app/            Controladores, Policies, Actions, Enums y modelos
database/       Migraciones, factories y seeders
resources/js/   Páginas y componentes (Inertia + React)
routes/         Rutas por módulo (admin, reviews, settings)
docs/plan.md    Plan, modelo de datos y estado de las fases
info.md         Objetivo funcional
```

---

<div align="center">

Universidad Católica Sedes Sapientiae · Uso institucional

</div>
