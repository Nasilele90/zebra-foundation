<?php
/**
 * Homepage photo popup ("announcement").
 * Managed in zebra/admin_announcement.php, shown on index.php only.
 * Table: site_announcements (migration 2026-11-05_site_announcements.sql).
 */

/** The live announcement, or null (also null if the table doesn't exist yet). */
function zf_announce_active(mysqli $conn): ?array
{
    $res = @$conn->query("SELECT id, title, image_path, link_url, published_at
                          FROM site_announcements WHERE is_active = 1
                          ORDER BY published_at DESC, id DESC LIMIT 1");
    if (!$res) {
        return null;
    }
    $row = $res->fetch_assoc() ?: null;
    $res->close();
    return $row;
}

/** "Seen" key for the visitor's browser: changes whenever the popup is (re)published. */
function zf_announce_version(array $a): string
{
    return $a['id'] . '-' . strtotime((string) $a['published_at']);
}

/**
 * Make a web-sized copy of an uploaded image (max $maxW px wide, JPEG/PNG/WebP).
 * Returns the saved file's absolute path or '' on failure. Keeps PNG/WebP
 * transparency; turns very large photos into a compressed JPEG.
 */
function zf_announce_store_image(string $tmpPath, string $destDirAbs, string $baseName, int $maxW = 1400): string
{
    $info = @getimagesize($tmpPath);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return '';
    }
    [$w, $h, $type] = $info;
    $src = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
        IMAGETYPE_PNG  => @imagecreatefrompng($tmpPath),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
    };
    if (!$src) {
        return '';
    }
    $nw = min($maxW, $w);
    $nh = max(1, (int) round($h * $nw / $w));
    $dst = imagecreatetruecolor($nw, $nh);
    $keepAlpha = $type !== IMAGETYPE_JPEG;
    if ($keepAlpha) {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (!is_dir($destDirAbs)) {
        @mkdir($destDirAbs, 0755, true);
    }
    if ($keepAlpha) {
        $out = $destDirAbs . '/' . $baseName . '.png';
        $ok = imagepng($dst, $out, 7);
        if ($ok && filesize($out) > 900 * 1024) {           // big photo saved as PNG: JPEG is far smaller
            $jpg = $destDirAbs . '/' . $baseName . '.jpg';
            $flat = imagecreatetruecolor($nw, $nh);
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $dst, 0, 0, 0, 0, $nw, $nh);
            if (imagejpeg($flat, $jpg, 85)) {
                @unlink($out);
                $out = $jpg;
            }
            imagedestroy($flat);
        }
    } else {
        $out = $destDirAbs . '/' . $baseName . '.jpg';
        imageinterlace($dst, true);
        $ok = imagejpeg($dst, $out, 85);
    }
    imagedestroy($src);
    imagedestroy($dst);
    return ($ok && is_file($out)) ? $out : '';
}
