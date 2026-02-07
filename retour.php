<?php
require_once 'db.php';

// retour.php - Page de confirmation après paiement
$tid = isset($_GET['tid']) ? (int)$_GET['tid'] : 0;
$status_param = isset($_GET['status']) ? $_GET['status'] : null;

// Récupérer le statut de la transaction
$transaction_status = 'pending';
$message = '';
$show_confetti = false;

if ($tid > 0) {
    $stmt = $pdo->prepare('SELECT statut FROM transactions WHERE id = ?');
    $stmt->execute([$tid]);
    $tx = $stmt->fetch();
    
    if ($tx) {
        $transaction_status = $tx['statut'];
    }
}

// Déterminer le message selon le statut
switch ($transaction_status) {
    case 'success':
        $message = 'Le paiement a été confirmé. Ton vote a bien été enregistré.';
        $show_confetti = true;
        break;
    case 'pending':
        $message = 'Le paiement est en attente de confirmation. Tu recevras un SMS de confirmation.';
        break;
    case 'failed':
        $message = 'Le paiement a échoué. Veuillez réessayer.';
        break;
    default:
        $message = 'Statut du paiement: ' . htmlspecialchars($transaction_status);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Paiement confirmé</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<style>
:root{ --bg:#0A1A2F; --accent:#C9A227; --muted:#BFBFBF; --text:#EDEDED; }
body{ margin:0; font-family:'Poppins',sans-serif; background:linear-gradient(180deg,var(--bg),#081226); color:var(--text); display:flex; align-items:center; justify-content:center; min-height:100vh; padding:18px; text-align:center;}
.card{ background:#132033; padding:20px; border-radius:12px; width:100%; max-width:420px; box-shadow:0 18px 40px rgba(2,6,12,0.6); border:1px solid rgba(201,162,39,0.06);}
h1{ margin:0 0 8px 0; font-size:20px;}
p{ color:var(--muted); margin:6px 0 14px 0;}
.btn{ display:inline-block; background:var(--accent); color:#0D0D0D; padding:10px 18px; border-radius:12px; font-weight:700; text-decoration:none;}
.small{ font-size:13px; color:var(--muted); margin-top:10px;}
</style>
</head>
<body>
<div class="card">
  <?php if ($transaction_status === 'success'): ?>
    <h1>Merci pour votre vote 🎉</h1>
  <?php elseif ($transaction_status === 'pending'): ?>
    <h1>Paiement en cours ⏳</h1>
  <?php elseif ($transaction_status === 'failed'): ?>
    <h1>Paiement échoué ❌</h1>
  <?php else: ?>
    <h1>Statut du paiement</h1>
  <?php endif; ?>
  
  <p><?= htmlspecialchars($message) ?></p>

  <a href="index.php" class="btn">Retour à l'accueil</a>
  <div class="small">Transaction #: <?= htmlspecialchars($tid) ?></div>
  
  <?php if ($transaction_status === 'pending'): ?>
    <div class="small" style="margin-top: 12px; color: var(--accent);">
      💡 Le statut sera mis à jour automatiquement une fois le paiement confirmé.
    </div>
  <?php endif; ?>
</div>

<!-- confettis uniquement si succès -->
<?php if ($show_confetti): ?>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js"></script>
<script>
(function burst(){
  var duration = 2400;
  var end = Date.now() + duration;

  (function frame(){
    confetti({
      particleCount: 6,
      angle: 60,
      spread: 55,
      origin: { x: 0, y: 0.6 },
      colors: ['#C9A227','#fff9e6','#ffd77a']
    });
    confetti({
      particleCount: 6,
      angle: 120,
      spread: 55,
      origin: { x: 1, y: 0.6 },
      colors: ['#C9A227','#fff9e6','#ffd77a']
    });

    if (Date.now() < end) {
      requestAnimationFrame(frame);
    }
  }());
})();
</script>
<?php endif; ?>
</body>
</html>