<?php
namespace App\Services;

/** Private storage for consented security images. Database paths contain basenames only. */
final class SecurityImageStorage
{
    private const MAX_BYTES = 5242880;
    private string $root;

    public function __construct()
    {
        $configured = getenv('MAHARA_SECURITY_IMAGE_DIR');
        $this->root = $configured !== false && trim($configured) !== ''
            ? rtrim($configured, DIRECTORY_SEPARATOR)
            : dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'mahara-private' . DIRECTORY_SEPARATOR . 'security';
        $documentRootValue = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $documentRoot = $documentRootValue !== '' ? (realpath($documentRootValue) ?: $documentRootValue) : '';
        $candidate = realpath($this->root) ?: $this->root;
        if ($documentRoot !== '' && $this->isWithin($candidate, $documentRoot)) {
            throw new \RuntimeException('Le stockage des images doit être hors du répertoire public.');
        }
    }

    public function saveJpeg(string $temporaryPath, string $bytes): string
    {
        if (!$this->isValidJpeg($temporaryPath, $bytes)) {
            throw new \InvalidArgumentException('Image JPEG invalide ou contenant des métadonnées interdites.');
        }
        if (!is_dir($this->root) && !mkdir($this->root, 0700, true) && !is_dir($this->root)) {
            throw new \RuntimeException('Stockage sécurisé indisponible.');
        }
        $resolvedRoot = realpath($this->root);
        $documentRootValue = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $documentRoot = $documentRootValue !== '' ? (realpath($documentRootValue) ?: $documentRootValue) : '';
        if ($resolvedRoot === false || ($documentRoot !== '' && $this->isWithin($resolvedRoot, $documentRoot))) {
            throw new \RuntimeException('Le stockage des images doit être hors du répertoire public.');
        }
        $this->root = $resolvedRoot;
        @chmod($this->root, 0700);
        $name = bin2hex(random_bytes(32)) . '.jpg';
        $path = $this->root . DIRECTORY_SEPARATOR . $name;
        $written = file_put_contents($path, $bytes, LOCK_EX);
        if ($written !== strlen($bytes)) {
            @unlink($path);
            throw new \RuntimeException('Écriture de l’image impossible.');
        }
        @chmod($path, 0600);
        return $name;
    }

    public function resolve(string $name): ?string
    {
        if (!preg_match('/\A[a-f0-9]{64}\.jpg\z/D', $name)) return null;
        $root = realpath($this->root);
        $path = $root ? realpath($root . DIRECTORY_SEPARATOR . $name) : false;
        return $root && $path && is_file($path) && $this->isWithin($path, $root) ? $path : null;
    }

    public function delete(string $name): bool
    {
        $path = $this->resolve($name);
        return $path !== null && unlink($path);
    }

    private function isValidJpeg(string $temporaryPath, string $bytes): bool
    {
        if (!class_exists(\finfo::class) || !function_exists('getimagesize') || strlen($bytes) < 4 || strlen($bytes) > self::MAX_BYTES) return false;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $image = @getimagesize($temporaryPath);
        if ($mime !== 'image/jpeg' || !$image || ($image['mime'] ?? '') !== 'image/jpeg') return false;
        if ($image[0] < 1 || $image[1] < 1 || $image[0] > 4096 || $image[1] > 4096 || $image[0] * $image[1] > 12000000) return false;
        if (!str_starts_with($bytes, "\xFF\xD8") || !str_ends_with($bytes, "\xFF\xD9")) return false;

        // Parse the JPEG header and reject metadata-bearing APP segments (except JFIF APP0).
        $offset = 2;
        $length = strlen($bytes);
        $hasBaselineFrame = false;
        while ($offset < $length) {
            if (ord($bytes[$offset]) !== 0xFF) return false;
            while ($offset < $length && ord($bytes[$offset]) === 0xFF) $offset++;
            if ($offset >= $length) return false;
            $marker = ord($bytes[$offset++]);
            if ($marker === 0xDA) {
                if (!$hasBaselineFrame || $offset + 2 > $length) return false;
                $scanLength = unpack('n', substr($bytes, $offset, 2))[1];
                if ($scanLength < 2 || $offset + $scanLength > $length) return false;
                $offset += $scanLength;
                while ($offset < $length) {
                    if (ord($bytes[$offset++]) !== 0xFF) continue;
                    while ($offset < $length && ord($bytes[$offset]) === 0xFF) $offset++;
                    if ($offset >= $length) return false;
                    $scanMarker = ord($bytes[$offset++]);
                    if ($scanMarker === 0x00 || ($scanMarker >= 0xD0 && $scanMarker <= 0xD7)) continue;
                    // Browser canvas creates baseline, single-scan JPEGs. Reject other
                    // markers after image data, including metadata and appended payloads.
                    return $scanMarker === 0xD9 && $offset === $length;
                }
                return false;
            }
            if ($marker === 0x00 || $marker === 0xD8 || ($marker >= 0xD0 && $marker <= 0xD7)) return false;
            if ($offset + 2 > $length) return false;
            $segmentLength = unpack('n', substr($bytes, $offset, 2))[1];
            if ($segmentLength < 2 || $offset + $segmentLength > $length) return false;
            if (($marker >= 0xE1 && $marker <= 0xEF) || $marker === 0xFE) return false;
            if ($marker === 0xE0 && !str_starts_with(substr($bytes, $offset + 2, $segmentLength - 2), "JFIF\0")) return false;
            if ($marker === 0xC0) $hasBaselineFrame = true;
            if (in_array($marker, [0xC1, 0xC2, 0xC3, 0xC5, 0xC6, 0xC7, 0xC9, 0xCA, 0xCB, 0xCD, 0xCE, 0xCF], true)) return false;
            $offset += $segmentLength;
        }
        return false;
    }

    private function isWithin(string $path, string $root): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/') . '/';
        $root = rtrim(str_replace('\\', '/', $root), '/') . '/';
        return DIRECTORY_SEPARATOR === '\\'
            ? str_starts_with(strtolower($path), strtolower($root))
            : str_starts_with($path, $root);
    }
}
