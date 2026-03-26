<?php
session_start();

$host = "localhost";
$dbname = "drive";
$db_username = "root";
$db_password = "";
$message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Here you can handle the registration logic if needed
    // For now, we will just set a message for demonstration
    $message = "Veuillez choisir votre type d'inscription.";
}
?>

<!DOCTYPE html>
<html lang="fr">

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
        .login_section {
            padding: 60px 0;
        }

        .login_form {
            max-width: 400px;
            margin: auto;
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgb(0 0 0 / 0.1);
        }

        .login_form h4 {
            text-align: center;
            margin-bottom: 30px;
        }

        .login_form input {
            margin-bottom: 15px;
            height: 45px;
            padding: 0 15px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 100%;
        }

        .login_form button {
            width: 100%;
            padding: 12px;
            background-color: #2a9df4;
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 5px;
            cursor: pointer;
        }

        .login_form button:hover {
            background-color: #2380d9;
        }

        .error_message {
            color: red;
            text-align: center;
            margin-bottom: 15px;
        }
    </style>
</head>

<body class="sub_page">

    <div class="hero_area">
        <!-- header section starts -->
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
                                    <a class="nav-link" href="inscription.php">Inscription</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>
            </div>
        </header>
        <!-- end header section -->
    </div>

    <!-- inscription section -->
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

                        <form action="inscription.php" method="POST">
                            <h2>Inscription</h2>
                            <p>Choisissez votre type d'inscription :</p>
                            <ul>
                                <li><a href="register_user.php">S'inscrire comme Utilisateur</a></li>
                                <li><a href="register_chauffeur.php">S'inscrire comme chauffeur</a></li>
                            </ul>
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

    <!-- footer section -->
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
