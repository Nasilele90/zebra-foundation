<?php
/**
 * Loads private credentials from a file kept OUTSIDE the public web root.
 * Contains no secrets itself — safe to deploy.
 *
 * Search order:
 *   1. ZEBRA_SECRETS_FILE environment variable (if set)
 *   2. <parent of site root>/private/zebra-secrets.php       (Hostinger: next to public_html)
 *   3. <grandparent of site root>/private/zebra-secrets.php  (XAMPP: C:\xampp\private)
 */
if (!function_exists('zebra_secrets')) {
    function zebra_secrets(): array
    {
        static $secrets = null;
        if ($secrets !== null) {
            return $secrets;
        }

        $siteRoot   = dirname(__DIR__);
        $candidates = array_filter([
            getenv('ZEBRA_SECRETS_FILE') ?: null,
            dirname($siteRoot) . '/private/zebra-secrets.php',
            dirname($siteRoot, 2) . '/private/zebra-secrets.php',
        ]);

        foreach ($candidates as $file) {
            if (is_file($file)) {
                $loaded = require $file;
                if (is_array($loaded)) {
                    return $secrets = $loaded;
                }
            }
        }

        error_log('Zebra: secrets file not found. Looked in: ' . implode(', ', $candidates));
        http_response_code(500);
        die('Server configuration error.');
    }
}
