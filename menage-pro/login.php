<?php
$pageTitle = 'Connexion';
require_once 'includes/header.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['statut'] === 'suspendu') {
            $error = "Votre compte a été suspendu. Contactez le support.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];

            if ($user['role'] === 'menage') redirect('/dashboard-menage.php');
            elseif ($user['role'] === 'particulier') redirect('/dashboard-particulier.php');
            else redirect('/admin/index.php');
        }
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?>

<div class="form-container">
    <div class="form-title">Bon retour !</div>
    <p class="form-sub">Connectez-vous à votre compte</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Adresse email</label>
            <input type="email" name="email" required placeholder="vous@exemple.com">
        </div>
        <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
    </form>

    <div class="divider">ou</div>
    <a href="/MSM2/menage-pro/register.php" class="btn btn-outline btn-full">Créer un compte</a>
</div>

<?php require_once 'includes/footer.php'; ?>
