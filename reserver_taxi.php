<?php
// Paramètres de connexion à la base de données
$hote = "localhost";
$utilisateur = "root";
$mot_de_passe = ""; // Mets ici ton mot de passe s’il y en a un
$base_de_donnees = "drive";

try {
    // Connexion à la base de données avec PDO
    $connexion = new PDO("mysql:host=$hote;dbname=$base_de_donnees;charset=utf8", $utilisateur, $mot_de_passe);
    $connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Vérifier si le formulaire a été soumis
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Sécurisation des données du formulaire
        $type_voiture = htmlspecialchars($_POST["type_voiture"]);
        $lieu_depart = htmlspecialchars($_POST["lieu_depart"]);
        $lieu_arrivee = htmlspecialchars($_POST["lieu_arrivee"]);
        $numero_telephone = htmlspecialchars($_POST["numero_telephone"]);

        // Requête SQL pour insérer les données dans la table `reservations`
        $requete = "INSERT INTO reservations (type_voiture, lieu_depart, lieu_arrivee, numero_telephone)
                    VALUES (:type_voiture, :lieu_depart, :lieu_arrivee, :numero_telephone)";

        // Préparation et exécution de la requête
        $stmt = $connexion->prepare($requete);
        $stmt->execute([
            ':type_voiture' => $type_voiture,
            ':lieu_depart' => $lieu_depart,
            ':lieu_arrivee' => $lieu_arrivee,
            ':numero_telephone' => $numero_telephone
        ]);

        // Message de confirmation
        echo "<h2>✅ Réservation enregistrée avec succès !</h2>";
    }

} catch (PDOException $e) {
    // Gestion des erreurs
    echo "<h3>❌ Erreur : " . $e->getMessage() . "</h3>";
}
?>