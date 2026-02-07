<?php
// header.php (include en haut des pages)
$baseUrl = 'https://doughiest-leporine-edelmira.ngrok-free.dev/miss/';
$currentUrl = $baseUrl . ltrim($_SERVER['REQUEST_URI'] ?? '/');
// Préparation des meta dynamiques (titre & Open Graph)
$baseTitle = 'Miss & Mister ISSJP2 2025';
$pageTitle = isset($pageTitle) ? $pageTitle : $baseTitle;

// Image OG par défaut : logo (URL absolue)
$defaultOgImage = $baseUrl . 'logo.png';
$ogurl = $ogurl ?? $currentUrl;
$ogTitle = isset($ogTitle) ? $ogTitle : $pageTitle;
$ogDescription = isset($ogDescription) ? $ogDescription : 'Votez pour votre candidat préféré au concours Miss & Mister ISSJP2 2025.';
$ogImage = $ogImage ?? $defaultOgImage;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="shortcut icon" href="favicon.png" type="image/x-icon">

<!-- Meta Open Graph pour partage (WhatsApp, Facebook, etc.) -->
<meta property="og:type" content="website">
<meta property="og:title" content="<?= htmlspecialchars($ogTitle) ?>">
<meta property="og:description" content="<?= htmlspecialchars($ogDescription) ?>">
<meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
<meta property="og:url" content="<?= htmlspecialchars($ogurl) ?>">
<meta property="og:site_name" content="Miss & Mister ISSJP2">

<!-- Google Font Poppins -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

<!-- Bootstrap 5 (CDN) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root{
  --bg:#0A1A2F;
  --panel:#1F2A36;
  --accent:#C9A227;
  --muted:#BFBFBF;
  --text:#EDEDED;
}
*{box-sizing:border-box}
body{
  margin:0;
  font-family:'Poppins',sans-serif;
  background:linear-gradient(180deg,var(--bg),#081226);
  color:var(--text);
  -webkit-font-smoothing:antialiased;
  -moz-osx-font-smoothing:grayscale;
  padding-bottom:80px;
}

/* top bar */
.navbar-custom{
  background:transparent;
  padding:10px 12px;
  border-bottom:1px solid rgba(255,255,255,0.03);
}
.brand-title{
  display:flex;
  align-items:center;
  gap:10px;
}
.brand-title img{height:44px;border-radius:8px;}

/* small header text */
.brand-title .title{
  font-weight:600;
  font-size:15px;
  line-height:1;
  color:var(--text);
}
.brand-title .sub{font-size:11px;color:var(--muted);}

/* container fix for small screens */
.container-sm{
  max-width:960px;
  margin:0 auto;
  padding:0 14px;
}

/* responsive */
@media(max-width:600px){
  .brand-title .title{font-size:13px}
}

/* shared small utilities */
.text-muted { color:var(--muted); font-size:13px; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom">
  <div class="container-sm d-flex justify-content-between align-items-center">
    <a href="index.php" class="brand-title text-decoration-none">
      <img src="logo.png" alt="Logo">
      <div style="display:inline-block">
        <div class="title">Miss & Mister ISSJP2</div>
        <div class="sub">  Concours Officiel</div>
      </div>
    </a>

  </div>
</nav>

<div class="container-sm" style="margin-top:14px;">