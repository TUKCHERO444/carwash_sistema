<?php

/**
 * Genera una versión HTML imprimible del manual.
 *
 * Uso:
 *   php docs/manual-usuario/generar-html.php
 *
 * Luego abra manual-usuario.html en el navegador y use
 * "Imprimir → Guardar como PDF" para obtener la versión PDF.
 */

require __DIR__.'/../../vendor/autoload.php';

use League\CommonMark\GithubFlavoredMarkdownConverter;

$origen = __DIR__.'/manual-usuario.md';
$destino = __DIR__.'/manual-usuario.html';

if (! is_file($origen)) {
    fwrite(STDERR, "No se encontró {$origen}\n");
    exit(1);
}

$markdown = file_get_contents($origen);

$converter = new GithubFlavoredMarkdownConverter([
    'html_input' => 'strip',
    'allow_unsafe_links' => false,
]);

$contenido = (string) $converter->convert($markdown);

// Clases de salto de página: capítulos, anexos y secciones preliminares.
$contenido = str_replace(
    [
        '<h2>Capítulo',
        '<h2>Anexo',
        '<h2>Control de versiones</h2>',
        '<h2>Cómo usar este manual</h2>',
        '<h2>Índice general</h2>',
    ],
    [
        '<h2 class="salto">Capítulo',
        '<h2 class="salto">Anexo',
        '<h2 class="salto">Control de versiones</h2>',
        '<h2 class="salto">Cómo usar este manual</h2>',
        '<h2 class="salto">Índice general</h2>',
    ],
    $contenido
);

$css = <<<'CSS'
@page {
    size: A4;
    margin: 18mm 16mm 20mm;
}

* { box-sizing: border-box; }

body {
    font-family: "Segoe UI", Calibri, Arial, sans-serif;
    font-size: 10.5pt;
    line-height: 1.5;
    color: #1f2937;
    margin: 0 auto;
    max-width: 180mm;
}

h1 {
    font-size: 20pt;
    color: #0f172a;
    border-bottom: 3px solid #2563eb;
    padding-bottom: 6px;
    margin-top: 0;
    page-break-before: always;
}

h1:first-of-type {
    page-break-before: auto;
    border-bottom: none;
    font-size: 26pt;
    text-align: center;
    margin-top: 60mm;
}

h2 {
    font-size: 15pt;
    color: #0f172a;
    border-bottom: 1px solid #cbd5e1;
    padding-bottom: 4px;
    margin-top: 0;
}

.salto { page-break-before: always; }

h3 {
    font-size: 12pt;
    color: #1e3a8a;
    margin-top: 18px;
}

h4 {
    font-size: 11pt;
    color: #334155;
}

p, li { orphans: 2; widows: 2; }

table {
    width: 100%;
    border-collapse: collapse;
    margin: 10px 0 16px;
    font-size: 9pt;
    page-break-inside: auto;
}

thead { display: table-header-group; }

tr { page-break-inside: avoid; }

th, td {
    border: 1px solid #cbd5e1;
    padding: 5px 6px;
    text-align: left;
    vertical-align: top;
}

th {
    background: #e2e8f0;
    color: #0f172a;
    font-weight: 600;
}

blockquote {
    margin: 12px 0;
    padding: 10px 12px;
    background: #f8fafc;
    border-left: 4px solid #2563eb;
    page-break-inside: avoid;
}

blockquote p { margin: 4px 0; }

code {
    background: #f1f5f9;
    padding: 1px 4px;
    border-radius: 3px;
    font-size: 9pt;
}

pre {
    background: #0f172a;
    color: #e2e8f0;
    padding: 12px;
    border-radius: 6px;
    overflow-x: auto;
    font-size: 8.5pt;
    page-break-inside: avoid;
}

pre code {
    background: transparent;
    color: inherit;
    padding: 0;
}

hr {
    border: none;
    border-top: 1px solid #cbd5e1;
    margin: 18px 0;
}

ul, ol { margin: 6px 0 12px 20px; }

a { color: #1d4ed8; text-decoration: none; }

img {
    display: block;
    max-width: 100%;
    max-height: 185mm;
    height: auto;
    margin: 12px auto 6px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    page-break-inside: avoid;
}

em { color: #475569; }

strong { color: #0f172a; }
CSS;

$html = '<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manual de Usuario — Carwash / Lubricentro</title>
    <style>'.$css.'</style>
</head>
<body>
'.$contenido.'
</body>
</html>';

file_put_contents($destino, $html);

echo "HTML generado: {$destino}\n";
