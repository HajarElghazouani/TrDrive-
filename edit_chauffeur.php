<?php
session_start();

// Vérifiez si l'utilisateur est un administrateur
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

    // Get chauffeur ID from query parameter
    $chauffeur_id = $_GET['id'] ?? null;

    if (!$chauffeur_id) {
        die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur : ID chauffeur non fourni.</p>");
    }

    // Fetch chauffeur data joined with user data for nom and prénom
    $stmt = $pdo->prepare(
        "SELECT c.ID, c.tel, c.permis_conduire, c.voiture_id, u.ID as user_id, u.nom, u.prénom, u.email
         FROM chauffeurs c
         JOIN user u ON c.user_id = u.ID
         WHERE c.ID = ?"
    );
    $stmt->execute([$chauffeur_id]);
    $chauffeur = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$chauffeur) {
        die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur : Chauffeur non trouvé.</p>");
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom = $_POST['nom'];
        $prénom = $_POST['prénom'];
        $email = $_POST['email'];
        $telephone = $_POST['telephone'];
        $permis_conduire = $_POST['permis_conduire'];
        $voiture_id = $_POST['voiture_id'];

        // Begin transaction
        $pdo->beginTransaction();

        // Check if user_id exists before updating
        if (isset($chauffeur['user_id'])) {
            // Update user info (nom, prénom, email)
            $updateUserStmt = $pdo->prepare("UPDATE user SET nom = ?, prénom = ?, email = ? WHERE ID = ?");
            $updateUserStmt->execute([$nom, $prénom, $email, $chauffeur['user_id']]);
        } else {
            die("<p style='color: red; text-align:center; margin-top:2rem;'>Erreur : user_id non trouvé.</p>");
        }

        // Update chauffeur info (telephone, permis_conduire, voiture_id)
        $updateChauffeurStmt = $pdo->prepare("UPDATE chauffeurs SET tel = ?, permis_conduire = ?, voiture_id = ? WHERE ID = ?");
        $updateChauffeurStmt->execute([$telephone, $permis_conduire, $voiture_id, $chauffeur_id]);

        $pdo->commit();

        // Redirect back to admin dashboard or chauffeur management page
      echo "<p style='color: green; text-align:center;'>Modifications enregistrées avec succès !</p>";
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
    <title>Modifier Chauffeur - Espace Admin</title>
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
        }
        h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 1.75rem;
            text-align: center;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #374151;
        }
        input[type="text"],
        input[type="email"],
        input[type="tel"] {
            width: 100%;
            padding: 0.6rem 1rem;
            font-size: 1rem;
            border-radius: 0.5rem;
            border: 1px solid #d1d5db;
            margin-bottom: 1.5rem;
            color: #111827;
            transition: border-color 0.3s ease;
        }
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgb(37 99 235 / 0.3);
        }
        button {
            width: 100%;
            padding: 1rem;
            font-size: 1.125rem;
            font-weight: 700;
            border: none;
            border-radius: 0.75rem;
            background-color: #2563eb;
            color: white;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        button:hover,
        button:focus {
            background-color: #1d4ed8;
            outline: none;
        }
        a.cancel-btn {
            display: block;
            width: 100%;
            margin-top: 1rem;
            text-align: center;
            color: #6b7280;
            text-decoration: none;
            font-weight: 600;
            padding: 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #d1d5db;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        a.cancel-btn:hover,
        a.cancel-btn:focus {
            background-color: #f3f4f6;
            color: #2563eb;
            outline: none;
        }
    </style>
</head>

<body>
    <main>
        <h1>Modifier Chauffeur</h1>

        <form method="POST" novalidate>
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" value="<?php echo htmlspecialchars($chauffeur['nom']); ?>" required>

            <label for="prénom">Prénom</label>
            <input id="prénom" name="prénom" type="text" value="<?php echo htmlspecialchars($chauffeur['prénom']); ?>" required>

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($chauffeur['email']); ?>" required>

            <label for="telephone">Téléphone</label>
            <input id="telephone" name="telephone" type="tel" value="<?php echo htmlspecialchars($chauffeur['tel']); ?>" required>

            <label for="permis_conduire">Permis de Conduire</label>
            <input id="permis_conduire" name="permis_conduire" type="text" value="<?php echo htmlspecialchars($chauffeur['permis_conduire']); ?>" required>

            <label for="voiture_id">ID Voiture</label>
            <input id="voiture_id" name="voiture_id" type="text" value="<?php echo htmlspecialchars($chauffeur['voiture_id']); ?>" required>

            <button type="submit">Enregistrer les modifications</button>
        </form>
        <a href="view_chauffeurs.php" class="cancel-btn">Annuler</a>
    </main>
</body>

</html>
