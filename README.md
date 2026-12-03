# Manual Digital SKC

Guía de uso, con imágenes y paso a paso, de los paneles de SKC SuCasa Inmobiliaria para que cada funcionario aprenda a usar su panel sin depender de una capacitación:

- **Dashboard Comercial** (control de servicios comerciales).
- **Dashboard Administrativo** (control de servicios inmobiliarios).

Incluye un **control de versiones** (página *Novedades*) con cada función nueva, mejora o corrección de los paneles, por fecha y enlazada a la guía de la pantalla que cambió.

## Requisitos

- PHP 8.1 o superior. No usa base de datos ni Composer.
- Apache (el `.htaccess` bloquea las carpetas internas) u otro servidor que sirva `index.php`.

Para verlo en el equipo:

```bash
php -S 127.0.0.1:8790 -t .
```

y abrir `http://127.0.0.1:8790`.

## Estructura

```text
index.php              enrutador: inicio, app, guía, novedades y búsqueda
buscar.php             resultados del buscador en JSON (menú desplegable)
src/Manual.php         lee el contenido (JSON) y las capturas
src/Search.php         buscador sin tildes ni mayúsculas
views/                 plantillas HTML
assets/css, assets/js  estilos y comportamiento (sin dependencias)
assets/img/<app>/      capturas de pantalla de cada guía
content/<app>/         todo el texto del manual
```

## Cómo actualizar el manual

Todo el contenido es JSON en `content/`; no hace falta tocar código.

| Qué | Dónde |
| --- | --- |
| Nombre, descripción y orden del menú de una app | `content/<app>/app.json` (`grupos` → lista de *slugs*) |
| Una guía (pantalla) | `content/<app>/modulos/<slug>.json` |
| Novedades / versiones | `content/<app>/versiones.json` |
| Capturas | `assets/img/<app>/<slug>.jpg` y, si hay más, `<slug>-2.jpg`, `<slug>-3.jpg`… Un archivo `<slug>.txt` junto a la imagen se usa como pie de foto. |

**Slug:** el valor de `tab` (y `subtab`) de la URL del panel con guiones, por ejemplo `?tab=mis_tickets` → `mis-tickets`, `?tab=calendario&subtab=mine` → `calendario-mine`. Para ventanas que no tienen URL se usa un nombre descriptivo (`detalle-tarea`, `nuevo-caso`…).

Esquema de una guía:

```json
{
  "titulo": "Mis tareas",
  "icono": "assignment_ind",
  "ruta": "Actividades comerciales › Mi portafolio › Mis tareas",
  "url": "?tab=mis_tickets",
  "resumen": "Qué es y para qué sirve.",
  "quien": "Quién la usa y qué permiso necesita.",
  "pantalla": [{ "titulo": "Filtros", "texto": "Qué hace cada parte." }],
  "tareas": [{ "titulo": "Cómo…", "pasos": ["Paso 1", "Paso 2"], "nota": "opcional" }],
  "consejos": ["…"],
  "avisos": ["…"],
  "relacionados": ["otro-slug"]
}
```

`icono` es un nombre de [Material Symbols](https://fonts.google.com/icons). En los textos, `**texto**` se muestra en negrita.

Una novedad nueva se agrega al inicio de `versiones.json`:

```json
{ "fecha": "2026-12-03", "cambios": [
  { "tipo": "nuevo", "modulo": "mis-tickets", "titulo": "Frase corta", "texto": "Qué cambia para el usuario." }
] }
```

`tipo` es `nuevo`, `mejora` o `correccion`; `modulo` es el slug de la guía afectada (o vacío). Las guías que cambiaron en los últimos 7 días se marcan en el menú.

## Privacidad

Este repositorio es público. Las capturas se tomaron con los nombres, documentos, celulares, correos y direcciones de clientes y funcionarios difuminados, y los textos no incluyen datos internos (tablas, rutas del servidor, claves). Al agregar capturas nuevas, oculta esos datos antes de subirlas.
