<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $contact_id = $_GET['id'] ?? 0;
    
    switch ($action) {
        case 'mark_read':
            $stmt = $db->prepare("UPDATE contacts SET status = 'read', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$contact_id]);
            $_SESSION['message'] = 'Contact marked as read!';
            break;
            
        case 'mark_replied':
            $stmt = $db->prepare("UPDATE contacts SET status = 'replied', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$contact_id]);
            $_SESSION['message'] = 'Contact marked as replied!';
            break;
            
        case 'delete':
            $stmt = $db->prepare("DELETE FROM contacts WHERE id = ?");
            $stmt->execute([$contact_id]);
            $_SESSION['message'] = 'Contact deleted successfully!';
            break;
    }
    
    header('Location: contacts.php');
    exit;
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $selected_contacts = $_POST['selected_contacts'] ?? [];
    
    if (!empty($selected_contacts)) {
        $placeholders = str_repeat('?,', count($selected_contacts) - 1) . '?';
        
        switch ($_POST['bulk_action']) {
            case 'mark_read':
                $stmt = $db->prepare("UPDATE contacts SET status = 'read', updated_at = NOW() WHERE id IN ($placeholders)");
                $stmt->execute($selected_contacts);
                $_SESSION['message'] = 'Selected contacts marked as read!';
                break;
                
            case 'mark_replied':
                $stmt = $db->prepare("UPDATE contacts SET status = 'replied', updated_at = NOW() WHERE id IN ($placeholders)");
                $stmt->execute($selected_contacts);
                $_SESSION['message'] = 'Selected contacts marked as replied!';
                break;
                
            case 'delete':
                $stmt = $db->prepare("DELETE FROM contacts WHERE id IN ($placeholders)");
                $stmt->execute($selected_contacts);
                $_SESSION['message'] = 'Selected contacts deleted!';
                break;
        }
    }
    
    header('Location: contacts.php');
    exit;
}

// Handle status filter
$status_filter = $_GET['status'] ?? 'all';
$search_query = $_GET['search'] ?? '';

$where_conditions = [];
$params = [];

if ($status_filter !== 'all') {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($search_query)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Get contacts
$stmt = $db->prepare("SELECT * FROM contacts $where_clause ORDER BY created_at DESC");
$stmt->execute($params);
$contacts = $stmt->fetchAll();

// Get status counts
$status_counts = $db->query("SELECT status, COUNT(*) as count FROM contacts GROUP BY status")->fetchAll();
$total_count = $db->query("SELECT COUNT(*) FROM contacts")->fetchColumn();

// Get unread count for badge
$unread_count = $db->query("SELECT COUNT(*) FROM contacts WHERE status = 'unread'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'assets/css/admin.css'; ?>
        
        .contacts-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-box {
            position: relative;
            min-width: 300px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: var(--light);
            font-size: 1rem;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .filter-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .bulk-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .bulk-actions select {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            color: var(--light);
            padding: 8px 12px;
        }
        
        .contact-item {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .contact-item.unread {
            background: rgba(59, 130, 246, 0.1);
            border-color: rgba(59, 130, 246, 0.2);
        }
        
        .contact-item:hover {
            border-color: rgba(139, 92, 246, 0.3);
            transform: translateY(-2px);
        }
        
        .contact-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .contact-info {
            flex: 1;
        }
        
        .contact-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--light);
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .contact-meta {
            display: flex;
            gap: 15px;
            color: var(--gray);
            font-size: 0.9rem;
            flex-wrap: wrap;
        }
        
        .contact-email {
            color: var(--primary);
            text-decoration: none;
        }
        
        .contact-email:hover {
            text-decoration: underline;
        }
        
        .contact-actions {
            display: flex;
            gap: 8px;
        }
        
        .contact-subject {
            font-weight: 500;
            color: var(--light);
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        
        .contact-message {
            color: var(--gray);
            line-height: 1.6;
            margin-bottom: 20px;
            white-space: pre-wrap;
        }
        
        .contact-footer {
            display: flex;
            justify-content: between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .contact-date {
            color: var(--gray);
            font-size: 0.8rem;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-unread {
            background: rgba(59, 130, 246, 0.2);
            color: #3B82F6;
        }
        
        .status-read {
            background: rgba(107, 114, 128, 0.2);
            color: #6B7280;
        }
        
        .status-replied {
            background: rgba(16, 185, 129, 0.2);
            color: #10B981;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .no-contacts {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        
        .no-contacts i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }
        
        .pagination button {
            padding: 8px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            color: var(--light);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .pagination button:hover {
            background: rgba(139, 92, 246, 0.2);
            border-color: rgba(139, 92, 246, 0.3);
        }
        
        .pagination button.active {
            background: rgba(139, 92, 246, 0.3);
            border-color: rgba(139, 92, 246, 0.5);
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-envelope"></i> Contact Messages</h1>
            <p>Kelual pesan dari pengunjung website</p>
        </div>
        
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="contacts-header">
            <div class="header-stats">
                <h3>Total Messages: <?php echo $total_count; ?></h3>
                <?php if ($unread_count > 0): ?>
                    <p class="unread-count" style="color: #3B82F6;">
                        <i class="fas fa-circle"></i> <?php echo $unread_count; ?> unread messages
                    </p>
                <?php endif; ?>
            </div>
            
            <div class="header-actions">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <form method="GET" style="display: inline;">
                        <input type="text" name="search" placeholder="Search messages..." 
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                    </form>
                </div>
                
                <div class="filter-group">
                    <label>Filter:</label>
                    <select onchange="filterContacts(this.value)">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All (<?php echo $total_count; ?>)</option>
                        <?php foreach ($status_counts as $status): ?>
                            <option value="<?php echo $status['status']; ?>" <?php echo $status_filter === $status['status'] ? 'selected' : ''; ?>>
                                <?php 
                                $status_labels = [
                                    'unread' => 'Unread',
                                    'read' => 'Read',
                                    'replied' => 'Replied'
                                ];
                                echo $status_labels[$status['status']] . ' (' . $status['count'] . ')';
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <form method="POST" id="bulkForm">
            <div class="bulk-actions">
                <select name="bulk_action" onchange="document.getElementById('bulkForm').submit()">
                    <option value="">Bulk Actions</option>
                    <option value="mark_read">Mark as Read</option>
                    <option value="mark_replied">Mark as Replied</option>
                    <option value="delete">Delete</option>
                </select>
                <button type="button" class="btn btn-primary" onclick="selectAllContacts()">
                    <i class="fas fa-check-square"></i> Select All
                </button>
                <button type="button" class="btn btn-secondary" onclick="deselectAllContacts()">
                    <i class="fas fa-times-circle"></i> Deselect All
                </button>
            </div>
            
            <?php if (count($contacts) > 0): ?>
                <div class="contacts-list">
                    <?php foreach ($contacts as $contact): ?>
                        <div class="contact-item <?php echo $contact['status'] === 'unread' ? 'unread' : ''; ?>">
                            <div class="contact-header">
                                <div class="contact-info">
                                    <div class="contact-name">
                                        <?php echo htmlspecialchars($contact['name']); ?>
                                        <span class="status-badge status-<?php echo $contact['status']; ?>">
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
                                        <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" class="contact-email">
                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($contact['email']); ?>
                                        </a>
                                        <?php if ($contact['phone']): ?>
                                            <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($contact['phone']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="contact-actions">
                                    <div class="checkbox-item">
                                        <input type="checkbox" name="selected_contacts[]" value="<?php echo $contact['id']; ?>">
                                    </div>
                                    <a href="view_contact.php?id=<?php echo $contact['id']; ?>" class="btn-action btn-view" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="contacts.php?action=mark_read&id=<?php echo $contact['id']; ?>" class="btn-action btn-edit" title="Mark Read">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="contacts.php?action=mark_replied&id=<?php echo $contact['id']; ?>" class="btn-action btn-success" title="Mark Replied">
                                        <i class="fas fa-reply"></i>
                                    </a>
                                    <button type="button" onclick="deleteContact(<?php echo $contact['id']; ?>)" class="btn-action btn-delete" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <?php if ($contact['subject']): ?>
                                <div class="contact-subject">
                                    <?php echo htmlspecialchars($contact['subject']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="contact-message">
                                <?php echo nl2br(htmlspecialchars($contact['message'])); ?>
                            </div>
                            
                            <div class="contact-footer">
                                <div class="contact-date">
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('F j, Y \a\t g:i A', strtotime($contact['created_at'])); ?>
                                </div>
                                <div class="contact-actions">
                                    <a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>?subject=Re: <?php echo urlencode($contact['subject']); ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-reply"></i> Reply
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Simple Pagination -->
                <div class="pagination">
                    <button class="active">1</button>
                    <button>2</button>
                    <button>3</button>
                    <button>Next</button>
                </div>
                
            <?php else: ?>
                <div class="no-contacts">
                    <i class="fas fa-envelope-open"></i>
                    <h3>No messages found</h3>
                    <p>
                        <?php if ($status_filter !== 'all' || !empty($search_query)): ?>
                            No messages match your current filters. 
                            <a href="contacts.php" style="color: var(--primary);">Clear filters</a>
                        <?php else: ?>
                            No contact messages have been received yet.
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </form>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function filterContacts(status) {
            const url = new URL(window.location);
            url.searchParams.set('status', status);
            window.location.href = url.toString();
        }
        
        function deleteContact(contactId) {
            if (confirm('Are you sure you want to delete this contact message?')) {
                window.location.href = `contacts.php?action=delete&id=${contactId}`;
            }
        }
        
        function selectAllContacts() {
            document.querySelectorAll('input[name="selected_contacts[]"]').forEach(checkbox => {
                checkbox.checked = true;
            });
        }
        
        function deselectAllContacts() {
            document.querySelectorAll('input[name="selected_contacts[]"]').forEach(checkbox => {
                checkbox.checked = false;
            });
        }
        
        // Auto-refresh for new messages (every 30 seconds)
        setInterval(() => {
            const unreadCount = document.querySelector('.unread-count');
            if (unreadCount) {
                // In a real app, this would fetch new message count via AJAX
                console.log('Checking for new messages...');
            }
        }, 30000);
        
        // Mark as read when viewing
        document.addEventListener('DOMContentLoaded', function() {
            const unreadItems = document.querySelectorAll('.contact-item.unread');
            unreadItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    if (!e.target.closest('.contact-actions')) {
                        const contactId = this.querySelector('input[type="checkbox"]').value;
                        // In a real app, this would mark as read via AJAX
                        this.classList.remove('unread');
                        const badge = this.querySelector('.status-badge');
                        if (badge) {
                            badge.className = 'status-badge status-read';
                            badge.textContent = 'Read';
                        }
                    }
                });
            });
        });
        
        // Search debounce
        let searchTimeout;
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.closest('form').submit();
            }, 500);
        });
    </script>
</body>
</html>