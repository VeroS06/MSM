<?php
$pageTitle = 'Réserver';
require_once 'includes/header.php';
requireLogin();
requireRole('particulier');

$menageId = (int)($_GET['id'] ?? 0);
if (!$menageId) redirect('/search.php');

$stmt = $conn->prepare("SELECT u.*, p.salaire_souhaite, p.competences, p.disponibilite
                        FROM users u
                        JOIN profils_menage p ON u.id = p.user_id
                        WHERE u.id = ? AND u.statut = 'valide'");
$stmt->bind_param("i", $menageId);
$stmt->execute();
$menage = $stmt->get_result()->fetch_assoc();
if (!$menage) redirect('/search.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date_debut'];
    $duree = sanitize($_POST['duree']);
    $userId = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO reservations (particulier_id, menage_id, date_debut, duree, statut, paiement_statut) VALUES (?,?,?,?,'en_attente','non_paye')");
    $stmt->bind_param("iiss", $userId, $menageId, $date, $duree);

    if ($stmt->execute()) {
        $reservationId = $conn->insert_id;
        redirect('/payment.php?reservation=' . $reservationId);
    } else {
        $error = "Erreur lors de la réservation.";
    }
}
?>

<div class="section" style="max-width:700px">
    <h2 class="section-title">Réserver <?= sanitize($menage['prenom']) ?></h2>

    <div class="card" style="margin-bottom:1.5rem">
        <div class="card-header">
            <div class="card-avatar"><?= strtoupper($menage['prenom'][0]) ?></div>
            <div>
                <div class="card-name"><?= sanitize($menage['prenom'] . ' ' . $menage['nom']) ?></div>
                <div class="card-sub"><?= sanitize($menage['disponibilite']) ?></div>
            </div>
        </div>
        <div class="tags">
            <?php foreach (explode(',', $menage['competences']) as $c): ?>
                <span class="tag"><?= sanitize(trim($c)) ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <div class="card">
        <h3 style="margin-bottom:1.5rem">Détails de la réservation</h3>
        <form method="POST">
            <div class="form-group">
                <label>Date de début</label>
                <input type="date" name="date_debut" required min="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label>Durée souhaitée</label>
                <select name="duree" required>
                    <option value="1 semaine">1 semaine</option>
                    <option value="1 mois">1 mois</option>
                    <option value="3 mois">3 mois</option>
                    <option value="6 mois">6 mois</option>
                    <option value="1 an">1 an</option>
                    <option value="Indéfini">Indéfini</option>
                </select>
            </div>

            <div style="background:var(--light);border-radius:12px;padding:1.2rem;margin:1rem 0;text-align:center">
                <p style="color:var(--gray);font-size:0.9rem">Frais de réservation</p>
                <div style="font-size:2.5rem;font-weight:700;color:var(--primary)">10 000 F</div>
                <p style="font-size:0.8rem;color:var(--gray)">Ce montant garantit et sécurise votre réservation</p>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Continuer vers le paiement →</button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
