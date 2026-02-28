<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'MSM - Trouvez une aide ménagère de confiance' ?></title>
    <link rel="stylesheet" href="/MSM2/menage-pro/css/style.css">
</head>
<body>
<nav>
    <a href="/MSM2/menage-pro/index.php" class="logo">M<span>S</span>M</a>
    <div class="nav-links">
        <a href="/MSM2/menage-pro/search.php">Trouver une aide</a>
        <?php if (isLoggedIn()): ?>
            <?php if ($_SESSION['role'] === 'menage'): ?>
                <a href="/MSM2/menage-pro/dashboard-menage.php">Mon espace</a>
            <?php elseif ($_SESSION['role'] === 'admin'): ?>
                <a href="/MSM2/menage-pro/admin/index.php">Administration</a>
            <?php else: ?>
                <a href="/MSM2/menage-pro/dashboard-particulier.php">Mon espace</a>
            <?php endif; ?>
            <a href="/MSM2/menage-pro/logout.php" class="btn btn-outline btn-sm">Déconnexion</a>
        <?php else: ?>
            <a href="/MSM2/menage-pro/login.php">Connexion</a>
            <a href="/MSM2/menage-pro/register.php" class="btn btn-primary btn-sm">S'inscrire</a>
        <?php endif; ?>
    </div>
</nav>
