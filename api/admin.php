<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/mongodb.php';

$action = action();
$uid    = require_auth();
$pdo    = getDatabase();

// Réservé aux administrateurs
$role = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$role->execute([$uid]);
if ($role->fetchColumn() !== 'admin') {
    fail('Accès réservé aux administrateurs.', 403);
}

// Annonce prête à être copiée dans MongoDB (format imposé par le sprint)
const AD_SELECT = "SELECT a.id, a.title, a.price, a.city, a.created_at, a.validation_status,
                          COALESCE(pc.name, c.name) AS category_name, u.name AS seller_name
                   FROM ads a
                   JOIN users u ON u.id = a.user_id
                   JOIN categories c ON c.id = a.category_id
                   LEFT JOIN categories pc ON pc.id = c.parent_id";

function to_annonce(array $r): array
{
    return [
        'annonce_id' => (int)$r['id'],
        'titre'      => $r['title'],
        'categorie'  => $r['category_name'],
        'ville'      => $r['city'],
        'prix'       => (float)$r['price'],
        'vendeur'    => $r['seller_name'],
    ];
}

// GET /api/admin.php?action=pending   (annonces en attente)
if ($action === 'pending' && method() === 'GET') {
    $rows = $pdo->query(AD_SELECT . " WHERE a.validation_status = 'en_attente' ORDER BY a.created_at ASC")->fetchAll();
    ok(['ads' => $rows]);
}

// GET /api/admin.php?action=validated   (annonces validées, avec le total)
if ($action === 'validated' && method() === 'GET') {
    $rows = $pdo->query(AD_SELECT . " WHERE a.validation_status = 'validee' ORDER BY a.validated_at DESC LIMIT 100")->fetchAll();
    ok(['ads' => $rows]);
}

// POST /api/admin.php?action=validate&id=12
// MySQL/TiDB d'abord, puis copie dans MongoDB. Rejouable sans doublon (annonce_id unique).
if ($action === 'validate' && method() === 'POST') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare(AD_SELECT . ' WHERE a.id = ?');
    $stmt->execute([$id]);
    $ad = $stmt->fetch();
    if (!$ad) {
        fail('Annonce introuvable.', 404);
    }
    if ($ad['validation_status'] === 'refusee') {
        fail('Annonce refusée : impossible de la valider.', 409);
    }

    $pdo->prepare("UPDATE ads SET validation_status = 'validee', validated_at = COALESCE(validated_at, NOW()) WHERE id = ?")
        ->execute([$id]);

    $mongo = false;
    try {
        $inserted = mongo_save_annonce_validee(to_annonce($ad));
        $mongo = true;
    } catch (Throwable $e) {
        error_log('admin validate mongo: ' . $e->getMessage());
        $inserted = false;
    }
    ok([
        'message'        => $mongo ? 'Annonce validée et copiée dans MongoDB.' : 'Annonce validée, mais la copie MongoDB a échoué (réessayez « Synchroniser »).',
        'mongo_synced'   => $mongo,
        'mongo_inserted' => $inserted,
    ]);
}

// POST /api/admin.php?action=reject&id=12
if ($action === 'reject' && method() === 'POST') {
    $id = (int)($_GET['id'] ?? 0);
    $u = $pdo->prepare("UPDATE ads SET validation_status = 'refusee' WHERE id = ? AND validation_status = 'en_attente'");
    $u->execute([$id]);
    if ($u->rowCount() === 0) {
        fail("Annonce introuvable ou déjà traitée.", 404);
    }
    ok(['message' => 'Annonce refusée.']);
}

// POST /api/admin.php?action=sync
// Copie toutes les annonces validées dans MongoDB (rattrapage des annonces antérieures ou des échecs). Sans doublon.
if ($action === 'sync' && method() === 'POST') {
    $rows = $pdo->query(AD_SELECT . " WHERE a.validation_status = 'validee' ORDER BY a.id LIMIT 500")->fetchAll();
    $res  = mongo_save_annonces_validees(array_map('to_annonce', $rows));
    ok(['message' => 'Synchronisation terminée.', 'total' => count($rows)] + $res);
}

fail('Action inconnue.', 404);
