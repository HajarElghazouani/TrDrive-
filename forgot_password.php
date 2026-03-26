<?php
session_start();
require 'src/PHPMailer.php';
require 'src/SMTP.php';
require 'src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

include("connexion.php");

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($connexion, $_POST['email']);

    // Vérifier si l'email existe
    $query = "SELECT * FROM user WHERE email = ?";
    $stmt = mysqli_prepare($connexion, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user) {
        $token = bin2hex(random_bytes(50));
        $expiry = date("Y-m-d H:i:s", strtotime('+1 hour'));

        $update = "UPDATE user SET reset_token=?, token_expiry=? WHERE email=?";
        $stmt2 = mysqli_prepare($connexion, $update);
        mysqli_stmt_bind_param($stmt2, "sss", $token, $expiry, $email);
        mysqli_stmt_execute($stmt2);

        $reset_link = "http://localhost/TrDrive/reset_password.php?token=$token";

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tonemail@gmail.com'; // Ton email Gmail
            $mail->Password = 'mot_de_passe_app';   // Mot de passe généré par Gmail
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('no-reply@tonsite.com', 'Go Drive');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = 'Réinitialisation de mot de passe';
            $mail->Body = "Bonjour,<br><br>Cliquez sur ce lien pour réinitialiser votre mot de passe :<br>
                          <a href='$reset_link'>$reset_link</a><br><br>Ce lien expire dans 1 heure.";

            $mail->send();
            $message = "Un email de réinitialisation a été envoyé.";
        } catch (Exception $e) {
            $message = "Erreur lors de l'envoi de l'email : " . $mail->ErrorInfo;
        }
    } else {
        $message = "Aucun compte trouvé avec cet email.";
    }
}
?>

<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8" />
  <title>Mot de passe oublié</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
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
          <a class="navbar-brand" href="index.php"><span>Drive Go</span></a>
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

  <!-- Section Mot de passe oublié -->
  <section class="contact_section layout_padding">
    <div class="container">
      <div class="heading_container">
        <h2>Mot de passe oublié</h2>
      </div>
      <div class="row justify-content-center">
        <div class="col-md-5">
          <div class="contact_form">
            <?php if ($message): ?>
              <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
              <input type="email" name="email" placeholder="Votre adresse email" required>
              <button type="submit">Envoyer le lien de réinitialisation</button>
            </form>
          </div>
        </div>
        <div class="col-md-6 px-0">
          <div class="img-box">
            <img src="images/car.jpeg" alt="">
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <section class="container-fluid footer_section">
    <div class="container">
      <p>
        &copy; 2021 Tous droits réservés par
        <a href="https://html.design/">Free Html Templates</a>
      </p>
    </div>
  </section>

  <script src="js/jquery-3.4.1.min.js"></script>
  <script src="js/bootstrap.js"></script>
</body>
</html>
