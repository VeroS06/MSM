<?php
$pageTitle = 'Paiement';
require_once 'includes/header.php';
requireLogin();
requireRole('particulier');

$reservationId = (int)($_GET['reservation'] ?? 0);
$stmt = $conn->prepare("SELECT r.*, u.prenom, u.nom FROM reservations r JOIN users u ON u.id = r.menage_id WHERE r.id = ? AND r.particulier_id = ?");
$stmt->bind_param("ii", $reservationId, $_SESSION['user_id']);
$stmt->execute();
$reservation = $stmt->get_result()->fetch_assoc();
if (!$reservation) redirect('/dashboard-particulier.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'payer') {
    $stmt = $conn->prepare("UPDATE reservations SET paiement_statut='paye', statut='confirme' WHERE id=?");
    $stmt->bind_param("i", $reservationId);
    $stmt->execute();
    redirect('/dashboard-particulier.php?success=1');
}
?>

<div class="section" style="max-width:500px">
    <h2 class="section-title">💳 Paiement sécurisé</h2>

    <div class="card" style="margin-bottom:1.5rem">
        <h3>Récapitulatif</h3>
        <div style="margin-top:1rem;color:var(--gray)">
            <p>Aide ménagère : <strong style="color:var(--dark)"><?= sanitize($reservation['prenom'] . ' ' . $reservation['nom']) ?></strong></p>
            <p>Date de début : <strong style="color:var(--dark)"><?= $reservation['date_debut'] ?></strong></p>
            <p>Durée : <strong style="color:var(--dark)"><?= $reservation['duree'] ?></strong></p>
        </div>
        <div style="border-top:2px solid var(--border);margin-top:1rem;padding-top:1rem;text-align:center">
            <div style="font-size:2rem;font-weight:700;color:var(--primary)">10 000 F CFA</div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:1rem">Moyen de paiement</h3>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.8rem;margin-bottom:1.5rem">
            <label id="lbl-orange" style="border:2px solid var(--primary);border-radius:10px;padding:1rem;text-align:center;cursor:pointer">
                <input type="radio" name="payment" value="orange" style="display:none" checked>
                <div style="font-size:1.5rem">🟠</div>
                <small><strong>Orange Money</strong></small>
            </label>
            <label id="lbl-wave" style="border:2px solid var(--border);border-radius:10px;padding:1rem;text-align:center;cursor:pointer">
                <input type="radio" name="payment" value="wave" style="display:none">
                <div style="font-size:1.5rem">🔵</div>
                <small><strong>Wave</strong></small>
            </label>
            <label id="lbl-card" style="border:2px solid var(--border);border-radius:10px;padding:1rem;text-align:center;cursor:pointer">
                <input type="radio" name="payment" value="card" style="display:none">
                <div style="font-size:1.5rem">💳</div>
                <small><strong>Carte</strong></small>
            </label>
        </div>

        <div class="form-group">
            <label>Numéro de téléphone / carte</label>
            <input type="text" placeholder="7X XXX XX XX">
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="payer">
            <button type="submit" class="btn btn-primary btn-full">✓ Confirmer le paiement de 10 000 F</button>
        </form>
        <p style="font-size:0.8rem;color:var(--gray);text-align:center;margin-top:0.8rem">🔒 Paiement 100% sécurisé</p>
    </div>
</div>

<script>
document.querySelectorAll('input[name="payment"]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('[id^="lbl-"]').forEach(l => l.style.borderColor = 'var(--border)');
        radio.closest('label').style.borderColor = 'var(--primary)';
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
