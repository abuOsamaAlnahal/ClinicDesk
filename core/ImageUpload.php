<?php
declare(strict_types=1);

class ImageUpload
{

    private static function store(string $field, string $destDir, string $prefix): array
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
            return [];
        }

        $file = $_FILES[$field];
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return ['error' => 'Image upload failed. Please try again.'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $original = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['error' => 'Invalid uploaded image.'];
        }
        if ($size <= 0 || $size > MAX_UPLOAD_SIZE) {
            return ['error' => 'Image must be 1 MB or smaller.'];
        }

        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) {
            return ['error' => 'Only JPG and PNG images are allowed.'];
        }

        $info = @getimagesize($tmp);
        if ($info === false) {
            return ['error' => 'Uploaded file is not a valid image.'];
        }

        $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $mime = (string) ($info['mime'] ?? '');
        if (!isset($allowedMimes[$mime])) {
            return ['error' => 'Only JPG and PNG images are allowed.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = (string) $finfo->file($tmp);
        if (!isset($allowedMimes[$detected])) {
            return ['error' => 'Uploaded file is not a valid image.'];
        }

        if (!is_dir($destDir) && !mkdir($destDir, 0775, true)) {
            return ['error' => 'Could not prepare the upload folder.'];
        }

        $safeExt = $allowedMimes[$mime];
        $name = $prefix . '_' . bin2hex(random_bytes(16)) . '.' . $safeExt;
        $dest = $destDir . '/' . $name;
        if (!move_uploaded_file($tmp, $dest)) {
            return ['error' => 'Could not save the uploaded image.'];
        }

        return ['filename' => $name];
    }

    private static function deleteFrom(string $dir, ?string $filename): void
    {
        $filename = basename((string) $filename);
        if ($filename === '') {
            return;
        }

        $path = $dir . '/' . $filename;
        $base = realpath($dir);
        $real = is_file($path) ? realpath($path) : false;
        if ($base !== false && $real !== false && str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
            @unlink($real);
        }
    }

    public static function avatar(string $field = 'avatar'): array
    {
        return self::store($field, AVATAR_UPLOAD_PATH, 'avatar');
    }

    public static function deleteAvatar(?string $filename): void
    {
        self::deleteFrom(AVATAR_UPLOAD_PATH, $filename);
    }

    public static function doctorPhoto(string $field = 'photo'): array
    {
        return self::store($field, DOCTOR_PHOTO_UPLOAD_PATH, 'doctor');
    }

    public static function deleteDoctorPhoto(?string $filename): void
    {
        self::deleteFrom(DOCTOR_PHOTO_UPLOAD_PATH, $filename);
    }
}
