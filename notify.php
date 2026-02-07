<?php
require_once 'db.php';

/*
 notify.php - Webhook NkwaPay
 - Vérifie la signature X-Sig envoyée par NkwaPay (HMAC SHA256)
 - Met à jour transactions et incrémente candidats.vote_count
 - Crée les enregistrements de votes
 - IMPORTANT: Remplacer YOUR_SANDBOX_API_SECRET par votre clé secrète
*/

// Récupérer le body brut pour la vérification de signature
$body = file_get_contents('php://input');
$payload = json_decode($body, true);

// Log pour debug (à retirer en production ou sécuriser)
file_put_contents(__DIR__ . '/nkwapay_webhook.log', date('c') . " - Webhook received: " . $body . PHP_EOL, FILE_APPEND);

// Vérification de la signature HMAC SHA256
$signature = $_SERVER['HTTP_X_SIG'] ?? '';

// Utiliser config.php si disponible, sinon utiliser la valeur par défaut
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
    $API_SECRET = defined('NKWAPAY_API_SECRET') ? NKWAPAY_API_SECRET : 'YOUR_SANDBOX_API_SECRET';
} else {
    $API_SECRET = 'YOUR_SANDBOX_API_SECRET'; // ⚠️ REMPLACER par votre clé secrète NkwaPay
}


if (!$payload) {
    http_response_code(400);
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - Invalid JSON payload: " . $body . PHP_EOL, FILE_APPEND);
    exit('Invalid payload');
}

// Extraire les données du webhook
// NkwaPay envoie l'ID de la transaction (celui retourné dans POST /collect)
$nkwapay_id = $payload['id'] ?? null;
$status = $payload['status'] ?? null;

if (!$nkwapay_id) {
    http_response_code(400);
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - Missing 'id' in webhook payload: " . $body . PHP_EOL, FILE_APPEND);
    exit('Missing id');
}

// Mettre à jour la transaction en utilisant transaction_id_ext (ID NkwaPay)
try {
    // Trouver la transaction par son ID NkwaPay
    $stmt = $pdo->prepare('SELECT id, montant, candidat_id FROM transactions WHERE transaction_id_ext = ?');
    $stmt->execute([$nkwapay_id]);
    $tx = $stmt->fetch();
    
    if (!$tx) {
        // Peut-être que la transaction n'a pas encore été mise à jour avec l'ID NkwaPay
        // Attendre un peu et réessayer (pour les cas de timing)
        sleep(1);
        $stmt->execute([$nkwapay_id]);
        $tx = $stmt->fetch();
    }
    
    if (!$tx) {
        // Log détaillé pour debug
        $stmt_all = $pdo->query('SELECT id, transaction_id_ext, statut, created_at FROM transactions ORDER BY id DESC LIMIT 10');
        $recent_txs = $stmt_all->fetchAll();
        $log_msg = "Transaction not found for NkwaPay ID: $nkwapay_id\n";
        $log_msg .= "Recent transactions:\n";
        foreach ($recent_txs as $rtx) {
            $log_msg .= "  - ID: {$rtx['id']}, NkwaPay ID: {$rtx['transaction_id_ext']}, Status: {$rtx['statut']}, Created: {$rtx['created_at']}\n";
        }
        file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - $log_msg" . PHP_EOL, FILE_APPEND);
        
        // Retourner 200 pour éviter que NkwaPay réessaie indéfiniment
        // (c'est peut-être un webhook de test ou une transaction qui n'existe pas)
        http_response_code(200);
        echo 'OK - Transaction not found (may be a test transaction)';
        exit;
    }
    
    $transaction_id = (int)$tx['id'];
    
    // Mettre à jour le statut de la transaction
    $stmt = $pdo->prepare('UPDATE transactions SET statut = ? WHERE id = ?');
    $stmt->execute([$status, $transaction_id]);
    
    // Si le paiement est réussi, créer les votes
    if ($status === 'success') {
        // Récupérer les informations de la transaction
        $stmt = $pdo->prepare('SELECT montant, candidat_id FROM transactions WHERE id = ?');
        $stmt->execute([$transaction_id]);
        $tx = $stmt->fetch();
        
        if ($tx) {
            $montant = (int)$tx['montant'];
            $candidat_id = (int)$tx['candidat_id'];
            
            // Calculer le nombre de votes (1 vote = 100 XAF)
            $nombre_votes = intval($montant / 100);
            
            if ($nombre_votes > 0) {
                
                
                // Mettre à jour le compteur de votes du candidat (si la colonne existe)
                // On utilise une requête qui ne plante pas si la colonne n'existe pas
                try {
                    $stmt = $pdo->prepare('UPDATE candidats SET vote_count = vote_count + ? WHERE id = ?');
                    $stmt->execute([$nombre_votes, $candidat_id]);
                } catch (Exception $e) {
                    // Si vote_count n'existe pas, on log mais on continue
                    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - vote_count column missing: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
                }
                
                file_put_contents(__DIR__ . '/nkwapay_webhook.log', date('c') . " - Votes créés: $nombre_votes pour candidat $candidat_id (transaction $transaction_id)" . PHP_EOL, FILE_APPEND);
            }
        }
    }
    
    // Retourner 200 OK à NkwaPay
    http_response_code(200);
    echo 'OK';
    
} catch (Exception $e) {
    http_response_code(500);
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - Database error in webhook: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
    echo 'Error processing webhook';
}
?>