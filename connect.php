<?php
$serverName = "localhost\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "TARALETS",
    "CharacterSet" => "UTF-8",
    "ReturnDatesAsStrings" => true
];

$conn = sqlsrv_connect($serverName, $connectionOptions);
if ($conn === false) {
    die("Database connection error: " . print_r(sqlsrv_errors(), true));
}

function format_hour($hour) {
    return date("g:00 A", mktime((int)$hour, 0, 0));
}

function get_image($path, $default) {
    if (!empty($path) && file_exists($path)) {
        return $path;
    }
    return $default;
}

function upload_photo($inputName, $folder, $prefix, $fallback = null) {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
        return $fallback;
    }
    $ext = strtolower(pathinfo($_FILES[$inputName]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        return $fallback;
    }
    $dir = rtrim($folder, '/') . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $dest = $dir . uniqid($prefix, true) . '.' . $ext;
    if (move_uploaded_file($_FILES[$inputName]['tmp_name'], $dest)) {
        return $dest;
    }
    return $fallback;
}
?>
