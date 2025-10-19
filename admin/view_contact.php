<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get contact ID from URL
$contact_id = $_GET['id'] ?? 0;

// Fetch contact details
$stmt = $db->prepare("SELECT * FROM contacts WHERE id = ?");
$stmt->execute([$contact_id]);
$contact = $stmt->fetch();

if (!$contact) {
    header('Location: contacts.php');
    exit;
}

// Mark as read when viewing
if ($contact['status'] === 'unread') {
    $update_stmt = $db->prepare("UPDATE contacts SET status = 'read', updated_at = NOW() WHERE id = ?");
    $update_stmt->execute([$contact_id]);
    $contact['status'] = 'read';
}

// Handle admin notes update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notes'])) {
    $admin_notes = $_POST['admin_notes'] ?? '';
    $stmt = $db->prepare("UPDATE contacts SET admin_notes = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$admin_notes, $contact_id]);
    $contact['admin_notes'] = $admin_notes;
    
    $_SESSION['message'] = 'Notes updated successfully!';
    header('Location: view_contact.php?id=' . $contact_id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Contact - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'assets/css/admin.css'; ?>
        
        .contact-detail-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .contact-detail-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
        }
        
        .contact-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .contact-main-info {
            flex: 1;
        }
        
        .contact-name {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 10px;
        }
        
        .contact-meta {
            display: flex;
            gap: 20px;
            color: var(--gray);
            flex-wrap: wrap;
        }
        
        .contact-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .contact-actions {
            display: flex;
            gap: 10px;
        }
        
        .message-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .message-content {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            color: var(--gray);
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        .notes-section {
            margin-top: 30px;
        }
        
        .notes-form textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: var(--light);
            font-size: 1rem;
            resize: vertical;
        }
        
        .notes-display {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            color: var(--gray);
            line-height: 1.6;
            white-space: pre-wrap;
        }
        
        .notes-display.empty {
            color: var(--gray-dark);
            font-style: italic;
        }
        
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .email-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .email-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.4);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-eye"></i> View Contact Message</h1>
            <div class="header-actions">
                <a href="contacts.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Messages
                </a>
            </div>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="contact-detail-container">
            <div class="contact-detail-card">
                <div class="contact-header">
                    <div class="contact-main-info">
                        <div class="contact-name">
                            <?php echo htmlspecialchars($contact['name']); ?>
                            <span class="status-badge status-<?php echo $contact['status']; ?>" style="margin-left: 10px;">
                                <?php 
                                $status_labels = [
                                    'unread' => 'Unread',
                                    'read' => 'Read',
                                    'replied' => 'Replied'
                                ];
                                echo $status_labels[$contact['status']];
                                ?>
                            </span>
                        </div>
                        <div class="contact-meta">
                            <div class="contact-meta-item">
                                <i class="fas fa-envelope"></i>
                                <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" class="contact-email">
                                    <?php echo htmlspecialchars($contact['email']); ?>
                                </a>
                            </div>
                            <?php if ($contact['phone']): ?>
                                <div class="contact-meta-item">
                                    <i class="fas fa-phone"></i>
                                    <?php echo htmlspecialchars($contact['phone']); ?>
                                </div>
                            <?php endif; ?>
                            <div class="contact-meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo date('F j, Y \a\t g:i A', strtotime($contact['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-actions">
                        <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>?subject=Re: <?php echo urlencode($contact['subject']); ?>" 
                           class="email-link">
                            <i class="fas fa-reply"></i> Reply via Email
                        </a>
                    </div>
                </div>
                
                <?php if ($contact['subject']): ?>
                    <div class="message-section">
                        <div class="section-title">
                            <i class="fas fa-tag"></i> Subject
                        </div>
                        <div class="message-content" style="font-weight: 500;">
                            <?php echo htmlspecialchars($contact['subject']); ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="message-section">
                    <div class="section-title">
                        <i class="fas fa-envelope-open"></i> Message
                    </div>
                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($contact['message'])); ?>
                    </div>
                </div>
                
                <div class="notes-section">
                    <div class="section-title">
                        <i class="fas fa-sticky-note"></i> Admin Notes
                    </div>
                    
                    <?php if (empty($contact['admin_notes'])): ?>
                        <div class="notes-display empty">
                            No admin notes yet. Add some notes about this contact.
                        </div>
                    <?php else: ?>
                        <div class="notes-display">
                            <?php echo nl2br(htmlspecialchars($contact['admin_notes'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="notes-form" style="margin-top: 15px;">
                        <textarea name="admin_notes" placeholder="Add or update admin notes about this contact..."><?php echo htmlspecialchars($contact['admin_notes'] ?? ''); ?></textarea>
                        <div class="quick-actions">
                            <button type="submit" name="update_notes" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Notes
                            </button>
                            <a href="contacts.php?action=mark_replied&id=<?php echo $contact['id']; ?>" class="btn btn-success">
                                <i class="fas fa-check"></i> Mark as Replied
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="quick-actions" style="justify-content: center;">
                <a href="contacts.php?action=mark_read&id=<?php echo $contact['id']; ?>" class="btn btn-secondary">
                    <i class="fas fa-check-circle"></i> Mark as Read
                </a>
                <a href="contacts.php?action=delete&id=<?php echo $contact['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this contact message?')">
                    <i class="fas fa-trash"></i> Delete Message
                </a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>