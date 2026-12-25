<?php
ini_set('display_errors', 0);
header('Content-Type: application/json');
ini_set('memory_limit', '512M');
$uploadDir = (defined('ROOT_PATH') ? rtrim(ROOT_PATH, '/\\') . '/' : '') . "uploads/rentvehicleImages/";

if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

if (!isset($_FILES['car_images']) || empty($_FILES['car_images']['tmp_name'])) {
    echo json_encode([
        "status" => false,
        "msg" => "No files received"
    ]);
    exit;
}

$uploadedFiles = [];
$tmpNames = is_array($_FILES['car_images']['tmp_name']) ? $_FILES['car_images']['tmp_name'] : [$_FILES['car_images']['tmp_name']];
$origNames = is_array($_FILES['car_images']['name']) ? $_FILES['car_images']['name'] : [$_FILES['car_images']['name']];

foreach ($tmpNames as $key => $tmp) {
    if (empty($tmp) || !is_uploaded_file($tmp)) continue;

    $name = $origNames[$key] ?? 'image.jpg';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION)) ?: 'jpg';

    $newName = time() . '_' . rand(1000, 9999) . '.jpg';
    $target = $uploadDir . $newName;

    $saved = false;
    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $imageData = @file_get_contents($tmp);
        if ($imageData !== false) {
            $image = @imagecreatefromstring($imageData);
            if ($image !== false) {
                $saved = @imagejpeg($image, $target, 70);
                imagedestroy($image);
            }
        }
    }

    if (!$saved) {
        $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'jpg';
        $newName = time() . '_' . rand(1000, 9999) . '.' . $safeExt;
        $target = $uploadDir . $newName;
        $saved = @move_uploaded_file($tmp, $target);
    }

    if ($saved) {
        $uploadedFiles[] = $newName;
    }
}

echo json_encode([
    "status" => count($uploadedFiles) > 0,
    "files" => $uploadedFiles
]);