<?php
session_start();

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Database connection parameters
$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

$bookings = [];
$errorMessage = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
  
    // Fetch bookings joined with user info
    $sql = "SELECT b.ID, b.pickup_location, b.dropoff_location, b.scheduled_at, b.num_passengers, b.status, b.payment_method,
                   u.prénom, u.nom
            FROM bookings b
            LEFT JOIN user u ON b.user_id = u.ID
            ORDER BY b.scheduled_at DESC";
    $stmt = $pdo->query($sql);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Erreur de base de données : " . htmlspecialchars($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Gestion des Réservations - Admin</title>
     <link rel="stylesheet" href="css/admin.css">
</head>

<body>
       <header>
    <div class="container" style="display:flex; align-items:center; justify-content:space-between; max-width:1200px; margin:auto;">
        <div class="logo" tabindex="0" aria-label="Transport Drive Logo">Transport Drive</div>
        <nav aria-label="Primary navigation">
            <a href="admin.php" tabindex="0">Dashboard</a>
            <a href="view_users.php" tabindex="0">Utilisateurs</a>
            <a href="view_chauffeurs.php" tabindex="0">Chauffeurs</a>
            <a href="view_bookings.php" tabindex="0">Réservations</a>
            <a href="logout.php" tabindex="0">Déconnexion</a>
        </nav>
    </div>
</header>
    <main>
        <h1>Gestion des Réservations</h1>

        <?php if($errorMessage): ?>
            <p style="color:red; text-align:center;"><?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <p style="text-align:center;">Aucune réservation trouvée.</p>
        <?php else: ?>
            <table role="table" aria-label="Liste des réservations">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom Client</th>
                        <th>Lieu de Départ</th>
                        <th>Lieu d'Arrivée</th>
                        <th>Date & Heure</th>
                        <th>Passagers</th>
                        <th>Statut</th>
                        <th>Mode de Paiement</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): 
                        $statusClass = '';
                        switch ($b['status']) {
                            case 'pending': $statusClass = 'status-pending'; break;
                            case 'accepted': $statusClass = 'status-accepted'; break;
                            case 'rejected': $statusClass = 'status-rejected'; break;
                            case 'confirmed': $statusClass = 'status-confirmed'; break;
                            case 'completed': $statusClass = 'status-completed'; break;
                        }
                    ?>
                        <tr>
                            <td data-label="ID"><?php echo htmlspecialchars($b['ID']); ?></td>
                            <td data-label="Nom Client"><?php echo htmlspecialchars($b['prénom'] . ' ' . $b['nom']); ?></td>
                            <td data-label="Lieu de Départ"><?php echo htmlspecialchars($b['pickup_location']); ?></td>
                            <td data-label="Lieu d'Arrivée"><?php echo htmlspecialchars($b['dropoff_location']); ?></td>
                            <td data-label="Date & Heure"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($b['scheduled_at']))); ?></td>
                            <td data-label="Passagers"><?php echo htmlspecialchars($b['num_passengers']); ?></td>
                            <td data-label="Statut"><span class="status-badge <?php echo $statusClass; ?>"><?php echo ucfirst(htmlspecialchars($b['status'])); ?></span></td>
                            <td data-label="Mode de Paiement"><?php echo ucfirst(htmlspecialchars($b['payment_method'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

      <footer>
    &copy; <?php echo date('Y'); ?> Transport Drive &nbsp;&bull;&nbsp; Tous droits réservés
</footer>
</body>
</html>
