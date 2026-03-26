<?php
session_start();
include("connexion.php"); // Assurez-vous que ce fichier initialise $connexion comme un objet mysqli

// Temporairement, affiche les erreurs pour le débogage.
// À DÉSACTIVER OU REMPLACER PAR UN SYSTÈME DE LOG EN PRODUCTION !
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log'); // Assurez-vous que le serveur web a les permissions d'écriture

// --- Vérification d'authentification et de rôle ---
// Redirige vers la page de connexion si l'utilisateur n'est pas connecté ou n'est pas un chauffeur
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_type']) !== 'chauffeur') {
    error_log("Accès refusé à course_chauffeur.php. ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'N/A') . ", Type: " . (isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'N/A') . ". Redirection vers login.php.");
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];
$chauffeur_name = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Chauffeur';

$booking_details = null; // Variable pour stocker les détails de la course

// --- Récupération de l'ID de la course depuis l'URL ---
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $booking_id = (int)$_GET['id']; // Assurez-vous que c'est un entier

    // --- Récupération des détails de la course spécifique ---
    try {
        $query_booking = "
            SELECT
                b.ID,
                b.pickup_location,
                b.dropoff_location,
                b.scheduled_at,
                b.num_passengers,
                b.status,
                b.created_at,
                b.payment_method,
                b.notes,
                u.nom AS client_nom,
                u.prénom AS client_prenom,
                u.phone AS client_phone,
                u.email AS client_email,
                v.brand AS vehicle_brand,
                v.model AS vehicle_model,
                v.license_plate AS vehicle_plate,
                v.capacity AS vehicle_capacity
            FROM
                bookings b
            JOIN
                user u ON b.user_id = u.ID
            LEFT JOIN
                vehicles v ON b.vehicle_id = v.vehicle_id
            WHERE
                b.ID = ? AND b.chauffeur_id = ?"; // Important : Vérifier que la course est bien assignée à ce chauffeur

        $stmt_booking = mysqli_prepare($connexion, $query_booking);

        if ($stmt_booking) {
            mysqli_stmt_bind_param($stmt_booking, "ii", $booking_id, $chauffeur_id);
            mysqli_stmt_execute($stmt_booking);
            $result_booking = mysqli_stmt_get_result($stmt_booking);

            if ($result_booking && mysqli_num_rows($result_booking) > 0) {
                $booking_details = mysqli_fetch_assoc($result_booking);
            } else {
                // Course non trouvée ou non assignée à ce chauffeur
                error_log("Course ID {$booking_id} non trouvée ou accès non autorisé pour le chauffeur {$chauffeur_id}.");
                $_SESSION['error_message'] = "La course demandée n'existe pas ou ne vous est pas assignée.";
                header("Location: dashboard_chauffeur.php"); // Rediriger vers le dashboard
                exit;
            }
            mysqli_stmt_close($stmt_booking);
        } else {
            error_log("Erreur de préparation de la requête de détails de course: " . mysqli_error($connexion));
            $_SESSION['error_message'] = "Erreur interne lors de la récupération des détails de la course.";
            header("Location: dashboard_chauffeur.php");
            exit;
        }
    } catch (Exception $e) {
        error_log("Erreur générale lors de l'affichage des détails de course: " . $e->getMessage());
        $_SESSION['error_message'] = "Une erreur inattendue est survenue.";
        header("Location: dashboard_chauffeur.php");
        exit;
    }
} else {
    // ID de course manquant ou invalide dans l'URL
    $_SESSION['error_message'] = "ID de course invalide.";
    header("Location: dashboard_chauffeur.php"); // Rediriger vers le dashboard
    exit;
}

// Fermer la connexion à la base de données
if (isset($connexion) && is_object($connexion)) {
    mysqli_close($connexion);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Détails de la Course - Chauffeur</title>

    <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap" rel="stylesheet" />
    <link href="css/style.css" rel="stylesheet" />
    <link href="css/responsive.css" rel="stylesheet" />

    <style>
        .content_section { padding: 50px 0; }
        .content_container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }
        .detail-item {
            margin-bottom: 15px;
        }
        .detail-item strong {
            display: inline-block;
            width: 150px; /* Alignement pour les libellés */
        }
        .badge {
            font-size: 0.9em;
            padding: 0.5em 0.8em;
            border-radius: 0.35rem;
            display: inline-block;
        }
        .badge.bg-warning { background-color: #ffc107 !important; color: #343a40 !important;}
        .badge.bg-primary { background-color: #007bff !important; }
        .badge.bg-info { background-color: #17a2b8 !important; }
        .badge.bg-success { background-color: #28a745 !important; }
        .badge.bg-secondary { background-color: #6c757d !important; }
        .badge.bg-danger { background-color: #dc3545 !important; }
    </style>
</head>

<body class="sub_page">

    <div class="hero_area">
        <header class="header_section">
            <div class="container-fluid">
                <nav class="navbar navbar-expand-lg custom_nav-container ">
                    <a class="navbar-brand" href="dashboard_chauffeur.php">
                        <span>Drive Go (Chauffeur)</span>
                    </a>
                    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent"
                        aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>

                    <div class="collapse navbar-collapse" id="navbarSupportedContent">
                        <div class="d-flex ml-auto flex-column flex-lg-row align-items-center">
                            <ul class="navbar-nav">
                                <li class="nav-item">
                                    <a class="nav-link" href="dashboard_chauffeur.php">Mes Courses</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="chauffeur_history.php">Historique</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="chauffeur_profile.php">Mon Profil</a>
                                </li>
                            </ul>
                            <div class="user_option">
                                <a href="logout.php">
                                    <span>Déconnexion (<?php echo htmlspecialchars($chauffeur_name); ?>)</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>
        </header>
    </div>

    <section class="content_section layout_padding">
        <div class="container">
            <div class="content_container">
                <h2 class="text-center mb-4">Détails de la Course #<?php echo htmlspecialchars($booking_id); ?></h2>
                <p class="text-center text-muted mb-5">Informations complètes sur cette réservation.</p>

                <?php if ($booking_details): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <h4 class="mb-3">Informations sur la Course</h4>
                            <div class="detail-item"><strong>Lieu de Départ:</strong> <?php echo htmlspecialchars($booking_details['pickup_location']); ?></div>
                            <div class="detail-item"><strong>Lieu d'Arrivée:</strong> <?php echo htmlspecialchars($booking_details['dropoff_location']); ?></div>
                            <div class="detail-item"><strong>Date et Heure:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking_details['scheduled_at']))); ?></div>
                            <div class="detail-item"><strong>Nb. Passagers:</strong> <?php echo htmlspecialchars($booking_details['num_passengers']); ?></div>
                            <div class="detail-item"><strong>Méthode de Paiement:</strong> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $booking_details['payment_method']))); ?></div>
                            <div class="detail-item"><strong>Statut:</strong>
                                <?php
                                $status_class = '';
                                switch ($booking_details['status']) {
                                    case 'pending':     $status_class = 'badge bg-warning text-dark'; break;
                                    case 'confirmed':   $status_class = 'badge bg-primary'; break;
                                    case 'assigned':    $status_class = 'badge bg-info'; break;
                                    case 'in_progress': $status_class = 'badge bg-success'; break;
                                    case 'completed':   $status_class = 'badge bg-secondary'; break;
                                    case 'cancelled':   $status_class = 'badge bg-danger'; break;
                                    default:            $status_class = 'badge bg-light text-dark border';
                                }
                                ?>
                                <span class="<?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $booking_details['status']))); ?>
                                </span>
                            </div>
                            <div class="detail-item"><strong>Date de Création:</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking_details['created_at']))); ?></div>
                            <div class="detail-item"><strong>Notes:</strong> <?php echo htmlspecialchars($booking_details['notes'] ? $booking_details['notes'] : 'Aucune'); ?></div>
                        </div>

                        <div class="col-md-6">
                            <h4 class="mb-3">Informations Passager</h4>
                            <div class="detail-item"><strong>Nom:</strong> <?php echo htmlspecialchars($booking_details['client_prenom'] . ' ' . $booking_details['client_nom']); ?></div>
                            <div class="detail-item"><strong>Téléphone:</strong> <?php echo htmlspecialchars($booking_details['client_phone']); ?></div>
                            <div class="detail-item"><strong>Email:</strong> <?php echo htmlspecialchars($booking_details['client_email']); ?></div>

                            <h4 class="mb-3 mt-4">Informations Véhicule Assigné</h4>
                            <?php if ($booking_details['vehicle_brand']): ?>
                                <div class="detail-item"><strong>Marque:</strong> <?php echo htmlspecialchars($booking_details['vehicle_brand']); ?></div>
                                <div class="detail-item"><strong>Modèle:</strong> <?php echo htmlspecialchars($booking_details['vehicle_model']); ?></div>
                                <div class="detail-item"><strong>Plaque:</strong> <?php echo htmlspecialchars($booking_details['vehicle_plate']); ?></div>
                                <div class="detail-item"><strong>Capacité:</strong> <?php echo htmlspecialchars($booking_details['vehicle_capacity']); ?> passagers</div>
                            <?php else: ?>
                                <div class="alert alert-info">Aucun véhicule assigné pour le moment.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-center mt-5">
                        <a href="dashboard_chauffeur.php" class="btn btn-secondary btn-lg me-2">Retour au Tableau de Bord</a>
                        <?php if ($booking_details['status'] === 'pending' || $booking_details['status'] === 'assigned'): ?>
                            <a href="chauffeur_action.php?action=accept&id=<?php echo $booking_details['ID']; ?>" class="btn btn-success btn-lg me-2">Accepter la Course</a>
                            <a href="chauffeur_action.php?action=reject&id=<?php echo $booking_details['ID']; ?>" class="btn btn-danger btn-lg">Refuser la Course</a>
                        <?php elseif ($booking_details['status'] === 'confirmed'): ?>
                            <a href="chauffeur_action.php?action=start&id=<?php echo $booking_details['ID']; ?>" class="btn btn-info btn-lg">Démarrer la Course</a>
                        <?php elseif ($booking_details['status'] === 'in_progress'): ?>
                            <a href="chauffeur_action.php?action=complete&id=<?php echo $booking_details['ID']; ?>" class="btn btn-primary btn-lg">Terminer la Course</a>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <div class="alert alert-warning text-center" role="alert">
                        <p>Impossible de charger les détails de cette course.</p>
                        <a href="dashboard_chauffeur.php" class="btn btn-primary mt-3">Retour au Tableau de Bord</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </section>

    <section class="container-fluid footer_section">
        <div class="container">
            <p>
                &copy; <?php echo date("Y"); ?> Tous droits réservés par
                <a href="https://html.design/">Free Html Templates</a>
            </p>
        </div>
    </section>

    <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
    <script type="text/javascript" src="js/bootstrap.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
</body>
</html>