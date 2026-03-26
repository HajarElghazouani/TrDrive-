<?php
session_start();

// Check admin access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Database connection parameters
$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

$users = [];
$message = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Fetch users from the database
    $stmt = $pdo->query("SELECT * FROM user");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle user deletion
    if (isset($_GET['delete_id'])) {
        $delete_id = $_GET['delete_id'];
        $deleteStmt = $pdo->prepare("DELETE FROM user WHERE ID = ?");
        $deleteStmt->execute([$delete_id]);
        $message = 'Utilisateur supprimé avec succès.';
        header("Location: view_users.php"); // Redirect to avoid resubmission
        exit;
    }
} catch (PDOException $e) {
    $message = "Erreur de base de données : " . htmlspecialchars($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Voir les Utilisateurs - Espace Admin</title>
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
    <main >
        <h1>Liste des Utilisateurs</h1>

        <?php if ($message): ?>
            <div class="message success">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Type</th>
                    <th style="width: 200px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['ID']); ?></td>
                        <td><?php echo htmlspecialchars($user['nom']); ?></td>
                        <td><?php echo htmlspecialchars($user['prénom']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['usertype']); ?></td>
                        <td>
                            <a href="edit_user.php?id=<?php echo $user['ID']; ?>" class="button edit">Modifier</a>
                            <a href="?delete_id=<?php echo $user['ID']; ?>" class="button delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <a href="admin.php" class="cancel-btn">Retour au Dashboard</a>
    </main>


    <footer>
    &copy; <?php echo date('Y'); ?> Transport Drive &nbsp;&bull;&nbsp; Tous droits réservés
</footer>
</body>

</html>
