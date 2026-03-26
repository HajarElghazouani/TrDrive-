<?php
session_start();
include("connexion.php"); // Assurez-vous que ce fichier initialise $connexion comme un objet mysqli

// Masquer les erreurs aux utilisateurs, les enregistrer dans un fichier log
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$message_class = ""; // pour le style du message d'alerte
$voitures = [];

// Récupérer les véhicules disponibles et leurs chauffeurs attribués
try {
    $stmt = $connexion->prepare("
        SELECT
            v.vehicle_id,
            v.brand,
            v.model,
            v.capacity,
            v.license_plate,
            v.photo, -- C'EST LA CORRECTION ICI : Utilisation de 'photo'
            c.user_id AS chauffeur_user_id,
            u.nom AS chauffeur_nom,
            u.prénom AS chauffeur_prénom
        FROM
            vehicles v
        LEFT JOIN
            chauffeurs c ON v.chauffeur_id = c.ID -- C'EST LA CORRECTION ICI : Jointure sur v.chauffeur_id et c.ID
        LEFT JOIN
            user u ON c.user_id = u.ID
        WHERE
            v.status = 'available'
    ");

    if (!$stmt) {
        throw new Exception("Erreur de préparation de la requête : " . $connexion->error);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $voitures = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Exception $e) {
    error_log("Erreur de base de données (récupération des véhicules) : " . $e->getMessage());
    $message = "Une erreur est survenue lors du chargement des véhicules. Veuillez réessayer plus tard.";
    $message_class = "error";
}

// Traitement du formulaire lors de la soumission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyer et valider les entrées
    $pickup_location = trim($_POST['pickup_location'] ?? '');
    $dropoff_location = trim($_POST['dropoff_location'] ?? '');
    $scheduled_date = $_POST['scheduled_date'] ?? '';
    $scheduled_time = $_POST['scheduled_time'] ?? '';
    $num_passengers = intval($_POST['num_passengers'] ?? 0);
    $selected_chauffeur_user_id = intval($_POST['chauffeur_user_id'] ?? 0);
    $selected_vehicle_id = intval($_POST['vehicle_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    // Validation côté serveur
    if ($selected_chauffeur_user_id <= 0 || $selected_vehicle_id <= 0) {
        $message = "Veuillez sélectionner une voiture avec un chauffeur valide.";
        $message_class = "error";
    } elseif ($pickup_location === '' || $dropoff_location === '' || $scheduled_date === '' || $scheduled_time === '' || $num_passengers < 1) {
        $message = "Veuillez remplir tous les champs correctement.";
        $message_class = "error";
    } else {
        // Préparer l'insertion de la réservation
        $query = "INSERT INTO bookings (user_id, pickup_location, dropoff_location, scheduled_at, num_passengers, status, chauffeur_id, vehicle_id)
                  VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)";
        $stmt_insert = $connexion->prepare($query);

        if (!$stmt_insert) {
            error_log("Erreur de base de données (préparation de la réservation) : " . $connexion->error);
            $message = "Une erreur est survenue lors de la préparation de la réservation. Veuillez réessayer plus tard.";
            $message_class = "error";
        } else {
            $scheduled_at = $scheduled_date . ' ' . $scheduled_time;

            mysqli_stmt_bind_param($stmt_insert, "isssiii",
                $user_id,
                $pickup_location,
                $dropoff_location,
                $scheduled_at,
                $num_passengers,
                $selected_chauffeur_user_id,
                $selected_vehicle_id
            );

            if (mysqli_stmt_execute($stmt_insert)) {
                mysqli_stmt_close($stmt_insert);
                mysqli_close($connexion);
                header("Location: confirmation_page.php?booking_status=success");
                exit;
            } else {
                error_log("Erreur de base de données (exécution de la réservation) : " . mysqli_stmt_error($stmt_insert));
                $message = "Erreur lors de la réservation : Une erreur interne est survenue.";
                $message_class = "error";
            }
            mysqli_stmt_close($stmt_insert);
        }
    }
}

mysqli_close($connexion);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Réserver une Course - Drive Go</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/book_ride.css"> <!-- Assurez-vous que ce fichier existe -->
</head>
<body>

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

<main class="container" role="main">
    <h1>Réserver une Course</h1>

    <?php if ($message): ?>
        <div class="alert <?php echo htmlspecialchars($message_class); ?>" role="alert">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section aria-labelledby="choose-car-heading">
        <h2 id="choose-car-heading">Choisissez un véhicule</h2>
        <?php if (empty($voitures)): ?>
            <p class="no-cars-message">Aucun véhicule disponible actuellement.</p>
        <?php else: ?>
            <div class="cars-grid" role="list" aria-describedby="choose-car-desc">
                <?php foreach ($voitures as $voiture): ?>
                    <article tabindex="0" class="car-card" role="listitem"
                        data-chauffeur-user-id="<?php echo (int)$voiture['chauffeur_user_id']; ?>"
                        data-vehicle-id="<?php echo (int)$voiture['vehicle_id']; ?>"
                        aria-label="Véhicule <?php echo htmlspecialchars($voiture['brand'] . ' ' . $voiture['model']); ?>, Chauffeur <?php echo htmlspecialchars($voiture['chauffeur_nom'] ?? 'Non attribué'); ?>"
                        onclick="selectCar(this)">

                        <?php if (!empty($voiture['photo'])): ?>
                            <div class="car-image-container">
                                <img src="<?php echo htmlspecialchars($voiture['photo']); ?>"
                                     alt="Image de <?php echo htmlspecialchars($voiture['brand'] . ' ' . $voiture['model']); ?>"
                                     class="car-image">
                            </div>
                        <?php else: ?>
                            <div class="car-image-placeholder">
                                Aucune image disponible
                            </div>
                        <?php endif; ?>

                        <div class="car-details">
                            <h4><?php echo htmlspecialchars($voiture['brand']) . ' ' . htmlspecialchars($voiture['model']); ?></h4>
                            <p>Capacité : <span><?php echo htmlspecialchars($voiture['capacity']); ?></span> passagers</p>
                            <p>Plaque : <span><?php echo htmlspecialchars($voiture['license_plate']); ?></span></p>
                            <p>Chauffeur : <span><?php echo htmlspecialchars($voiture['chauffeur_prénom'] . ' ' . ($voiture['chauffeur_nom'] ?? 'Non attribué')); ?></span></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section id="reservation-section" style="display:none;" aria-labelledby="reservation-heading">
        <h2 id="reservation-heading">Détails de la réservation</h2>
        <form id="reservation-form" method="POST" action="" novalidate>
            <input type="hidden" name="chauffeur_user_id" id="chauffeur_user_id" value="" required />
            <input type="hidden" name="vehicle_id" id="vehicle_id" value="" required />

            <div class="form-group">
                <label for="pickup_location">Lieu de départ</label>
                <input type="text" id="pickup_location" name="pickup_location" placeholder="Ex: 123 Rue de la Paix" required autocomplete="off" />
            </div>
            <div class="form-group">
                <label for="dropoff_location">Destination</label>
                <input type="text" id="dropoff_location" name="dropoff_location" placeholder="Ex: 456 Avenue des Roses" required autocomplete="off" />
            </div>
            <div class="form-group">
                <label for="scheduled_date">Date de la course</label>
                <input type="date" id="scheduled_date" name="scheduled_date" required />
            </div>
            <div class="form-group">
                <label for="scheduled_time">Heure de la course</label>
                <input type="time" id="scheduled_time" name="scheduled_time" required />
            </div>
            <div class="form-group">
                <label for="num_passengers">Nombre de passagers</label>
                <input type="number" id="num_passengers" name="num_passengers" placeholder="Ex: 3" min="1" required />
            </div>
            <button type="submit">Réserver la course</button>
        </form>
    </section>
</main>

<footer>
    <p>&copy; 2025 Drive Go. Tous droits réservés.</p>
</footer>

<script>
    function selectCar(card) {
        // Supprime la classe 'selected' de toutes les cartes
        document.querySelectorAll('.car-card').forEach(c => c.classList.remove('selected'));
        // Ajoute la classe 'selected' à la carte cliquée
        card.classList.add('selected');

        const chauffeurUserId = card.getAttribute('data-chauffeur-user-id');
        const vehicleId = card.getAttribute('data-vehicle-id');

        document.getElementById('chauffeur_user_id').value = chauffeurUserId;
        document.getElementById('vehicle_id').value = vehicleId;
        document.getElementById('reservation-section').style.display = 'block'; // Affiche la section de réservation

        // Faites défiler jusqu'à la section de réservation
        document.getElementById('reservation-section').scrollIntoView({ behavior: 'smooth' });
    }

    // Définit la date minimale pour le champ de date comme aujourd'hui
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0'); // Janvier est 0
        const dd = String(today.getDate()).padStart(2, '0');
        const minDate = `${yyyy}-${mm}-${dd}`;
        document.getElementById('scheduled_date').setAttribute('min', minDate);
    });
</script>

</body>
</html>