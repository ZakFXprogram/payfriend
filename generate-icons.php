<?php
/**
 * Generate simple PNG icons for PWA.
 * Run: php generate-icons.php
 */

$sizes = [180, 192, 512];
$dir = __DIR__ . '/public/icons';

if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

foreach ($sizes as $size) {
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);

    // Orange background
    $orange = imagecolorallocate($img, 249, 115, 22);
    $white = imagecolorallocate($img, 255, 255, 255);
    $darkOrange = imagecolorallocate($img, 234, 88, 12);

    // Fill with rounded-ish orange
    imagefilledrectangle($img, 0, 0, $size-1, $size-1, $orange);

    // Draw "P" letter and "$" symbol
    $fontSize = (int)($size * 0.45);
    $fontFile = null;

    // Try to use a system font, fallback to built-in
    $possibleFonts = [
        'C:/Windows/Fonts/arial.ttf',
        'C:/Windows/Fonts/segoeui.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
    ];

    foreach ($possibleFonts as $f) {
        if (file_exists($f)) {
            $fontFile = $f;
            break;
        }
    }

    if ($fontFile) {
        // Draw "P$" with TTF font
        $text = 'P';
        $bbox = imagettfbbox($fontSize, 0, $fontFile, $text);
        $textWidth = $bbox[2] - $bbox[0];
        $textHeight = $bbox[1] - $bbox[7];
        $x = (int)(($size - $textWidth) / 2) - (int)($size * 0.02);
        $y = (int)(($size + $textHeight) / 2);
        imagettftext($img, $fontSize, 0, $x, $y, $white, $fontFile, $text);
    } else {
        // Fallback: built-in font
        $scale = (int)($size / 30);
        $text = 'PF';
        $charWidth = imagefontwidth(5) * $scale;
        $x = (int)(($size - strlen($text) * $charWidth) / 2);
        $y = (int)($size / 2 - imagefontheight(5) * $scale / 2);
        imagestring($img, 5, $x, $y, $text, $white);
    }

    $filepath = "$dir/icon-$size.png";
    imagepng($img, $filepath);
    imagedestroy($img);
    echo "Generated: $filepath\n";
}

echo "Done! Icons generated in $dir\n";
