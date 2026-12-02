<?php
declare(strict_types=1);

/**
 * SIGNET — Seed Master Signature Generator (bin/generate-signature-seeds.php)
 * Menghasilkan 6 berkas spesimen tanda tangan master berlatar belakang transparan murni
 * di direktori public/assets/signatures/ untuk memenuhi kebutuhan seeds.sql.
 *
 * 1. sample_student_sig.png -> Spesimen Mahasiswa (dari kurva kursif sampel yang diunggah)
 * 2. sample_kaprodi_sig.png -> Spesimen Kaprodi / Bambang Warsuta (kursif tegas dan elegan)
 * 3. sample_kajur_sig.png   -> Spesimen Kajur / Dr. Hata Maulana (tanda tangan formal & garis bawah tegas)
 * 4. sample_budi_sig.png    -> Spesimen Dosen Dr. Budi Santoso (inisial B.S. dinamis)
 * 5. sample_hendra_sig.png  -> Spesimen Dosen Ir. Hendra Wijaya (coretan H ritmis)
 * 6. sample_rina_sig.png    -> Spesimen Dosen Dr. Rina Kartika (aliran kursif R feminin)
 */

$baseDir = dirname(__DIR__);
$targetDir = $baseDir . '/public/assets/signatures';

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

/**
 * Membuat kanvas transparan kosong 500x250.
 */
function createBlankTransparent(int $w = 500, int $h = 250): \GdImage {
    $im = imagecreatetruecolor($w, $h);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    $trans = imagecolorallocatealpha($im, 255, 255, 255, 127);
    imagefilledrectangle($im, 0, 0, $w, $h, $trans);
    return $im;
}

/**
 * Menggambar pita kurva Catmull-Rom spline ultra-halus anti-aliased.
 */
function drawButteryStroke(\GdImage $im, array $points, array $inkRgb = [17, 24, 39], float $baseWidth = 3.8): void {
    $n = count($points);
    if ($n < 2) return;

    $curve = [];
    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $points[max(0, $i - 1)];
        $p1 = $points[$i];
        $p2 = $points[$i + 1];
        $p3 = $points[min($n - 1, $i + 2)];

        $dist = hypot($p2[0] - $p1[0], $p2[1] - $p1[1]);
        $steps = max(60, (int) round($dist * 3.5));

        for ($t = 0; $t <= 1.0; $t += 1.0 / $steps) {
            $t2 = $t * $t;
            $t3 = $t2 * $t;

            $x = 0.5 * ((2 * $p1[0]) +
                (-$p0[0] + $p2[0]) * $t +
                (2 * $p0[0] - 5 * $p1[0] + 4 * $p2[0] - $p3[0]) * $t2 +
                (-$p0[0] + 3 * $p1[0] - 3 * $p2[0] + $p3[0]) * $t3);

            $y = 0.5 * ((2 * $p1[1]) +
                (-$p0[1] + $p2[1]) * $t +
                (2 * $p0[1] - 5 * $p1[1] + 4 * $p2[1] - $p3[1]) * $t2 +
                (-$p0[1] + 3 * $p1[1] - 3 * $p2[1] + $p3[1]) * $t3);

            $curve[] = [$x, $y];
        }
    }

    $total = count($curve);
    imagealphablending($im, true);
    $coreColor = imagecolorallocatealpha($im, $inkRgb[0], $inkRgb[1], $inkRgb[2], 0);

    for ($k = 0; $k < $total - 1; $k++) {
        $pt1 = $curve[$k];
        $pt2 = $curve[$k + 1];
        $progress = $k / max(1, $total - 1);
        $w = $baseWidth * (0.68 + 0.64 * sin($progress * M_PI));

        imagefilledellipse($im, (int)round($pt1[0]), (int)round($pt1[1]), (int)round($w), (int)round($w), $coreColor);

        $dx = $pt2[0] - $pt1[0];
        $dy = $pt2[1] - $pt1[1];
        $len = hypot($dx, $dy);
        if ($len > 0.001) {
            $nx = -$dy / $len * ($w / 2);
            $ny = $dx / $len * ($w / 2);
            $poly = [
                (int)round($pt1[0] + $nx), (int)round($pt1[1] + $ny),
                (int)round($pt1[0] - $nx), (int)round($pt1[1] - $ny),
                (int)round($pt2[0] - $nx), (int)round($pt2[1] - $ny),
                (int)round($pt2[0] + $nx), (int)round($pt2[1] + $ny),
            ];
            imagefilledpolygon($im, $poly, $coreColor);
        }
    }
}

/**
 * Ekstrak tanda tangan mahasiswa langsung dari file yang diunggah pengguna.
 */
function generateStudentSignature(string $srcPath, string $outPath): void {
    if (!file_exists($srcPath)) {
        echo "[INFO] Sumber gambar eksternal tidak ditemukan ($srcPath); spesimen bawaan seeds.sql dipertahankan.\n";
        return;
    }

    $src = imagecreatefrompng($srcPath);
    $w = imagesx($src);
    $h = imagesy($src);

    $minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $c = imagecolorat($src, $x, $y);
            $a = ($c >> 24) & 0x7F;
            $r = ($c >> 16) & 0xFF;
            $g = ($c >> 8) & 0xFF;
            $b = $c & 0xFF;
            if ($a <= 50 && $r < 90 && $g < 90 && $b < 90) {
                if ($x < $minX) $minX = $x;
                if ($x > $maxX) $maxX = $x;
                if ($y < $minY) $minY = $y;
                if ($y > $maxY) $maxY = $y;
            }
        }
    }

    $strokeW = ($maxX - $minX) + 1;
    $strokeH = ($maxY - $minY) + 1;

    $crop = imagecreatetruecolor($strokeW, $strokeH);
    imagealphablending($crop, false);
    imagesavealpha($crop, true);
    $trans = imagecolorallocatealpha($crop, 255, 255, 255, 127);
    imagefilledrectangle($crop, 0, 0, $strokeW, $strokeH, $trans);

    for ($y = 0; $y < $strokeH; $y++) {
        for ($x = 0; $x < $strokeW; $x++) {
            $c = imagecolorat($src, $minX + $x, $minY + $y);
            $a = ($c >> 24) & 0x7F;
            $r = ($c >> 16) & 0xFF;
            $g = ($c >> 8) & 0xFF;
            $b = $c & 0xFF;
            if ($a <= 60 && $r < 100 && $g < 100 && $b < 100) {
                $color = imagecolorallocatealpha($crop, 17, 24, 39, $a);
                imagesetpixel($crop, $x, $y, $color);
            }
        }
    }
    imagedestroy($src);

    $canvasW = 500; $canvasH = 250; $padding = 24;
    $availW = $canvasW - (2 * $padding);
    $availH = $canvasH - (2 * $padding);
    $scale = min($availW / $strokeW, $availH / $strokeH);

    $finalW = (int) round($strokeW * $scale);
    $finalH = (int) round($strokeH * $scale);
    $destX = (int) round(($canvasW - $finalW) / 2);
    $destY = (int) round(($canvasH - $finalH) / 2);

    $target = createBlankTransparent($canvasW, $canvasH);
    imagecopyresampled($target, $crop, $destX, $destY, 0, 0, $finalW, $finalH, $strokeW, $strokeH);
    imagedestroy($crop);

    imagepng($target, $outPath);
    imagedestroy($target);
}

// -----------------------------------------------------------------------------
// 1. sample_student_sig.png (Mahasiswa)
// -----------------------------------------------------------------------------
$userUploadedPath = 'C:/Users/danar/.gemini/antigravity-ide/brain/e0343375-58ed-4d69-8391-d130c8759c09/.user_uploaded/media_1795493865413.png';
generateStudentSignature($userUploadedPath, $targetDir . '/sample_student_sig.png');
echo "✓ 1. sample_student_sig.png generated.\n";

// -----------------------------------------------------------------------------
// 2. sample_kajur_sig.png (Dr. Hata Maulana / Kajur - Formal, tegas dengan garis bawah)
// -----------------------------------------------------------------------------
$im = createBlankTransparent();
drawButteryStroke($im, [[70, 195], [125, 45], [165, 175]], [17, 24, 39], 4.5);
drawButteryStroke($im, [[100, 135], [210, 130], [250, 75], [285, 135], [320, 80], [360, 140], [420, 105]], [17, 24, 39], 3.8);
drawButteryStroke($im, [[55, 205], [240, 212], [445, 198]], [17, 24, 39], 3.8);
imagepng($im, $targetDir . '/sample_kajur_sig.png');
imagedestroy($im);
echo "✓ 2. sample_kajur_sig.png generated.\n";

// -----------------------------------------------------------------------------
// 3. sample_kaprodi_sig.png (Bambang Warsuta / Kaprodi - Inisial B & kurva tegas)
// -----------------------------------------------------------------------------
$im = createBlankTransparent();
drawButteryStroke($im, [[95, 95], [165, 50], [205, 80], [130, 135], [205, 185], [255, 140]], [17, 24, 39], 4.2);
drawButteryStroke($im, [[230, 150], [275, 115], [315, 160], [355, 115], [395, 155], [440, 125]], [17, 24, 39], 3.4);
drawButteryStroke($im, [[140, 205], [280, 218], [420, 192]], [17, 24, 39], 2.8);
imagepng($im, $targetDir . '/sample_kaprodi_sig.png');
imagedestroy($im);
echo "✓ 3. sample_kaprodi_sig.png generated.\n";

// -----------------------------------------------------------------------------
// 4. sample_budi_sig.png (Dr. Budi Santoso - Inisial B ganda dengan aksen titik)
// -----------------------------------------------------------------------------
$im = createBlankTransparent();
drawButteryStroke($im, [[85, 65], [90, 205]], [17, 24, 39], 4.6);
drawButteryStroke($im, [[85, 65], [155, 60], [175, 95], [140, 125], [90, 125]], [17, 24, 39], 3.8);
drawButteryStroke($im, [[130, 125], [185, 130], [200, 165], [150, 200], [90, 200]], [17, 24, 39], 4.0);
drawButteryStroke($im, [[195, 170], [250, 125], [285, 165], [330, 125], [375, 170], [430, 135]], [17, 24, 39], 3.4);
imagefilledellipse($im, 446, 140, 8, 8, imagecolorallocate($im, 17, 24, 39));
imagepng($im, $targetDir . '/sample_budi_sig.png');
imagedestroy($im);
echo "✓ 4. sample_budi_sig.png generated.\n";

// -----------------------------------------------------------------------------
// 5. sample_hendra_sig.png (Ir. Hendra Wijaya - Inisial H struktural ritmis)
// -----------------------------------------------------------------------------
$im = createBlankTransparent();
drawButteryStroke($im, [[75, 65], [80, 205]], [17, 24, 39], 4.4);
drawButteryStroke($im, [[75, 135], [150, 130], [155, 65], [160, 205]], [17, 24, 39], 3.8);
drawButteryStroke($im, [[160, 170], [215, 115], [250, 170], [290, 120], [330, 168], [420, 140]], [17, 24, 39], 3.4);
drawButteryStroke($im, [[120, 215], [260, 218], [435, 200]], [17, 24, 39], 2.8);
imagepng($im, $targetDir . '/sample_hendra_sig.png');
imagedestroy($im);
echo "✓ 5. sample_hendra_sig.png generated.\n";

// -----------------------------------------------------------------------------
// 6. sample_rina_sig.png (Dr. Rina Kartika - Inisial R kursif feminin halus)
// -----------------------------------------------------------------------------
$im = createBlankTransparent();
drawButteryStroke($im, [[90, 70], [95, 200]], [17, 24, 39], 4.2);
drawButteryStroke($im, [[90, 70], [150, 65], [175, 100], [140, 130], [95, 130]], [17, 24, 39], 3.6);
drawButteryStroke($im, [[130, 130], [170, 160], [215, 200]], [17, 24, 39], 3.8);
drawButteryStroke($im, [[210, 150], [255, 115], [285, 165], [330, 120], [365, 160], [435, 135]], [17, 24, 39], 3.2);
drawButteryStroke($im, [[160, 215], [285, 222], [420, 195]], [17, 24, 39], 2.8);
imagepng($im, $targetDir . '/sample_rina_sig.png');
imagedestroy($im);
echo "✓ 6. sample_rina_sig.png generated.\n";

echo "\nAll 6 master signature specimens generated in public/assets/signatures/ successfully!\n";
