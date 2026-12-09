<?php

declare(strict_types=1);

/** Validation for card art uploaded in the admin: PNG or SVG, small, and inert. */
final class Upload
{
    public const MAX_BYTES = 512 * 1024;
    public const MAX_SIDE = 2000;

    /**
     * Checks raw file bytes. Returns the extension to store ('png' or 'svg').
     * Throws InvalidArgumentException with a translation key when the file is rejected.
     */
    public static function validate(string $bytes): string
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('upload.too_big');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if ($mime === 'image/png') {
            $size = @getimagesizefromstring($bytes);
            if ($size === false || $size[2] !== IMAGETYPE_PNG || max($size[0], $size[1]) > self::MAX_SIDE) {
                throw new InvalidArgumentException('upload.bad_png');
            }

            return 'png';
        }

        if (in_array($mime, ['image/svg+xml', 'image/svg', 'text/xml', 'application/xml', 'text/plain', 'text/html'], true) && self::isSafeSvg($bytes)) {
            return 'svg';
        }

        throw new InvalidArgumentException('upload.bad_type');
    }

    /** An SVG passes only with an <svg> root and no script, event handler, entity or outside reference. */
    public static function isSafeSvg(string $svg): bool
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY|<\?xml-stylesheet|<script|<foreignObject|<iframe|<embed|<object|javascript:|\son\w+\s*=/i', $svg)) {
            return false;
        }
        // href and url() may only point inside the file.
        if (preg_match('/href\s*=\s*["\'](?!#)/i', $svg) || preg_match('/url\(\s*["\']?(?!#)/i', $svg) || preg_match('/@import/i', $svg)) {
            return false;
        }
        $doc = new DOMDocument();
        if (!@$doc->loadXML($svg, LIBXML_NONET)) {
            return false;
        }

        return $doc->documentElement !== null && strtolower($doc->documentElement->localName) === 'svg';
    }

    /** Validates and stores an uploaded file. Returns the stored file name. */
    public static function store(array $file, string $dir): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('upload.failed');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('upload.too_big');
        }
        $bytes = (string) file_get_contents($file['tmp_name']);
        $name = bin2hex(random_bytes(12)) . '.' . self::validate($bytes);
        @mkdir($dir, 0775, true);
        file_put_contents($dir . '/' . $name, $bytes);

        return $name;
    }
}
