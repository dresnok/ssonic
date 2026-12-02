<?php
// src_my_source/php/generate_thumbs.php

header("Content-Type: application/json; charset=utf-8");
date_default_timezone_set('Europe/Warsaw');

// === KONFIGURACJA ===
$fotoBase  = __DIR__ . '/../../foto';
$thumbBase = __DIR__ . '/../source/thumbs';

$fotoDir  = realpath($fotoBase);
$thumbDir = realpath($thumbBase) ?: $thumbBase;

$jsonPath = __DIR__ . '/../source/data_user.json';
$statsPath = __DIR__ . '/../source/gallery_stats.json';

$maxThumbWidth = 300;

// Jedyna lista rozszerzeń pochodzi z config.js (parametr allowedExt).
$rawExt = $_GET['allowedExt'] ?? null;
if (!is_string($rawExt)) {
    http_response_code(400);
    echo json_encode(['error' => 'Brak parametru allowedExt z config.js'], JSON_UNESCAPED_UNICODE);
    exit;
}
$allowedExt = array_values(array_unique(array_filter(array_map(static function ($ext) {
    return strtolower(ltrim(trim($ext), '.'));
}, explode(',', $rawExt)), static function ($ext) {
    return preg_match('/^[a-z0-9]{1,16}$/D', $ext) === 1;
})));

// === SPRAWDŹ ŚCIEŻKI ===
if (!$fotoDir || !is_dir($fotoDir)) {
    echo json_encode([
        'error' => '❌ Brak katalogu foto',
        'path'  => $fotoBase
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if (!is_dir($thumbDir)) {
    mkdir($thumbDir, 0775, true);
}

// === FUNKCJE ===
function list_images(string $dir, array $allowedExt): array
{
    $rii = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );

    $files = [];

    foreach ($rii as $file) {
        if (!$file->isFile() || $file->isLink()) {
            continue;
        }

        $ext = strtolower(pathinfo($file->getFilename(), PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            continue;
        }

        $rel = str_replace($dir . DIRECTORY_SEPARATOR, '', $file->getPathname());
        $rel = str_replace('\\', '/', $rel);

        $files[] = $rel;
    }

    sort($files, SORT_NATURAL | SORT_FLAG_CASE);

    return $files;
}

function create_thumbnail(string $src, string $dest, int $maxWidth = 300): bool
{
    $info = @getimagesize($src);

    if (!$info) {
        return false;
    }

    [$width, $height] = $info;

    if (!$width || !$height) {
        return false;
    }

    $newWidth = min($maxWidth, $width);
    $newHeight = (int) round(($newWidth / $width) * $height);

    // GD rozpoznaje format z zawartości, a nie z rozszerzenia pliku.
    if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        return false;
    }
    $contents = @file_get_contents($src);
    if ($contents === false) return false;
    $srcImg = @imagecreatefromstring($contents);
    unset($contents);

    if (!$srcImg) {
        return false;
    }

    $thumb = imagecreatetruecolor($newWidth, $newHeight);

    imagealphablending($thumb, false);
    imagesavealpha($thumb, true);

    $transparent = imagecolorallocatealpha($thumb, 0, 0, 0, 127);
    imagefilledrectangle($thumb, 0, 0, $newWidth, $newHeight, $transparent);

    imagecopyresampled(
        $thumb,
        $srcImg,
        0,
        0,
        0,
        0,
        $newWidth,
        $newHeight,
        $width,
        $height
    );

    $result = imagewebp($thumb, $dest, 85);

    imagedestroy($srcImg);
    imagedestroy($thumb);

    return $result;
}

// === KROK 1: WCZYTAJ JSON, JEŚLI ISTNIEJE ===
$data = file_exists($jsonPath)
    ? json_decode(file_get_contents($jsonPath), true)
    : [];

if (!is_array($data)) {
    $data = [];
}

// === KROK 2: SKANUJ FOLDER FOTO ===
$fotoList = list_images($fotoDir, $allowedExt);

$data = [];
$allUrls = [];

$publicFotoPath = '/foto';
$publicSourcePath = '/src_my_source/source';

$invalid = 0;
$thumbNames = [];
foreach ($fotoList as $relPath) {
    $stem = pathinfo($relPath, PATHINFO_DIRNAME) . '/' . pathinfo($relPath, PATHINFO_FILENAME);
    $thumbNames[$stem] = ($thumbNames[$stem] ?? 0) + 1;
}
foreach ($fotoList as $relPath) {
    $src = $fotoDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);

    // Nie udostępniaj plików, które nie mają rozpoznawalnego nagłówka obrazu.
    $info = @getimagesize($src);
    if (!$info || empty($info[0]) || empty($info[1])) {
        $invalid++;
        continue;
    }
    $width = $info[0];
    $height = $info[1];

    $stem = pathinfo($relPath, PATHINFO_DIRNAME) . '/' . pathinfo($relPath, PATHINFO_FILENAME);
    // Różne rozszerzenia o tej samej nazwie nie mogą współdzielić miniatury.
    $thumbRelPath = $thumbNames[$stem] > 1
        ? $relPath . '.webp'
        : substr($relPath, 0, strrpos($relPath, '.')) . '.webp';
    $thumbPath = $thumbDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelPath);
    $url = $publicFotoPath . '/' . $relPath;
    $allUrls[] = $url;

    if (!is_file($thumbPath)) {
        $destDir = dirname($thumbPath);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }
        create_thumbnail($src, $thumbPath, $maxThumbWidth);
    }
    // Gdy GD nie obsługuje formatu, użyj oryginału zamiast niedziałającej miniatury.
    $thumbRel = is_file($thumbPath) && filesize($thumbPath) > 0
        ? $publicSourcePath . '/thumbs/' . $thumbRelPath
        : $url;

    $data[] = [
        'url'    => $url,
        'thumb'  => $thumbRel,
        'size'   => filesize($src),
        'mtime'  => date('Y-m-d H:i:s', filemtime($src)),
        'width'  => $width,
        'height' => $height
    ];
}

// === KROK 3: USUŃ DUPLIKATY PO URL ===
$unique = [];

foreach ($data as $item) {
    $unique[$item['url']] = $item;
}

$data = array_values($unique);

// === KROK 4: USUŃ Z JSON ZDJĘCIA, KTÓRYCH JUŻ NIE MA ===
$data = array_filter($data, static function ($item) use ($allUrls) {
    return in_array($item['url'], $allUrls, true);
});

$data = array_values($data);

// === KROK 5: ZAPISZ JSON ===
file_put_contents(
    $jsonPath,
    json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
);

// === KROK 6: STATYSTYKI ===
$extensions = [];
foreach ($allowedExt as $ext) {
    $extensions[$ext] = ['name' => $ext, 'count' => 0, 'size' => 0];
}
$categories = [];
$unsupported = 0;
$directoryIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($fotoDir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($directoryIterator as $entry) {
    if ($entry->isLink()) continue;
    if ($entry->isDir()) {
        $name = str_replace('\\', '/', substr($entry->getPathname(), strlen($fotoDir) + 1));
        $categories[$name] = ['name' => $name, 'count' => 0, 'size' => 0];
    } elseif ($entry->isFile() && !in_array(strtolower($entry->getExtension()), $allowedExt, true)) {
        $unsupported++;
    }
}
$total = 0;
$min = null;
$max = null;
$sizedCount = 0;
foreach ($data as $item) {
    $relative = substr($item['url'], strlen($publicFotoPath) + 1);
    $folder = dirname($relative);
    if ($folder === '.') $folder = '';
    $ext = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
    if (!isset($categories[$folder])) {
        $categories[$folder] = ['name' => $folder, 'count' => 0, 'size' => 0];
    }
    if (!isset($extensions[$ext])) {
        $extensions[$ext] = ['name' => $ext, 'count' => 0, 'size' => 0];
    }
    $size = is_numeric($item['size']) ? (int) $item['size'] : 0;
    if (is_numeric($item['size'])) {
        $total += $size;
        $min = $min === null ? $size : min($min, $size);
        $max = $max === null ? $size : max($max, $size);
        $sizedCount++;
    }
    $extensions[$ext]['count']++;
    $extensions[$ext]['size'] += $size;
    $categories[$folder]['count']++;
    $categories[$folder]['size'] += $size;
}
$thumbSize = 0;
$thumbCount = 0;
if (is_dir($thumbDir)) {
    $thumbIterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($thumbDir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($thumbIterator as $entry) {
        if (!$entry->isLink() && $entry->isFile()) {
            $thumbSize += $entry->getSize();
            $thumbCount++;
        }
    }
}
$folderCount = count($categories) - (isset($categories['']) ? 1 : 0);
$emptyCount = 0;
foreach ($categories as $category) {
    if ($category['name'] !== '' && $category['count'] === 0) $emptyCount++;
}
$extensionRows = array_values($extensions);
usort($extensionRows, static function ($a, $b) {
    return ($b['count'] <=> $a['count']) ?: strnatcasecmp($a['name'], $b['name']);
});
$byExtension = [];
foreach ($extensionRows as &$row) {
    $row['percent'] = count($data) ? round($row['count'] / count($data) * 100, 1) : 0;
    $byExtension[$row['name']] = ['count' => $row['count'], 'size_mb' => round($row['size'] / 1048576, 2)];
}
unset($row);
$categoryRows = array_values($categories);
usort($categoryRows, static function ($a, $b) { return strnatcasecmp($a['name'], $b['name']); });
$diskTotal = @disk_total_space($fotoDir);
$diskFree = @disk_free_space($fotoDir);
$stats = [
    'version' => 2,
    'generated_at' => date(DATE_ATOM),
    'total_files' => count($data),
    'total_folders' => $folderCount,
    'empty_folders' => $emptyCount,
    'total_size_mb' => round($total / 1048576, 2),
    'total' => $total,
    'min' => $min,
    'max' => $max,
    'average' => $sizedCount ? $total / $sizedCount : null,
    'allowed_ext' => $allowedExt,
    'by_extension' => $byExtension,
    'extensions' => $extensionRows,
    'categories' => $categoryRows,
    'thumb_size' => $thumbSize,
    'thumb_count' => $thumbCount,
    'disk_total' => $diskTotal === false ? null : $diskTotal,
    'disk_free' => $diskFree === false ? null : $diskFree,
    'unreadable_image_headers' => $invalid,
    'excluded_files' => $unsupported
];
file_put_contents(
    $statsPath,
    json_encode($stats, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
    LOCK_EX
);

// === KROK 7: ZWRÓĆ FAKTYCZNĄ LISTĘ ZDJĘĆ ===
echo json_encode(
    array_values($data),
    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);

exit;