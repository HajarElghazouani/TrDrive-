
<?php
session_start();
include("connexion.php");

// Verify user is logged in and is chauffeur
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];
$action_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $booking_action = $_POST['booking_action'] ?? '';

    $valid_actions = [
        'start' => 'in_progress',
        'reject' => 'cancelled',
        'complete' => 'completed',
    ];

    if (!$booking_id || !array_key_exists($booking_action, $valid_actions)) {
        $error_message = 'Requête invalide.';
    } else {
        $new_status = $valid_actions[$booking_action];
        $query_update = "UPDATE bookings SET status = ? WHERE ID = ? AND chauffeur_id = ?";
        $stmt_update = mysqli_prepare($connexion, $query_update);

        if ($stmt_update) {
            mysqli_stmt_bind_param($stmt_update, "sii", $new_status, $booking_id, $chauffeur_id);
            if (mysqli_stmt_execute($stmt_update)) {
                $action_message = "La réservation a été mise à jour avec succès.";
            } else {
                $error_message = "Erreur lors de la mise à jour de la réservation.";
            }
            mysqli_stmt_close($stmt_update);
        } else {
            $error_message = "Erreur préparation requête mise à jour.";
        }
    }
} else {
    $error_message = 'Méthode HTTP non autorisée.';
}

mysqli_close($connexion);
?>

<!DOCTYPE html>
<html lang="fr" >
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Action Réservation - Drive Go</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white min-h-screen flex flex-col font-sans">

<header class="sticky top-0 bg-white shadow z-50">
  <nav class="max-w-[1200px] mx-auto p-4 flex justify-between items-center">
    <div class="text-2xl font-extrabold text-gray-900 select-none">Drive Go - Action Réservation</div>
    <ul class="flex gap-8 text-gray-600 font-semibold">
      <li><a href="dashboard_chauffeur.php" class="hover:text-blue-600 transition">Retour au tableau de bord</a></li>
      <li><a href="logout.php" class="hover:text-red-600 transition">Déconnexion (<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>)</a></li>
    </ul>
  </nav>
</header>

<main class="container mx-auto flex-grow max-w-3xl px-6 py-20 flex flex-col justify-center items-center text-center select-none">
    <?php if ($action_message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6 max-w-lg" role="alert">
            <strong class="font-bold">Succès!</strong>
            <span class="block sm:inline"><?php echo htmlspecialchars($action_message); ?></span>
        </div>
    <?php elseif ($error_message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6 max-w-lg" role="alert">
            <strong class="font-bold">Erreur!</strong>
            <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
        </div>
    <?php endif; ?>

    <a href="dashboard_chauffeur.php" class="inline-block mt-8 px-6 py-3 bg-blue-600 text-white font-semibold rounded-md hover:bg-blue-700 transition">Retour au tableau de bord</a>
</main>

<footer class="mt-auto bg-gray-50 py-6 text-center text-gray-600 text-sm select-none">
    &copy; 2025 Drive Go. Tous droits réservés.
</footer>
</body>
</html>

