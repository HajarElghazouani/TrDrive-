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

$message = '';
$errors = [];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom = trim($_POST['nom'] ?? '');
        $prénom = trim($_POST['prénom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $usertype = trim($_POST['usertype'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate fields
        if ($nom === '') $errors[] = 'Le nom est requis.';
        if ($prénom === '') $errors[] = 'Le prénom est requis.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Un email valide est requis.';
        if ($usertype === '' || !in_array($usertype, ['admin', 'chauffeur', 'client'])) {
            $errors[] = 'Le type d\'utilisateur est invalide.';
        }
        if ($password === '') $errors[] = 'Le mot de passe est requis.';
        if (strlen($password) < 8) $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Cet email est déjà utilisé.';
        }

        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO user (nom, prénom, email, usertype, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $prénom, $email, $usertype, $hashed_password]);

            $message = 'Utilisateur créé avec succès.';
        }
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
    <title>Créer un Utilisateur - Espace Admin</title>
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
        <h1>Créer un Nouvel Utilisateur</h1>

        <?php if ($message): ?>
            <div class="message <?php echo empty($errors) ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <ul style="margin:0; padding-left: 1.25rem; text-align: left;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        

        <form action="" method="POST" novalidate>
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>" required>

            <label for="prénom">Prénom</label>
            <input id="prénom" name="prénom" type="text" value="<?php echo htmlspecialchars($_POST['prénom'] ?? ''); ?>" required>

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>

            <label for="usertype">Type d'utilisateur</label>
            <select id="usertype" name="usertype" required>
                <option value="" disabled <?php echo empty($_POST['usertype']) ? 'selected' : ''; ?>>Sélectionnez le type</option>
                <option value="admin" <?php echo (($_POST['usertype'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                <option value="chauffeur" <?php echo (($_POST['usertype'] ?? '') === 'chauffeur') ? 'selected' : ''; ?>>Chauffeur</option>
                <option value="client" <?php echo (($_POST['usertype'] ?? '') === 'client') ? 'selected' : ''; ?>>Client</option>
            </select>

            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" required>

            <button type="submit">Créer l'utilisateur</button>
        </form>

        <a href="admin.php" class="cancel-btn">Annuler</a>
    </main>

    <footer>
    &copy; <?php echo date('Y'); ?> Transport Drive &nbsp;&bull;&nbsp; Tous droits réservés
</footer>
</body>

</html>
