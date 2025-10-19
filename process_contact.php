<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        $_SESSION['contact_error'] = "Database connection failed. Please try again.";
        header('Location: index.php#contact');
        exit;
    }

    try {
        // Get form data
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $message = $_POST['message'] ?? '';
        
        // Validasi data
        if (empty($name) || empty($email) || empty($message)) {
            throw new Exception("Please fill all required fields.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email address.");
        }

        // Insert contact into database
        $stmt = $db->prepare("INSERT INTO contacts (name, email, message, subject) VALUES (?, ?, ?, ?)");
        
        // Create subject from message (first 50 chars)
        $subject = substr($message, 0, 50) . (strlen($message) > 50 ? '...' : '');
        
        $stmt->execute([$name, $email, $message, $subject]);
        
        // Log the contact submission
        $log_stmt = $db->prepare("INSERT INTO system_logs (action, description, ip_address, user_agent) VALUES (?, ?, ?, ?)");
        $log_stmt->execute([
            'contact_submitted',
            "New contact message from: $name ($email)",
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
        
        $_SESSION['contact_success'] = "Thank you for your message! We'll get back to you soon.";
        header('Location: index.php#contact');
        exit;
        
    } catch(Exception $e) {
        error_log("Contact processing error: " . $e->getMessage());
        $_SESSION['contact_error'] = "Error: " . $e->getMessage();
        header('Location: index.php#contact');
        exit;
    }
} else {
    header('Location: index.php');
    exit;
}
?>