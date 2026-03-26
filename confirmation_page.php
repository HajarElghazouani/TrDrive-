<?php
session_start();

// Configure error reporting for production: hide from user, log to file.
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log'); // Ensure the web server has write permissions here.

// Redirect to login if the user isn't authenticated.
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$page_title = "Ride Status - Drive Go"; // Updated title for better SEO and clarity
$main_heading = "";
$status_message = "";
$message_class = ""; // For CSS styling (success or error)

// Determine booking status from the URL parameter.
$booking_status = $_GET['booking_status'] ?? '';

if ($booking_status === 'success') {
    $main_heading = "Booking Confirmed!";
    $status_message = "Your ride has been successfully booked! A chauffeur will contact you shortly to confirm the details. Thank you for choosing Drive Go.";
    $message_class = "success";
} else {
    $main_heading = "Oops, Something Went Wrong!";
    $status_message = "There was an issue processing your booking. Please try again or contact our support team if the problem persists. We apologize for the inconvenience.";
    $message_class = "error";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Base Styles & Reset */
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #f8fafc; /* Light gray background */
            color: #4b5563;
            line-height: 1.6;
            font-size: 18px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        a { text-decoration: none; color: inherit; }

        /* General container for main content, centered */
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem 1rem 4rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 120px); /* Adjusts for header and footer height */
            text-align: center;
        }

        /* --- Header & Navigation (Now Constrained) --- */
        header {
            /* These styles are now applied to the header itself */
            max-width: 1200px; /* Constrain the header's width */
            margin: 0 auto;    /* Center the header */
            padding: 1rem;     /* Add padding directly to the header */
            
            background: white;
            box-shadow: 0 2px 6px rgb(0 0 0 / 0.05);
            position: sticky;
            top: 0;
            z-index: 1000;
            
            /* Optional: Add border-radius for a 'floating' card effect */
            border-bottom-left-radius: 1rem;
            border-bottom-right-radius: 1rem;
        }
        
        /* Nav inside the now-constrained header */
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            /* Removed max-width, margin, and padding from here, as they are now on <header> */
            width: 100%; /* Ensure nav takes full width of its parent header */
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: #111827;
        }
        nav ul {
            display: flex;
            gap: 1.5rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        nav ul li a {
            font-weight: 600;
            color: #4b5563;
            padding: 0.25rem 0.5rem;
            border-radius: 0.375rem;
            transition: background-color 0.3s ease, color 0.3s ease;
        }
        nav ul li a:hover,
        nav ul li a:focus {
            background-color: #2563eb;
            color: white;
            outline: none;
        }

        /* Status Box Styling */
        .status-box {
            background-color: #ffffff;
            border-radius: 1rem;
            padding: 3rem 2rem;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 500px;
            margin-bottom: 2rem;
        }
        .status-box h1 {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
        }
        .status-box p {
            font-size: 1.25rem;
            line-height: 1.8;
            margin-bottom: 2rem;
        }
        /* Specific colors for success/error states */
        .status-box.success {
            border: 2px solid #10b981; /* Green */
            color: #065f46;
        }
        .status-box.error {
            border: 2px solid #f87171; /* Red */
            color: #991b1b;
        }
        .status-box.success h1 { color: #065f46; }
        .status-box.error h1 { color: #991b1b; }

        /* Primary Button */
        .btn-primary {
            display: inline-block;
            background-color: #2563eb;
            color: white;
            padding: 0.75rem 2rem;
            border: none;
            font-weight: 600;
            font-size: 1.125rem;
            border-radius: 0.75rem;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }
        .btn-primary:hover,
        .btn-primary:focus {
            background-color: #1d4ed8;
            transform: translateY(-2px);
            outline: none;
        }

        /* Footer */
        footer {
            text-align: center;
            padding: 1.5rem 1rem;
            font-size: 0.9rem;
            color: #9ca3af;
            background: #f3f4f6;
            margin-top: auto; /* Pushes footer to the bottom */
            width: 100%;
        }

        /* Responsive Adjustments */
        @media (max-width: 640px) {
            .status-box h1 { font-size: 1.8rem; }
            .status-box p { font-size: 1rem; }
            .btn-primary { padding: 0.6rem 1.5rem; font-size: 1rem; }
            
            /* Responsive adjustments for the new header */
            header {
                padding: 1rem; /* Ensure padding on smaller screens */
                border-radius: 0; /* Remove border-radius on small screens if it looks odd */
            }
            nav {
                flex-direction: column;
                align-items: flex-start;
            }
            nav ul {
                width: 100%;
                justify-content: center;
                margin-top: 1rem;
            }
            nav ul li {
                width: 100%;
                text-align: center;
            }
            nav ul li a {
                display: block;
                padding: 0.75rem 0.5rem;
            }
        }
    </style>
</head>
<body>

<header>
    <nav role="navigation" aria-label="Main navigation">
        <a href="user.php" class="navbar-brand" tabindex="0">Drive Go</a>
        <ul>
            <li><a href="dashboard_user.php" tabindex="0">Dashboard</a></li>
            <li><a href="logout.php" tabindex="0">Log Out</a></li>
        </ul>
    </nav>
</header>

<main class="container" role="main">
    <div class="status-box <?php echo htmlspecialchars($message_class); ?>">
        <h1><?php echo htmlspecialchars($main_heading); ?></h1>
        <p><?php echo htmlspecialchars($status_message); ?></p>
        <a href="user.php" class="btn-primary">Go to Dashboard</a>
    </div>
</main>

<footer>
    <p>&copy; 2025 Drive Go. All rights reserved.</p>
</footer>

</body>
</html>