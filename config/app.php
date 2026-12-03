<?php
date_default_timezone_set('Asia/Jakarta');

$localConfig = is_file(__DIR__ . '/app.local.php') ? require __DIR__ . '/app.local.php' : [];
$readEnvironmentValue = static function ($name, $default) use ($localConfig) {
    if (isset($localConfig[$name])) {
        return (string)$localConfig[$name];
    }
    $value = getenv($name);
    return $value === false ? $default : $value;
};

$appEnvironment = $readEnvironmentValue('APP_ENV', 'local');
$databasePassword = $readEnvironmentValue('DB_PASSWORD', '');
$databaseUser = $readEnvironmentValue('DB_USER', 'root');

if ($appEnvironment === 'production') {
    ini_set('display_errors', '0');
}

if ($appEnvironment === 'production' && ($databaseUser === 'root' || $databasePassword === '')) {
    throw new RuntimeException('Production database credentials must be configured with a dedicated user and password.');
}

$secureCookie = $readEnvironmentValue('SESSION_COOKIE_SECURE', '') === '1'
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

return [
    'environment' => $appEnvironment,
    'database' => [
        'host' => $readEnvironmentValue('DB_HOST', 'localhost'),
        'user' => $databaseUser,
        'password' => $databasePassword,
        'name' => $readEnvironmentValue('DB_NAME', 'e_grocery'),
    ],
    'whatsapp_phone' => $readEnvironmentValue('WHATSAPP_PHONE', ''),
    'session_cookie_secure' => $secureCookie,
];
