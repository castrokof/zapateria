<?php

// Genera los íconos PNG de la app (PWA). Uso: php database/iconos.php
function icono(int $size, string $file, float $pad): void
{
    $im = imagecreatetruecolor($size, $size);
    $bg = imagecolorallocate($im, 0x7A, 0x4A, 0x22);
    $fg = imagecolorallocate($im, 0xF6, 0xE7, 0xD2);
    $ac = imagecolorallocate($im, 0xD9, 0x9A, 0x55);
    imagefilledrectangle($im, 0, 0, $size, $size, $bg);
    $s = $size * (1 - 2 * $pad);
    $o = $size * $pad;
    $p = fn ($x, $y) => [(int) ($o + $s * $x), (int) ($o + $s * $y)];
    // suela
    [$x1, $y1] = $p(0.06, 0.70);
    [$x2, $y2] = $p(0.94, 0.80);
    imagefilledrectangle($im, $x1, $y1, $x2, $y2, $ac);
    // zapato
    imagefilledpolygon($im, array_merge(
        $p(0.06, 0.70), $p(0.06, 0.28), $p(0.30, 0.28), $p(0.40, 0.46),
        $p(0.70, 0.54), $p(0.94, 0.62), $p(0.94, 0.70)
    ), $fg);
    imagepng($im, $file);
}

$dir = __DIR__.'/../public/icons';
@mkdir($dir, 0755, true);
icono(192, "$dir/icon-192.png", 0.12);
icono(512, "$dir/icon-512.png", 0.12);
icono(512, "$dir/icon-maskable-512.png", 0.22);
echo "Íconos generados en public/icons\n";
