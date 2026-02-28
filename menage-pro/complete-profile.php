<?php
$pageTitle = 'Compléter mon profil';
require_once 'includes/header.php';
requireLogin();

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($role === 'menage') {
        $salaire = (int) $_POST['salaire'];
        $competences = sanitize($_POST['competences']);
        $description = sanitize($_POST['description']);
        $disponibilite = sanitize($_POST['disponibilite']);

        $cni = isset($_FILES['cni']) && $_FILES['cni']['error'] === 0 ? uploadFile($_FILES['cni']) : null;
        $cert = isset($_FILES['certificat']) && $_FILES['certificat']['error'] === 0 ? uploadFile($_FILES['certificat']) : null;

        $sql = "UPDATE profils_menage SET salaire_souhaite=?, competences=?, description=?, disponibilite=?";
        $params = "isss";
        $values = [$salaire, $competences, $description, $disponibilite];

        if ($cni) {
            $sql .= ", cni_path=?";
            $params .= "s";
            $values[] = $cni;
        }
        if ($cert) {
            $sql .= ", certificat_path=?";
            $params .= "s";
            $values[] = $cert;
        }
        $sql .= " WHERE user_id=?";
        $params .= "i";
        $values[] = $userId;

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($params, ...$values);

        if ($stmt->execute()) {
            redirect('/dashboard-menage.php');
        } else {
            $error = "Erreur lors de la mise à jour.";
        }
    } else {
        $adresse = sanitize($_POST['adresse']);
        $cni = isset($_FILES['cni']) && $_FILES['cni']['error'] === 0 ? uploadFile($_FILES['cni']) : null;

        $sql = "UPDATE profils_particulier SET adresse=?";
        $params = "s";
        $values = [$adresse];
        if ($cni) {
            $sql .= ", cni_path=?";
            $params .= "s";
            $values[] = $cni;
        }
        $sql .= " WHERE user_id=?";
        $params .= "i";
        $values[] = $userId;

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($params, ...$values);
        $stmt->execute();
        redirect('/dashboard-particulier.php');
    }
}
?>

<div class="form-container" style="max-width:620px">
    <div class="form-title">Compléter mon profil</div>
    <p class="form-sub">Ces informations seront vérifiées par notre équipe</p>

    <div class="alert alert-info">📎 Documents acceptés : JPG, PNG, PDF (max 5 Mo)</div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php if ($role === 'menage'): ?>
            <div class="form-group">
                <label>Salaire souhaité (F CFA / mois)</label>
                <input type="number" name="salaire" min="0" step="500" placeholder="Ex: 150000">
            </div>

            <div class="form-group">
                <label>Compétences (séparées par des virgules)</label>
                <input type="text" name="competences" placeholder="Nettoyage, Garde d'enfant, Repassage, Cuisine...">
            </div>

            <div class="form-group">
                <label>Disponibilité</label>
                <select name="disponibilite">
                    <option value="Temps plein">Temps plein</option>
                    <option value="Temps partiel matin">Temps partiel - Matin</option>
                    <option value="Temps partiel soir">Temps partiel - Soir</option>
                    <option value="Week-end">Week-end uniquement</option>
                </select>
            </div>

            <div class="form-group">
                <label>Présentation</label>
                <textarea name="description" placeholder="Décrivez votre expérience, votre sérieux..."></textarea>
            </div>

            <div class="form-group">
                <label>Pièce d'identité (CNI, Passeport...)</label>
                <div class="upload-area" onclick="document.getElementById('cni').click()">
                    <div class="icon">📄</div>
                    <p>Cliquer pour choisir un fichier</p>
                </div>
                <input type="file" name="cni" id="cni" accept=".jpg,.jpeg,.png,.pdf" style="display:none">
            </div>

            <div class="form-group">
                <label>Certificat de résidence</label>
                <div class="upload-area" onclick="document.getElementById('cert').click()">
                    <div class="icon">🏠</div>
                    <p>Cliquer pour choisir un fichier</p>
                </div>
                <input type="file" name="certificat" id="cert" accept=".jpg,.jpeg,.png,.pdf" style="display:none">
            </div>

        <?php else: ?>
            <div class="form-group">
                <label>Adresse complète</label>
                <textarea name="adresse" placeholder="Numéro de rue, quartier, ville..."></textarea>
            </div>

            <div class="form-group">
                <label>Pièce d'identité</label>
                <div class="upload-area" onclick="document.getElementById('cni').click()">
                    <div class="icon">📄</div>
                    <p>Cliquer pour choisir un fichier</p>
                </div>
                <input type="file" name="cni" id="cni" accept=".jpg,.jpeg,.png,.pdf" style="display:none">
            </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary btn-full" style="margin-top:1rem">Enregistrer mon profil</button>
    </form>
</div>

<script>
    ['cni', 'cert'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', function () {
            const area = this.previousElementSibling;
            if (this.files[0]) {
                area.innerHTML = `<div class="icon">✅</div><p>${this.files[0].name}</p>`;
                area.style.borderColor = 'var(--primary)';
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>