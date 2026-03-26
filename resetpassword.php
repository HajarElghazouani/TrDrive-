<?php
session_start();
include("connexion.php");

$message = "";
$user = null;

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $query = "SELECT * FROM user WHERE reset_token = ? AND token_expiry > NOW()";
    $stmt = mysqli_prepare($connexion, $query);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user) {
        $message = "Token invalide ou expiré.";
    }
} else {
    $message = "Token manquant.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'], $_POST['confirm_password'])) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $token_post = $_POST['token'];

    if ($password !== $confirm_password) {
        $message = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $update = "UPDATE user SET password = ?, reset_token = NULL, token_expiry = NULL WHERE reset_token = ?";
        $stmt2 = mysqli_prepare($connexion, $update);
        mysqli_stmt_bind_param($stmt2, "ss", $hashed_password, $token_post);
        mysqli_stmt_execute($stmt2);

        if (mysqli_stmt_affected_rows($stmt2) > 0) {
            $message = "Votre mot de passe a été mis à jour. <a href='login.php'>Connectez-vous</a>.";
            $user = null;
        } else {
            $message = "Erreur lors de la mise à jour.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Réinitialiser le mot de passe</title>
  <link rel="stylesheet" href="css/bootstrap.css" />
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/responsive.css" />
</head>

<body class="sub_page">

<div class="hero_area">
  <!-- Header -->
  <header class="header_section">
    <div class="container-fluid">
      <nav class="navbar navbar-expand-lg custom_nav-container">
        <a class="navbar-brand" href="index.php">
          <span>Drive Go</span>
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <ul class="navbar-nav ml-auto">
            <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="about.html">About</a></li>
            <li class="nav-item"><a class="nav-link" href="service.html">Services</a></li>
            <li class="nav-item"><a class="nav-link" href="contact.html">Contact</a></li>
            <li class="nav-item active"><a class="nav-link" href="login.php">Login</a></li>
          </ul>
        </div>
      </nav>
    </div>
  </header>
</div>

<!-- Formulaire de réinitialisation -->
<section class="contact_section layout_padding">
  <div class="container">
    <div class="heading_container">
      <h2>Réinitialiser votre mot de passe</h2>
    </div>
  </div>
  <div class="container-fluid">
    <div class="row justify-content-center">
      <div class="col-md-5">
        <div class="contact_form">
          <?php if ($message): ?>
            <h6 class="message" style="color: red;"><?php echo $message; ?></h6>
          <?php endif; ?>

          <?php if (isset($user) && $user): ?>
            <form method="POST" action="">
              <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
              <input type="password" name="password" placeholder="Nouveau mot de passe" required>
              <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required>
              <button type="submit">Changer le mot de passe</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-md-6 px-0">
        <div class="img-box">
          <img src="images/car.jpeg" alt="Car">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Footer -->
<section class="container-fluid footer_section">
  <div class="container">
    <p>&copy; 2021 Tous droits réservés par <a href="https://html.design/">Free Html Templates</a></p>
  </div>
</section>

<script src="js/jquery-3.4.1.min.js"></script>
<script src="js/bootstrap.js"></script>

</body>
</html>
