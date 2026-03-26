<?php
session_start();
include("connexion.php"); // Inclure votre fichier de connexion à la base de données

// Vérifier que l'utilisateur est connecté et de type 'user'
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: login.php"); // Rediriger vers la page de connexion si non autorisé
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = null;
$booking = null; // Pour stocker les détails de la réservation
$message = ""; // Pour afficher les messages à l'utilisateur (succès, erreur, info)
$mode = 'view'; // Mode par défaut: 'view', peut être 'edit'

// Vérifier si un ID de réservation est fourni dans l'URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $booking_id = (int)$_GET['id']; // Convertir en entier pour la sécurité

    // Déterminer le mode (vue ou édition)
    if (isset($_GET['mode']) && $_GET['mode'] === 'edit') {
        $mode = 'edit';
    }

    // Charger les détails de la réservation pour l'utilisateur actuel et l'ID spécifié
    // Assurez-vous que le nom de votre table est correct (ex: 'bookings' ou 'reservations')
    $query = "SELECT ID, pickup_location, dropoff_location, scheduled_at, num_passengers, status, payment_method, notes, created_at
              FROM bookings
              WHERE ID = ? AND user_id = ?";
    $stmt = mysqli_prepare($connexion, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) > 0) {
            $booking = mysqli_fetch_assoc($result);

            // Si la réservation n'est pas "pending" et que le mode est "edit", forcer le mode "view"
            if ($mode === 'edit' && $booking['status'] !== 'pending') {
                $mode = 'view';
                $message = "Cette réservation ne peut plus être modifiée car son statut est '" . htmlspecialchars(ucfirst($booking['status'])) . "'.";
            }
        } else {
            $message = "Aucune réservation trouvée avec cet ID ou vous n'avez pas les permissions d'y accéder.";
            $booking_id = null; // Invalider l'ID si la réservation n'est pas trouvée/autorisée
        }
        mysqli_stmt_close($stmt);
    } else {
        error_log("Error preparing statement for fetching booking details: " . mysqli_error($connexion));
        $message = "Erreur interne lors de la récupération des détails de la réservation.";
    }
} else {
    $message = "ID de réservation manquant.";
}

// Traitement du formulaire de modification (si le mode est 'edit' et que le formulaire est soumis)
if ($mode === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST' && $booking_id !== null && $booking !== null) {
    // Vérifier à nouveau le statut de la réservation avant la modification
    if ($booking['status'] !== 'pending') {
        $message = "Impossible de modifier cette réservation car son statut est '" . htmlspecialchars(ucfirst($booking['status'])) . "'.";
    } else {
        // 1. Récupération et sécurisation des données du formulaire
        $pickup_location = mysqli_real_escape_string($connexion, $_POST['pickup_location']);
        $dropoff_location = mysqli_real_escape_string($connexion, $_POST['dropoff_location']);
        $ride_date = mysqli_real_escape_string($connexion, $_POST['ride_date']);
        $ride_time = mysqli_real_escape_string($connexion, $_POST['ride_time']);
        $num_passengers = (int)$_POST['num_passengers'];
        $notes = isset($_POST['notes']) ? mysqli_real_escape_string($connexion, $_POST['notes']) : '';
        $payment_method = isset($_POST['payment_method']) ? mysqli_real_escape_string($connexion, $_POST['payment_method']) : '';

        $scheduled_at = $ride_date . ' ' . $ride_time . ':00';

        // 2. Validation des données côté serveur
        if (empty($pickup_location) || empty($dropoff_location) || empty($ride_date) || empty($ride_time) || $num_passengers <= 0 || empty($payment_method)) {
            $message = "Veuillez remplir tous les champs obligatoires et spécifier un mode de paiement.";
        } elseif (strtotime($scheduled_at) < time()) {
            $message = "La date et l'heure de la course ne peuvent pas être dans le passé.";
        } elseif (!in_array($payment_method, ['card', 'cash'])) {
            $message = "Mode de paiement invalide.";
        } else {
            // 3. Mise à jour de la réservation dans la base de données
            // Assurez-vous d'avoir une colonne 'notes' et 'payment_method' dans votre table 'bookings'
            $update_query = "UPDATE bookings SET pickup_location = ?, dropoff_location = ?, scheduled_at = ?, num_passengers = ?, notes = ?, payment_method = ? WHERE ID = ? AND user_id = ?";
            $stmt_update = mysqli_prepare($connexion, $update_query);

            if ($stmt_update) {
                mysqli_stmt_bind_param($stmt_update, "sssisssi",
                    $pickup_location, $dropoff_location, $scheduled_at, $num_passengers, $notes, $payment_method, $booking_id, $user_id);

                if (mysqli_stmt_execute($stmt_update)) {
                    $message = "Réservation mise à jour avec succès !";
                    // Recharger les détails de la réservation pour afficher les changements dans le mode 'view'
                    $query_reloaded = "SELECT ID, pickup_location, dropoff_location, scheduled_at, num_passengers, status, payment_method, notes, created_at
                                       FROM bookings
                                       WHERE ID = ? AND user_id = ?";
                    $stmt_reloaded = mysqli_prepare($connexion, $query_reloaded);
                    mysqli_stmt_bind_param($stmt_reloaded, "ii", $booking_id, $user_id);
                    mysqli_stmt_execute($stmt_reloaded);
                    $result_reloaded = mysqli_stmt_get_result($stmt_reloaded);
                    $booking = mysqli_fetch_assoc($result_reloaded);
                    mysqli_stmt_close($stmt_reloaded);

                    $mode = 'view'; // Revenir en mode vue après une mise à jour réussie
                } else {
                    $message = "Erreur lors de la mise à jour de la réservation: " . mysqli_error($connexion);
                }
                mysqli_stmt_close($stmt_update);
            } else {
                $message = "Erreur interne: Impossible de préparer la requête de mise à jour.";
            }
        }
    }
}

mysqli_close($connexion);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Détails Réservation - Go Drive</title>

    <link rel="stylesheet" type="text/css" href="css/bootstrap.css" />
    <link href="https://fonts.googleapis.com/css?family=Poppins:400,700&display=swap" rel="stylesheet" />
    <link href="css/booking.css" rel="stylesheet" />
    <link href="css/responsive.css" rel="stylesheet" />
  
</head>

<body class="sub_page">

    <header>
    <nav aria-label="Navigation principale">
      <div class="logo" tabindex="0">Drive <span style="color:#2563eb;">Go</span></div>
      <div class="nav-links">
        <a href="index.php">Accueil</a>
        <a href="dashboard_user.php" class="active" aria-current="page">Mon Compte</a>
        <a href="logout.php">Déconnexion</a>
      </div>
    </nav>
  </header>

    <section class="details_section layout_padding">
        <div class="container">
            <div class="details_container">
                <h2><?php echo ($mode === 'edit' ? 'Modifier la Réservation' : 'Détails de la Réservation'); ?></h2>

                <?php if ($message): ?>
                    <div class="message <?php
                        if (strpos($message, 'succès') !== false || strpos($message, 'mise à jour') !== false) {
                            echo 'alert-success';
                        } elseif (strpos($message, 'Erreur') !== false || strpos($message, 'invalide') !== false || strpos($message, 'manquant') !== false) {
                            echo 'alert-error';
                        } else {
                            echo 'alert-info';
                        }
                    ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($booking): // Afficher les détails ou le formulaire si une réservation est trouvée ?>
                    <?php if ($mode === 'view'): // Mode Vue ?>
                        <div class="details_view">
                            <div class="detail-item">
                                <strong>ID Réservation :</strong> <?php echo htmlspecialchars($booking['ID']); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Lieu de départ :</strong> <?php echo htmlspecialchars($booking['pickup_location']); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Lieu d'arrivée :</strong> <?php echo htmlspecialchars($booking['dropoff_location']); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Date & Heure :</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking['scheduled_at']))); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Passagers :</strong> <?php echo htmlspecialchars($booking['num_passengers']); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Statut :</strong>
                                <?php
                                    $status_class = '';
                                    switch ($booking['status']) {
                                        case 'pending':    $status_class = 'status-pending'; break;
                                        case 'confirmed':  $status_class = 'status-confirmed'; break;
                                        case 'completed':  $status_class = 'status-completed'; break;
                                        case 'cancelled':  $status_class = 'status-cancelled'; break;
                                        default:           $status_class = ''; break;
                                    }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                                </span>
                            </div>
                            <div class="detail-item">
                                <strong>Mode de Paiement :</strong> <?php echo htmlspecialchars(ucfirst($booking['payment_method'])); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Notes :</strong> <?php echo htmlspecialchars($booking['notes'] ?: 'Aucune'); ?>
                            </div>
                            <div class="detail-item">
                                <strong>Réservé le :</strong> <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking['created_at']))); ?>
                            </div>

                            <div class="action-buttons">
                                <?php if ($booking['status'] === 'pending'): ?>
                                    <a href="booking_details.php?id=<?php echo $booking['ID']; ?>&mode=edit" class="btn-edit">Modifier</a>
                                <?php endif; ?>
                                <?php if ($booking['status'] === 'pending' || $booking['status'] === 'confirmed'): ?>
                                    <a href="cancel_booking.php?id=<?php echo $booking['ID']; ?>" class="btn-cancel" onclick="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ? Cette action est irréversible.');">Annuler la réservation</a>
                                <?php endif; ?>
                                <a href="my_bookings.php" class="btn-back">Retour à Mes Réservations</a>
                            </div>
                        </div>
                    <?php else: // Mode Édition ?>
                        <div class="edit_form">
                            <form action="booking_details.php?id=<?php echo $booking['ID']; ?>&mode=edit" method="POST">

                                <div class="form-group">
                                    <label for="pickup_location">Lieu de départ :</label>
                                    <input type="text" name="pickup_location" id="pickup_location" placeholder="Ex: Gare de Casa Voyageurs" required autocomplete="off"
                                        value="<?php echo htmlspecialchars($booking['pickup_location']); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="dropoff_location">Lieu d'arrivée :</label>
                                    <input type="text" name="dropoff_location" id="dropoff_location" placeholder="Ex: Aéroport Mohammed V" required autocomplete="off"
                                        value="<?php echo htmlspecialchars($booking['dropoff_location']); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="ride_date">Date de la course :</label>
                                    <input type="date" name="ride_date" id="ride_date" required min="<?php echo date('Y-m-d'); ?>"
                                        value="<?php echo htmlspecialchars(date('Y-m-d', strtotime($booking['scheduled_at']))); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="ride_time">Heure de la course :</label>
                                    <input type="time" name="ride_time" id="ride_time" required
                                        value="<?php echo htmlspecialchars(date('H:i', strtotime($booking['scheduled_at']))); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="num_passengers">Nombre de passagers :</label>
                                    <input type="number" name="num_passengers" id="num_passengers" placeholder="Nombre de passagers" min="1" required
                                        value="<?php echo htmlspecialchars($booking['num_passengers']); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="notes">Notes supplémentaires (facultatif) :</label>
                                    <textarea name="notes" id="notes" placeholder="Ex: bagages spéciaux, siège enfant, arrêt supplémentaire..."><?php echo htmlspecialchars($booking['notes']); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="payment_method">Mode de Paiement :</label>
                                    <select name="payment_method" id="payment_method" required>
                                        <option value="">-- Sélectionnez un mode de paiement --</option>
                                        <option value="card" <?php echo ($booking['payment_method'] === 'card' ? 'selected' : ''); ?>>Carte Bancaire (en ligne)</option>
                                        <option value="cash" <?php echo ($booking['payment_method'] === 'cash' ? 'selected' : ''); ?>>Paiement en espèces (à l'arrivée)</option>
                                    </select>
                                </div>

                                <div class="action-buttons">
                                    <button type="submit" class="btn-edit">Enregistrer les Modifications</button>
                                    <a href="booking_details.php?id=<?php echo $booking['ID']; ?>" class="btn-back">Annuler</a>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php else: // Si aucune réservation n'est trouvée ou autorisée ?>
                    <a href="my_bookings.php" class="btn-back">Retour à Mes Réservations</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

  <section class="container-fluid footer_section">
    <div class="container">
        <p>&copy; 2025 Go Drive. Tous droits réservés.</p>
    </div>
</section>
    <script type="text/javascript" src="js/jquery-3.4.1.min.js"></script>
    <script type="text/javascript" src="js/bootstrap.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

</body>
</html>