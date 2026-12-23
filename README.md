# Basic Event Calendar

Show upcoming events or a monthly calendar with registration links.

[Carlos Martínez Romero](https://carlosmr.com) · GPL-2.0-or-later · WordPress 6.0+ · PHP 7.4+

## Uso

Eventos → Añadir. Define fecha y hora según la zona de la web. Usa `[cmr_events]` para la agenda o `[cmr_events view="month"]` para el mes.

Instala el ZIP individual desde Plugins → Añadir plugin → Subir plugin. Para usar el código fuente, copia la carpeta del plugin en `wp-content/plugins/basic-event-calendar/`. No requiere compilación. Prueba primero en una web aislada.

## Usage and limitations

Use [cmr_events view="month"] for a Monday-first month grid. Default is upcoming sessions. One entry per session, in site time. Change status to draft to remove a date. Duplicate via the row action. No ticketing. Use [cmr_events] on a page. Optional topic (taxonomy slug) and limit (1–50, default 12).

## Distribución

La versión 1.0.0 contiene el plugin y catálogos de español. El dominio de traducción es **basic-event-calendar**. El ZIP instalable debe tener una única carpeta raíz con ese nombre y excluir los archivos de desarrollo de .distignore. Conserva los archivos de licencia y las traducciones. Consulta [readme.txt](readme.txt) para los requisitos y el historial.

## Verificación

Comprueba activación y desactivación por separado, acceso con perfiles diferentes, traducciones y comportamiento con el tema activo. Repite Plugin Check con cada versión. No utilices datos reales para los ejemplos.
