<?php
session_start(); // Always start the session at the very beginning of the script

// Temporarily enable error display for debugging.
// REMEMBER TO DISABLE OR LOG ERRORS IN A PRODUCTION ENVIRONMENT!
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("connexion.php"); // Include your database connection file.

$message = ""; // Initialize message variable for user feedback

// Check if the form was submitted using POST method
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($connexion, $_POST['email']);
    $password_input = $_POST['password'];

    $query = "SELECT ID, prénom, nom, usertype, password FROM user WHERE email = ?";
    $stmt = mysqli_prepare($connexion, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user) {
            // --- DEBUGGING STEP 1: Check user data and password verification result ---
            $password_matches = password_verify($password_input, $user['password']);
           
            if ($password_matches) {
                $_SESSION['user_id'] = $user['ID'];
                $_SESSION['username'] = htmlspecialchars($user['prénom'] . ' ' . $user['nom']);
                $_SESSION['user_type'] = $user['usertype'];

                // --- DEBUGGING STEP 2: Check session variables after setting them ---
                echo "DEBUG: Session User ID: " . $_SESSION['user_id'] . "<br>";
                echo "DEBUG: Session Username: " . $_SESSION['username'] . "<br>";
                echo "DEBUG: Session User Type (raw): " . $_SESSION['user_type'] . "<br>";

                $user_type_lower = strtolower($user['usertype']);
                echo "DEBUG: User Type (lowercase): " . $user_type_lower . "<br>";

                if ($user_type_lower === 'admin') {
                    echo "DEBUG: Redirecting to admin.php<br>";
                    // Temporarily comment out header/exit to see debug output
                    header("Location: admin.php");
                    exit;
                } elseif ($user_type_lower === 'chauffeur') {
                    echo "DEBUG: Redirecting to dashboard_chauffeur.php<br>";
                    header("Location: dashboard_chauffeur.php");
                    exit;
                } else { // client or other
                    echo "DEBUG: Redirecting to user.php<br>";
                    header("Location: user.php");
                    exit;
                }
            } else {
                $message = "Mot de passe incorrect.";
            }
        } else {
            $message = "Email non trouvé.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "Erreur interne: Impossible de préparer la requête de connexion.";
        error_log("Login query preparation error: " . mysqli_error($connexion));
    }
}

if (isset($connexion) && is_object($connexion)) {
    mysqli_close($connexion);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="keywords" content="" />
    <meta name="description" content="" />
    <meta name="author" content="" />

    <title>Go Drive - Connexion</title>

    <link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" />
    <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet" />
    <link href="css/responsive.css" rel="stylesheet" />
    <style>
        /* Specific styles for the login section */
        .login_section {
            padding: 60px 0;
        }

        .login_form {
            max-width: 400px;
            margin: auto;
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .login_form h4 {
            text-align: center;
            margin-bottom: 30px;
            color: #333; /* Darker text for headings */
        }

        .login_form input {
            margin-bottom: 15px;
            height: 45px;
            padding: 0 15px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 100%;
            box-sizing: border-box; /* Include padding and border in the element's total width and height */
        }

        .login_form button {
            width: 100%;
            padding: 12px;
            background-color: #2a9df4; /* A pleasant blue */
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease; /* Smooth transition on hover */
        }

        .login_form button:hover {
            background-color: #2380d9; /* Slightly darker blue on hover */
        }

        .error_message {
            color: #dc3545; /* Bootstrap's danger red */
            text-align: center;
            margin-bottom: 15px;
            font-weight: bold;
        }

        .login_form p {
            text-align: center;
            margin-top: 15px;
            color: #555; /* Neutral grey for paragraph text */
        }

        .login_form p a {
            color: #2a9df4; /* Link color */
            text-decoration: none;
            font-weight: 600;
        }

        .login_form p a:hover {
            text-decoration: underline;
        }

        /* Adjust footer color if it's on a dark background in style.css */
        .footer_section p {
            color: #ffffff; /* Example: ensure footer text is visible on dark backgrounds */
        }
        .footer_section p a {
            color: #ffffff;
        }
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
                                <li class="nav-item">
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
                                    <a class="nav-link" href="login.php">Login <span class="sr-only">(current)</span></a>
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
                <h2>Se connecter</h2>
            </div>
        </div>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="contact_form">
                        <?php if ($message): ?>
                            <h6 class="error_message">
                                <?php echo htmlspecialchars($message); ?>
                            </h6>
                        <?php endif; ?>

                        <form action="login.php" method="POST">
                            <input type="email" name="email" placeholder="Email" required autocomplete="email">
                            <input type="password" name="password" placeholder="Mot de passe" required autocomplete="current-password">
                            <button type="submit" name="send">Se connecter</button>
                            <p><a href="forgot_password.php">Mot de passe oublié ?</a></p>
                            <p style="color:#555;">Vous n'avez pas de compte ? <a href="inscription.php" style="margin-left:3px;">Inscrivez-vous ici</a></p>
                            </form>
                    </div>
                </div>
                <div class="col-md-6 px-0">
                    <div class="img-box">
                        <img src="images/car.jpeg" alt="Car image">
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
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

</body>

</html>