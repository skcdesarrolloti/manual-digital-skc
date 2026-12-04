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
  "preguntas": [{ "pregunta": "¿Por qué no veo…?", "respuesta": "…" }],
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

## Sincronizar las novedades con las apps

Las novedades salen del historial de git de cada panel. El script lee los commits nuevos desde la última sincronización y los agrega como **borrador**:

```bash
php tools/sincronizar-novedades.php            # muestra lo que agregaría, sin escribir
php tools/sincronizar-novedades.php --aplicar  # lo agrega como borrador
```

Por defecto busca los repositorios junto a esta carpeta (`../control-servicios-comerciales` y `../control-servicios-inmobiliarios`); si están en otro lugar usa `--comercial=RUTA` e `--inmobiliario=RUTA`. Con `--app=comercial` sincroniza solo una app y con `--ayuda` muestra todas las opciones.

- `feat:` se vuelve **Nuevo**, `fix:` **Corrección** y lo demás **Mejora**. Se omiten `chore:`, `docs:`, `test:`, `build:`, `ci:` y los merges.
- Asocia cada cambio a la guía que toca usando su título, la pestaña de su URL, los archivos del commit y las frases de `content/<app>/palabras-clave.json`; si se equivoca seguido, agrega frases a ese archivo. Al final lista las guías que conviene revisar o volver a capturar.
- El último commit leído queda en `content/<app>/sincronizacion.json`, así nunca repite ni se salta cambios. Para volver a leer desde un commit: `--desde=HASH`.

Revisión antes de publicar (el texto del commit suele ser técnico):

1. Sirve el manual en tu equipo (`php -S 127.0.0.1:8790 -t .`) y abre `http://127.0.0.1:8790/index.php?p=novedades&borradores=1`. Los borradores solo se ven así, nunca en el servidor.
2. En `versiones.json` corrige `titulo` y `texto` en lenguaje del usuario, ajusta `modulo` si hace falta, borra las entradas que no le interesan al funcionario y quita `"borrador": true` de las que quedan.
3. Actualiza las guías y capturas que el script marcó, haz commit y sube.

## Privacidad

Este repositorio es público. Las capturas se tomaron con los nombres, documentos, celulares, correos y direcciones de clientes y funcionarios difuminados, y los textos no incluyen datos internos (tablas, rutas del servidor, claves). Al agregar capturas nuevas, oculta esos datos antes de subirlas.
