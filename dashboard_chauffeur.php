<?php
session_start();

// Inclus le fichier de connexion à la base de données
// Assurez-vous que connexion.php utilise PDO ou mysqli de manière cohérente.
// D'après votre code, vous utilisez PDO ici, donc connexion.php devrait aussi utiliser PDO.
// Exemple simple pour connexion.php (si ce n'est pas déjà le cas) :
/*
<?php
$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC // Simplifie la récupération des données
    ]);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>
*/
// Si connexion.php utilise PDO, vous n'avez pas besoin de redéfinir $host, $dbname, etc. ni de recréer $pdo.
// Si connexion.php utilise mysqli, vous devrez adapter ce fichier pour utiliser PDO comme il le fait actuellement.
// Pour la suite de ce code, je suppose que $pdo est déjà défini et fonctionnel via connexion.php ou directement ici.

$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC // Très utile pour simplifier $stmt->fetch()
    ]);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}


// Ensure the user is logged in and is a 'chauffeur'
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];
$chauffeur_name = htmlspecialchars($_SESSION['username'] ?? 'Chauffeur');

$profile = null; // Initialize profile to null
$upcomingBookings = []; // Initialize upcomingBookings to empty array
$action_message = '';
$error_message = '';

try {
    // Fetch chauffeur profile and vehicle information
    // IMPORTANT: Fetch chauffeur_id (PK from chauffeurs table) as 'chauffeur_table_id'
    // to distinguish it from user_id (FK in chauffeurs table which is $_SESSION['user_id'])
    $stmt = $pdo->prepare("
        SELECT c.ID as chauffeur_table_id, u.nom, u.prénom, u.email, u.tel, c.permis_conduire, c.voiture_id,
               v.vehicle_id, v.brand AS vehicle_brand, v.model AS vehicle_model, v.year AS vehicle_year,
               v.capacity AS vehicle_capacity, v.license_plate AS vehicle_plate, v.photo AS vehicle_photo
        FROM chauffeurs c
        JOIN user u ON c.user_id = u.ID
        LEFT JOIN vehicles v ON c.voiture_id = v.vehicle_id
        WHERE c.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$chauffeur_id]);
    $profile = $stmt->fetch(); // Already PDO::FETCH_ASSOC due to ATTR_DEFAULT_FETCH_MODE

    if (!$profile) {
        // If chauffeur profile is not found, it means the user_id from session doesn't exist in chauffeurs table
        // This case should ideally be handled by user_type check, but good to have a fallback.
        die("<p style='color: red; text-align:center; margin-top:2rem;'>Profil chauffeur introuvable ou vous n'êtes pas un chauffeur enregistré.</p>");
    }

    // Fetch upcoming bookings assigned to chauffeur
    $stmtBookings = $pdo->prepare("
        SELECT b.ID, b.pickup_location, b.dropoff_location, b.scheduled_at, b.status
        FROM bookings b
        WHERE b.chauffeur_id = ? AND b.status IN ('pending', 'confirmed', 'in_progress')
        ORDER BY b.scheduled_at ASC
    ");
    $stmtBookings->execute([$profile['chauffeur_table_id']]); // Use chauffeur_table_id for bookings
    $upcomingBookings = $stmtBookings->fetchAll();

    // Handle booking acceptance/refusal
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $bookingId = filter_var($_POST['booking_id'], FILTER_VALIDATE_INT);
        $action = $_POST['action'];

        if ($bookingId === false || $bookingId <= 0) {
            $error_message = 'ID de réservation invalide.';
        } else {
            $newStatus = '';
            if ($action === 'accept') {
                $newStatus = 'accepted';
            } elseif ($action === 'refuse') {
                $newStatus = 'rejected';
            } else {
                $error_message = 'Action non reconnue.';
            }

            if (empty($error_message)) {
                $updateStmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE ID = ? AND chauffeur_id = ?");
                $updateStmt->execute([$newStatus, $bookingId, $profile['chauffeur_table_id']]); // Use chauffeur_table_id here
                header("Location: dashboard_chauffeur.php"); // Redirect to refresh data
                exit;
            }
        }
    }

    // Handle vehicle addition/modification
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_vehicle'])) {
        $brand = trim($_POST['make']);
        $model = trim($_POST['model']);
        $year = filter_var($_POST['year'], FILTER_VALIDATE_INT);
        $capacity = filter_var($_POST['capacity'], FILTER_VALIDATE_INT);
        $license_plate = trim($_POST['license_plate']);
        $photo_file = $_FILES['vehicle_photo'] ?? null;

        $current_vehicle_id = $profile['vehicle_id'] ?? null; // The vehicle_id currently linked to this chauffeur
        $current_photo_path = $profile['vehicle_photo'] ?? null; // Current photo path in DB

        // Validation input
        $errors = [];
        if (empty($brand)) { $errors[] = "La marque est obligatoire."; }
        if (empty($model)) { $errors[] = "Le modèle est obligatoire."; }
        if ($year === false || $year < 1900 || $year > date('Y')) { $errors[] = "L'année doit être entre 1900 et " . date('Y') . "."; }
        if ($capacity === false || $capacity < 1) { $errors[] = "La capacité doit être au moins 1."; }
        if (empty($license_plate)) { $errors[] = "La plaque d'immatriculation est obligatoire."; }

        $new_photo_db_path = $current_photo_path; // Assume old photo path by default

        // Handle photo upload
        if ($photo_file && $photo_file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/uploads';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $extension = strtolower(pathinfo($photo_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            $max_file_size = 5 * 1024 * 1024; // 5 MB

            if (!in_array($extension, $allowed_extensions)) {
                $errors[] = 'Seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.';
            } elseif ($photo_file['size'] > $max_file_size) {
                $errors[] = 'La taille du fichier ne doit pas dépasser 5 Mo.';
            } else {
                $filename = uniqid('vehicle_', true) . '.' . $extension;
                $file_path_on_server = $upload_dir . '/' . $filename;
                $new_photo_db_path = 'uploads/' . $filename; // Path to store in the database

                if (move_uploaded_file($photo_file['tmp_name'], $file_path_on_server)) {
                    // Successfully uploaded new photo
                    // Delete old photo if it exists and is different from new one
                    if ($current_photo_path && file_exists(__DIR__ . '/' . $current_photo_path) && $current_photo_path !== $new_photo_db_path) {
                        unlink(__DIR__ . '/' . $current_photo_path);
                    }
                } else {
                    $errors[] = 'Erreur lors du téléchargement de la photo du véhicule.';
                }
            }
        } elseif ($photo_file && $photo_file['error'] !== UPLOAD_ERR_NO_FILE) {
            // Handle other upload errors
            $errors[] = 'Erreur de téléchargement de fichier: ' . $photo_file['error'];
        }

        if (empty($errors)) {
            $pdo->beginTransaction(); // Start a transaction for atomicity

            if ($current_vehicle_id) { // Chauffeur already has a vehicle assigned, UPDATE it
                $update_vehicle_stmt = $pdo->prepare("
                    UPDATE vehicles
                    SET brand = ?, model = ?, year = ?, capacity = ?, license_plate = ?, photo = ?, updated_at = NOW()
                    WHERE vehicle_id = ?
                ");
                $update_vehicle_stmt->execute([$brand, $model, $year, $capacity, $license_plate, $new_photo_db_path, $current_vehicle_id]);
                $action_message = 'Véhicule mis à jour avec succès.';
            } else { // Chauffeur does NOT have a vehicle assigned, INSERT a new one
                $insert_vehicle_stmt = $pdo->prepare("
                    INSERT INTO vehicles (brand, model, year, capacity, license_plate, status, photo, chauffeur_id)
                    VALUES (?, ?, ?, ?, ?, 'available', ?, ?)
                ");
                $insert_vehicle_stmt->execute([$brand, $model, $year, $capacity, $license_plate, $new_photo_db_path, $profile['chauffeur_table_id']]);
                $new_vehicle_id = $pdo->lastInsertId();

                // Link the newly created vehicle to the chauffeur
                       $update_chauffeur_stmt = $pdo->prepare("
                    UPDATE chauffeurs
                    SET voiture_id = ?
                    WHERE ID = ?
                ");
                $update_chauffeur_stmt->execute([$new_vehicle_id, $profile['chauffeur_table_id']]);
                $update_chauffeur_stmt->execute([$new_vehicle_id, $profile['chauffeur_table_id']]);
                $action_message = 'Nouveau véhicule ajouté et attribué avec succès.';
            }
            $pdo->commit(); // Commit the transaction
            header("Location: dashboard_chauffeur.php"); // Refresh the page to show new data
            exit;
        } else {
            $error_message = implode("<br>", $errors);
        }
    }

} catch (PDOException $e) {
    $pdo->rollBack(); // Rollback in case of error
    error_log("Database Error in dashboard_chauffeur.php: " . $e->getMessage());
    die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur de base de données : " . htmlspecialchars($e->getMessage()) . "</p>");
}

?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Tableau de Bord Chauffeur - Drive Go</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function confirmAction(bookingId, action) {
            if (confirm("Êtes-vous sûr de vouloir " + action + " cette réservation ?")) {
                // Create a temporary form and submit it
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = ''; // Submit to the current page

                const bookingIdInput = document.createElement('input');
                bookingIdInput.type = 'hidden';
                bookingIdInput.name = 'booking_id';
                bookingIdInput.value = bookingId;
                form.appendChild(bookingIdInput);

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = action === 'accepter' ? 'accept' : 'refuse';
                form.appendChild(actionInput);

                document.body.appendChild(form); // Append to the document
                form.submit(); // Submit the form
            }
        }
    </script>
</head>

<body class="bg-white min-h-screen flex flex-col font-sans">

<header class="sticky top-0 bg-white shadow z-50">
  <nav class="max-w-[1200px] mx-auto p-4 flex justify-between items-center">
    <div class="text-2xl font-extrabold text-gray-900 select-none">Drive Go (Chauffeur)</div>
    <ul class="flex gap-8 text-gray-600 font-semibold">
      <li><a href="dashboard_chauffeur.php" class="border-b-2 border-blue-600 pb-1" aria-current="page" tabindex="0">Dashboard</a></li>
      <li><a href="chauffeur_history.php" class="hover:text-blue-600 transition" tabindex="0">Historique</a></li>
      <li><a href="chauffeur_profile.php" class="hover:text-blue-600 transition" tabindex="0">Mon Profil</a></li>
      <li><a href="logout.php" class="hover:text-red-600 transition" tabindex="0">Déconnexion (<?php echo $chauffeur_name; ?>)</a></li>
    </ul>
  </nav>
</header>

<main class="container mx-auto flex-grow max-w-6xl px-6 py-10">
    <h1 class="text-4xl font-extrabold text-gray-900 mb-8 select-none">Bonjour, <?php echo $chauffeur_name; ?> !</h1>

    <?php if ($error_message): ?>
        <div class="mb-6 text-red-700 bg-red-100 rounded-lg p-4 max-w-4xl mx-auto select-none"><?php echo htmlspecialchars($error_message); ?></div>
    <?php elseif ($action_message): ?>
        <div class="mb-6 text-green-700 bg-green-100 rounded-lg p-4 max-w-4xl mx-auto select-none"><?php echo htmlspecialchars($action_message); ?></div>
    <?php endif; ?>

    <section class="bg-gray-50 p-8 rounded-lg shadow select-none mb-12 max-w-4xl mx-auto">
        <h2 class="text-2xl font-semibold mb-4">
            <?php echo isset($profile['vehicle_id']) && $profile['vehicle_id'] ? 'Modifier Votre Véhicule' : 'Ajouter un Véhicule'; ?>
        </h2>
        <form action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="vehicle_id" value="<?php echo htmlspecialchars($profile['vehicle_id'] ?? ''); ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="make" class="block text-sm font-medium text-gray-700">Marque</label>
                    <input type="text" id="make" name="make" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-500" required value="<?php echo htmlspecialchars($profile['vehicle_brand'] ?? ''); ?>">
                </div>
                <div>
                    <label for="model" class="block text-sm font-medium text-gray-700">Modèle</label>
                    <input type="text" id="model" name="model" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-500" required value="<?php echo htmlspecialchars($profile['vehicle_model'] ?? ''); ?>">
                </div>
                <div>
                    <label for="year" class="block text-sm font-medium text-gray-700">Année</label>
                    <input type="number" id="year" name="year" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-500" required min="1900" max="<?php echo date('Y'); ?>" value="<?php echo htmlspecialchars($profile['vehicle_year'] ?? ''); ?>">
                </div>
                <div>
                    <label for="capacity" class="block text-sm font-medium text-gray-700">Capacité</label>
                    <input type="number" id="capacity" name="capacity" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-500" required min="1" value="<?php echo htmlspecialchars($profile['vehicle_capacity'] ?? ''); ?>">
                </div>
                <div>
                    <label for="license_plate" class="block text-sm font-medium text-gray-700">Plaque d'immatriculation</label>
                    <input type="text" id="license_plate" name="license_plate" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-500" required value="<?php echo htmlspecialchars($profile['vehicle_plate'] ?? ''); ?>">
                </div>
                <div>
                    <label for="vehicle_photo" class="block text-sm font-medium text-gray-700">Photo du Véhicule</label>
                    <input type="file" id="vehicle_photo" name="vehicle_photo" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:ring focus:ring-blue-500" accept="image/*">
                    <?php if (!empty($profile['vehicle_photo'])): ?>
                        <img src="<?php echo htmlspecialchars($profile['vehicle_photo']); ?>" alt="Photo actuelle du véhicule" class="max-w-full h-auto rounded-md mt-2 object-cover" style="max-height: 150px;">
                    <?php else: ?>
                        <p class="text-sm text-gray-500 mt-2">Aucune photo de véhicule actuellement.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mt-6">
                <button type="submit" name="save_vehicle" class="inline-block px-6 py-3 border border-black rounded-xl font-semibold hover:bg-black hover:text-white transition">
                    <?php echo isset($profile['vehicle_id']) && $profile['vehicle_id'] ? 'Mettre à Jour le Véhicule' : 'Ajouter le Véhicule'; ?>
                </button>
            </div>
        </form>
    </section>

    <section class="max-w-4xl mx-auto">
      <h2 class="text-2xl font-semibold mb-4">Réservations à venir</h2>
      <?php if (empty($upcomingBookings)): ?>
        <p class="text-gray-500 text-center">Vous n'avez aucune réservation à venir.</p>
      <?php else: ?>
          <table class="w-full border-collapse shadow-md rounded-lg overflow-hidden">
            <thead class="bg-gray-100 border-b-2 border-gray-200">
              <tr>
                <th class="p-4 text-left font-semibold text-gray-700">ID</th>
                <th class="p-4 text-left font-semibold text-gray-700">Lieu de Prise en Charge</th>
                <th class="p-4 text-left font-semibold text-gray-700">Lieu de Dépose</th>
                <th class="p-4 text-left font-semibold text-gray-700">Date & Heure</th>
                <th class="p-4 text-left font-semibold text-gray-700">Statut</th>
                <th class="p-4 text-left font-semibold text-gray-700">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($upcomingBookings as $booking): ?>
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                  <td class="p-4"><?php echo htmlspecialchars($booking['ID']); ?></td>
                  <td class="p-4"><?php echo htmlspecialchars($booking['pickup_location']); ?></td>
                  <td class="p-4"><?php echo htmlspecialchars($booking['dropoff_location']); ?></td>
                  <td class="p-4"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking['scheduled_at']))); ?></td>
                  <td class="p-4 capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $booking['status'])); ?></td>
                  <td class="p-4">
                    <form id="bookingForm_<?php echo htmlspecialchars($booking['ID']); ?>" action="" method="POST" style="display:inline-block;">
                      <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['ID']); ?>">
                      <input type="hidden" name="action" value="accept">
                      <button type="button" onclick="confirmAction(<?php echo htmlspecialchars($booking['ID']); ?>, 'accepter')" class="text-green-600 hover:text-green-800 font-medium px-2 py-1 rounded">Accepter</button>
                    </form>
                    <form id="bookingForm_<?php echo htmlspecialchars($booking['ID']); ?>_refuse" action="" method="POST" style="display:inline-block; margin-left: 5px;">
                      <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['ID']); ?>">
                      <input type="hidden" name="action" value="refuse">
                      <button type="button" onclick="confirmAction(<?php echo htmlspecialchars($booking['ID']); ?>, 'refuser')" class="text-red-600 hover:text-red-800 font-medium px-2 py-1 rounded">Refuser</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
      <?php endif; ?>
    </section>
</main>

<footer class="bg-gray-50 text-gray-600 text-center py-6 select-none">
    &copy; <?php echo date('Y'); ?> Drive Go. Tous droits réservés.
</footer>

</body>

</html>