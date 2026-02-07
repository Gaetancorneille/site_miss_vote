<?php
require_once 'db.php';

// Récupérer candidats
$stmt = $pdo->query("SELECT * FROM candidats ORDER BY created_at DESC");
$candidats = $stmt->fetchAll();

// compter votes
$votes_count = [];
foreach ($candidats as $c) {
    $votes_count[$c['id']] = $c['vote_count'];
}

// Titre de page et meta OG par défaut
$pageTitle = 'Miss & Mister ISSJP2 — Vote en ligne';
$ogTitle = $pageTitle;
$ogDescription = 'Découvre les candidats et vote pour ton favori au concours Miss & Mister ISSJP2.';
// Image OG générale : logo ou première candidate si dispo sera gérée par header

require_once 'header.php';

// Préparer base URL pour les liens de partage WhatsApp
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>

<style>
/* Page spécifique index */
.hero {
  background: linear-gradient(180deg, rgba(201,162,39,0.08), transparent);
  padding:18px;
  border-radius:12px;
  margin-bottom:14px;
  border-left:4px solid var(--accent);
}
.hero h1{margin:0;font-size:18px}
.hero p{margin:6px 0 0 0;color:var(--muted);font-size:13px}

/* liste candidats (ligne élégante) */
.candidate-row{
  background:var(--panel);
  border-radius:12px;
  padding:12px;
  display:flex;
  gap:12px;
  align-items:center;
  margin-bottom:12px;
  border-left:4px solid rgba(201,162,39,0.08);
  transition:transform .18s ease, box-shadow .18s ease;
}
.candidate-row:hover{ transform:translateY(-4px); box-shadow:0 12px 30px rgba(2,6,12,0.5); }

.cand-photo{
  width:240px;height:440px;border-radius:8px;object-fit:cover;flex:0 0 108px;box-shadow:0 6px 18px rgba(0,0,0,0.45);
  background:linear-gradient(180deg, rgba(201,162,39,0.06), transparent);
}
.cand-info{ flex:1; min-width:0;}
.cand-name{ font-size:16px;margin:0 0 2px 0; font-weight:600; color:var(--text);}
.cand-filiere{ font-size:13px;color:var(--accent); margin:0 0 6px 0; font-weight:600;}
.cand-slogan{ font-size:13px; color:var(--muted); margin:0;}
.cand-meta{ margin-top:8px; display:flex; gap:8px; align-items:center; }

.vote-badge{
  background:rgba(0,0,0,0.25);
  padding:6px 10px;border-radius:999px;color:var(--text);font-weight:600;font-size:13px;
}

/* bouton voter doré */
.vote-button{
  background:linear-gradient(180deg,var(--accent), #b88f18);
  color:#0D0D0D;padding:10px 14px;border-radius:20px;font-weight:700;text-decoration:none;
  box-shadow:0 6px 18px rgba(201,162,39,0.12);
  white-space:nowrap;
}
.vote-button:active{ transform:translateY(1px);}

/* adaptation mobile - colonne */
@media (max-width:600px){
  .candidate-row{ flex-direction:column; align-items:center; text-align:center; padding:14px; }
  .cand-photo{ width:240px;height:440px; flex:0 0 140px;}
  .cand-meta{ justify-content:center; flex-direction:column; gap:10px; margin-top:12px;}
}
</style>

<!-- HERO -->
<div class="hero">
  <h1>Bienvenue — Concours Miss & Mister ISSJP2</h1>
  <p>Votez pour votre candidat préféré.</p>
</div>

<!-- Liste candidats -->
<?php foreach ($candidats as $c): ?>
  <div class="candidate-row" role="article" aria-label="<?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?>">
    <img src="<?= htmlspecialchars($c['photo']) ?>" alt="Photo <?= htmlspecialchars($c['prenom']) ?>" class="cand-photo">
    <div class="cand-info">
      <div class="cand-name"><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></div>
      <div class="cand-filiere"><?= htmlspecialchars($c['filiere']) ?></div>
      <div class="cand-slogan">&ldquo;<?= htmlspecialchars($c['slogan']) ?>&rdquo;</div>

      <div class="cand-meta">
        <div class="vote-badge">Votes : <?= $votes_count[$c['id']] ?></div>
      </div>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-direction:column;">
      <?php
        $voteUrl = $protocol . '://' . $host . $basePath . '/vote.php?candidat_id=' . $c['id'];
        $whatsAppText = urlencode('Je vote pour ' . $c['prenom'] . ' ' . $c['nom'] . ' au concours Miss & Mister ISSJP2 🗳️ ' . $voteUrl);
        $waUrl = 'https://wa.me/?text=' . $whatsAppText;
      ?>
      <a href="vote.php?candidat_id=<?= $c['id'] ?>" class="vote-button" aria-label="Voter pour <?= htmlspecialchars($c['prenom']) ?>">Voter</a>
      <a href="<?= $waUrl ?>" target="_blank" rel="noopener" class="text-success" style="font-size:13px;text-decoration:none;">
        <i class="bi bi-whatsapp" style="color:#1de265;"></i> Partager sur WhatsApp
      </a>
    </div>
  </div>
<?php endforeach; ?>

<?php require_once 'footer.php'; ?>
