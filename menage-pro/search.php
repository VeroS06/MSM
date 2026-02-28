<?php
$pageTitle = 'Rechercher une aide ménagère';
require_once 'includes/header.php';

$competence = sanitize($_GET['competence'] ?? '');
$dispo = sanitize($_GET['dispo'] ?? '');
$note_min = (int)($_GET['note_min'] ?? 0);

$sql = "SELECT u.*, p.note_moyenne, p.nb_avis, p.competences, p.salaire_souhaite, p.disponibilite, p.description
        FROM users u
        JOIN profils_menage p ON u.id = p.user_id
        WHERE u.statut = 'valide' AND u.role = 'menage'";

if ($competence) $sql .= " AND p.competences LIKE '%" . $conn->real_escape_string($competence) . "%'";
if ($dispo)      $sql .= " AND p.disponibilite = '" . $conn->real_escape_string($dispo) . "'";
if ($note_min)   $sql .= " AND p.note_moyenne >= $note_min";
$sql .= " ORDER BY p.note_moyenne DESC";

$result = $conn->query($sql);
?>

<div class="section">
    <h2 class="section-title">Trouver une aide ménagère</h2>
    <p class="section-sub">Toutes nos aides sont vérifiées et validées</p>

    <form method="GET" class="search-bar">
        <input type="text" name="competence" placeholder="🔍 Compétence (ex: Repassage)" value="<?= htmlspecialchars($competence) ?>">
        <select name="dispo">
            <option value="">Toute disponibilité</option>
            <option value="Temps plein"         <?= $dispo === 'Temps plein'         ? 'selected' : '' ?>>Temps plein</option>
            <option value="Temps partiel matin" <?= $dispo === 'Temps partiel matin' ? 'selected' : '' ?>>Matin</option>
            <option value="Temps partiel soir"  <?= $dispo === 'Temps partiel soir'  ? 'selected' : '' ?>>Soir</option>
            <option value="Week-end"            <?= $dispo === 'Week-end'            ? 'selected' : '' ?>>Week-end</option>
        </select>
        <select name="note_min">
            <option value="0">Toutes les notes</option>
            <option value="3" <?= $note_min == 3 ? 'selected' : '' ?>>3★ et plus</option>
            <option value="4" <?= $note_min == 4 ? 'selected' : '' ?>>4★ et plus</option>
            <option value="5" <?= $note_min == 5 ? 'selected' : '' ?>>5★ uniquement</option>
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
    </form>

    <div class="cards-grid">
        <?php if (!$result || $result->num_rows === 0): ?>
            <p style="grid-column:1/-1;text-align:center;color:var(--gray)">Aucun profil trouvé avec ces critères.</p>
        <?php endif; ?>

        <?php while($u = $result->fetch_assoc()): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-avatar"><?= strtoupper($u['prenom'][0]) ?></div>
                <div>
                    <div class="card-name"><?= sanitize($u['prenom']) ?> <?= strtoupper($u['nom'][0]) ?>.</div>
                    <div class="card-sub"><?= sanitize($u['disponibilite']) ?></div>
                </div>
                <div style="margin-left:auto">
                    <span class="badge badge-green">Vérifié ✓</span>
                </div>
            </div>

            <?= stars(round($u['note_moyenne'])) ?>
            <small style="color:var(--gray)">(<?= $u['nb_avis'] ?> avis)</small>

            <p style="margin:0.8rem 0;font-size:0.9rem;color:var(--gray)">
                <?= sanitize(substr($u['description'] ?? '', 0, 100)) ?>...
            </p>

            <div class="tags">
                <?php foreach (explode(',', $u['competences']) as $c): ?>
                    <span class="tag"><?= sanitize(trim($c)) ?></span>
                <?php endforeach; ?>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem">
                <strong style="color:var(--primary)"><?= number_format($u['salaire_souhaite']) ?> F/mois</strong>
                <?php if (isLoggedIn() && $_SESSION['role'] === 'particulier'): ?>
                    <a href="/MSM2/menage-pro/reserve.php?id=<?= $u['id'] ?>" class="btn btn-primary btn-sm">Réserver</a>
                <?php elseif (!isLoggedIn()): ?>
                    <a href="/MSM2/menage-pro/login.php" class="btn btn-outline btn-sm">Connexion pour réserver</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
