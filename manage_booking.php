<?php

session_start();

include("connexion.php");

// Ensure the user is logged in and is a 'chauffeur'
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];

// Database connection details (assuming these are defined in connexion.php)
$host = 'localhost';
$dbname = 'drive';
$username = 'root';
$password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    // Validate input
    if ($booking_id <= 0 || !in_array($action, ['accept', 'reject'])) {
        $_SESSION['error_message'] = "Invalid booking ID or action.";
        header("Location: dashboard_chauffeur.php");
        exit;
    }

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        // Determine the new status based on the action
        $new_status = ($action == 'accept') ? 'confirmed' : 'rejected';

        // Update the database
        $stmt = $pdo->prepare("
            UPDATE bookings
            SET status = ?
            WHERE ID = ? AND chauffeur_id = ?
        ");

        $stmt->execute([$new_status, $booking_id, $chauffeur_id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['success_message'] = "Booking status updated to " . $new_status . ".";
        } else {
            $_SESSION['error_message'] = "Booking not found or not assigned to you.";
        }

    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Database error: " . htmlspecialchars($e->getMessage());
        error_log("Database error in manage_booking.php: " . $e->getMessage());
    }

    header("Location: dashboard_chauffeur.php");
    exit;
} else {
    header("Location: dashboard_chauffeur.php");
    exit;
}

?>
