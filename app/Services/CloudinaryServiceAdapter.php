<?php

namespace App\Services;

use Cloudinary\Cloudinary;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;

class CloudinaryServiceAdapter implements FilesystemAdapter
{
    public function __construct(
        protected Cloudinary $cloudinary,
        protected string $prefix = ''
    ) {}

    protected function normalizePath(string $path): string
    {
        $path = trim($this->prefix . '/' . ltrim($path, '/'), '/');
        // Remove a extensão para o public_id, pois o Cloudinary gerencia o formato
        return preg_replace('/\.[^.]+$/', '', $path);
    }

    public function fileExists(string $path): bool
    {
        try {
            $this->cloudinary->adminApi()->asset($this->normalizePath($path));
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function directoryExists(string $path): bool
    {
        return true;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'cld_');
        file_put_contents($tempFile, $contents);

        try {
            $this->cloudinary->uploadApi()->upload($tempFile, [
                'public_id' => $this->normalizePath($path),
                'resource_type' => 'auto',
                'overwrite' => true,
            ]);
        } catch (\Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        } finally {
            @unlink($tempFile);
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $data = stream_get_contents($contents);
        $this->write($path, $data, $config);
    }

    public function read(string $path): string
    {
        try {
            $url = $this->getUrl($path);
            $content = file_get_contents($url);
            if ($content === false) {
                throw new \RuntimeException('Falha ao baixar conteúdo.');
            }
            return $content;
        } catch (\Throwable $e) {
            throw UnableToReadFile::fromLocation($path, $e->getMessage(), $e);
        }
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $this->read($path));
        rewind($stream);
        return $stream;
    }

    public function delete(string $path): void
    {
        try {
            $this->cloudinary->uploadApi()->destroy($this->normalizePath($path));
        } catch (\Throwable $e) {
            throw UnableToDeleteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function deleteDirectory(string $path): void {}
    public function createDirectory(string $path, Config $config): void {}
    public function setVisibility(string $path, string $visibility): void {}

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'public');
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path);
    }

    public function lastModified(string $path): FileAttributes
    {
        return new FileAttributes($path);
    }

    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        return [];
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->cloudinary->uploadApi()->rename(
            $this->normalizePath($source),
            $this->normalizePath($destination)
        );
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $url = $this->getUrl($source);
        $this->cloudinary->uploadApi()->upload($url, [
            'public_id' => $this->normalizePath($destination),
        ]);
    }

    public function getUrl(string $path): string
    {
        $cleanPath = trim($this->prefix . '/' . ltrim($path, '/'), '/');
        return (string) $this->cloudinary->image($cleanPath)->secure()->toUrl();
    }
}
