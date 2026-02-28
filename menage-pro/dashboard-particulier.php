<?php
$pageTitle = 'Mon espace';
require_once 'includes/header.php';
requireLogin();
requireRole('particulier');

$userId = $_SESSION['user_id'];

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Donner un avis
    if ($_POST['action'] === 'avis') {
        $rId      = (int)$_POST['reservation_id'];
        $menageId = (int)$_POST['menage_id'];
        $note     = (int)$_POST['note'];
        $comment  = sanitize($_POST['commentaire']);

        $check = $conn->prepare("SELECT id FROM avis WHERE reservation_id=?");
        $check->bind_param("i", $rId);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO avis (reservation_id, particulier_id, menage_id, note, commentaire) VALUES (?,?,?,?,?)");
            $stmt->bind_param("iiiis", $rId, $userId, $menageId, $note, $comment);
            $stmt->execute();
            updateNote($conn, $menageId);
        }
        redirect('/dashboard-particulier.php?msg=avis');
    }

    // Annuler une réservation
    if ($_POST['action'] === 'annuler') {
        $rId = (int)$_POST['reservation_id'];
        $stmt = $conn->prepare("UPDATE reservations SET statut='annule' WHERE id=? AND particulier_id=? AND statut='en_attente'");
        $stmt->bind_param("ii", $rId, $userId);
        $stmt->execute();
        redirect('/dashboard-particulier.php?msg=annule');
    }
}

$reservations = $conn->query("
    SELECT r.*, u.prenom, u.nom
    FROM reservations r
    JOIN users u ON u.id = r.menage_id
    WHERE r.particulier_id = $userId
    ORDER BY r.created_at DESC
");
?>

<div style="padding:2rem;max-width:1000px;margin:0 auto">
    <h2 class="section-title">Bonjour, <?= sanitize($_SESSION['prenom']) ?> 👋</h2>

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'avis'): ?>
            <div class="alert alert-success">⭐ Merci pour votre avis !</div>
        <?php elseif ($_GET['msg'] === 'annule'): ?>
            <div class="alert alert-error">❌ Réservation annulée.</div>
        <?php elseif ($_GET['msg'] === 'success'): ?>
            <div class="alert alert-success">✅ Réservation confirmée avec succès !</div>
        <?php endif; ?>
    <?php endif; ?>

    <h3 style="margin:2rem 0 1rem;font-size:1.2rem">Mes réservations</h3>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Aide ménagère</th>
                    <th>Date début</th>
                    <th>Durée</th>
                    <th>Statut</th>
                    <th>Paiement</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reservations->num_rows === 0): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--gray);padding:2rem">
                            Aucune réservation pour le moment.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php while($r = $reservations->fetch_assoc()): ?>
                <tr>
                    <td><strong><?= sanitize($r['prenom'] . ' ' . $r['nom']) ?></strong></td>
                    <td><?= date('d/m/Y', strtotime($r['date_debut'])) ?></td>
                    <td><?= $r['duree'] ?></td>
                    <td>
                        <?php
                        $badgeClass = match($r['statut']) {
                            'confirme'   => 'badge-green',
                            'termine'    => 'badge-green',
                            'annule'     => 'badge-red',
                            default      => 'badge-yellow'
                        };
                        $statutLabel = match($r['statut']) {
                            'confirme'   => 'Confirmé',
                            'termine'    => '🏁 Terminé',
                            'annule'     => 'Annulé',
                            'en_attente' => '⏳ En attente',
                            default      => $r['statut']
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?>"><?= $statutLabel ?></span>
                    </td>
                    <td>
                        <span class="badge <?= $r['paiement_statut'] === 'paye' ? 'badge-green' : 'badge-red' ?>">
                            <?= $r['paiement_statut'] === 'paye' ? 'Payé' : '⚠️ Non payé' ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        $hasAvis = $conn->query("SELECT id FROM avis WHERE reservation_id = {$r['id']}")->num_rows > 0;
                        ?>

                        <?php if (($r['statut'] === 'termine' || $r['statut'] === 'confirme') && !$hasAvis): ?>
                            <!-- Bouton donner un avis -->
                            <button onclick="openAvis(<?= $r['id'] ?>, <?= $r['menage_id'] ?>)"
                                    class="btn btn-sm btn-accent">
                                ⭐ Donner un avis
                            </button>

                        <?php elseif ($hasAvis): ?>
                            <span style="color:var(--primary);font-size:0.85rem"> Avis donné</span>

                        <?php endif; ?>

                        <?php if ($r['statut'] === 'en_attente'): ?>
                            <!-- Bouton annuler -->
                            <button onclick="confirmAnnuler(<?= $r['id'] ?>)"
                                    class="btn btn-sm btn-danger">
                                ❌ Annuler
                            </button>
                        <?php endif; ?>

                        <?php if ($r['statut'] === 'annule'): ?>
                            <span style="color:var(--gray);font-size:0.85rem">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top:2rem">
        <a href="/MSM2/menage-pro/search.php" class="btn btn-primary">+ Nouvelle réservation</a>
    </div>
</div>

<!-- Modal Avis -->
<div class="modal-overlay" id="avisModal">
    <div class="modal">
        <div class="modal-title">Laisser un avis ⭐</div>
        <form method="POST">
            <input type="hidden" name="action" value="avis">
            <input type="hidden" name="reservation_id" id="avisResId">
            <input type="hidden" name="menage_id" id="avisMenageId">

            <div class="form-group">
                <label>Note</label>
                <div style="display:flex;gap:0.5rem;margin-bottom:0.5rem" id="starRating">
                    <?php for($i=1;$i<=5;$i++): ?>
                    <span onclick="setNote(<?=$i?>)"
                          style="font-size:2rem;cursor:pointer;color:#D1D5DB"
                          id="star-<?=$i?>">★</span>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="note" id="noteInput" value="5" required>
            </div>

            <div class="form-group">
                <label>Commentaire</label>
                <textarea name="commentaire" placeholder="Décrivez votre expérience..." rows="4"></textarea>
            </div>

            <div style="display:flex;gap:1rem">
                <button type="submit" class="btn btn-primary" style="flex:1">Envoyer</button>
                <button type="button" onclick="closeAvis()" class="btn btn-outline">Annuler</button>
            </div>
        </form>
    </div>
</div>

<!-- Form caché pour annulation -->
<form method="POST" id="annulerForm" style="display:none">
    <input type="hidden" name="action" value="annuler">
    <input type="hidden" name="reservation_id" id="annulerResId">
</form>

<script>
// Modal avis
function openAvis(resId, menageId) {
    document.getElementById('avisResId').value = resId;
    document.getElementById('avisMenageId').value = menageId;
    document.getElementById('avisModal').classList.add('active');
    setNote(5);
}
function closeAvis() {
    document.getElementById('avisModal').classList.remove('active');
}

// Étoiles interactives
function setNote(n) {
    document.getElementById('noteInput').value = n;
    for(let i=1;i<=5;i++) {
        const star = document.getElementById('star-'+i);
        star.style.color = i <= n ? 'var(--accent)' : '#D1D5DB';
    }
}

// Annulation avec confirmation
function confirmAnnuler(resId) {
    if(confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')) {
        document.getElementById('annulerResId').value = resId;
        document.getElementById('annulerForm').submit();
    }
}

// Fermer modal en cliquant dehors
document.getElementById('avisModal').addEventListener('click', function(e) {
    if(e.target === this) closeAvis();
});
</script>

<?php require_once 'includes/footer.php'; ?>