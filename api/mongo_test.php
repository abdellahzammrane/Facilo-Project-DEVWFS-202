<?php
// TEST TEMPORAIRE : à supprimer après vérification
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/mongodb.php';

$result = ['extension_mongodb' => extension_loaded('mongodb')];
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
