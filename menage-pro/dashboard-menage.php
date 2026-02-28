<?php
$pageTitle = 'Mon espace';
require_once 'includes/header.php';
requireLogin();
requireRole('menage');

$userId = $_SESSION['user_id'];
$profil = $conn->query("SELECT * FROM profils_menage WHERE user_id = $userId")->fetch_assoc();
$user   = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();
$reservations = $conn->query("SELECT r.*, u.prenom, u.nom FROM reservations r JOIN users u ON u.id = r.particulier_id WHERE r.menage_id = $userId ORDER BY r.created_at DESC");
$avis = $conn->query("SELECT a.*, u.prenom FROM avis a JOIN users u ON u.id = a.particulier_id WHERE a.menage_id = $userId ORDER BY a.created_at DESC LIMIT 5");

$totalResa  = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE menage_id=$userId")->fetch_assoc()['c'];
?>

<div style="padding:2rem;max-width:1000px;margin:0 auto">
    <h2 class="section-title">Bonjour, <?= sanitize($_SESSION['prenom']) ?> ✨</h2>

    <!-- Statut du compte -->
    <div class="alert <?= $user['statut'] === 'valide' ? 'alert-success' : ($user['statut'] === 'en_attente' ? 'alert-info' : 'alert-error') ?>">
        <?php if ($user['statut'] === 'en_attente'): ?>
             Votre profil est en cours de vérification. Vous serez notifié(e) dès qu'il sera validé.
        <?php elseif ($user['statut'] === 'valide'): ?>
             Votre profil est actif et visible par les particuliers.
        <?php else: ?>
             Votre compte est suspendu. Contactez le support.
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="margin:1.5rem 0">
        <div class="stat-card">
            <div class="stat-value"><?= $totalResa ?></div>
            <div class="stat-label">Réservations totales</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= number_format($profil['note_moyenne'] ?? 0, 1) ?>⭐</div>
            <div class="stat-label">Note moyenne</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $profil['nb_avis'] ?? 0 ?></div>
            <div class="stat-label">Avis reçus</div>
        </div>
    </div>

    <!-- Réservations -->
    <h3 style="margin-bottom:1rem">Mes réservations</h3>
    <div class="table-container" style="margin-bottom:2rem">
        <table>
            <thead>
                <tr><th>Client</th><th>Date</th><th>Durée</th><th>Statut</th></tr>
            </thead>
            <tbody>
                <?php if ($reservations->num_rows === 0): ?>
                    <tr><td colspan="4" style="text-align:center;color:var(--gray)">Aucune réservation pour le moment.</td></tr>
                <?php endif; ?>
                <?php while($r = $reservations->fetch_assoc()): ?>
                <tr>
                    <td><?= sanitize($r['prenom'] . ' ' . $r['nom']) ?></td>
                    <td><?= $r['date_debut'] ?></td>
                    <td><?= $r['duree'] ?></td>
                    <td>
                        <span class="badge <?= $r['statut'] === 'confirme' ? 'badge-green' : 'badge-yellow' ?>">
                            <?= $r['statut'] ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Avis reçus -->
    <h3 style="margin-bottom:1rem">Derniers avis reçus</h3>
    <?php if ($avis->num_rows === 0): ?>
        <p style="color:var(--gray)">Aucun avis pour le moment.</p>
    <?php endif; ?>
    <?php while($a = $avis->fetch_assoc()): ?>
    <div class="card" style="margin-bottom:1rem">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <strong><?= sanitize($a['prenom']) ?></strong>
            <?= stars($a['note']) ?>
        </div>
        <p style="margin-top:0.5rem;color:var(--gray);font-size:0.9rem"><?= sanitize($a['commentaire']) ?></p>
    </div>
    <?php endwhile; ?>

    <a href="/MSM2/menage-pro/complete-profile.php" class="btn btn-outline" style="margin-top:1rem">✏️ Modifier mon profil</a>
</div>

<?php require_once 'includes/footer.php'; ?>
