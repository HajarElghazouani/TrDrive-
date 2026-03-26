<?php
session_start();
include('connexion.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$query = "SELECT r.*, v.marque, v.modele FROM reservations r LEFT JOIN voitures v ON r.voiture_id = v.id WHERE r.user_id = ?";
$stmt = mysqli_prepare($connexion, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Mes courses - Go Drive</title>
  <link rel="stylesheet" href="css/bootstrap.css" />
  <link rel="stylesheet" href="css/style.css" />
  <link rel="stylesheet" href="css/responsive.css" />
</head>
<body class="sub_page">

  <div class="hero_area">
    <!-- Header -->
    <header class="header_section">
      <div class="container-fluid">
        <nav class="navbar navbar-expand-lg custom_nav-container ">
          <a class="navbar-brand" href="#">
            <span>Drive Go</span>
          </a>
          <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ml-auto">
              <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
              <li class="nav-item"><a class="nav-link" href="book_ride.php">Réserver une course</a></li>
              <li class="nav-item"><a class="nav-link" href="my_rides.php">Mes courses</a></li>
              <li class="nav-item"><a class="nav-link" href="profile.php">Mon profil</a></li>
              <li class="nav-item"><a class="nav-link" href="logout.php">Se déconnecter</a></li>
            </ul>
          </div>
        </nav>
      </div>
    </header>
  </div>

  <section class="contact_section layout_padding">
    <div class="container">
      <div class="heading_container">
        <h2>Mes courses</h2>

        <?php if (mysqli_num_rows($result) > 0): ?>
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Marque</th>
                <th>Modèle</th>
                <th>Type voiture</th>
                <th>Lieu départ</th>
                <th>Lieu arrivée</th>
                <th>Date réservation</th>
              </tr>
            </thead>
            <tbody>
              <?php while($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                  <td><?= htmlspecialchars($row['marque']) ?></td>
                  <td><?= htmlspecialchars($row['modele']) ?></td>
                  <td><?= htmlspecialchars($row['type_voiture']) ?></td>
                  <td><?= htmlspecialchars($row['lieu_depart']) ?></td>
                  <td><?= htmlspecialchars($row['lieu_arrivee']) ?></td>
                  <td><?= htmlspecialchars($row['date_reservation']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p>Aucune course réservée.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <section class="container-fluid footer_section">
    <div class="container">
      <p>&copy; 2025 Go Drive. Tous droits réservés.</p>
    </div>
  </section>

</body>
</html>
