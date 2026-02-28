<?php
$pageTitle = 'Administration';
require_once '../includes/header.php';
requireLogin();
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int)$_POST['user_id'];
    $statut = $_POST['action'] === 'valider' ? 'valide' : 'suspendu';
    $stmt = $conn->prepare("UPDATE users SET statut=? WHERE id=?");
    $stmt->bind_param("si", $statut, $uid);
    $stmt->execute();
    header("Location: /MSM2/menage-pro/admin/index.php");
    exit;
}

$pending = $conn->query("
    SELECT u.*, p.cni_path, p.certificat_path, p.competences, p.salaire_souhaite
    FROM users u
    LEFT JOIN profils_menage p ON u.id = p.user_id
    WHERE u.statut = 'en_attente' AND u.role != 'admin'
");
$all = $conn->query("SELECT * FROM users WHERE role != 'admin' ORDER BY created_at DESC LIMIT 30");

$nbMenage    = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='menage'")->fetch_assoc()['c'];
$nbPartie    = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='particulier'")->fetch_assoc()['c'];
$nbPaye      = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE paiement_statut='paye'")->fetch_assoc()['c'];
$totalRevenu = $nbPaye * 10000;
?>

<div style="padding:2rem;max-width:1200px;margin:0 auto">
    <h2 class="section-title"> Administration</h2>

    <div class="stats-grid" style="margin:1.5rem 0">
        <div class="stat-card">
            <div class="stat-value"><?= $nbMenage ?></div>
            <div class="stat-label">Aides ménagères</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $nbPartie ?></div>
            <div class="stat-label">Particuliers</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= $nbPaye ?></div>
            <div class="stat-label">Réservations payées</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= number_format($totalRevenu) ?> F</div>
            <div class="stat-label">Revenus totaux</div>
        </div>
    </div>

    <!-- Comptes en attente -->
    <h3 style="margin-bottom:1rem">⏳ Comptes en attente (<?= $pending->num_rows ?>)</h3>
    <div class="table-container" style="margin-bottom:2rem">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Rôle</th>
                    <th>Email</th>
                    <th>Documents</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pending->num_rows === 0): ?>
                    <tr><td colspan="5" style="text-align:center;color:var(--gray);padding:2rem">Aucun compte en attente ✅</td></tr>
                <?php endif; ?>
                <?php while($u = $pending->fetch_assoc()): ?>
                <tr>
                    <td><?= sanitize($u['prenom'] . ' ' . $u['nom']) ?></td>
                    <td><?= $u['role'] ?></td>
                    <td><?= sanitize($u['email']) ?></td>
                    <td>
                        <?php if ($u['cni_path']): ?>
                            <a href="/MSM2/menage-pro/<?= $u['cni_path'] ?>" target="_blank" class="btn btn-sm btn-outline">CNI</a>
                        <?php else: ?>
                            <span style="color:var(--gray);font-size:0.8rem">Pas de CNI</span>
                        <?php endif; ?>
                        <?php if (!empty($u['certificat_path'])): ?>
                            <a href="/MSM2/menage-pro/<?= $u['certificat_path'] ?>" target="_blank" class="btn btn-sm btn-outline">Certificat</a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button name="action" value="valider" class="btn btn-sm btn-primary">✓ Valider</button>
                            <button name="action" value="refuser" class="btn btn-sm btn-danger" onclick="return confirm('Refuser ce compte ?')">✗ Refuser</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Tous les utilisateurs -->
    <h3 style="margin-bottom:1rem">Tous les utilisateurs</h3>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Rôle</th>
                    <th>Email</th>
                    <th>Téléphone</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($u = $all->fetch_assoc()): ?>
                <tr>
                    <td><?= sanitize($u['prenom'] . ' ' . $u['nom']) ?></td>
                    <td><?= $u['role'] ?></td>
                    <td><?= sanitize($u['email']) ?></td>
                    <td><?= sanitize($u['telephone'] ?? '-') ?></td>
                    <td>
                        <span class="badge <?= $u['statut'] === 'valide' ? 'badge-green' : ($u['statut'] === 'suspendu' ? 'badge-red' : 'badge-yellow') ?>">
                            <?= $u['statut'] ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <?php if ($u['statut'] !== 'suspendu'): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button name="action" value="refuser" class="btn btn-sm btn-danger" onclick="return confirm('Suspendre ce compte ?')">Suspendre</button>
                        </form>
                        <?php else: ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button name="action" value="valider" class="btn btn-sm btn-primary">Réactiver</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>