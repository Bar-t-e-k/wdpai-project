<?php

declare(strict_types=1);

namespace App\Service;

use finfo;
use RuntimeException;

final class PlacePhotoStorage
{
    public const MAX_PHOTOS_PER_PLACE = 5;

    private const MAX_FILE_BYTES = 1_572_864;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private readonly string $storageDirectory;

    public function __construct(?string $storageDirectory = null)
    {
        $configuredDirectory = $storageDirectory
            ?? getenv('PLACE_UPLOAD_DIRECTORY');
        $this->storageDirectory = rtrim(
            is_string($configuredDirectory) && $configuredDirectory !== ''
                ? $configuredDirectory
                : dirname(__DIR__, 2) . '/var/uploads',
            DIRECTORY_SEPARATOR,
        );
    }

    /**
     * @param array<string, mixed>|null $upload
     * @return list<array{storagePath: string, mimeType: string, fileSize: int}>
     */
    public function storeUploads(?array $upload, int $remainingSlots): array
    {
        if ($upload === null) {
            return [];
        }

        $errors = $upload['error'] ?? null;
        $temporaryPaths = $upload['tmp_name'] ?? null;
        $sizes = $upload['size'] ?? null;
        if (
            !is_array($errors)
            || !is_array($temporaryPaths)
            || !is_array($sizes)
            || count($errors) !== count($temporaryPaths)
            || count($errors) !== count($sizes)
        ) {
            throw new PlacePhotoUploadException('place.photos_upload_invalid');
        }

        $validatedUploads = [];
        foreach ($errors as $index => $error) {
            if (!is_int($error)) {
                throw new PlacePhotoUploadException('place.photos_upload_invalid');
            }
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new PlacePhotoUploadException('place.photos_size_error');
            }
            if ($error !== UPLOAD_ERR_OK) {
                throw new PlacePhotoUploadException('place.photos_upload_invalid');
            }

            $temporaryPath = $temporaryPaths[$index] ?? null;
            $size = $sizes[$index] ?? null;
            if (
                !is_string($temporaryPath)
                || !is_int($size)
                || $size < 1
                || !is_uploaded_file($temporaryPath)
            ) {
                throw new PlacePhotoUploadException('place.photos_upload_invalid');
            }
            if ($size > self::MAX_FILE_BYTES) {
                throw new PlacePhotoUploadException('place.photos_size_error');
            }

            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
            $imageInfo = getimagesize($temporaryPath);
            if (
                !is_string($mimeType)
                || !isset(self::MIME_EXTENSIONS[$mimeType])
                || $imageInfo === false
                || ($imageInfo['mime'] ?? null) !== $mimeType
            ) {
                throw new PlacePhotoUploadException('place.photos_type_error');
            }
            if (
                $imageInfo[0] < 1
                || $imageInfo[1] < 1
                || $imageInfo[0] > 10_000
                || $imageInfo[1] > 10_000
                || $imageInfo[0] * $imageInfo[1] > 25_000_000
            ) {
                throw new PlacePhotoUploadException('place.photos_dimensions_error');
            }

            $validatedUploads[] = [
                'temporaryPath' => $temporaryPath,
                'fileSize' => $size,
                'mimeType' => $mimeType,
                'extension' => self::MIME_EXTENSIONS[$mimeType],
            ];
        }

        if (count($validatedUploads) > max(0, $remainingSlots)) {
            throw new PlacePhotoUploadException('place.photos_limit_error');
        }

        if ($validatedUploads === []) {
            return [];
        }

        $directory = $this->storageDirectory . '/places';
        if (
            !is_dir($directory)
            && !mkdir($directory, 0750, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException('Could not create the place photo directory.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('The place photo directory is not writable.');
        }

        $storedPhotos = [];
        $completed = false;
        try {
            foreach ($validatedUploads as $uploadInfo) {
                $fileName = bin2hex(random_bytes(16))
                    . '.'
                    . $uploadInfo['extension'];
                $storagePath = 'places/' . $fileName;
                if (!move_uploaded_file(
                    $uploadInfo['temporaryPath'],
                    $this->storageDirectory . '/' . $storagePath,
                )) {
                    throw new RuntimeException('Could not store a place photo.');
                }

                $storedPhotos[] = [
                    'storagePath' => $storagePath,
                    'mimeType' => $uploadInfo['mimeType'],
                    'fileSize' => $uploadInfo['fileSize'],
                ];
            }

            $completed = true;

            return $storedPhotos;
        } finally {
            if (!$completed) {
                $this->deleteStoredFiles($storedPhotos);
            }
        }
    }

    public function absolutePath(string $storagePath): ?string
    {
        if (!preg_match(
            '/\Aplaces\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/',
            $storagePath,
        )) {
            return null;
        }

        $root = realpath($this->storageDirectory);
        $path = realpath($this->storageDirectory . '/' . $storagePath);
        if (
            $root === false
            || $path === false
            || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)
            || !is_file($path)
        ) {
            return null;
        }

        return $path;
    }

    /**
     * @param list<array{storagePath: string, mimeType: string, fileSize: int}> $photos
     */
    public function deleteStoredFiles(array $photos): void
    {
        foreach ($photos as $photo) {
            $path = $this->absolutePath($photo['storagePath']);
            if ($path !== null && !unlink($path)) {
                throw new RuntimeException('Could not remove a stored place photo.');
            }
        }
    }
}
