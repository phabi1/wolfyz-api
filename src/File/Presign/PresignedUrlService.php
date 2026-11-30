<?php

namespace App\File\Presign;

/**
 * Presigned URLs of the files service. The browser uploads, downloads and
 * deletes the files there directly:
 *
 * - PUT <url>    body: the file, Content-Type: the given MIME type
 *                → {"success": true, "uri": "<file>"}
 * - GET <url>    the file
 * - DELETE <url> → {"success": true, "deleted": bool}
 *
 * <file> (the key of the object) is what the API stores, e.g.
 * "membership/3f9c0a6b1d2e/certificat.pdf".
 *
 * The service works on the default bucket (file.bucket); bucket() gives the
 * same service on another one, by name or by alias (file.buckets):
 *
 *   $files->upload($key, $type);                  // file.bucket
 *   $files->bucket('media')->upload($key, $type); // file.buckets.media, else "media"
 *
 * The access key (file.key_id) must reach every bucket used
 * (bin/console key:buckets on the files service).
 */
class PresignedUrlService
{
    /**
     * Parameters file.server, file.bucket, file.key_id, file.secret; checked
     * when a URL is made, so that a missing one is named in the error.
     *
     * @param array<string, string>|null $buckets file.buckets: alias => bucket
     */
    public function __construct(
        private ?string $server,
        private ?string $bucket,
        private ?string $keyId,
        private ?string $secret,
        private ?array $buckets = null,
    ) {
    }

    /**
     * The same service on another bucket.
     *
     * @param string $bucket alias declared in file.buckets, or bucket name
     */
    public function bucket(string $bucket): static
    {
        $name = $this->buckets[$bucket] ?? $bucket;
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/', $name)) {
            throw new \InvalidArgumentException(sprintf('Invalid bucket name "%s" (alias "%s")', $name, $bucket));
        }

        $service = clone $this;
        $service->bucket = $name;

        return $service;
    }

    public function getBucket(): ?string
    {
        return $this->bucket;
    }

    public function upload(string $file, string $mimeType, int $expiresIn = 900): string
    {
        return $this->presign('PUT', $file, ['content-type' => $mimeType], $expiresIn);
    }

    public function remove(string $file, int $expiresIn = 900): string
    {
        return $this->presign('DELETE', $file, [], $expiresIn);
    }

    public function download(string $file, int $expiresIn = 900): string
    {
        return $this->presign('GET', $file, [], $expiresIn);
    }

    /**
     * Plain URL of a file, without signature: only readable when the bucket
     * is public (images of the website...).
     */
    public function url(string $file): string
    {
        $path = $this->path($file);

        return rtrim($this->server, '/') . Signer::canonicalPath($path);
    }

    /**
     * New file key in the directory: "<directory>/<random>/<file name>". The
     * random part keeps uploads of the same name apart.
     */
    public function newKey(string $directory, string $originalFilename): string
    {
        return trim($directory, '/') . '/' . bin2hex(random_bytes(6)) . '/' . self::filename($originalFilename);
    }

    /**
     * New file key in the directory: "<directory>/<random>-<file name>". The
     * random prefix keeps uploads of the same name apart.
     */
    public function newPrefixedKey(string $directory, string $originalFilename): string
    {
        return trim($directory, '/') . '/' . bin2hex(random_bytes(6)) . '-' . self::filename($originalFilename);
    }

    /**
     * Last segment of the name, without control characters, at most about
     * 200 bytes (extension kept).
     */
    private static function filename(string $originalFilename): string
    {
        $name = basename(str_replace('\\', '/', $originalFilename));
        $name = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '');
        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'file';
        }
        if (strlen($name) > 200) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $name = mb_strcut($name, 0, 190, 'UTF-8') . ($extension !== '' ? '.' . mb_strcut($extension, 0, 9, 'UTF-8') : '');
        }

        return $name;
    }

    private function presign(string $method, string $file, array $query, int $expiresIn): string
    {
        $path = $this->path($file, true);
        $expires = time() + $expiresIn;

        $query[Signer::KEY] = $this->keyId;
        $query[Signer::EXPIRES] = $expires;
        $query[Signer::SIGNATURE] = Signer::sign($this->secret, $method, $path, $query, $this->keyId, $expires);

        return rtrim($this->server, '/') . Signer::canonicalPath($path) . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Path of the file on the service: /<bucket>/<file>.
     */
    private function path(string $file, bool $signed = false): string
    {
        $file = ltrim($file, '/');
        if ($file === '') {
            throw new \InvalidArgumentException('The file is empty');
        }

        $required = ['server' => $this->server, 'bucket' => $this->bucket];
        if ($signed) {
            $required += ['key_id' => $this->keyId, 'secret' => $this->secret];
        }
        foreach ($required as $name => $value) {
            if ($value === null || trim($value) === '') {
                throw new \RuntimeException(sprintf('The files service is not configured: set file.%s in the parameters', $name));
            }
        }

        return '/' . $this->bucket . '/' . $file;
    }
}
