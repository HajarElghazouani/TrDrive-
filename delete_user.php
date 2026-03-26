<?php
session_start();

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

    // Fetch user data to confirm deletion
    $stmt = $pdo->prepare("SELECT * FROM user WHERE ID = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur : Utilisateur non trouvé.</p>");
    }

    // Handle deletion
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Begin transaction
        $pdo->beginTransaction();

        // Delete chauffeur data
        $deleteChauffeurStmt = $pdo->prepare("DELETE FROM chauffeurs WHERE user_id = ?");
        $deleteChauffeurStmt->execute([$user_id]);

        // Delete user data
        $deleteUserStmt = $pdo->prepare("DELETE FROM user WHERE ID = ?");
        $deleteUserStmt->execute([$user_id]);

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
    <title>Supprimer Utilisateur - Espace Admin</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&display=swap');
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #ffffff;
            color: #6b7280;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 4rem 1rem;
        }
        main {
            max-width: 600px;
            width: 100%;
            background: #fff;
            border-radius: 0.75rem;
            box-shadow: 0 2px 10px rgb(0 0 0 / 0.1);
            padding: 2.5rem 3rem;
            text-align: center;
        }
        h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 1.75rem;
        }
        p {
            margin-bottom: 1.5rem;
        }
        button {
            padding: 1rem;
            font-size: 1.125rem;
            font-weight: 700;
            border: none;
            border-radius: 0.75rem;
            background-color: #ef4444;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover {
            background-color: #dc2626;
        }
        a.cancel-btn {
            display: inline-block;
            margin-top: 1rem;
            text-decoration: none;
            color: #6b7280;
            font-weight: 600;
            padding: 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #d1d5db;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        a.cancel-btn:hover {
            background-color: #f3f4f6;
            color: #2563eb;
        }
    </style>
</head>

<body>
    <main>
        <h1>Supprimer Utilisateur</h1>
        <p>Êtes-vous sûr de vouloir supprimer l'utilisateur <strong><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prénom']); ?></strong> ?</p>
        <form method="POST">
            <button type="submit">Confirmer la suppression</button>
        </form>
        <a href="admin.php" class="cancel-btn">Annuler</a>
    </main>
</body>

</html>
