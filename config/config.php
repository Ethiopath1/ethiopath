<?php
/**
 * Ethiopath Application Configuration
 * Designed for XAMPP (Apache + MySQL + PHP 8+) and built-in PHP server.
 */

declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
}

// Optional per-server config override (ignored by Git so live DB secrets stay safe across updates)
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('APP_NAME')) define('APP_NAME', 'Ethiopath');
if (!defined('APP_TAGLINE')) define('APP_TAGLINE', 'Ethiopian Job & Opportunity Platform');

// Database credentials (XAMPP defaults; override in config.local.php or environment variables)
if (!defined('DB_HOST')) define('DB_HOST', getenv('ETHIOPATH_DB_HOST') ?: '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', getenv('ETHIOPATH_DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('ETHIOPATH_DB_NAME') ?: 'ethiopath');
if (!defined('DB_USER')) define('DB_USER', getenv('ETHIOPATH_DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('ETHIOPATH_DB_PASS') !== false ? getenv('ETHIOPATH_DB_PASS') : '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// Private file storage for job seeker CVs (never publicly served)
define('CV_STORAGE_DIR', ROOT_PATH . '/storage/cvs');
define('MAX_CV_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB

// Detect base URL path dynamically so app works in /ethiopath, /Web 2, or root /
if (!defined('BASE_URL')) {
    $baseUrl = '';
    if (PHP_SAPI !== 'cli' && !empty($_SERVER['SCRIPT_FILENAME']) && !empty($_SERVER['SCRIPT_NAME'])) {
        $scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']) ?: $_SERVER['SCRIPT_FILENAME']);
        $rootNorm = rtrim(str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH), '/');
        if (stripos($scriptFile, $rootNorm) === 0) {
            $relScript = substr($scriptFile, strlen($rootNorm)); // e.g. /admin/index.php
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
            if ($relScript !== '' && substr($scriptName, -strlen($relScript)) === $relScript) {
                $baseUrl = substr($scriptName, 0, strlen($scriptName) - strlen($relScript));
            }
        }
    }
    define('BASE_URL', rtrim($baseUrl, '/'));
}

date_default_timezone_set('Africa/Addis_Ababa');
