<?php
session_start();

// Ensure only admins can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Get user ID from query parameter
    $user_id = $_GET['id'] ?? null;

    if (!$user_id) {
        die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur : ID utilisateur non fourni.</p>");
    }

    // Fetch user data
    $stmt = $pdo->prepare("SELECT ID, nom, prénom, email FROM user WHERE ID = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur : Utilisateur non trouvé.</p>");
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom = $_POST['nom'];
        $prénom = $_POST['prénom'];
        $email = $_POST['email'];
        $password = $_POST['password'] ?? null; // Get password if provided

        // Begin transaction
        $pdo->beginTransaction();

        // Update user info
        $updateUserStmt = $pdo->prepare("UPDATE user SET nom = ?, prénom = ?, email = ? WHERE ID = ?");
        $updateUserStmt->execute([$nom, $prénom, $email, $user_id]);

        // Update password if provided
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT); // Hash the new password
            $updatePasswordStmt = $pdo->prepare("UPDATE user SET password = ? WHERE ID = ?");
            $updatePasswordStmt->execute([$hashedPassword, $user_id]);
        }

        $pdo->commit();

        // Redirect back to admin dashboard or user management page
        header("Location: admin.php");
        exit;
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur de base de données : " . htmlspecialchars($e->getMessage()) . "</p>");
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Modifier Utilisateur - Espace Admin</title>
    <link rel="stylesheet" href="css/user.css">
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
        <h1>Modifier Utilisateur</h1>

        <form method="POST" novalidate>
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" value="<?php echo htmlspecialchars($user['nom']); ?>" required>

            <label for="prénom">Prénom</label>
            <input id="prénom" name="prénom" type="text" value="<?php echo htmlspecialchars($user['prénom']); ?>" required>

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>

            <label for="password">Mot de Passe (laisser vide pour ne pas modifier)</label>
            <input id="password" name="password" type="password" placeholder="Nouveau mot de passe">

            <button type="submit">Enregistrer les modifications</button>
        </form>
        <a href="admin.php" class="cancel-btn">Annuler</a>
    </main>
    <footer class="mt-auto bg-gray-50 py-6 text-center text-gray-600 text-sm select-none">
  &copy; 2025 Drive Go. Tous droits réservés.
</footer>

</body>

</html>
