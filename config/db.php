<?php
function getDatabase(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host     = getenv('DB_HOST');
    $port     = getenv('DB_PORT');
    $name     = getenv('DB_NAME');
    $user     = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');
    $caPath   = dirname(__DIR__) . '/certs/isrgrootx1.pem';

    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";

    // Compatible PHP 8.4+ (\Pdo\Mysql) et versions plus anciennes (PDO::MYSQL_ATTR_*)
    $sslCa     = defined('Pdo\Mysql::ATTR_SSL_CA') ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
    $sslVerify = defined('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
        ? \Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT
        : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;

    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        $sslCa                       => $caPath,
        $sslVerify                   => true,
    ]);
    return $pdo;
}
