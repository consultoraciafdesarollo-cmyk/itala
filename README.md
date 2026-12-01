# Relevamiento de repuestos ITALA

App para relevar el stock de repuestos: compara lo contado con las existencias del sistema y genera los lotes de ajuste. Publicada en https://itala-stock.ciafconsultora.com.ar

PHP 8.2 sin framework ni dependencias, con SQLite. Las pantallas son `public/index.html` y hablan con `public/api.php`.

## Cómo funciona

- **Conexión:** el servidor lee todas las pestañas de la planilla de Google cada minuto (`src/Planilla.php`).
- **Conteos:** todas las pestañas con encabezados `ID` y `Codigo`.
- **Existencias del sistema:** se suben en la app, pestaña Existencias, con el listado que saca el sistema de ITALA (.xls, .xlsx o .csv con columnas `Articulo` y `Exist.`). El navegador lee el archivo, el servidor muestra qué cambia contra el informe vigente y recién al confirmar lo carga (`Datos::cargarExistencias`). El último informe es la foto actual; la Foto 0 no cambia. Cada informe queda completo en `existencias_items`. Desde el 01/12/2026 la planilla ya no se lee para existencias: una pestaña con `Articulo` solo genera un aviso. Sin existencias, la app muestra solo conteos y oculta valores, Cierres y Foto 0.
- **Lo cargado en la app:** se guarda en la base y sale por una cola hacia la pestaña `App Conteos`, mediante un Apps Script (`apps-script/`). Si Google falla, la cola reintenta sola.
- **A la planilla nunca van costos ni cierres.**
- **Trazabilidad:** cada actualización del Historial es una ejecución y se exporta a Excel con su detalle. Las lecturas de la planilla con cambios guardan qué línea entró, cambió o salió, con el valor anterior y el nuevo (tabla `lectura_cambios`, desde el 26/11/2026). Cada conteo guarda su fila de la planilla. Cada carga de existencias guarda quién la subió, sus cambios por artículo (`importacion_cambios`) y el informe completo (`existencias_items`).

La app no tiene login: cualquiera con la URL ve los datos y carga conteos. Por eso el sitio no se indexa y la base se respalda todos los días.

## Correr en local

```bash
cp config.example.php /ruta/fuera/del/repo/config.php   # y completar las rutas
export ITALA_CONFIG=/ruta/fuera/del/repo/config.php
php bin/migrar.php
php -S 127.0.0.1:8080 -t public
```

## Publicar

`git push origin main`. El cron del servidor hace el pull en menos de un minuto, migra la base y deja el resultado en `~/domains/<sitio>/itala/cron.log`.

| Qué | Dónde (en el servidor) |
|---|---|
| Clone y docroot | `~/domains/<sitio>/public_html` |
| Configuración, base, log y `cron.sh` | `~/domains/<sitio>/itala/` |
| Respaldos diarios (14 días) | `~/backups-itala/` |
| Cron | hPanel → Avanzado → Cron Jobs, cada minuto, `~/domains/<sitio>/itala/cron.sh` |

`config.php`, la base y los Excel nunca van al repo: es público.
