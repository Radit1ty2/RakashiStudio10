<nav class="admin-sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-robot"></i> RakanashiStudio</h3>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="orders.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i> Orders
                <span class="menu-badge" id="orders-badge">
                    <?php
                    $db = (new Database())->getConnection();
                    $pending_count = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending_payment'")->fetchColumn();
                    echo $pending_count > 0 ? $pending_count : '';
                    ?>
                </span>
            </a>
        </li>
        <li>
            <a href="contacts.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'contacts.php' ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i> Contacts
                <span class="menu-badge" id="contacts-badge">
                    <?php
                    $unread_count = $db->query("SELECT COUNT(*) FROM contacts WHERE status = 'unread'")->fetchColumn();
                    echo $unread_count > 0 ? $unread_count : '';
                    ?>
                </span>
            </a>
        </li>
        <li>
            <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>
        </li>
    </ul>
    
    <div class="sidebar-footer">
        <a href="../index.php" target="_blank" class="btn-view-site">
            <i class="fas fa-external-link-alt"></i> View Website
        </a>
    </div>
</nav>