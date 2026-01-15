<?php
require_once '../includes/session.php';
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to send an inquiry.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = htmlspecialchars(trim($_POST['subject'] ?? ''));
    $message = htmlspecialchars(trim($_POST['message'] ?? ''));
    $user_id = $_SESSION['user_id'];

    if (empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO inquiries (user_id, subject, message, status) VALUES (?, ?, ?, 'pending')");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Technical error. Please try later.']);
        exit;
    }

    $stmt->bind_param("iss", $user_id, $subject, $message);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Thank you! Your inquiry has been submitted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
