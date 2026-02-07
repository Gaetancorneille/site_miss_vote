<?php
session_start();
require_once __DIR__ . '/../db.php';

$error = '';

// Si déjà connecté, rediriger
if (isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            // Connexion réussie
            $_SESSION['admin'] = [
                'id' => $admin['id'],
                'username' => $admin['username'],
                'nom' => $admin['nom'] ?? $admin['username']
            ];
            
            // Mettre à jour last_login
            $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
            
            header("Location: index.php");
            exit;
        } else {
            $error = 'Nom d\'utilisateur ou mot de passe incorrect';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Connexion Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="shortcut icon" href="../favicon.png" type="image/x-icon">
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
  display:flex;
  align-items:center;
  justify-content:center;
  min-height:100vh;
  padding:20px;
}
.login-card{
  background:var(--panel);
  padding:30px;
  border-radius:12px;
  width:100%;
  max-width:400px;
  box-shadow:0 18px 40px rgba(2,6,12,0.6);
  border:1px solid rgba(201,162,39,0.1);
}
.login-card h2{
  margin:0 0 8px 0;
  font-size:24px;
  text-align:center;
}
.login-card .subtitle{
  text-align:center;
  color:var(--muted);
  font-size:14px;
  margin-bottom:24px;
}
.form-group{
  margin-bottom:16px;
}
.form-group label{
  display:block;
  margin-bottom:6px;
  font-size:14px;
  font-weight:600;
}
.form-control{
  width:100%;
  padding:12px;
  border-radius:8px;
  border:1px solid rgba(255,255,255,0.1);
  background:rgba(255,255,255,0.05);
  color:var(--text);
  font-size:14px;
  font-family:'Poppins',sans-serif;
}
.form-control:focus{
  outline:none;
  border-color:var(--accent);
  background:rgba(255,255,255,0.08);
}
.btn-login{
  width:100%;
  padding:12px;
  border-radius:8px;
  border:none;
  background:linear-gradient(180deg,var(--accent),#b88f18);
  color:#0D0D0D;
  font-weight:700;
  font-size:16px;
  cursor:pointer;
  margin-top:8px;
}
.btn-login:hover{
  transform:translateY(-2px);
  box-shadow:0 6px 18px rgba(201,162,39,0.3);
}
.alert{
  padding:12px;
  border-radius:8px;
  margin-bottom:16px;
  background:rgba(217,83,79,0.2);
  border:1px solid rgba(217,83,79,0.5);
  color:#ff6b6b;
  font-size:14px;
}
.info-box{
  margin-top:20px;
  padding:12px;
  background:rgba(201,162,39,0.1);
  border-radius:8px;
  font-size:12px;
  color:var(--muted);
  text-align:center;
}
</style>
</head>
<body>
<div class="login-card">
  <h2>🔐 Connexion Admin</h2>
  <div class="subtitle">Miss & Mister ISSJP2</div>
  
  <?php if ($error): ?>
    <div class="alert"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  
  <form method="POST" action="">
    <div class="form-group">
      <label>Nom d'utilisateur</label>
      <input type="text" name="username" class="form-control" required autofocus>
    </div>
    
    <div class="form-group">
      <label>Mot de passe</label>
      <input type="password" name="password" class="form-control" required>
    </div>
    
    <button type="submit" class="btn-login">Se connecter</button>
  </form>
  
  <div class="info-box">
    Identifiants par défaut : admin / admin123
  </div>
</div>
</body>
</html>

