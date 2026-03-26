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

$chauffeurs = [];
$message = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Fetch chauffeurs from the database
    $stmt = $pdo->query("SELECT c.ID, c.tel, c.permis_conduire, c.voiture_id, u.nom, u.prénom, u.email
                          FROM chauffeurs c
                          JOIN user u ON c.user_id = u.ID");
    $chauffeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle chauffeur deletion
    if (isset($_GET['delete_id'])) {
        $delete_id = $_GET['delete_id'];
        $deleteChauffeurStmt = $pdo->prepare("DELETE FROM chauffeurs WHERE ID = ?");
        $deleteChauffeurStmt->execute([$delete_id]);
        $deleteUserStmt = $pdo->prepare("DELETE FROM user WHERE ID = (SELECT user_id FROM chauffeurs WHERE ID = ?)");
        $deleteUserStmt->execute([$delete_id]);
        $message = 'Chauffeur supprimé avec succès.';
        header("Location: view_chauffeurs.php"); // Redirect to avoid resubmission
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
    <title>Voir les Chauffeurs - Espace Admin</title>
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
        <h1>Liste des Chauffeurs</h1>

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
                    <th>Téléphone</th>
                    <th>Permis de Conduire</th>
                    <th>ID Voiture</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($chauffeurs as $chauffeur): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($chauffeur['ID']); ?></td>
                        <td><?php echo htmlspecialchars($chauffeur['nom']); ?></td>
                        <td><?php echo htmlspecialchars($chauffeur['prénom']); ?></td>
                        <td><?php echo htmlspecialchars($chauffeur['email']); ?></td>
                        <td><?php echo htmlspecialchars($chauffeur['tel']); ?></td>
                        <td><?php echo htmlspecialchars($chauffeur['permis_conduire']); ?></td>
                        <td><?php echo htmlspecialchars($chauffeur['voiture_id']); ?></td>
                        <td>
                            <a href="edit_chauffeur.php?id=<?php echo $chauffeur['ID']; ?>" class="button edit">Modifier</a>
                            <a href="?delete_id=<?php echo $chauffeur['ID']; ?>" class="button delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce chauffeur ?');">Supprimer</a>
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
