# Manual de Usuario — Archivos y regeneración

## Contenido de la carpeta

| Archivo | Uso |
|---|---|
| `manual-usuario.md` | Fuente principal del manual, en Markdown. |
| `manual-usuario.html` | Versión imprimible generada desde el Markdown. |
| `manual-usuario.pdf` | Versión PDF generada desde el HTML (97 páginas). |
| `checklist-capturas.md` | Lista de las 52 figuras pendientes y su archivo. |
| `00-plan-manual-usuario.md` | Plan y estructura aprobados antes de la redacción. |
| `img/` | Carpeta para las capturas definitivas. Ver `img/LEEME.md`. |
| `generar-html.php` | Genera el HTML con estilos de impresión. |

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

1. Tome la captura según la especificación de cada bloque `📷 FIGURA`.
2. Guárdela en `img/` con el nombre indicado.
3. Reemplace el bloque de la figura por:

```markdown
![Figura X.Y — Título](img/XX-YY-descripcion.png)

*Figura X.Y — Descripción breve.*
```

4. Marque la figura como **Listo** en `checklist-capturas.md`.
5. Regenere el HTML y el PDF.

## Nota

Las figuras aún no están incluidas. El manual funciona como documento de texto completo; las capturas se incorporan en la fase de producción editorial.
