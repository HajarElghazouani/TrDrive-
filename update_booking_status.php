<?php
session_start();
include("connexion.php");

// Activer l'affichage des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check if the driver is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    header("Location: login.php");
    exit;
}

// Get the booking ID and action from the query string
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Validate the input
if ($booking_id <= 0 || !in_array($action, ['accept', 'reject'])) {
    // Invalid input, redirect back to the dashboard with an error message
    $_SESSION['error_message'] = "Invalid booking ID or action.";
    header("Location: dashboard_chauffeur.php");
    exit;
}

// Determine the new status based on the action
$new_status = ($action == 'accept') ? 'accepted' : 'rejected';

// Update the database
try {
    $query = "UPDATE bookings SET status = ? WHERE ID = ? AND chauffeur_id = ?";
    $stmt = mysqli_prepare($connexion, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "sii", $new_status, $booking_id, $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            // Update successful
            $_SESSION['success_message'] = "Booking status updated to " . $new_status . ".";
        } else {
            // Booking not found or not assigned to this driver
            $_SESSION['error_message'] = "Booking not found or not assigned to you.";
        }

        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['error_message'] = "Error preparing the update query.";
        error_log("Error preparing update query: " . mysqli_error($connexion));
    }
} catch (Exception $e) {
    $_SESSION['error_message'] = "An error occurred while updating the booking status.";
    error_log("Exception in update_booking_status.php: " . $e->getMessage());
}

mysqli_close($connexion);

// Redirect back to the dashboard
header("Location: dashboard_chauffeur.php");
exit;
?>
