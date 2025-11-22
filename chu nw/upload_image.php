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

if (!isset($_FILES['image']) || !isset($_POST['slot'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing image or slot']);
    exit;
}

$slot = intval($_POST['slot']);
if ($slot < 1 || $slot > 3) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid slot']);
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

$target = $imagesDir . '/gallery' . $slot . '.jpg';

// Server-side resizing parameters
$maxW = 1600;
$maxH = 1200;
$jpegQuality = 85;

// If GD isn't available, fallback to moving the uploaded file
if (!function_exists('imagecreatetruecolor')) {
    move_uploaded_file($tmp, $target);
    echo json_encode(['success' => true, 'path' => 'images/gallery' . $slot . '.jpg', 'warning' => 'GD not available; file moved without resizing']);
    exit;
}

$src = null;
if ($mime === 'image/jpeg') {
    $src = @imagecreatefromjpeg($tmp);
} elseif ($mime === 'image/png') {
    $src = @imagecreatefrompng($tmp);
} elseif ($mime === 'image/webp') {
    $src = @imagecreatefromwebp($tmp);
}

if (!$src) {
    // fallback: move original
    move_uploaded_file($tmp, $target);
    echo json_encode(['success' => true, 'path' => 'images/gallery' . $slot . '.jpg', 'warning' => 'Could not process image with GD; original saved']);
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
    // fill white background to handle transparency
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);
    // preserve quality when resampling
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
    imagejpeg($dst, $target, $jpegQuality);
    imagedestroy($dst);
} else {
    // no resize needed but still convert to jpeg to standardize and possibly reduce size
    $dst = imagecreatetruecolor($w, $h);
    $white = imagecolorallocate($dst, 255,255,255);
    imagefill($dst, 0,0, $white);
    imagecopy($dst, $src, 0,0,0,0, $w, $h);
    imagejpeg($dst, $target, $jpegQuality);
    imagedestroy($dst);
}

// Create thumbnail (max 800x600) for responsive delivery
$thumbTarget = $imagesDir . '/gallery' . $slot . '_thumb.jpg';
// load the saved JPEG (standardized)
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

echo json_encode(['success' => true, 'path' => 'images/gallery' . $slot . '.jpg', 'thumb' => 'images/gallery' . $slot . '_thumb.jpg']);
exit;

// Create a thumbnail for responsive delivery
// (Note: unreachable due to exit above — move thumbnail logic earlier)
