<?php
$pageTitle = 'MSM - Accueil';
require_once 'includes/header.php';
?>

<section class="hero">
    <h1>Trouvez une aide ménagère<br>de confiance près de chez vous</h1>
    <p>Des professionnelles vérifiées, des documents contrôlés, une réservation sécurisée en quelques clics.</p>
    <div class="hero-btns">
        <a href="/MSM2/menage-pro/search.php" class="btn btn-accent">Trouver une aide</a>
        <a href="/MSM2/menage-pro/register.php" class="btn btn-outline" style="color:white;border-color:white;">Je suis une aide ménagère</a>
    </div>
</section>

<!-- Comment ça marche -->
<div class="section">
    <h2 class="section-title">Comment ça marche ?</h2>
    <p class="section-sub">Simple, rapide et sécurisé</p>
    <div class="steps">
        <div class="step">
            <div class="step-num">1</div>
            <h3>Créez votre compte</h3>
            <p>Inscription en quelques minutes, vérification de vos documents</p>
        </div>
        <div class="step">
            <div class="step-num">2</div>
            <h3>Parcourez les profils</h3>
            <p>Filtrez par compétences, disponibilité et note</p>
        </div>
        <div class="step">
            <div class="step-num">3</div>
            <h3>Réservez en sécurité</h3>
            <p>Paiement de 10 000 F pour confirmer votre réservation</p>
        </div>
        <div class="step">
            <div class="step-num">4</div>
            <h3>Notez le service</h3>
            <p>Laissez un avis après le service pour la communauté</p>
        </div>
    </div>
</div>

<!-- Profils récents -->
<?php
$result = $conn->query("
    SELECT u.*, p.note_moyenne, p.nb_avis, p.competences, p.salaire_souhaite, p.photo
    FROM users u
    JOIN profils_menage p ON u.id = p.user_id
    WHERE u.statut = 'valide'
    ORDER BY p.note_moyenne DESC
    LIMIT 3
");
?>
<div class="section">
    <h2 class="section-title">Nos meilleures aides ménagères</h2>
    <p class="section-sub">Vérifiées et approuvées par notre équipe</p>
    <div class="cards-grid">
        <?php while($u = $result->fetch_assoc()): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-avatar"><?= strtoupper($u['prenom'][0]) ?></div>
                <div>
                    <div class="card-name"><?= sanitize($u['prenom']) ?> <?= strtoupper($u['nom'][0]) ?>.</div>
                    <div class="card-sub"><?= number_format($u['salaire_souhaite']) ?> F/mois</div>
                </div>
            </div>
            <?= stars(round($u['note_moyenne'])) ?> (<?= $u['nb_avis'] ?> avis)
            <div class="tags">
                <?php foreach (explode(',', $u['competences']) as $c): ?>
                    <span class="tag"><?= sanitize(trim($c)) ?></span>
                <?php endforeach; ?>
            </div>
            <?php if(isLoggedIn() && $_SESSION['role'] === 'particulier'): ?>
                <div style="margin-top:1rem">
                    <a href="/reserve.php?id=<?= $u['id'] ?>" class="btn btn-primary btn-sm btn-full">Réserver</a>
                </div>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
    <div style="text-align:center;margin-top:1.5rem">
        <a href="/MSM2/menage-pro/search.php" class="btn btn-outline">Voir tous les profils</a>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>