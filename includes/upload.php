<?php

if (!defined('EXMOUNT')) {
    http_response_code(403);
    exit;
}

function store_upload(array $file, string $subdir): string
{
    $allowedSubdirs = ['content', 'instructors', 'programs'];
    if (!in_array($subdir, $allowedSubdirs, true)) {
        throw new AppException('Ismeretlen feltöltési mappa.');
    }
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new AppException('Nem választott ki fájlt.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new AppException('A fájl feltöltése sikertelen.');
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new AppException('A kép legfeljebb 3 MB lehet.');
    }
    $tmp = $file['tmp_name'] ?? '';
    if (!is_string($tmp) || !is_uploaded_file($tmp)) {
        throw new AppException('A feltöltött fájl érvénytelen.');
    }
    $info = @getimagesize($tmp);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
    ];
    if (!$info || !isset($types[$info[2]])) {
        throw new AppException('Csak JPG, PNG, WEBP vagy GIF kép tölthető fel.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    $relative = 'uploads/' . $subdir . '/' . $filename;
    if (defined('EXMOUNT_VERCEL')) {
        $bytes = file_get_contents($tmp);
        if ($bytes === false) {
            throw new AppException('A kép nem olvasható.');
        }
        db()->prepare('INSERT INTO vercel_uploads (path, image_data) VALUES (?, ?)')->execute([$relative, $bytes]);
        return $relative;
    }
    $directory = ROOT_PATH . '/uploads/' . $subdir;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new AppException('A feltöltési mappa nem hozható létre.');
    }
    $destination = $directory . '/' . $filename;
    if (!move_uploaded_file($tmp, $destination)) {
        throw new AppException('A fájl mentése sikertelen.');
    }
    return 'uploads/' . $subdir . '/' . $filename;
}

function delete_managed_upload(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '' || !str_starts_with($relativePath, 'uploads/')) {
        return;
    }
    if (str_contains($relativePath, '..')) {
        return;
    }
    $full = ROOT_PATH . '/' . $relativePath;
    if (defined('EXMOUNT_VERCEL')) {
        db()->prepare('DELETE FROM vercel_uploads WHERE path = ?')->execute([$relativePath]);
        return;
    }
    if (is_file($full)) {
        @unlink($full);
    }
}
