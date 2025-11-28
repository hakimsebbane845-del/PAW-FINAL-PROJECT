<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Assiduité - Accueil</title>
<style>
body{font-family:system-ui,Arial;margin:0;padding:24px;background:#f7f7f8;color:#111}
.wrap{max-width:760px;margin:0 auto}
.grid{display:grid;grid-template-columns:1fr;gap:12px;margin-top:16px}
@media(min-width:768px){.grid{grid-template-columns:repeat(3,1fr)}}
.card{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px}
.card a{display:block;margin-top:8px}
</style>
</head>
<body>
<div class="wrap">
<h1>Système de Gestion de l’Assiduité</h1>
<div class="grid">
  <div class="card"><h3>Étudiant</h3><a href="/student/">Ouvrir</a></div>
  <div class="card"><h3>Professeur</h3><a href="/teacher/">Ouvrir</a></div>
  <div class="card"><h3>Administrateur</h3><a href="/admin/">Ouvrir</a></div>
  <div class="card"><h3>API</h3><a href="/api/health.php">/api/health.php</a><a href="/api/selftest.php">/api/selftest.php</a><a href="/api/me.php">/api/me.php</a><a href="/api/login.php">/api/login.php</a><a href="/api/logout.php">/api/logout.php</a></div>
  <div class="card"><h3>Justifications</h3><p>Créer le dossier uploads/justifications pour les fichiers.</p></div>
  <div class="card"><h3>Base de données</h3><p>Importer sql/schema.sql dans MariaDB/MySQL.</p></div>
  </div>
</div>
</body>
</html>
