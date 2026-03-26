<?php
session_start(); // Start the session
include("connexion.php"); // Include your database connection

$message = ""; // Initialize message variable for user feedback

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Input Validation and Sanitization ---
    $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
    $prenom = mysqli_real_escape_string($connexion, $_POST['prenom']);
    $email = mysqli_real_escape_string($connexion, $_POST['email']);
    $tel = mysqli_real_escape_string($connexion, $_POST['tel']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Ensure usertype is present from the form (via hidden input)
    // Use a default value if it's somehow missing for safety, though it shouldn't be with the hidden input
    $usertype = isset($_POST['usertype']) ? mysqli_real_escape_string($connexion, $_POST['usertype']) : 'user';

    // Basic validation
    if (!in_array($usertype, ['user', 'chauffeur', 'admin'])) {
        $message = "Type d'utilisateur invalide.";
    } elseif ($password !== $confirm_password) {
        $message = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) { // Add a password length check
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        // --- Check if email already exists ---
        $query_check_email = "SELECT ID FROM user WHERE email = ?";
        $stmt_check_email = mysqli_prepare($connexion, $query_check_email);
        if (!$stmt_check_email) {
            $message = "Erreur interne: impossible de préparer la vérification d'email.";
        } else {
            mysqli_stmt_bind_param($stmt_check_email, "s", $email);
            mysqli_stmt_execute($stmt_check_email);
            mysqli_stmt_store_result($stmt_check_email); // Store result for num_rows

            if (mysqli_stmt_num_rows($stmt_check_email) > 0) {
                $message = "Cet email est déjà utilisé.";
            } else {
                // --- Proceed with registration ---
                $password_hashed = password_hash($password, PASSWORD_DEFAULT);

                // Start a transaction for data consistency
                mysqli_begin_transaction($connexion);
                $registration_success = false; // Flag to track overall success

                // Insert into 'user' table
                $insert_user_query = "INSERT INTO user (nom, prénom, email, password, tel, usertype) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt_user = mysqli_prepare($connexion, $insert_user_query);

                if (!$stmt_user) {
                    $message = "Erreur interne: impossible de préparer l'insertion utilisateur.";
                } else {
                    mysqli_stmt_bind_param($stmt_user, "ssssss", $nom, $prenom, $email, $password_hashed, $tel, $usertype);

                    if (mysqli_stmt_execute($stmt_user)) {
                        $user_id = mysqli_insert_id($connexion); // Get the ID of the newly inserted user
                        $secondary_table_inserted = true; // Flag for secondary table insertion success

                        // --- Conditional insertion into specific role tables ---
                        if ($usertype === 'chauffeur') {
                            // You need to ensure these fields exist in your inscription_chauffeur.php form
                            // For simplicity, setting defaults if not present in $_POST
                            $permis_conduire = isset($_POST['permis_conduire']) ? mysqli_real_escape_string($connexion, $_POST['permis_conduire']) : 'Non spécifié';
                            $voiture_id = isset($_POST['voiture_id']) && is_numeric($_POST['voiture_id']) ? (int)$_POST['voiture_id'] : null;

                            // IMPORTANT: Check your 'chauffeurs' table columns.
                            // The provided insert includes 'nom', 'numero_telephone', 'email', 'password'
                            // which are redundant if 'id_user' links to the 'user' table.
                            // I've kept them for now but ideally, you'd only store 'id_user'
                            // and driver-specific info like 'permis_conduire', 'voiture_id' here.
                            $insert_chauffeur_query = "INSERT INTO chauffeurs (id_user, nom, numero_telephone, permis_conduire, voiture_id, email, password) VALUES (?, ?, ?, ?, ?, ?, ?)";
                            $stmt_chauffeur = mysqli_prepare($connexion, $insert_chauffeur_query);
                            if ($stmt_chauffeur) {
                                mysqli_stmt_bind_param($stmt_chauffeur, "isssiss", $user_id, $nom, $tel, $permis_conduire, $voiture_id, $email, $password_hashed);
                                if (!mysqli_stmt_execute($stmt_chauffeur)) {
                                    $message = "Erreur lors de l'insertion dans la table chauffeurs.";
                                    $secondary_table_inserted = false; // Indicate failure
                                }
                                mysqli_stmt_close($stmt_chauffeur);
                            } else {
                                $message = "Erreur interne: impossible de préparer l'insertion chauffeur.";
                                $secondary_table_inserted = false;
                            }
                        } elseif ($usertype === 'admin') {
                            // IMPORTANT: If you want to use the 'admin' table, ensure its structure
                            // matches the insert statement. Ideally, admins should also just exist in 'user' table.
                            $insert_admin_query = "INSERT INTO admin (id_user, nom, prenom, telephone) VALUES (?, ?, ?, ?)";
                            $stmt_admin = mysqli_prepare($connexion, $insert_admin_query);
                            if ($stmt_admin) {
                                mysqli_stmt_bind_param($stmt_admin, "isss", $user_id, $nom, $prenom, $tel);
                                if (!mysqli_stmt_execute($stmt_admin)) {
                                    $message = "Erreur lors de l'insertion dans la table admin.";
                                    $secondary_table_inserted = false; // Indicate failure
                                }
                                mysqli_stmt_close($stmt_admin);
                            } else {
                                $message = "Erreur interne: impossible de préparer l'insertion admin.";
                                $secondary_table_inserted = false;
                            }
                        }

                        // --- Finalize Transaction and Redirection ---
                        if ($secondary_table_inserted) {
                            mysqli_commit($connexion); // Commit transaction if all inserts were successful
                            $registration_success = true;

                            // Set session variables upon successful registration
                            $_SESSION['user_id'] = $user_id;
                            $_SESSION['user_name'] = $prenom . ' ' . $nom;
                            $_SESSION['user_type'] = $usertype;

                            // Redirect to login page after successful registration
                            header("Location: login.php");
                            exit;
                        } else {
                            mysqli_rollback($connexion); // Rollback if secondary table insert failed
                            // Message is already set by the specific error
                        }
                    } else {
                        $message = "Erreur lors de l'inscription de l'utilisateur principal.";
                        mysqli_rollback($connexion); // Rollback if user table insert failed
                    }
                }
                mysqli_stmt_close($stmt_user); // Close user statement
            }
            mysqli_stmt_close($stmt_check_email); // Close email check statement
        }
    }
    mysqli_close($connexion); // Close the database connection after processing
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Go Drive - Inscription</title>

  <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
  <link href="https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet" />
  <link href="css/responsive.css" rel="stylesheet" />
  <style>
    /* Your existing CSS styles */
    .login_section { padding: 60px 0; }
    .login_form { max-width: 400px; margin: auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgb(0 0 0 / 0.1); }
    .login_form h4 { text-align: center; margin-bottom: 30px; }
    .login_form input { margin-bottom: 15px; height: 45px; padding: 0 15px; font-size: 16px; border: 1px solid #ddd; border-radius: 5px; width: 100%; }
    .login_form button { width: 100%; padding: 12px; background-color: #2a9df4; border: none; color: white; font-weight: 600; border-radius: 5px; cursor: pointer; }
    .login_form button:hover { background-color: #2380d9; }
    .error_message { color: red; text-align: center; margin-bottom: 15px; font-weight: bold; } /* Added font-weight for visibility */
  </style>
</head>

<body class="sub_page">

  <div class="hero_area">
    <header class="header_section">
      <div class="container-fluid">
        <nav class="navbar navbar-expand-lg custom_nav-container ">
          <a class="navbar-brand" href="index.php">
            <span>Drive Go</span>
          </a>
          <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
            aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>

          <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
              <ul class="navbar-nav">
                <li class="nav-item ">
                  <a class="nav-link" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="about.html"> About</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="service.html"> Services </a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="news.html"> News</a>
                </li>
                <li class="nav-item">
                  <a class="nav-link" href="contact.html">Contact Us</a>
                </li>
                <li class="nav-item active">
                  <a class="nav-link" href="register.php">Inscription</a>
                </li>
              </ul>
            </div>
          </div>
        </nav>
      </div>
    </header>
  </div>

  <section class="contact_section layout_padding">
    <div class="container">
      <div class="heading_container">
        <h2>S'inscrire</h2>
      </div>
    </div>
    <div class="container-fluid">
      <div class="row justify-content-center">
        <div class="col-md-5">
          <div class="contact_form">

            <h6 class="message error_message">
              <?php if ($message) echo htmlspecialchars($message); ?>
            </h6>

            <form action="register_user.php" method="POST">
              <input type="text" name="prenom" placeholder="Prénom" required>
              <input type="text" name="nom" placeholder="Nom" required>
              <input type="email" name="email" placeholder="Email" required autocomplete="email">
              <input type="tel" name="tel" placeholder="Téléphone" required pattern="[0-9]{10,15}">
              <input type="password" name="password" placeholder="Mot de passe" required autocomplete="new-password">
              <input type="password" name="confirm_password" placeholder="Confirmer mot de passe" required autocomplete="new-password">

              <input type="hidden" name="usertype" value="user">

              <button type="submit" name="send">S'inscrire</button>
              <p style="text-align: center; margin-top: 15px;">
                  Déjà un compte ? <a href="login.php">Connectez-vous ici</a>
              </p>
            </form>

          </div>
        </div>
        <div class="col-md-6 px-0">
          <div class="img-box">
            <img src="images/car.jpeg" alt="Voiture">
          </div>
        </div>
      </div>
    </div>
  </section>
  <br><br><br>

  <section class="container-fluid footer_section">
    <div class="container">
      <p>
        &copy; 2021 All Rights Reserved By
        <a href="https://html.design/">Free Html Templates</a>
      </p>
    </div>
  </section>

  <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
  <script type="text/javascript" src="js/bootstrap.js"></script>
  <script type="text/javascript"
    src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js">
  </script>

</body>

</html>