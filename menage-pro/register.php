<?php
$pageTitle = 'Inscription';
require_once 'includes/header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = sanitize($_POST['nom']);
    $prenom = sanitize($_POST['prenom']);
    $email = sanitize($_POST['email']);
    $telephone = sanitize($_POST['telephone']);
    $role = in_array($_POST['role'], ['menage', 'particulier']) ? $_POST['role'] : 'particulier';
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];

    if ($password !== $confirm) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "Cet email est déjà utilisé.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // 1. Insérer dans users
            $stmt = $conn->prepare("INSERT INTO users (nom, prenom, email, telephone, password, role) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("ssssss", $nom, $prenom, $email, $telephone, $hash, $role);

            if ($stmt->execute()) {
                $userId = $conn->insert_id;

                $_SESSION['user_id'] = $userId;
                $_SESSION['role'] = $role;
                $_SESSION['nom'] = $nom;
                $_SESSION['prenom'] = $prenom;

                // 2. Insérer dans la bonne table profil selon le rôle
                if ($role === 'menage') {
                    $stmt2 = $conn->prepare("INSERT INTO profils_menage (user_id, salaire_souhaite, competences, disponibilite, description, note_moyenne, nb_avis) VALUES (?, 0, '', 'Temps plein', '', 0, 0)");
                    $stmt2->bind_param("i", $userId);
                    if (!$stmt2->execute()) {
                        $error = "Erreur création profil ménage : " . $conn->error;
                    } else {
                        redirect('/complete-profile.php');
                    }
                } else {
                    $stmt2 = $conn->prepare("INSERT INTO profils_particulier (user_id, adresse) VALUES (?, '')");
                    $stmt2->bind_param("i", $userId);
                    if (!$stmt2->execute()) {
                        $error = "Erreur création profil particulier : " . $conn->error;
                    } else {
                        redirect('/complete-profile.php');
                    }
                }
            } else {
                $error = "Une erreur est survenue. Réessayez. " . $conn->error;
            }
        }
    }
}
?>

<div class="form-container" style="max-width:580px">
    <div class="form-title">Créer un compte</div>
    <p class="form-sub">Rejoignez la communauté MénagePro</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div style="margin-bottom:1.5rem">
            <label style="font-weight:500;display:block;margin-bottom:0.8rem">Je suis :</label>
            <div class="role-selector">
                <label class="role-card <?= ($_POST['role'] ?? 'particulier') === 'particulier' ? 'active' : '' ?>">
                    <input type="radio" name="role" value="particulier" checked>
                    <div class="icon">🏠</div>
                    <strong>Particulier</strong>
                    <p style="font-size:0.8rem;color:#6B7280;margin-top:0.3rem">Je cherche une aide</p>
                </label>
                <label class="role-card <?= ($_POST['role'] ?? '') === 'menage' ? 'active' : '' ?>">
                    <input type="radio" name="role" value="menage">
                    <div class="icon">✨</div>
                    <strong>Aide ménagère</strong>
                    <p style="font-size:0.8rem;color:#6B7280;margin-top:0.3rem">Je propose mes services</p>
                </label>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Nom</label>
                <input type="text" name="nom" required value="<?= $_POST['nom'] ?? '' ?>">
            </div>
            <div class="form-group">
                <label>Prénom</label>
                <input type="text" name="prenom" required value="<?= $_POST['prenom'] ?? '' ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required value="<?= $_POST['email'] ?? '' ?>">
        </div>
        <div class="form-group">
            <label>Téléphone</label>
            <input type="tel" name="telephone" value="<?= $_POST['telephone'] ?? '' ?>">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Mot de passe</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Confirmer</label>
                <input type="password" name="confirm" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Créer mon compte</button>
    </form>

    <div class="divider">ou</div>
    <a href="/MSM2/menage-pro/login.php" class="btn btn-outline btn-full">J'ai déjà un compte</a>
</div>

<script>
document.querySelectorAll('.role-card input').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.role-card').forEach(c => c.classList.remove('active'));
        radio.closest('.role-card').classList.add('active');
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>