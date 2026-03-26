<?php
session_start();
include("connexion.php"); // Make sure this file initializes $connexion as a mysqli object

// Hide errors from users, log them to a file
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log'); // Ensure web server has write permissions to this directory.

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$message_class = ""; // for alert message styling
$available_vehicles = []; // Renamed from $voitures for clarity

// Fetch available vehicles and their assigned chauffeurs
try {
    // Use JOIN (INNER JOIN) to ensure only available vehicles WITH an assigned chauffeur (user) are shown.
    $stmt = $connexion->prepare("
        SELECT
            v.vehicle_id,
            v.brand,
            v.model,
            v.capacity,
            v.license_plate,
            c.user_id AS chauffeur_user_id, -- We need the chauffeur's user.ID for booking (fk_booking_chauffeur references user.ID)
            u.nom AS chauffeur_nom,
            u.prénom AS chauffeur_prénom
        FROM
            vehicles v
        JOIN
            chauffeurs c ON v.vehicle_id = c.voiture_id -- JOIN to only show vehicles with assigned chauffeurs
        JOIN
            user u ON c.user_id = u.ID -- JOIN to ensure the chauffeur is a valid user
        WHERE
            v.status = 'available'
    ");
    if (!$stmt) {
        throw new mysqli_sql_exception("Error preparing vehicle selection query: " . $connexion->error);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $available_vehicles = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log("Database error (fetching vehicles): " . $e->getMessage()); // Log detailed error
    $message = "An error occurred while loading vehicles. Please try again later.";
    $message_class = "error";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $pickup_location = trim($_POST['pickup_location'] ?? '');
    $dropoff_location = trim($_POST['dropoff_location'] ?? '');
    $scheduled_date = $_POST['scheduled_date'] ?? '';
    $scheduled_time = $_POST['scheduled_time'] ?? '';
    $num_passengers = intval($_POST['num_passengers'] ?? 0);
    $selected_chauffeur_user_id = intval($_POST['chauffeur_user_id'] ?? 0); // Chauffeur's user ID
    $selected_vehicle_id = intval($_POST['vehicle_id'] ?? 0); // Vehicle ID
    $user_id = $_SESSION['user_id']; // The client making the booking

    // Server-side validation
    if ($selected_chauffeur_user_id <= 0 || $selected_vehicle_id <= 0) {
        $message = "Please select a valid car with an assigned chauffeur.";
        $message_class = "error";
    } elseif ($pickup_location === '' || $dropoff_location === '' || $scheduled_date === '' || $scheduled_time === '' || $num_passengers < 1) {
        $message = "Please fill in all fields correctly.";
        $message_class = "error";
    } else {
        // Prepare the booking insertion
        $query = "INSERT INTO bookings (user_id, pickup_location, dropoff_location, scheduled_at, num_passengers, status, chauffeur_id, vehicle_id)
                  VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)";
        $stmt_insert = $connexion->prepare($query);

        if (!$stmt_insert) {
            error_log("Database error (booking preparation): " . $connexion->error); // Log detailed error
            $message = "An error occurred while preparing your reservation. Please try again later.";
            $message_class = "error";
        } else {
            $scheduled_at = $scheduled_date . ' ' . $scheduled_time;

            // "isssiii" for: user_id (i), pickup (s), dropoff (s), scheduled_at (s), num_passengers (i), chauffeur_id (i), vehicle_id (i)
            mysqli_stmt_bind_param($stmt_insert, "isssiii",
                $user_id,
                $pickup_location,
                $dropoff_location,
                $scheduled_at,
                $num_passengers,
                $selected_chauffeur_user_id, // Use the chauffeur's user ID
                $selected_vehicle_id // Include the vehicle ID
            );

            if (mysqli_stmt_execute($stmt_insert)) {
                // Success: Redirect to avoid re-submission
                mysqli_stmt_close($stmt_insert);
                mysqli_close($connexion); // Close connection before redirect
                header("Location: confirmation_page.php?booking_status=success");
                exit;
            } else {
                error_log("Database error (booking execution): " . mysqli_stmt_error($stmt_insert)); // Log detailed error
                $message = "Error making reservation: An internal error occurred.";
                $message_class = "error";
            }
            mysqli_stmt_close($stmt_insert); // Ensure statement is closed even on error
        }
    }
}

// Close connection if no redirection occurred yet
mysqli_close($connexion);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Book a Ride - Drive Go</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* General Reset & Base Styles */
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #ffffff;
            color: #6b7280;
            line-height: 1.6;
            font-size: 16px; /* Slightly reduced font size for better fit */
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        a { text-decoration: none; color: inherit; }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem 4rem;
        }

        /* Header / Navigation */
        header {
            position: sticky;
            top: 0;
            background: white;
            box-shadow: 0 2px 6px rgb(0 0 0 / 0.05);
            z-index: 1000;
        }
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1rem;
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: #111827;
        }
        nav ul {
            display: flex;
            gap: 1.5rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        nav ul li a {
            font-weight: 600;
            color: #4b5563;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        nav ul li a:hover, nav ul li a:focus {
            background-color: #2563eb;
            color: white;
            outline: none;
        }

        /* Main Headings */
        h1, h2, h3 {
            color: #111827;
            font-weight: 700;
            margin-top: 0;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        h1 { font-size: 2.5rem; } /* Slightly reduced */
        h2 { font-size: 2rem; }   /* Slightly reduced */
        h3 { font-size: 1.5rem; } /* Slightly reduced */

        /* Message Alerts */
        .alert {
            border-radius: 0.75rem;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            font-weight: 600;
            font-size: 1rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            text-align: center;
        }
        .alert.success { background-color: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .alert.error { background-color: #fee2e2; color: #991b1b; border: 1px solid #f87171; }

        /* Car Card Grid */
        .cars-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        .car-card {
            background: #f9fafb;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgb(0 0 0 / 0.1);
            cursor: pointer;
            transition: box-shadow 0.3s ease, transform 0.3s ease;
            user-select: none;
        }
        .car-card:hover, .car-card:focus {
            box-shadow: 0 6px 15px rgb(37 99 235 / 0.4);
            transform: translateY(-4px);
            outline: none;
        }
        .car-card.selected {
            border: 2px solid #2563eb;
            background-color: #e0e7ff;
            box-shadow: 0 6px 18px rgb(37 99 235 / 0.7);
            transform: translateY(-4px);
        }
        .car-card h4 { margin: 0 0 0.5rem; color: #1e293b; font-weight: 700; }
        .car-card p { margin: 0; color: #4b5563; font-weight: 600; font-size: 0.95rem; }

        /* Reservation Form */
        #reservation-section {
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            background: #f9fafb;
            border-radius: 0.75rem;
            padding: 2rem;
            box-shadow: 0 1px 6px rgb(0 0 0 / 0.1);
            transition: opacity 0.3s ease;
        }
        form > div.form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; font-weight: 700; color: #111827; }
        input[type="text"], input[type="date"], input[type="time"], input[type="number"] {
            width: 100%;
            padding: 0.6rem 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #cbd5e1;
            font-size: 1rem;
            font-weight: 500;
            color: #1e293b;
            transition: border-color 0.3s ease;
        }
        input[type="text"]:focus, input[type="date"]:focus, input[type="time"]:focus, input[type="number"]:focus {
            border-color: #2563eb;
            outline: none;
        }
        button[type="submit"] {
            background-color: #2563eb;
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            font-weight: 700;
            font-size: 1.125rem;
            border-radius: 0.75rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
            width: 100%;
        }
        button[type="submit"]:hover, button[type="submit"]:focus {
            background-color: #1d4ed8;
            outline: none;
        }
        .error-message {
            color: #dc2626; /* Red-600 */
            font-size: 0.875rem; /* text-sm */
            margin-top: 0.25rem;
            display: block; /* Ensure it takes its own line */
        }

        /* Footer */
        footer {
            text-align: center;
            padding: 1.5rem 1rem;
            font-size: 0.9rem;
            color: #9ca3af;
            background: #f3f4f6;
            margin-top: 4rem;
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            h1 { font-size: 2rem; }
            h2 { font-size: 1.5rem; }
            nav { flex-direction: column; align-items: flex-start; }
            nav ul { width: 100%; justify-content: center; margin-top: 1rem; }
            nav ul li { width: 100%; text-align: center; }
            nav ul li a { display: block; padding: 0.75rem 0.5rem; }
            .cars-grid { grid-template-columns: 1fr; } /* Stack cards on small screens */
        }
    </style>
</head>
<body>

<header>
    <nav class="container" role="navigation" aria-label="Main navigation">
        <a href="dashboard_user.php" class="navbar-brand" tabindex="0">Drive Go</a>
        <ul>
            <li><a href="dashboard_user.php" tabindex="0">Dashboard</a></li>
            <li><a href="my_bookings.php" tabindex="0">My Bookings</a></li>
            <li><a href="profile.php" tabindex="0">Profile</a></li>
            <li><a href="logout.php" tabindex="0">Log Out</a></li>
        </ul>
    </nav>
</header>

<main class="container" role="main">
    <h1>Book a Ride</h1>

    <?php if ($message): ?>
        <div class="alert <?php echo htmlspecialchars($message_class); ?>" role="alert">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section aria-labelledby="choose-car-heading">
        <h2 id="choose-car-heading">Choose an Available Vehicle</h2>
        <?php if (empty($available_vehicles)): ?>
            <p>No vehicles are currently available. Please check back later.</p>
        <?php else: ?>
            <div class="cars-grid" role="list" aria-describedby="choose-car-desc">
                <p id="choose-car-desc" class="sr-only">Select a car to proceed with your reservation.</p>
                <?php foreach ($available_vehicles as $vehicle): ?>
                    <article tabindex="0" class="car-card" role="listitem"
                        data-chauffeur-user-id="<?php echo (int)$vehicle['chauffeur_user_id']; ?>"
                        data-vehicle-id="<?php echo (int)$vehicle['vehicle_id']; ?>"
                        aria-label="Vehicle <?php echo htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model']); ?>, with chauffeur <?php echo htmlspecialchars($vehicle['chauffeur_nom'] . ' ' . $vehicle['chauffeur_prénom']); ?>"
                        onclick="selectCar(this)" onkeypress="if(event.key==='Enter' || event.key===' '){selectCar(this); event.preventDefault();}">

                        <h4><?php echo htmlspecialchars($vehicle['brand']) . ' ' . htmlspecialchars($vehicle['model']); ?></h4>
                        <p>Capacity: <?php echo htmlspecialchars($vehicle['capacity']); ?> passengers</p>
                        <p>License Plate: <?php echo htmlspecialchars($vehicle['license_plate']); ?></p>
                        <p>Chauffeur: **<?php echo htmlspecialchars($vehicle['chauffeur_nom'] . ' ' . $vehicle['chauffeur_prénom']); ?>**</p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section id="reservation-section" style="display:none;" aria-labelledby="reservation-heading">
        <h2 id="reservation-heading">Reservation Details</h2>
        <form id="reservation-form" method="POST" action="" novalidate>
            <input type="hidden" name="chauffeur_user_id" id="chauffeur_user_id" value="" required />
            <input type="hidden" name="vehicle_id" id="vehicle_id" value="" required />

            <div class="form-group">
                <label for="pickup_location">Pickup Location</label>
                <input type="text" id="pickup_location" name="pickup_location" placeholder="Ex: 123 Peace Street" required autocomplete="off" />
                <span class="error-message" aria-live="polite"></span>
            </div>
            <div class="form-group">
                <label for="dropoff_location">Destination</label>
                <input type="text" id="dropoff_location" name="dropoff_location" placeholder="Ex: 456 Roses Avenue" required autocomplete="off" />
                <span class="error-message" aria-live="polite"></span>
            </div>
            <div class="form-group">
                <label for="scheduled_date">Date of Ride</label>
                <input type="date" id="scheduled_date" name="scheduled_date" required />
                <span class="error-message" aria-live="polite"></span>
            </div>
            <div class="form-group">
                <label for="scheduled_time">Time of Ride</label>
                <input type="time" id="scheduled_time" name="scheduled_time" required />
                <span class="error-message" aria-live="polite"></span>
            </div>
            <div class="form-group">
                <label for="num_passengers">Number of Passengers</label>
                <input type="number" id="num_passengers" name="num_passengers" placeholder="Ex: 3" min="1" required />
                <span class="error-message" aria-live="polite"></span>
            </div>
            <button type="submit">Book Ride</button>
        </form>
    </section>
</main>

<footer>
    <p>&copy; 2025 Drive Go. All rights reserved.</p>
</footer>

<script>
    const chauffeurUserInput = document.getElementById('chauffeur_user_id');
    const vehicleIdInput = document.getElementById('vehicle_id');
    const reservationSection = document.getElementById('reservation-section');
    const carCards = document.querySelectorAll('.car-card');
    const form = document.getElementById('reservation-form');

    function selectCar(card) {
        const chauffeurUserId = card.getAttribute('data-chauffeur-user-id');
        const vehicleId = card.getAttribute('data-vehicle-id');

        // Basic validation for data attributes
        if (!chauffeurUserId || parseInt(chauffeurUserId) <= 0) {
            alert("This vehicle does not have a valid chauffeur assigned. Please select another.");
            return;
        }
        if (!vehicleId || parseInt(vehicleId) <= 0) {
            alert("This vehicle has an invalid ID. Please select another.");
            return;
        }

        chauffeurUserInput.value = chauffeurUserId;
        vehicleIdInput.value = vehicleId;
        reservationSection.style.display = 'block'; // Show the form

        // Remove 'selected' class from all cards and add to the clicked one
        carCards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');

        // Smooth scroll to the reservation form
        reservationSection.scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    form.addEventListener('submit', function(event) {
        let isValid = true; // Renamed from 'valid' to 'isValid' for clarity
        const requiredFields = ['pickup_location', 'dropoff_location', 'scheduled_date', 'scheduled_time', 'num_passengers'];

        // Validate hidden fields first
        if (!chauffeurUserInput.value || parseInt(chauffeurUserInput.value) <= 0) {
            alert("Please select a valid vehicle with an assigned chauffeur to proceed.");
            isValid = false;
        }
        if (!vehicleIdInput.value || parseInt(vehicleIdInput.value) <= 0) {
            // This case should ideally not be reached if chauffeur is selected
            alert("Vehicle selection is invalid. Please select a vehicle.");
            isValid = false;
        }

        // Validate visible input fields
        requiredFields.forEach(id => {
            const input = document.getElementById(id);
            const errorMessageSpan = input.nextElementSibling; // The span for error messages

            if (input.value.trim() === '') {
                isValid = false;
                errorMessageSpan.textContent = "This field is required.";
                errorMessageSpan.style.display = 'block'; // Show error message
            } else if (id === 'num_passengers' && parseInt(input.value) < 1) {
                 isValid = false;
                 errorMessageSpan.textContent = "Number of passengers must be at least 1.";
                 errorMessageSpan.style.display = 'block';
            }
            else {
                errorMessageSpan.textContent = ''; // Clear error message
                errorMessageSpan.style.display = 'none'; // Hide error message
            }
        });

        if (!isValid) {
            event.preventDefault(); // Prevent form submission if validation fails
        }
    });

    // Set minimum date for scheduled_date to today
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const day = String(today.getDate()).padStart(2, '0');
        document.getElementById('scheduled_date').setAttribute('min', `${year}-${month}-${day}`);
    });
</script>

</body>
</html>