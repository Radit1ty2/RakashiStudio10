<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get statistics
$orders_count = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'pending_payment'")->fetchColumn();
$completed_orders = $db->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();
$total_revenue = $db->query("SELECT SUM(price) FROM orders WHERE status = 'completed'")->fetchColumn();
$contacts_count = $db->query("SELECT COUNT(*) FROM contacts")->fetchColumn();

// Recent orders
$recent_orders = $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'assets/css/admin.css'; ?>
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="admin-bg-animation">
        <div class="admin-shape"></div>
        <div class="admin-shape"></div>
        <div class="admin-shape"></div>
    </div>

    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1 class="animated-text">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </h1>
            <p class="welcome-text">Selamat datang, <span class="highlight"><?php echo $_SESSION['admin_username']; ?></span>! 👋</p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card animated-card" style="animation-delay: 0.1s">
                <div class="stat-icon total-orders">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3 class="counter" data-target="<?php echo $orders_count; ?>">0</h3>
                    <p>Total Orders</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-chart-line"></i>
                    <span>All Time</span>
                </div>
            </div>
            
            <div class="stat-card animated-card" style="animation-delay: 0.2s">
                <div class="stat-icon pending-orders">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3 class="counter" data-target="<?php echo $pending_orders; ?>">0</h3>
                    <p>Pending Payment</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-exclamation-circle"></i>
                    <span>Needs Action</span>
                </div>
            </div>
            
            <div class="stat-card animated-card" style="animation-delay: 0.3s">
                <div class="stat-icon revenue">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-info">
                    <h3>Rp <span class="counter" data-target="<?php echo $total_revenue ?: 0; ?>">0</span></h3>
                    <p>Total Revenue</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-wallet"></i>
                    <span>Revenue</span>
                </div>
            </div>
            
            <div class="stat-card animated-card" style="animation-delay: 0.4s">
                <div class="stat-icon contacts">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="stat-info">
                    <h3 class="counter" data-target="<?php echo $contacts_count; ?>">0</h3>
                    <p>Pesan Masuk</p>
                </div>
                <div class="stat-trend">
                    <i class="fas fa-comments"></i>
                    <span>Messages</span>
                </div>
            </div>
        </div>
        
        <div class="content-grid">
            <!-- Recent Orders -->
            <div class="content-card animated-card" style="animation-delay: 0.5s">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Order Terbaru</h3>
                    <a href="orders.php" class="btn-view-all">
                        Lihat Semua <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (count($recent_orders) > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Paket</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_orders as $order): ?>
                                        <tr class="fade-in-row">
                                            <td><strong><?php echo $order['order_id']; ?></strong></td>
                                            <td>
                                                <div class="customer-info">
                                                    <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                                    <small><?php echo $order['email']; ?></small>
                                                </div>
                                            </td>
                                            <td><?php echo $order['plan_name']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                                    <?php 
                                                    $status_labels = [
                                                        'pending_payment' => 'Pending Payment',
                                                        'processing' => 'Processing',
                                                        'completed' => 'Completed',
                                                        'cancelled' => 'Cancelled'
                                                    ];
                                                    echo $status_labels[$order['status']];
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-action btn-view" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-shopping-cart fa-3x"></i>
                            <h3>Belum ada order</h3>
                            <p>Tidak ada order yang ditemukan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="content-card animated-card" style="animation-delay: 0.6s">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="quick-actions-grid">
                        <a href="orders.php" class="quick-action">
                            <div class="action-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="action-info">
                                <h4>Manage Orders</h4>
                                <p>Lihat dan kelola semua order</p>
                            </div>
                            <i class="fas fa-chevron-right action-arrow"></i>
                        </a>
                        
                        <a href="contacts.php" class="quick-action">
                            <div class="action-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="action-info">
                                <h4>View Messages</h4>
                                <p>Lihat pesan dari pengunjung</p>
                            </div>
                            <i class="fas fa-chevron-right action-arrow"></i>
                        </a>
                        
                        <a href="../index.php" target="_blank" class="quick-action">
                            <div class="action-icon">
                                <i class="fas fa-external-link-alt"></i>
                            </div>
                            <div class="action-info">
                                <h4>View Website</h4>
                                <p>Kunjungi website utama</p>
                            </div>
                            <i class="fas fa-chevron-right action-arrow"></i>
                        </a>
                        
                        <a href="settings.php" class="quick-action">
                            <div class="action-icon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="action-info">
                                <h4>Settings</h4>
                                <p>Pengaturan sistem</p>
                            </div>
                            <i class="fas fa-chevron-right action-arrow"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Activity Chart Placeholder -->
        <div class="content-card animated-card" style="animation-delay: 0.7s">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar"></i> Activity Overview</h3>
            </div>
            <div class="card-body">
                <div class="chart-placeholder">
                    <div class="chart-bars">
                        <div class="chart-bar" style="height: 80%">
                            <span class="bar-label">Mon</span>
                        </div>
                        <div class="chart-bar" style="height: 60%">
                            <span class="bar-label">Tue</span>
                        </div>
                        <div class="chart-bar" style="height: 90%">
                            <span class="bar-label">Wed</span>
                        </div>
                        <div class="chart-bar" style="height: 70%">
                            <span class="bar-label">Thu</span>
                        </div>
                        <div class="chart-bar" style="height: 85%">
                            <span class="bar-label">Fri</span>
                        </div>
                        <div class="chart-bar" style="height: 75%">
                            <span class="bar-label">Sat</span>
                        </div>
                        <div class="chart-bar" style="height: 65%">
                            <span class="bar-label">Sun</span>
                        </div>
                    </div>
                    <div class="chart-legend">
                        <div class="legend-item">
                            <span class="legend-color" style="background: #8B5CF6"></span>
                            <span>Orders</span>
                        </div>
                        <div class="legend-item">
                            <span class="legend-color" style="background: #EC4899"></span>
                            <span>Revenue</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Counter animation
        function animateCounters() {
            const counters = document.querySelectorAll('.counter');
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-target');
                const duration = 2000;
                const step = target / (duration / 16);
                let current = 0;
                
                const updateCounter = () => {
                    current += step;
                    if (current < target) {
                        counter.textContent = Math.floor(current).toLocaleString();
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = target.toLocaleString();
                    }
                };
                
                updateCounter();
            });
        }

        // Animate elements on scroll
        function animateOnScroll() {
            const animatedCards = document.querySelectorAll('.animated-card');
            animatedCards.forEach(card => {
                const cardTop = card.getBoundingClientRect().top;
                const windowHeight = window.innerHeight;
                
                if (cardTop < windowHeight - 100) {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }
            });
        }

        // Add hover effects
        function initHoverEffects() {
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });

            const quickActions = document.querySelectorAll('.quick-action');
            quickActions.forEach(action => {
                action.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(10px)';
                });
                
                action.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        }

        // Initialize everything
        document.addEventListener('DOMContentLoaded', function() {
            // Start counter animation
            setTimeout(animateCounters, 500);
            
            // Initialize hover effects
            initHoverEffects();
            
            // Animate on scroll
            window.addEventListener('scroll', animateOnScroll);
            animateOnScroll(); // Initial check
            
            // Add loading animation
            const mainContent = document.querySelector('.main-content');
            mainContent.style.opacity = '0';
            mainContent.style.transition = 'opacity 0.5s ease';
            
            setTimeout(() => {
                mainContent.style.opacity = '1';
            }, 300);

            // Add pulse effect to notification badges
            const badges = document.querySelectorAll('.menu-badge');
            badges.forEach(badge => {
                setInterval(() => {
                    badge.classList.toggle('pulse');
                }, 2000);
            });
        });

        // Real-time updates simulation
        function simulateRealTimeUpdates() {
            setInterval(() => {
                const stats = ['total-orders', 'pending-orders', 'revenue', 'contacts'];
                const randomStat = stats[Math.floor(Math.random() * stats.length)];
                const statElement = document.querySelector(`.stat-card .${randomStat}`);
                
                if (statElement) {
                    statElement.classList.add('pulse');
                    setTimeout(() => {
                        statElement.classList.remove('pulse');
                    }, 1000);
                }
            }, 10000); // Every 10 seconds
        }

        // Start real-time simulation
        setTimeout(simulateRealTimeUpdates, 5000);
    </script>
</body>
</html>