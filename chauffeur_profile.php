<?php
session_start();

// Verify chauffeur authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];
$chauffeur_name = htmlspecialchars($_SESSION['username'] ?? '');

// Database connection parameters
$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Fetch chauffeur profile info (join chauffeurs with user)
    $stmt = $pdo->prepare("
        SELECT c.ID as chauffeur_id, u.nom, u.prénom, u.email, c.tel, c.permis_conduire, c.voiture_id
        FROM chauffeurs c
        JOIN user u ON c.user_id = u.ID
        WHERE c.user_id = ?
        LIMIT 1
    ");
    $stmt->execute([$chauffeur_id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        die('<p style="color:red; text-align:center; margin-top:2rem;">Profil chauffeur introuvable.</p>');
    }

    // Fetch bookings related to the chauffeur
    $bookings_stmt = $pdo->prepare("
        SELECT b.ID, b.pickup_location, b.dropoff_location, b.scheduled_at, b.status
        FROM bookings b
        WHERE b.chauffeur_id = ?
        ORDER BY b.scheduled_at DESC
    ");
    $bookings_stmt->execute([$chauffeur_id]);
    $bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die('<p style="color:red; text-align:center; margin-top:2rem;">Erreur base de données : ' . htmlspecialchars($e->getMessage()) . '</p>');
}
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Profil Chauffeur - Drive Go</title>

    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white min-h-screen flex flex-col font-sans">

<header class="sticky top-0 bg-white shadow z-50">
    <nav class="max-w-[1200px] mx-auto p-4 flex justify-between items-center">
        <div class="text-2xl font-extrabold text-gray-900 select-none">Drive Go (Chauffeur)</div>
        <ul class="flex gap-8 text-gray-600 font-semibold">
            <li><a href="dashboard_chauffeur.php" class="hover:text-blue-600 transition">Dashboard</a></li>
            <li><a href="chauffeur_profile.php" class="border-b-2 border-black font-bold transition">Profil</a></li>
            <li><a href="logout.php" class="hover:text-red-600 transition">Déconnexion (<?php echo $chauffeur_name; ?>)</a></li>
        </ul>
    </nav>
</header>

<main class="container mx-auto px-6 py-10 max-w-4xl flex-grow">

    <h1 class="text-4xl font-extrabold text-gray-900 mb-8 select-none">Mon Profil</h1>

    <section class="bg-gray-50 rounded-xl p-8 shadow space-y-6 select-none">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 mb-2">Nom complet</h2>
            <p class="text-lg text-gray-700"><?php echo htmlspecialchars($profile['prénom'] . ' ' . $profile['nom']); ?></p>
        </div>

        <div>
            <h2 class="text-xl font-semibold text-gray-800 mb-2">Email</h2>
            <p class="text-lg text-gray-700"><?php echo htmlspecialchars($profile['email']); ?></p>
        </div>

        <div>
            <h2 class="text-xl font-semibold text-gray-800 mb-2">Téléphone</h2>
            <p class="text-lg text-gray-700"><?php echo htmlspecialchars($profile['tel']); ?></p>
        </div>

        <div>
            <h2 class="text-xl font-semibold text-gray-800 mb-2">Permis de conduire</h2>
            <p class="text-lg text-gray-700"><?php echo htmlspecialchars($profile['permis_conduire']); ?></p>
        </div>

        <div>
            <h2 class="text-xl font-semibold text-gray-800 mb-2">ID Voiture</h2>
            <p class="text-lg text-gray-700"><?php echo htmlspecialchars($profile['voiture_id']); ?></p>
        </div>

        <div>
            <a href="edit_chauffeur.php?id=<?php echo $profile['chauffeur_id']; ?>" class="inline-block px-6 py-3 border border-black rounded-xl font-semibold hover:bg-black hover:text-white transition">
                Modifier mon profil
            </a>
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-2xl font-semibold mb-4">Mes Réservations</h2>
        <?php if (empty($bookings)): ?>
            <p class="text-gray-500">Aucune réservation trouvée.</p>
        <?php else: ?>
            <table class="min-w-full bg-white border border-gray-300">
                <thead>
                    <tr>
                        <th class="border border-gray-300 p-2">ID</th>
                        <th class="border border-gray-300 p-2">Lieu de Prise en Charge</th>
                        <th class="border border-gray-300 p-2">Lieu de Dépose</th>
                        <th class="border border-gray-300 p-2">Date & Heure</th>
                        <th class="border border-gray-300 p-2">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($booking['ID']); ?></td>
                            <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($booking['pickup_location']); ?></td>
                            <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($booking['dropoff_location']); ?></td>
                            <td class="border border-gray-300 p-2"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($booking['scheduled_at']))); ?></td>
                            <td class="border border-gray-300 p-2"><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></td>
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
