<?php
session_start();

// Check if the user is logged in and is of type 'user'
// If not, redirect them to the login page.
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'user') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Utilisateur';

$host = 'localhost';
$dbname = 'drive';
$db_username = 'root';
$db_password = '';

$pending_bookings = 0;
$confirmed_bookings = 0;
$completed_bookings = 0;
$total_bookings = 0;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $query_counts = "SELECT status, COUNT(*) as count FROM bookings WHERE user_id = ? GROUP BY status";
    $stmt_counts = $pdo->prepare($query_counts);
    $stmt_counts->execute([$user_id]);
    $booking_counts_data = $stmt_counts->fetchAll(PDO::FETCH_ASSOC);

    foreach ($booking_counts_data as $row) {
        switch ($row['status']) {
            case 'pending':
                $pending_bookings = $row['count'];
                break;
            case 'confirmed':
                $confirmed_bookings = $row['count'];
                break;
            case 'completed':
                $completed_bookings = $row['count'];
                break;
        }
        $total_bookings += $row['count'];
    }
} catch (PDOException $e) {
    error_log("Database Error on user dashboard for user ID " . $user_id . ": " . $e->getMessage());
    echo "<div style='color:red; text-align:center; margin-top:2rem;'>Une erreur est survenue lors du chargement de vos données. Veuillez réessayer plus tard.</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard Utilisateur - Go Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&display=swap" rel="stylesheet" />
    <style>
        /* Reset & base */
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #ffffff;
            color: #4b5563; /* Neutral gray text */
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a {
            color: #2563eb; /* Blue */
            text-decoration: none;
            transition: color 0.3s ease;
        }
        a:hover,
        a:focus {
            color: #1d4ed8;
            outline: none;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem 4rem;
            flex-grow: 1;
        }

        /* Header navigation */
        header {
            position: sticky;
            top: 0;
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            z-index: 100;
        }
        nav {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .logo {
            font-weight: 700;
            font-size: 1.5rem;
            color: #2563eb;
            user-select: none;
        }
        .logo span {
            color: #1f2937;
        }
        .nav-links {
            display: flex;
            gap: 1.5rem;
        }
        .nav-links a {
            font-weight: 600;
            font-size: 1rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
        }
        .nav-links a.active,
        .nav-links a:hover {
            background-color: #e0e7ff;
            color: #4338ca;
        }

        /* Main Dashboard Header */
        .dashboard-header {
            text-align: center;
            margin-bottom: 4rem;
            padding-top: 4rem;
        }
        .dashboard-header h1 {
            font-size: 3rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .dashboard-header p {
            font-size: 1.125rem;
            color: #6b7280;
            max-width: 520px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Summary cards grid */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
            margin-bottom: 5rem;
        }
        .card {
            background: #f9fafb;
            border-radius: 0.75rem;
            box-shadow: 0 2px 6px rgb(0 0 0 / 0.07);
            padding: 2rem;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: default;
        }
        .card:hover,
        .card:focus-within {
            transform: translateY(-6px);
            box-shadow: 0 8px 20px rgb(0 0 0 / 0.12);
        }
        .card-title {
            font-weight: 700;
            font-size: 1.25rem;
            margin-bottom: 1rem;
            color: #374151;
        }
        .card-count {
            font-weight: 700;
            font-size: 2.75rem;
            color: inherit;
        }
        /* Card colors */
        .card-pending {
            color: #d97706; /* amber-600 */
        }
        .card-confirmed {
            color: #22c55e; /* emerald-500 */
        }
        .card-completed {
            color: #6b7280; /* cool gray */
        }
        .card-total {
            color: #2563eb; /* blue-600 */
        }

        /* Action buttons */
        .action-buttons {
            max-width: 600px;
            margin: 0 auto 5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1.25rem;
            justify-content: center;
        }
        .btn {
            padding: 1rem 2rem;
            font-weight: 700;
            font-size: 1.125rem;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s ease, box-shadow 0.3s ease, transform 0.2s ease;
            color: white;
            user-select: none;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background-color: #2563eb;
        }
        .btn-primary:hover,
        .btn-primary:focus {
            background-color: #1d4ed8;
            box-shadow: 0 6px 12px rgb(37 99 235 / 0.5);
            transform: translateY(-2px);
            outline: none;
        }
        .btn-success {
            background-color: #22c55e;
        }
        .btn-success:hover,
        .btn-success:focus {
            background-color: #16a34a;
            box-shadow: 0 6px 12px rgb(34 197 94 / 0.5);
            transform: translateY(-2px);
            outline: none;
        }
        .btn-info {
            background-color: #3b82f6;
        }
        .btn-info:hover,
        .btn-info:focus {
            background-color: #2563eb;
            box-shadow: 0 6px 12px rgb(59 130 246 / 0.5);
            transform: translateY(-2px);
            outline: none;
        }
        .btn-danger {
            background-color: #ef4444;
        }
        .btn-danger:hover,
        .btn-danger:focus {
            background-color: #dc2626;
            box-shadow: 0 6px 12px rgb(239 68 68 / 0.5);
            transform: translateY(-2px);
            outline: none;
        }

        /* Footer */
        footer {
            padding: 2rem 1rem;
            text-align: center;
            color: #6b7280;
            background-color: #f3f4f6;
            font-size: 0.875rem;
            user-select: none;
        }
        footer a {
            color: #2563eb;
            text-decoration: none;
        }
        footer a:hover,
        footer a:focus {
            text-decoration: underline;
            outline: none;
        }

        /* Responsive tweaks */
        @media (max-width: 480px) {
            .dashboard-header h1 {
                font-size: 2rem;
            }
            .card-count {
                font-size: 2rem;
            }
            .btn {
                font-size: 1rem;
                padding: 0.75rem 1.5rem;
            }
        }
    </style>
</head>

<body>
<header>
    <nav role="navigation" aria-label="Main navigation">
        <div class="logo" tabindex="0" aria-label="Drive Go logo"><span>Drive</span> Go</div>
        <div class="nav-links">
            <a href="index.php">Accueil</a>
            <a href="about.html">À propos</a>
            <a href="service.html">Services</a>
            <a href="news.html">Actualités</a>
            <a href="contact.html">Contact</a>
            <a href="dashboard_user.php" class="active" aria-current="page">Dashboard</a>
        </div>
    </nav>
</header>

<main class="container" role="main">
    <section class="dashboard-header" aria-label="Bienvenue utilisateur">
        <h1>Bienvenue, <?php echo htmlspecialchars($username); ?> !</h1>
        <p>Votre espace personnel pour gérer toutes vos courses en toute simplicité.</p>
    </section>

    <section class="summary-cards" aria-label="Résumé de vos courses">
        <article class="card card-pending" tabindex="0" aria-describedby="pending-desc">
            <h2 class="card-title" id="pending-desc">Courses en attente</h2>
            <p class="card-count"><?php echo $pending_bookings; ?></p>
        </article>
        <article class="card card-confirmed" tabindex="0" aria-describedby="confirmed-desc">
            <h2 class="card-title" id="confirmed-desc">Courses confirmées</h2>
            <p class="card-count"><?php echo $confirmed_bookings; ?></p>
        </article>
        <article class="card card-completed" tabindex="0" aria-describedby="completed-desc">
            <h2 class="card-title" id="completed-desc">Courses terminées</h2>
            <p class="card-count"><?php echo $completed_bookings; ?></p>
        </article>
        <article class="card card-total" tabindex="0" aria-describedby="total-desc">
            <h2 class="card-title" id="total-desc">Total des courses</h2>
            <p class="card-count"><?php echo $total_bookings; ?></p>
        </article>
    </section>

    <section class="action-buttons" aria-label="Actions rapides">
        <a href="book_new_ride.php" class="btn btn-primary">Réserver une nouvelle course</a>
        <a href="my_bookings.php" class="btn btn-success">Voir toutes mes réservations</a>
        <a href="profile.php" class="btn btn-info">Mettre à jour mon profil</a>
        <a href="logout.php" class="btn btn-danger">Déconnexion</a>
    </section>
</main>

<footer>
    &copy; <?php echo date("Y"); ?> Go Drive - Tous droits réservés.
</footer>
</body>

</html>

