<?php
session_start();
include('connexion.php'); // Include your database connection file

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); // Redirect to login page if not logged in
    exit;
}

$user_id = $_SESSION['user_id'];
$message = ""; // To display messages to the user (success, error, info)

// Handle booking cancellation
if (isset($_POST['cancel_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    
    // Cancel the booking
    $update_query = "UPDATE bookings SET status = 'canceled' WHERE ID = ? AND user_id = ?";
    $stmt = mysqli_prepare($connexion, $update_query);
    mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Réservation annulée avec succès.";
    } else {
        $message = "Erreur lors de l'annulation de la réservation.";
    }
    mysqli_stmt_close($stmt);
}

// Fetch user's bookings
$query = "SELECT ID, pickup_location, dropoff_location, scheduled_at, num_passengers, status FROM bookings WHERE user_id = ?";
$stmt = mysqli_prepare($connexion, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$bookings = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
mysqli_close($connexion);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes Réservations - Go Drive</title>
    <link rel="stylesheet" href="css/bootstrap.css" />
    <link href="css/booking.css" rel="stylesheet" />
    <link href="css/responsive.css" rel="stylesheet" />
    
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

<section class="my_bookings_section layout_padding">
    <div class="container">
        <div class="heading_container">
            <h2>Mes Réservations</h2>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-info">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Lieu de départ</th>
                    <th>Lieu d'arrivée</th>
                    <th>Date & Heure</th>
                    <th>Passagers</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings): ?>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['ID']); ?></td>
                            <td><?php echo htmlspecialchars($booking['pickup_location']); ?></td>
                            <td><?php echo htmlspecialchars($booking['dropoff_location']); ?></td>
                            <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking['scheduled_at']))); ?></td>
                            <td><?php echo htmlspecialchars($booking['num_passengers']); ?></td>
                            <td>
                                <?php if ($booking['status'] === 'canceled'): ?>
                                    <span class="status-canceled"><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($booking['status'] === 'pending'): ?>
                                    <form action="" method="POST" style="display:inline;">
                                        <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['ID']); ?>">
                                        <button type="submit" name="cancel_booking" class="btn-cancel" onclick="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?');">Annuler</button>
                                    </form>
                                <?php endif; ?>
                                <a href="booking_details.php?id=<?php echo htmlspecialchars($booking['ID']); ?>" class="btn-primary">Détails</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Aucune réservation trouvée.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="container-fluid footer_section">
    <div class="container">
        <p>&copy; 2025 Go Drive. Tous droits réservés.</p>
    </div>
</section>

</body>
</html>
