<?php
session_start();
require 'db.php';

// Simuler un user connecté (normalement tu le fais via login)
// Ici on prend l'user ID 3 pour test
$userId = 3;

// Récupérer les données utilisateur
$sql = "SELECT nom, prénom, email, tel FROM user WHERE ID = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $nom, $prenom, $email, $tel);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Si formulaire soumis, mettre à jour les infos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newNom = $_POST['nom'];
    $newPrenom = $_POST['prenom'];
    $newEmail = $_POST['email'];
    $newTel = $_POST['tel'];

    // Ici tu peux faire des validations...

    $updateSql = "UPDATE user SET nom = ?, prénom = ?, email = ?, tel = ? WHERE ID = ?";
    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, "sssii", $newNom, $newPrenom, $newEmail, $newTel, $userId);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    echo "Profil mis à jour avec succès!";
    // Actualiser les variables pour afficher
    $nom = $newNom;
    $prenom = $newPrenom;
    $email = $newEmail;
    $tel = $newTel;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil Utilisateur</title>
</head>
<body>
    <h1>Profil utilisateur</h1>
    <form method="post">
        <label>Nom:<br>
            <input type="text" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
        </label><br><br>
        <label>Prénom:<br>
            <input type="text" name="prenom" value="<?= htmlspecialchars($prenom) ?>" required>
        </label><br><br>
        <label>Email:<br>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </label><br><br>
        <label>Téléphone:<br>
            <input type="text" name="tel" value="<?= htmlspecialchars($tel) ?>" required>
        </label><br><br>
        <button type="submit">Mettre à jour</button>
    </form>
</body>
</html>
