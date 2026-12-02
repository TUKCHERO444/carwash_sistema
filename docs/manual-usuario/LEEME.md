# Manual de Usuario — Archivos y regeneración

## Contenido de la carpeta

| Archivo | Uso |
|---|---|
| `manual-usuario.md` | Fuente principal del manual, en Markdown. |
| `manual-usuario.html` | Versión imprimible generada desde el Markdown. |
| `manual-usuario.pdf` | Versión PDF generada desde el HTML (114 páginas, con las 52 figuras). |
| `checklist-capturas.md` | Lista de las 52 figuras, su archivo y estado. |
| `00-plan-manual-usuario.md` | Plan y estructura aprobados antes de la redacción. |
| `img/` | Capturas definitivas del manual. Ver `img/LEEME.md`. |
| `generar-html.php` | Genera el HTML con estilos de impresión. |
| `incrustar-imagenes.php` | Utilidad para insertar nuevas imágenes si se agregan figuras. |

## Regenerar HTML y PDF

Desde la raíz del proyecto:

```bash
php docs/manual-usuario/generar-html.php
```

Luego abra `manual-usuario.html` en el navegador y use **Imprimir → Guardar como PDF** con tamaño A4 y sin encabezados ni pies.

En Windows, si Chrome está instalado, también se puede generar por línea de comandos:

```powershell
& "C:\Program Files\Google\Chrome\Application\chrome.exe" --headless=new --disable-gpu --no-pdf-header-footer --print-to-pdf="docs/manual-usuario/manual-usuario.pdf" "file:///C:/ruta/al/proyecto/docs/manual-usuario/manual-usuario.html"
```

## Flujo de imágenes

Las 52 figuras ya están incrustadas en `manual-usuario.md`. Para reemplazar o actualizar una captura:

1. Sobrescriba el archivo correspondiente en `img/` con el mismo nombre.
2. Verifique que la nueva imagen mantenga el formato y el tamaño recomendados en `img/LEEME.md`.
3. Regenere el HTML y el PDF.

Si se agrega una figura nueva:

1. Agregue el bloque de figura en el Markdown.
2. Guarde la captura en `img/`.
3. Ejecute `php docs/manual-usuario/incrustar-imagenes.php`.
4. Regenere el HTML y el PDF.

## Nota

El manual incluye capturas del entorno de demostración del panel, la web pública y la cuenta de cliente. Aun cuando los datos sean de prueba, revise las imágenes antes de distribuir el documento fuera del negocio.
