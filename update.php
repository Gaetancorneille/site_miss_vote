<?php
/**
 * update_transaction.php
 * Exemple :
 * update_transaction.php?id=12&ext=NKWP_879845&status=success
 */

require_once 'db.php';

$id     = isset($_GET['tid']) ? (int)$_GET['id'] : 0;
$ext    = $_GET['id'] ?? '';
$status = $_GET['st'] ?? '';

$allowedStatus = ['success','failed','pending'];

if ($id <= 0 || empty($ext) || !in_array($status, $allowedStatus)) {
    http_response_code(400);
    exit('Paramètres invalides');
}

/* =============================
   Charger la transaction
============================= */
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id=?");
$stmt->execute([$id]);
$tx = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tx) {
    http_response_code(404);
    exit('Transaction introuvable');
}

/* =============================
   Éviter double traitement
============================= */
if ($tx['statut'] === 'success') {
    header("Location: retour.php?tid=".$id);
    exit;
}

/* =============================
   Calcul des votes
============================= */
$votes = intval($tx['montant'] / 100);

/* =============================
   Mise à jour BDD
============================= */
$pdo->beginTransaction();

$pdo->prepare("
    UPDATE transactions
    SET statut=?, transaction_id_ext=?, votes=?
    WHERE id=?
")->execute([$status, $ext, $votes, $id]);

if ($status === 'success') {
    $pdo->prepare("
        UPDATE candidats
        SET vote_count = vote_count + ?
        WHERE id=?
    ")->execute([$votes, $tx['candidat_id']]);
}

$pdo->commit();

/* =============================
   REDIRECTION CONFIRMATION
============================= */
header("Location: retour.php?tid=".$id);
exit;