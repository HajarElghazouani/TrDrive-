<?php
session_start();
// Include your database connection file. Make sure it establishes $connexion.
include("connexion.php");

$message = ""; // To store success or error messages

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and escape input data
    $nom = mysqli_real_escape_string($connexion, $_POST['nom']);
    $prenom = mysqli_real_escape_string($connexion, $_POST['prenom']);
    $email = mysqli_real_escape_string($connexion, $_POST['email']);
    $tel = mysqli_real_escape_string($connexion, $_POST['tel']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $permis_conduire = mysqli_real_escape_string($connexion, $_POST['permis_conduire']);

    // Validate password match
    if ($password !== $confirm_password) {
        $message = "Les mots de passe ne correspondent pas.";
    } else {
        // Check if the email already exists in the 'user' table
        $query_check_email = "SELECT ID FROM user WHERE email = ?";
        $stmt_check_email = mysqli_prepare($connexion, $query_check_email);
        if ($stmt_check_email) {
            mysqli_stmt_bind_param($stmt_check_email, "s", $email);
            mysqli_stmt_execute($stmt_check_email);
            $result_check_email = mysqli_stmt_get_result($stmt_check_email);

            if (mysqli_num_rows($result_check_email) > 0) {
                $message = "Cet email est déjà utilisé par un autre compte.";
            } else {
                // Hash the password for security
                $password_hashed = password_hash($password, PASSWORD_DEFAULT);

                // Start a database transaction for atomicity.
                // This ensures either both inserts (user and chauffeur) succeed, or both fail.
                mysqli_begin_transaction($connexion);

                try {
                    // 1. Insert basic user data into the 'user' table
                    $insert_user_sql = "INSERT INTO user (nom, prénom, email, password, tel, usertype) VALUES (?, ?, ?, ?, ?, 'chauffeur')";
                    $stmt_user = mysqli_prepare($connexion, $insert_user_sql);
                    if (!$stmt_user) {
                        throw new Exception("Erreur préparation requête utilisateur: " . mysqli_error($connexion));
                    }
                    mysqli_stmt_bind_param($stmt_user, "sssss", $nom, $prenom, $email, $password_hashed, $tel);
                    if (!mysqli_stmt_execute($stmt_user)) {
                        throw new Exception("Erreur lors de l'inscription de l'utilisateur: " . mysqli_stmt_error($stmt_user));
                    }
                    // Get the ID of the newly inserted user to link it in the 'chauffeurs' table
                    $user_id = mysqli_insert_id($connexion);
                    mysqli_stmt_close($stmt_user);

                    // 2. Insert driver-specific data into the 'chauffeurs' table
                    // We're including user_id here for logical linking, even without a foreign key constraint.
                    $insert_chauffeur_sql = "INSERT INTO chauffeurs (user_id, permis_conduire) VALUES (?, ?)";
                    $stmt_chauffeur = mysqli_prepare($connexion, $insert_chauffeur_sql);
                    if (!$stmt_chauffeur) {
                        throw new Exception("Erreur préparation requête chauffeur: " . mysqli_error($connexion));
                    }
                    mysqli_stmt_bind_param($stmt_chauffeur, "is", $user_id, $permis_conduire); // 'i' for integer, 's' for string
                    if (!mysqli_stmt_execute($stmt_chauffeur)) {
                        throw new Exception("Erreur lors de l'inscription du chauffeur: " . mysqli_stmt_error($stmt_chauffeur));
                    }
                    mysqli_stmt_close($stmt_chauffeur);

                    // If both inserts were successful, commit the transaction
                    mysqli_commit($connexion);

                    // Registration successful, redirect to the login page
                    header("Location: login.php");
                    exit;

                } catch (Exception $e) {
                    // If any error occurred, rollback the transaction
                    mysqli_rollback($connexion);
                    $message = "Erreur lors de l'inscription: " . $e->getMessage();
                }
            }
            mysqli_stmt_close($stmt_check_email);
        } else {
            $message = "Erreur de préparation de la requête de vérification d'email.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Go Drive - Inscription Chauffeur</title>
    <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet" />
    <link href="css/responsive.css" rel="stylesheet" />
    <style>
        /* Your existing CSS styles for login/registration forms */
        .contact_section { padding: 60px 0; }
        .contact_form { max-width: 400px; margin: auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgb(0 0 0 / 0.1); }
        .contact_form h4 { text-align: center; margin-bottom: 30px; }
        .contact_form input, .contact_form select { margin-bottom: 15px; height: 45px; padding: 0 15px; font-size: 16px; border: 1px solid #ddd; border-radius: 5px; width: 100%; }
        .contact_form select {
            appearance: none; -webkit-appearance: none; -moz-appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 10 10"><polygon points="0,0 10,0 5,5" fill="%232a9df4"/></svg>');
            background-repeat: no-repeat; background-position: right 10px center; background-size: 10px;
        }
        .contact_form button { width: 100%; padding: 12px; background-color: #2a9df4; border: none; color: white; font-weight: 600; border-radius: 5px; cursor: pointer; }
        .contact_form button:hover { background-color: #2380d9; }
        .error_message { color: red; text-align: center; margin-bottom: 15px; }
        .img-box { text-align: center; } /* Center the image */
        .img-box img { max-width: 100%; height: auto; border-radius: 10px; } /* Ensure image is responsive */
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
                                <li class="nav-item "><a class="nav-link" href="index.php">Home</a></li>
                                <li class="nav-item"><a class="nav-link" href="about.html"> About</a></li>
                                <li class="nav-item"><a class="nav-link" href="service.html"> Services </a></li>
                                <li class="nav-item"><a class="nav-link" href="news.html"> News</a></li>
                                <li class="nav-item"><a class="nav-link" href="contact.html">Contact Us</a></li>
                                <li class="nav-item active"><a class="nav-link" href="inscription_chauffeur.php">Inscription Chauffeur</a></li>
                                <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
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
                <h2>S'inscrire comme Chauffeur</h2>
            </div>
        </div>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="contact_form">
                        <h6 class="message error_message">
                            <?php if ($message) echo htmlspecialchars($message); ?>
                        </h6>
                        <form action="register_chauffeur.php" method="POST">
                            <input type="text" name="prenom" placeholder="Prénom" required>
                            <input type="text" name="nom" placeholder="Nom" required>
                            <input type="email" name="email" placeholder="Email" required>
                            <input type="tel" name="tel" placeholder="Téléphone" required pattern="[0-9]{10,15}">
                            <select name="permis_conduire" required>
                                <option value="" disabled selected>Choisissez votre permis de conduire</option>
                                <option value="B">Permis B</option>
                                <option value="C">Permis C</option>
                                <option value="D">Permis D</option>
                                <option value="E">Permis E</option>
                                <option value="A">Permis A</option>
                            </select>
                            <input type="password" name="password" placeholder="Mot de passe" required>
                            <input type="password" name="confirm_password" placeholder="Confirmer mot de passe" required>
                            <button type="submit" name="send">S'inscrire</button>
                            <p style="color:#000;">Vous avez déjà un compte ? <a href="login.php">Connectez-vous</a></p>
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
            <p>&copy; 2021 All Rights Reserved By <a href="https://html.design/">Free Html Templates</a></p>
        </div>
    </section>

    <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
    <script type="text/javascript" src="js/bootstrap.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
</body>
</html>