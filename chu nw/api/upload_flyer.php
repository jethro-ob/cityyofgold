<?php
require 'db.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['image']) || !isset($_POST['program_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing image or program_id']);
    exit;
}

$program_id = intval($_POST['program_id']);
if ($program_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid program_id']);
    exit;
}

// check program exists
$stmt = $pdo->prepare('SELECT id FROM programs WHERE id = ?');
$stmt->execute([$program_id]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Program not found']);
    exit;
}

$file = $_FILES['image'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Upload error']);
    exit;
}

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$tmp = $file['tmp_name'];
$mime = mime_content_type($tmp);
if (!in_array($mime, $allowed)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid file type']);
    exit;
}

$imagesDir = __DIR__ . '/../images';
if (!is_dir($imagesDir)) mkdir($imagesDir, 0755, true);

$target = $imagesDir . '/program_' . $program_id . '.jpg';
$thumbTarget = $imagesDir . '/program_' . $program_id . '_thumb.jpg';

// Server-side resizing parameters
$maxW = 1600;
$maxH = 1200;
$jpegQuality = 85;

// If GD isn't available, fallback to moving the uploaded file
if (!function_exists('imagecreatetruecolor')) {
    move_uploaded_file($tmp, $target);
    // Attempt to create a simple copy for thumb
    copy($target, $thumbTarget);
    echo json_encode(['success' => true, 'path' => 'images/program_' . $program_id . '.jpg', 'thumb' => 'images/program_' . $program_id . '_thumb.jpg', 'warning' => 'GD not available; file moved without resizing']);
    exit;
}

$src = null;
if ($mime === 'image/jpeg') {
    $src = @imagecreatefromjpeg($tmp);
} elseif ($mime === 'image/png') {
    $src = @imagecreatefrompng($tmp);
} elseif ($mime === 'image/webp') {
    if (function_exists('imagecreatefromwebp')) {
        $src = @imagecreatefromwebp($tmp);
    } else {
        // fallback: try to create from png/jpeg by converting externally
        $src = @imagecreatefromstring(file_get_contents($tmp));
    }
}

if (!$src) {
    // fallback: move original
    move_uploaded_file($tmp, $target);
    copy($target, $thumbTarget);
    echo json_encode(['success' => true, 'path' => 'images/program_' . $program_id . '.jpg', 'thumb' => 'images/program_' . $program_id . '_thumb.jpg', 'warning' => 'Could not process image with GD; original saved']);
    exit;
}

$w = imagesx($src);
$h = imagesy($src);

// Compute new dimensions while preserving aspect ratio
$scale = min(1, $maxW / $w, $maxH / $h);
$newW = (int)round($w * $scale);
$newH = (int)round($h * $scale);

if ($scale < 1) {
    $dst = imagecreatetruecolor($newW, $newH);
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
    imagejpeg($dst, $target, $jpegQuality);
    imagedestroy($dst);
} else {
    $dst = imagecreatetruecolor($w, $h);
    $white = imagecolorallocate($dst, 255,255,255);
    imagefill($dst, 0,0, $white);
    imagecopy($dst, $src, 0,0,0,0, $w, $h);
    imagejpeg($dst, $target, $jpegQuality);
    imagedestroy($dst);
}

// Create thumbnail (max 800x600)
$main = @imagecreatefromjpeg($target);
if ($main) {
    $mw = imagesx($main); $mh = imagesy($main);
    $tScale = min(1, 800 / $mw, 600 / $mh);
    $tw = (int)round($mw * $tScale);
    $th = (int)round($mh * $tScale);
    $tdst = imagecreatetruecolor($tw, $th);
    $white = imagecolorallocate($tdst, 255,255,255);
    imagefill($tdst, 0,0,$white);
    imagecopyresampled($tdst, $main, 0,0,0,0, $tw, $th, $mw, $mh);
    imagejpeg($tdst, $thumbTarget, 75);
    imagedestroy($tdst);
    imagedestroy($main);
}

imagedestroy($src);

// Return web paths
$path = 'images/program_' . $program_id . '.jpg';
$thumb = 'images/program_' . $program_id . '_thumb.jpg';

// Update programs table to store flyer paths
try {
    $u = $pdo->prepare('UPDATE programs SET flyer = ?, flyer_thumb = ? WHERE id = ?');
    $u->execute([$path, $thumb, $program_id]);
} catch (\Throwable $e) {
    // ignore DB update failure; still return paths
}

echo json_encode(['success' => true, 'path' => $path, 'thumb' => $thumb]);
exit;
