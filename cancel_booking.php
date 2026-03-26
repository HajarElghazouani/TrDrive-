<?php
session_start();
include('connexion.php'); // Include your database connection file

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); // Redirect to login page if not logged in
    exit;
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id <= 0) {
    die("Invalid booking ID.");
}

// Fetch booking details to ensure it belongs to the user
$query = "SELECT * FROM bookings WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($connexion, $query);
mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);

if (!$booking) {
    die("Booking not found or you do not have permission to cancel this booking.");
}

// Cancel the booking
$update_query = "UPDATE bookings SET status = 'canceled' WHERE id = ?";
$stmt = mysqli_prepare($connexion, $update_query);
mysqli_stmt_bind_param($stmt, "i", $booking_id);
if (mysqli_stmt_execute($stmt)) {
    $message = "Réservation annulée avec succès.";
} else {
    $message = "Erreur lors de l'annulation de la réservation.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Annulation de Réservation - Go Drive</title>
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
        <a href="dashboard_user.php" class="active" aria-current="page">Mon Compte</a>
        <a href="logout.php">Déconnexion</a>
      </div>
    </nav>
  </header>

<section class="cancel_section layout_padding">
    <div class="container">
        <div class="heading_container">
            <h2>Annulation de Réservation</h2>
        </div>

        <div class="text-center">
            <h4><?= htmlspecialchars($message) ?></h4>
            <a href="my_bookings.php" class="btn btn-primary">Retour à mes Réservations</a>
        </div>
    </div>
</section>

<section class="container-fluid footer_section">
    <div class="container">
        <p>&copy; 2025 Go Drive. Tous droits réservés.</p>
    </div>
</section>

</body>
</html>
