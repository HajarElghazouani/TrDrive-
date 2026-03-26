<?php
session_start();

include("connexion.php");

// Ensure the user is logged in and is a 'chauffeur'
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];
$chauffeur_name = htmlspecialchars($_SESSION['username'] ?? 'Chauffeur');

// Database connection details (assuming these are defined in connexion.php)
$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Fetch historical bookings for the chauffeur (all statuses)
    $stmtHistory = $pdo->prepare("
        SELECT b.ID, b.pickup_location, b.dropoff_location, b.scheduled_at, b.status,
               u.nom AS user_nom, u.prénom AS user_prénom,
               v.brand AS vehicle_brand, v.model AS vehicle_model, v.license_plate AS vehicle_plate
        FROM bookings b
        JOIN user u ON b.user_id = u.ID
        LEFT JOIN chauffeurs c ON b.chauffeur_id = c.user_id
        LEFT JOIN vehicles v ON c.voiture_id = v.vehicle_id
        WHERE b.chauffeur_id = ?
        ORDER BY b.scheduled_at DESC
    ");
    $stmtHistory->execute([$chauffeur_id]);
    $bookingHistory = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

    // Handle the completion of a booking
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete') {
        $bookingId = $_POST['booking_id'];

        // Update the booking status to 'completed'
        $updateStmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE ID = ? AND chauffeur_id = ?");
        $updateStmt->execute([$bookingId, $chauffeur_id]);

        // Optionally, you can send a notification to the client here
        // For example, you could send an email or update a notification table

        // Redirect to the same page to refresh the data
        header("Location: chauffeur_history.php");
        exit;
    }

} catch (PDOException $e) {
    die("<p style='color: red; text-align:center; margin-top:2rem;'>Database error: " . htmlspecialchars($e->getMessage()) . "</p>");
}
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Historique Chauffeur - Drive Go</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .row-rejected {
            background-color: #ce4444; /* Light red */
        }

        .row-accepted {
            background-color: rgb(70, 181, 79); /* Light green */
        }

        .row-pending {
            background-color: #ffc400; /* Light yellow/orange */
        }

        .row-completed {
            background-color: #e3e3e3; /* Light gray */
        }

        .row-confirmed {
            background-color: #e1f5fe; /* Light cyan */
        }
    </style>
    <script>
        function confirmAction(bookingId) {
            if (confirm("Êtes-vous sûr de vouloir terminer cette réservation ?")) {
                // Submit the form if the user confirms
                document.getElementById('bookingForm_' + bookingId).submit();
            }
        }
    </script>
</head>

<body class="bg-white min-h-screen flex flex-col font-sans">

<header class="sticky top-0 bg-white shadow z-50">
  <nav class="max-w-[1200px] mx-auto p-4 flex justify-between items-center">
    <div class="text-2xl font-extrabold text-gray-900 select-none">Drive Go (Chauffeur)</div>
    <ul class="flex gap-8 text-gray-600 font-semibold">
      <li><a href="dashboard_chauffeur.php" class="hover:text-blue-600 transition" tabindex="0">Dashboard</a></li>
      <li><a href="chauffeur_history.php" class="border-b-2 border-blue-600 pb-1" aria-current="page" tabindex="0">Historique</a></li>
      <li><a href="chauffeur_profile.php" class="hover:text-blue-600 transition" tabindex="0">Mon Profil</a></li>
      <li><a href="logout.php" class="hover:text-red-600 transition" tabindex="0">Déconnexion (<?php echo $chauffeur_name; ?>)</a></li>
    </ul>
  </nav>
</header>

<main class="container mx-auto flex-grow max-w-6xl px-6 py-10">
    <h1 class="text-4xl font-extrabold text-gray-900 mb-8 select-none">Historique des Courses</h1>

    <?php if (empty($bookingHistory)): ?>
        <p class="text-gray-500 text-center">Vous n'avez aucune course dans l'historique.</p>
    <?php else: ?>
        <table class="w-full border-collapse shadow-md rounded-lg overflow-hidden">
            <thead class="bg-gray-100 border-b-2 border-gray-200">
                <tr>
                    <th class="p-4 text-left font-semibold text-gray-700">ID</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Passager</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Véhicule</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Lieu de Prise en Charge</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Lieu de Dépose</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Date & Heure</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Statut</th>
                    <th class="p-4 text-left font-semibold text-gray-700">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookingHistory as $booking): ?>
                    <?php
                        $statusClass = '';
                        switch ($booking['status']) {
                            case 'rejected':
                                $statusClass = 'row-rejected';
                                break;
                            case 'accepted':
                                $statusClass = 'row-accepted';
                                break;
                            case 'pending':
                                $statusClass = 'row-pending';
                                break;
                            case 'completed':
                                $statusClass = 'row-completed';
                                break;
                            case 'confirmed':
                                $statusClass = 'row-confirmed';
                                break;
                            default:
                                $statusClass = ''; // No class for other statuses
                        }
                    ?>
                    <tr class="border-b border-gray-200 hover:bg-gray-50 <?php echo $statusClass; ?>">
                        <td class="p-4"><?php echo htmlspecialchars($booking['ID']); ?></td>
                        <td class="p-4"><?php echo htmlspecialchars($booking['user_prénom'] . ' ' . $booking['user_nom']); ?></td>
                        <td class="p-4">
                            <?php
                            $vehicleInfo = '';
                            if ($booking['vehicle_brand'] && $booking['vehicle_model']) {
                                $vehicleInfo = htmlspecialchars($booking['vehicle_brand'] . ' ' . $booking['vehicle_model']);
                            }
                            if ($booking['vehicle_plate']) {
                                $vehicleInfo .= ' (' . htmlspecialchars($booking['vehicle_plate']) . ')';
                            }
                            echo $vehicleInfo ?: 'N/A';
                            ?>
                        </td>
                        <td class="p-4"><?php echo htmlspecialchars($booking['pickup_location']); ?></td>
                        <td class="p-4"><?php echo htmlspecialchars($booking['dropoff_location']); ?></td>
                        <td class="p-4"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking['scheduled_at']))); ?></td>
                        <td class="p-4 capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $booking['status'])); ?></td>
                        <td class="p-4">
                            <?php if ($booking['status'] == 'accepted'): ?>
                                <form id="bookingForm_<?php echo htmlspecialchars($booking['ID']); ?>" action="chauffeur_history.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['ID']); ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="button" onclick="confirmAction(<?php echo htmlspecialchars($booking['ID']); ?>)" class="text-blue-600 hover:text-blue-800">Terminer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<footer class="bg-gray-50 text-gray-600 text-center py-6 select-none">
    &copy; <?php echo date('Y'); ?> Drive Go. Tous droits réservés.
</footer>

</body>

</html>
