# GestInc — Sistema de gestión de incidencias

Aplicación web para el registro, asignación y seguimiento de incidencias técnicas.
Proyecto final del Ciclo Formativo de Grado Superior en **Desarrollo de Aplicaciones Web (DAW)**, junio de 2026.

**Demo en funcionamiento:** [gestinc.page.gd](https://gestinc.page.gd/gestinc_web/login.php)

---

## Funcionalidades

- **Autenticación y sesiones** — registro, login, logout y cambio de contraseña. Contraseñas almacenadas cifradas con `bcrypt`.
- **Control de acceso por roles** — usuario, técnico y administrador. Cada rol accede únicamente a las secciones que le corresponden, con verificación de sesión (`auth.php`) en todas las páginas protegidas.
- **Alta de técnicos con aprobación** — los registros del dominio `@gestinc.com` quedan en estado pendiente hasta que un administrador los aprueba.
- **Gestión de incidencias (CRUD)** — creación, consulta, edición, cambio de estado y eliminación, con prioridad y número de ticket visible para el usuario.
- **Cuadrante de técnicos** — planificación con [FullCalendar](https://fullcalendar.io/) y arrastrar y soltar; los cambios se persisten en la base de datos mediante peticiones AJAX.
- **Comentarios y adjuntos** — hilo de comentarios por incidencia y subida de imágenes con validación de tipo y tamaño.
- **Dashboard** — estadísticas del estado de las incidencias en tiempo real.
- **Interfaz responsive** — adaptada a móvil mediante CSS y media queries.

## Tecnologías

| Capa | Tecnologías |
|---|---|
| Frontend | HTML5, CSS3 (responsive), JavaScript, FullCalendar |
| Backend | PHP (sesiones, lógica de negocio) |
| Base de datos | MySQL, acceso con **PDO y consultas preparadas** |
| Despliegue | Hosting externo (InfinityFree) |

## Modelo de datos

Tres tablas relacionadas por claves foráneas:

- **`usuarios`** — `id` (PK), nombre, email (único), rol, password (cifrada).
- **`incidencias`** — `id` (PK), título, descripción, estado, prioridad, fechas de creación / programada / cierre, archivo adjunto, ticket, `id_usuario` (FK, quién la crea) e `id_tecnico` (FK, quién la atiende).
- **`comentarios`** — `id` (PK), texto, fecha, `id_incidencia` (FK) e `id_usuario` (FK).

## Puesta en marcha en local

Requisitos: PHP, MySQL y un servidor web (por ejemplo XAMPP).

1. Clonar el repositorio en el directorio del servidor web (`htdocs` en XAMPP).
2. Crear una base de datos MySQL vacía.
3. Copiar la plantilla de configuración y rellenarla con tus datos:

   ```bash
   cp config/database.example.php config/database.php
   ```

4. Abrir `login.php` en el navegador.

> `config/database.php` está excluido del repositorio mediante `.gitignore`: las credenciales reales de la base de datos no se publican nunca.

## Presentación del proyecto

`presentacion_gestinc.html` es la presentación de defensa del proyecto, desarrollada desde cero en HTML, CSS y JavaScript en lugar de utilizar una herramienta de diapositivas convencional. Incluye un diagrama interactivo de la base de datos en SVG animado, navegación por teclado y gestos táctiles, y diseño responsive.

## Mejoras previstas

- Notificaciones por correo electrónico.
- Recuperación de contraseña mediante enlace enviado al email, en un entorno con correos verificados.

## Autoría

**Magdalena Cerrajero Díaz** — Proyecto Fin de Ciclo, DAW.
