<?php
session_start();

// Simple admin authentication check (adjust as needed)
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Example data fetching for metrics (replace with real queries)
$metrics = [
    'users' => 1245,
    'chauffeurs' => 342,
    'bookings' => 5320,
    'messages' => 128,
];
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin Dashboard - Transport Drive</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;800&display=swap" rel="stylesheet" />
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

<main class="container" role="main">
    <section class="hero" aria-labelledby="hero-title" aria-describedby="hero-desc">
        <h1 id="hero-title">Bienvenue dans votre espace Administrateur</h1>
        <p id="hero-desc">Gérez facilement vos utilisateurs, chauffeurs, réservations et messages. Simplifiez votre gestion avec des statistiques claires et une interface intuitive.</p>
        <button class="cta" onclick="window.location.href='create_user.php'" aria-label="Créer un nouvel utilisateur">Créer un nouvel utilisateur</button>
    </section>

    <section class="metrics-grid" aria-label="Vue d'ensemble des données clés">
        <article class="card" tabindex="0">
            <svg class="card-icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />
                <path d="M16 11c1 1.33 1 3.67 0 5" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="8" cy="13" r="2" />
            </svg>
            <h2 class="card-title">Utilisateurs</h2>
            <div class="card-value"><?php echo number_format($metrics['users']); ?></div>
        </article>

        <article class="card" tabindex="0">
            <svg class="card-icon" aria-hidden="true" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M12 6v6l4 2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <h2 class="card-title">Chauffeurs</h2>
            <div class="card-value"><?php echo number_format($metrics['chauffeurs']); ?></div>
        </article>

        <article class="card" tabindex="0">
            <svg class="card-icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M3 7h18" />
                <path d="M3 11h18" />
                <path d="M3 15h18" />
            </svg>
            <h2 class="card-title">Réservations</h2>
            <div class="card-value"><?php echo number_format($metrics['bookings']); ?></div>
        </article>

        <article class="card" tabindex="0">
            <svg class="card-icon" aria-hidden="true" viewBox="0 0 24 24">
                <path d="M21 8v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8" />
                <path d="M17 8V6a5 5 0 0 0-10 0v2" />
            </svg>
            <h2 class="card-title">Messages</h2>
            <div class="card-value"><?php echo number_format($metrics['messages']); ?></div>
        </article>
    </section>
</main>

<footer>
    &copy; <?php echo date('Y'); ?> Transport Drive &nbsp;&bull;&nbsp; Tous droits réservés
</footer>

</body>
</html>
