<?php

declare(strict_types=1);

namespace CalmDaily\Service;

final class UploadService
{
    public function __construct(private readonly string $uploadDir)
    {
    }

    public function saveNavImage(string $tmpPath, string $originalName, int $size): string
    {
        unset($originalName);

        if ($size <= 0 || $size > 512000) {
            return '';
        }

        $info = getimagesize($tmpPath);
        if ($info === false) {
            return '';
        }

        $allowed = [
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_GIF => 'gif',
        ];

        if (!isset($allowed[$info[2]])) {
            return '';
        }

        $ext = $allowed[$info[2]];
        $name = 'nav_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $this->uploadDir . '/' . $name;

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0750, true);
        }

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $dest)
            : rename($tmpPath, $dest) || (copy($tmpPath, $dest) && unlink($tmpPath));

        if (!$moved) {
            return '';
        }

        chmod($dest, 0644);
        return 'assets/nav-uploads/' . $name;
    }
}
