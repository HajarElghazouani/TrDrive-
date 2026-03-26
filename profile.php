<?php
session_start();
include('connexion.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// Load user information
$query = "SELECT * FROM user WHERE ID = ?";
$stmt = mysqli_prepare($connexion, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $email = $_POST['email'];
    $tel = $_POST['tel'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // If the user wants to change the password
    if (!empty($current_password) || !empty($new_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $message = "Ancien mot de passe incorrect.";
        } elseif ($new_password !== $confirm_password) {
            $message = "Les nouveaux mots de passe ne correspondent pas.";
        } elseif (strlen($new_password) < 6) {
            $message = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = "UPDATE user SET nom=?, prénom=?, email=?, tel=?, password=? WHERE ID=?";
            $stmt = mysqli_prepare($connexion, $update);
            mysqli_stmt_bind_param($stmt, "sssssi", $nom, $prenom, $email, $tel, $hashed_password, $user_id);
            mysqli_stmt_execute($stmt);
            $message = "Profil et mot de passe mis à jour.";
        }
    } else {
        // Update without changing the password
        $update = "UPDATE user SET nom=?, prénom=?, email=?, tel=? WHERE ID=?";
        $stmt = mysqli_prepare($connexion, $update);
        mysqli_stmt_bind_param($stmt, "ssssi", $nom, $prenom, $email, $tel, $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Profil mis à jour.";
    }

    // Reload updated information
    $stmt = mysqli_prepare($connexion, "SELECT * FROM user WHERE ID = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Profil - Go Drive</title>
    <link rel="stylesheet" href="css/bootstrap.css" />
    <link href="css/admin.css" rel="stylesheet" />
    <link href="css/responsive.css" rel="stylesheet" />
    <style>
    
    </style>
</head>
<body class="sub_page">
<header>
    <nav aria-label="Navigation principale">
        <div class="logo" tabindex="0">Drive <span style="color:#2563eb;">Go</span></div>
        <div class="nav-links">
            <a href="index.php">Accueil</a>
                <a href="my_bookings.php">Mes Réservations</a>
                <a href="user.php" class="active" aria-current="page">Mon Compte</a>
                <a href="logout.php">Déconnexion</a>
        </div>
    </nav>
</header>
<section class="contact_section layout_padding">
    <div class="container">
        <div class="heading_container">
            <h2>Mon Profil</h2>
        </div>

        <?php if ($message): ?>
            <div style="color: green; font-weight: bold; margin-bottom: 10px;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nom :</label>
                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($user['nom']) ?>" required>
            </div>
            <div class="form-group">
                <label>Prénom :</label>
                <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($user['prénom']) ?>" required>
            </div>
            <div class="form-group">
                <label>Email :</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
            <div class="form-group">
                <label>Téléphone :</label>
                <input type="text" name="tel" class="form-control" value="<?= htmlspecialchars($user['tel']) ?>" required>
            </div>

            <hr>
            <h4>Changer le mot de passe</h4>
            <div class="form-group">
                <input type="password" name="current_password" class="form-control" placeholder="Ancien mot de passe">
            </div>
            <div class="form-group">
                <input type="password" name="password" class="form-control" placeholder="Nouveau mot de passe">
            </div>
            <div class="form-group">
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirmer le nouveau mot de passe">
            </div>

            <button type="submit" class="btn btn-primary">Mettre à jour</button>
        </form>
    </div>
</section>

<section class="container-fluid footer_section">
    <div class="container">
        <p>&copy; 2025 Go Drive. Tous droits réservés.</p>
    </div>
</section>

</body>
</html>
