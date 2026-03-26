<?php
session_start();
include("connexion.php"); // Assurez-vous que ce fichier fournit une connexion mysqli ($connexion)

// Vérifier si le chauffeur est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'chauffeur') {
    $_SESSION['message'] = "<div class='alert alert-danger text-center'>Accès non autorisé. Veuillez vous connecter en tant que chauffeur.</div>";
    header("Location: login.php");
    exit;
}

$chauffeur_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? ''; // L'action à effectuer (accept, reject, arrive, start, complete, cancel_by_chauffeur)
$booking_id = $_GET['id'] ?? 0; // L'ID de la course concernée

// Message par défaut
$_SESSION['message'] = "<div class='alert alert-danger text-center'>Action invalide ou ID de course manquant.</div>";

if (!empty($action) && $booking_id > 0) {
    $new_status = '';
    $success_message = '';
    $error_message = '';
    $allowed_status_transitions = [
        'accept' => ['from' => ['assigned'], 'to' => 'confirmed', 'message' => 'Course acceptée avec succès.'],
        'reject' => ['from' => ['assigned', 'confirmed'], 'to' => 'cancelled_by_chauffeur', 'message' => 'Course refusée.'],
        'arrive' => ['from' => ['confirmed'], 'to' => 'arrived_at_pickup', 'message' => 'Vous êtes arrivé au lieu de prise en charge.'],
        'start' => ['from' => ['arrived_at_pickup'], 'to' => 'in_progress', 'message' => 'Course démarrée.'],
        'complete' => ['from' => ['in_progress'], 'to' => 'completed', 'message' => 'Course terminée avec succès.'],
        'cancel_by_chauffeur' => ['from' => ['confirmed'], 'to' => 'cancelled_by_chauffeur', 'message' => 'Course annulée par le chauffeur.'], // Nouvelle action pour annuler après acceptation
    ];

    if (isset($allowed_status_transitions[$action])) {
        $transition = $allowed_status_transitions[$action];
        $target_status = $transition['to'];
        $from_statuses = $transition['from'];
        $success_message = $transition['message'];

        // D'abord, récupérer le statut actuel de la course pour vérifier la transition
        $check_status_query = "SELECT status FROM bookings WHERE ID = ? AND chauffeur_id = ?";
        $stmt_check = mysqli_prepare($connexion, $check_status_query);
        if ($stmt_check) {
            mysqli_stmt_bind_param($stmt_check, "ii", $booking_id, $chauffeur_id);
            mysqli_stmt_execute($stmt_check);
            $result_check = mysqli_stmt_get_result($stmt_check);
            $current_booking = mysqli_fetch_assoc($result_check);
            mysqli_stmt_close($stmt_check);

            if ($current_booking && in_array($current_booking['status'], $from_statuses)) {
                // Mettre à jour le statut de la course
                $update_query = "UPDATE bookings SET status = ?, updated_at = NOW() WHERE ID = ? AND chauffeur_id = ?";
                $stmt_update = mysqli_prepare($connexion, $update_query);

                if ($stmt_update) {
                    mysqli_stmt_bind_param($stmt_update, "sii", $target_status, $booking_id, $chauffeur_id);
                    if (mysqli_stmt_execute($stmt_update)) {
                        $_SESSION['message'] = "<div class='alert alert-success text-center'>{$success_message}</div>";
                    } else {
                        $error_message = "Erreur lors de la mise à jour du statut de la course.";
                        error_log("Error updating booking status: " . mysqli_error($connexion));
                        $_SESSION['message'] = "<div class='alert alert-danger text-center'>{$error_message}</div>";
                    }
                    mysqli_stmt_close($stmt_update);
                } else {
                    $error_message = "Erreur interne lors de la préparation de la requête de mise à jour.";
                    error_log("Error preparing update query: " . mysqli_error($connexion));
                    $_SESSION['message'] = "<div class='alert alert-danger text-center'>{$error_message}</div>";
                }
            } else {
                $_SESSION['message'] = "<div class='alert alert-warning text-center'>Transition de statut non autorisée pour cette course ou course non trouvée.</div>";
            }
        } else {
            $error_message = "Erreur interne lors de la préparation de la requête de vérification de statut.";
            error_log("Error preparing check status query: " . mysqli_error($connexion));
            $_SESSION['message'] = "<div class='alert alert-danger text-center'>{$error_message}</div>";
        }
    }
}

mysqli_close($connexion);
header("Location: dashboard_chauffeur.php");
exit;
?>