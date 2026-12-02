<?php

/**
 * Reemplaza los bloques de figura del manual por imágenes reales
 * cuando el archivo existe en docs/manual-usuario/img/.
 *
 * Uso: php docs/manual-usuario/incrustar-imagenes.php
 */

$base = __DIR__;
$manual = $base.'/manual-usuario.md';
$imgDir = $base.'/img';

$contenido = str_replace(["\r\n", "\r"], "\n", file_get_contents($manual));
$lines = explode("\n", $contenido);
$out = [];
$reemplazadas = 0;
$pendientes = 0;

for ($i = 0; $i < count($lines); $i++) {
    $line = $lines[$i];

    if (! str_starts_with($line, '> **📷 FIGURA')) {
        $out[] = $line;
        continue;
    }

    // Recoger el bloque completo (líneas que empiezan con ">").
    $bloque = [$line];
    $j = $i + 1;
    while ($j < count($lines) && str_starts_with($lines[$j], '>')) {
        $bloque[] = $lines[$j];
        $j++;
    }

    $texto = implode("\n", $bloque);

    if (! preg_match('/FIGURA (\d+\.\d+) — (.+?)\*\*/u', $texto, $m)) {
        $out = array_merge($out, $bloque);
        $i = $j - 1;
        continue;
    }

    $numero = $m[1];
    $titulo = trim($m[2]);

    if (! preg_match('/Archivo:\*\* `img\/([^`]+)`/u', $texto, $a)) {
        $out = array_merge($out, $bloque);
        $i = $j - 1;
        continue;
    }

    $archivo = $a[1];

    if (! is_file($imgDir.'/'.$archivo)) {
        $out = array_merge($out, $bloque);
        $pendientes++;
        $i = $j - 1;
        continue;
    }

    $out[] = "![Figura {$numero} — {$titulo}](img/{$archivo})";
    $out[] = '';
    $out[] = "*Figura {$numero} — {$titulo}.*";
    $reemplazadas++;
    $i = $j - 1;
}

file_put_contents($manual, implode("\n", $out));

echo "Figuras incrustadas: {$reemplazadas}\n";
echo "Figuras pendientes: {$pendientes}\n";
