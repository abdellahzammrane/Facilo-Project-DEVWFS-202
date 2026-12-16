<?php
// TEST TEMPORAIRE : à supprimer après vérification
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/mongodb.php';

$extDir = (string)ini_get('extension_dir');
$result = [
    'extension_mongodb' => extension_loaded('mongodb'),
    'php_version'       => PHP_VERSION,
    'extension_dir'     => $extDir,
    'mongo_files'       => array_map('basename', glob($extDir . '/*mongo*') ?: []),
    'loaded_ini'        => php_ini_loaded_file() ?: null,
    'scanned_ini'       => php_ini_scanned_files() ?: null,
];
if (!$result['extension_mongodb']) {
    ok($result);
}

try {
    getMongoDatabase()->command(['ping' => 1]);
    $result['ping'] = true;
    $result['documents'] = getAnnoncesValidees()->countDocuments();
    ok($result);
} catch (Throwable $e) {
    error_log('Mongo test: ' . $e->getMessage());
    fail('Connexion MongoDB échouée. Voir les logs Vercel.', 500);
}
