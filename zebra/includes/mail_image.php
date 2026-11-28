<?php
/**
 * Email-sized copies of uploaded images.
 *
 * Scholarship photos are uploaded at full resolution (often 2–5 MB PNGs).
 * Embedding the original in every announcement made each email ~4 MB after
 * base64, so notifying all students pushed tens of MB to Gmail inside one
 * page request and hit PHP's 120 s limit ("Maximum execution time … SMTP.php").
 *
 * zf_mail_image() returns a path to a JPEG at most 600 px wide (≈50–120 KB),
 * cached in uploads/mail_cache/ so it is only built once per image.
 * If the file is already small, or GD can't read it, the original is returned.
 */

const ZF_MAIL_IMG_MAX_W   = 600;
const ZF_MAIL_IMG_QUALITY = 80;
const ZF_MAIL_IMG_SMALL   = 200 * 1024;   // smaller than this: send as-is

function zf_mail_image(string $absPath): string
{
    if ($absPath === '' || !is_file($absPath)) {
        return $absPath;
    }
    $info = @getimagesize($absPath);
    if (!$info) {
        return $absPath;
    }
    [$w, $h, $type] = $info;
    if (filesize($absPath) <= ZF_MAIL_IMG_SMALL && $w <= ZF_MAIL_IMG_MAX_W * 2) {
        return $absPath;
    }
    if (!function_exists('imagecreatetruecolor')) {
        return $absPath;
    }

    $dir = dirname(__DIR__) . '/uploads/mail_cache';
    $out = $dir . '/' . sha1($absPath . '|' . filemtime($absPath) . '|' . filesize($absPath)) . '.jpg';
    if (is_file($out) && filesize($out) > 0) {
        return $out;
    }
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return $absPath;
    }

    $src = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($absPath),
        IMAGETYPE_PNG  => @imagecreatefrompng($absPath),
        IMAGETYPE_GIF  => @imagecreatefromgif($absPath),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absPath) : false,
        default        => false,
    };
    if (!$src) {
        return $absPath;
    }

    $nw = min(ZF_MAIL_IMG_MAX_W, $w);
    $nh = max(1, (int) round($h * $nw / $w));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // transparent PNG -> white, not black
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imageinterlace($dst, true);                                        // progressive: shows quickly in mail apps

    $tmp = $out . '.' . getmypid() . '.tmp';
    $ok = imagejpeg($dst, $tmp, ZF_MAIL_IMG_QUALITY) && @rename($tmp, $out);
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok) {
        @unlink($tmp);
        return $absPath;
    }
    return $out;
}

/** Give a mailing batch enough time and let it finish if the admin closes the tab. */
function zf_mail_batch_begin(): void
{
    ignore_user_abort(true);
    @set_time_limit(600);
}
