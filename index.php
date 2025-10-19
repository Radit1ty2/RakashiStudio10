<?php
session_start();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get active bot plans from database
$bot_plans = [];
try {
    $stmt = $db->query("SELECT * FROM bot_plans WHERE is_active = 1 ORDER BY sort_order");
    $bot_plans = $stmt->fetchAll();
} catch (Exception $e) {
    // Fallback to default plans if database error
    $bot_plans = [
        [
            'plan_code' => 'free',
            'plan_name' => 'Basic WhatsApp Bot',
            'description' => 'Perfect for personal use and small businesses',
            'price' => 0,
            'period' => 'forever',
            'features' => '["Auto Reply Message", "Basic Welcome Message", "5 Custom Commands", "Simple Media Support"]'
        ],
        [
            'plan_code' => 'business',
            'plan_name' => 'Business Bot', 
            'description' => 'Ideal for growing businesses and online stores',
            'price' => 10000,
            'period' => 'month',
            'features' => '["All Free Features", "Unlimited Auto Reply", "20+ Custom Commands", "Media & Document Support", "Broadcast to 100 Contacts", "Basic Database"]'
        ],
        [
            'plan_code' => 'enterprise', 
            'plan_name' => 'Enterprise Bot',
            'description' => 'Complete solution for large businesses and agencies',
            'price' => 20000,
            'period' => 'month',
            'features' => '["All Business Features", "Unlimited Broadcast", "50+ Custom Commands", "Advanced Media Handling", "Full Database Integration", "API & Webhook Integration"]'
        ]
    ];
}

// Get settings for contact info
$settings = [];
try {
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Fallback settings
    $settings = [
        'site_name' => 'RakanashiStudio',
        'site_email' => 'hello@rakanashistudio.com', 
        'whatsapp_number' => '6281234567890'
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($settings['site_name'] ?? 'RakanashiStudio'); ?> - Portfolio & Bot Services</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'assets/css/style.css'; ?>
        
        /* Notification Styles */
        .notification-badge {
            position: relative;
        }
        
        .notification-badge::after {
            content: '';
            position: absolute;
            top: -5px;
            right: -5px;
            width: 8px;
            height: 8px;
            background: #EF4444;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        .order-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, #10B981, #059669);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
            z-index: 10000;
            display: none;
            align-items: center;
            gap: 10px;
            max-width: 400px;
            animation: slideInRight 0.5s ease;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .order-notification.hide {
            animation: slideOutRight 0.5s ease forwards;
        }
        
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .notification-content h4 {
            margin: 0 0 5px 0;
            font-size: 1rem;
        }
        
        .notification-content p {
            margin: 0;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .close-notification {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: background 0.3s ease;
        }
        
        .close-notification:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        /* Live orders counter */
        .live-orders {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(139, 92, 246, 0.9);
            color: white;
            padding: 10px 15px;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: 600;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-5px);
            }
            60% {
                transform: translateY(-3px);
            }
        }
        
        .live-pulse {
            width: 8px;
            height: 8px;
            background: #EF4444;
            border-radius: 50%;
            animation: livePulse 1.5s infinite;
        }
        
        @keyframes livePulse {
            0% {
                transform: scale(0.8);
                opacity: 1;
            }
            50% {
                transform: scale(1.2);
                opacity: 0.7;
            }
            100% {
                transform: scale(0.8);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Order Notification -->
    <div id="orderNotification" class="order-notification">
        <div class="notification-icon">
            <i class="fas fa-shopping-cart fa-lg"></i>
        </div>
        <div class="notification-content">
            <h4>New Order Received! 🎉</h4>
            <p id="notificationMessage">Someone just ordered a bot package</p>
        </div>
        <button class="close-notification" onclick="hideNotification()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <!-- Live Orders Counter -->
    <div id="liveOrders" class="live-orders" style="display: none;">
        <div class="live-pulse"></div>
        <span id="ordersCount">0</span> orders today
    </div>

    <!-- Background Animation -->
    <div class="background">
        <div class="gradient-bg"></div>
        <div class="floating-shapes">
            <div class="shape"></div>
            <div class="shape"></div>
            <div class="shape"></div>
        </div>
        <div class="animated-objects">
            <div class="floating-obj"></div>
            <div class="floating-obj"></div>
            <div class="floating-obj"></div>
            <div class="floating-obj"></div>
        </div>
    </div>

    <div class="container">
        <header>
            <h1 class="logo"><?php echo htmlspecialchars($settings['site_name'] ?? 'RakanashiStudio'); ?></h1>
            <p class="tagline">Creating digital experiences & powerful automation solutions</p>
            
            <div class="nav-container">
                <nav>
                    <a href="#home" class="active">Home</a>
                    <a href="#whatsapp-bot">WhatsApp Bot</a>
                    <a href="#about">About</a>
                    <a href="#contact">Contact</a>
                    <a href="order.php" class="btn-order">
                        <i class="fas fa-shopping-cart"></i> Order Now
                        <span class="notification-badge" id="cartBadge" style="display: none;"></span>
                    </a>
                </nav>
            </div>
        </header>

        <section id="home" class="hero">
            <h1>Smart WhatsApp Automation</h1>
            <p>Boost your business with our powerful WhatsApp bots. Free basic features and affordable premium plans.</p>
            <div class="cta-buttons">
                <a href="#whatsapp-bot" class="btn btn-whatsapp">
                    <i class="fab fa-whatsapp"></i> Try Free Bot
                </a>
                <a href="order.php" class="btn btn-primary">Order Bot</a>
                <a href="#about" class="btn btn-secondary">Learn More</a>
            </div>
            
            <!-- Real-time Stats -->
            <div class="real-time-stats" style="margin-top: 40px; text-align: center;">
                <div style="display: inline-flex; gap: 30px; background: rgba(255,255,255,0.05); padding: 15px 30px; border-radius: 15px; backdrop-filter: blur(10px);">
                    <div>
                        <div style="font-size: 1.2rem; font-weight: bold; color: var(--primary);" id="totalOrders">0</div>
                        <div style="font-size: 0.8rem; color: var(--gray);">Total Orders</div>
                    </div>
                    <div>
                        <div style="font-size: 1.2rem; font-weight: bold; color: var(--accent);" id="activeUsers">0</div>
                        <div style="font-size: 0.8rem; color: var(--gray);">Active Users</div>
                    </div>
                    <div>
                        <div style="font-size: 1.2rem; font-weight: bold; color: var(--secondary);" id="successRate">0%</div>
                        <div style="font-size: 0.8rem; color: var(--gray);">Success Rate</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- WhatsApp Bot Services Section -->
        <section id="whatsapp-bot">
            <h2>WhatsApp Bot Services</h2>
            <p class="section-subtitle">Choose the perfect WhatsApp bot solution for your needs. Free forever or upgrade to premium for advanced features.</p>
            
            <div class="whatsapp-services">
                <div class="services-grid">
                    <?php foreach ($bot_plans as $plan): 
                        $features = json_decode($plan['features'], true);
                        if (!is_array($features)) {
                            $features = explode("\n", $plan['features']);
                        }
                        $is_free = $plan['price'] == 0;
                    ?>
                    <div class="service-card <?php echo $is_free ? 'free' : 'premium'; ?> whatsapp">
                        <div class="badge <?php echo $is_free ? 'free' : 'premium'; ?>">
                            <?php echo $is_free ? 'FREE' : 'PREMIUM'; ?>
                        </div>
                        <div class="service-icon">
                            <i class="fab fa-whatsapp"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($plan['plan_name']); ?></h3>
                        <p><?php echo htmlspecialchars($plan['description']); ?></p>
                        <div class="price <?php echo $is_free ? 'free' : 'premium'; ?>">
                            Rp <?php echo number_format($plan['price'], 0, ',', '.'); ?>
                            <span class="price-period">/<?php echo $plan['period']; ?></span>
                        </div>
                        <ul class="features">
                            <?php foreach ($features as $feature): 
                                if (trim($feature)): ?>
                                <li><?php echo htmlspecialchars(trim($feature, ' "')); ?></li>
                            <?php endif; 
                            endforeach; ?>
                        </ul>
                        <a href="order.php?plan=<?php echo $plan['plan_code']; ?>" class="btn <?php echo $is_free ? 'btn-whatsapp' : 'btn-primary'; ?>">
                            <?php echo $is_free ? 'Get Free Bot' : 'Order Now'; ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section id="about">
            <h2>About Me</h2>
            <p class="section-subtitle">Developer specializing in WhatsApp automation and bot development</p>
            <div class="about-content">
                <div class="about-text">
                    <p>Hello! I'm a passionate developer specializing in WhatsApp bot development and automation solutions. With extensive experience in creating powerful and reliable bots, I help businesses streamline their communication and customer service.</p>
                    <p>My bots are built with cutting-edge technology and designed for reliability, scalability, and ease of use. Whether you need a simple auto-reply bot or a complex enterprise solution, I've got you covered.</p>
                    <div class="skills">
                        <div class="skill">WhatsApp API</div>
                        <div class="skill">Node.js</div>
                        <div class="skill">Automation</div>
                        <div class="skill">Database</div>
                        <div class="skill">Web Development</div>
                        <div class="skill">Customer Support</div>
                    </div>
                </div>
                <div class="about-visual">
                    <div class="visual-container">
                        <div class="floating-element">
                            <i class="fab fa-whatsapp" style="font-size: 3rem; color: #25D366;"></i>
                        </div>
                        <div class="floating-element">
                            <i class="fas fa-robot" style="font-size: 2rem; color: #8B5CF6;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="contact">
            <h2>Get In Touch</h2>
            <p class="section-subtitle">Ready to automate your WhatsApp? Contact me for free setup or premium bot orders</p>
            <div class="contact-content">
                <div class="contact-info">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fab fa-whatsapp"></i>
                        </div>
                        <div class="contact-details">
                            <h3>WhatsApp</h3>
                            <p><?php echo htmlspecialchars($settings['whatsapp_number'] ?? '+62 812-3456-7890'); ?></p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-details">
                            <h3>Email</h3>
                            <p><?php echo htmlspecialchars($settings['site_email'] ?? 'hello@rakanashistudio.com'); ?></p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="contact-details">
                            <h3>Response Time</h3>
                            <p>Within 1-2 hours for bot orders</p>
                        </div>
                    </div>
                </div>
                <div class="contact-form">
                    <form action="process_contact.php" method="POST">
                        <div class="form-group">
                            <label for="name">Nama Lengkap</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Pesan</label>
                            <textarea id="message" name="message" required placeholder="Jelaskan kebutuhan Anda..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            <i class="fas fa-paper-plane"></i> Kirim Pesan
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <footer>
            <div class="social-links">
                <a href=""><i class="fab fa-whatsapp"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-github"></i></a>
                <a href="#"><i class="fab fa-telegram"></i></a>
            </div>
            <p class="copyright">&copy; 2023 <?php echo htmlspecialchars($settings['site_name'] ?? 'RakanashiStudio'); ?>. All rights reserved.</p>
        </footer>
    </div>

    <script>
        // Real-time order notifications
        let orderCheckInterval;
        let lastOrderId = 0;
        
        function checkNewOrders() {
            fetch('api/check_orders.php?last_id=' + lastOrderId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.new_orders > 0) {
                        showOrderNotification(data.last_order);
                        updateOrdersCounter(data.total_today);
                        lastOrderId = data.last_order_id;
                    }
                    
                    // Update real-time stats
                    if (data.stats) {
                        document.getElementById('totalOrders').textContent = data.stats.total_orders;
                        document.getElementById('activeUsers').textContent = data.stats.active_users;
                        document.getElementById('successRate').textContent = data.stats.success_rate + '%';
                    }
                })
                .catch(error => console.error('Error checking orders:', error));
        }
        
        function showOrderNotification(order) {
            const notification = document.getElementById('orderNotification');
            const message = document.getElementById('notificationMessage');
            
            message.textContent = `${order.customer_name} ordered ${order.plan_name} - Rp ${order.price.toLocaleString()}`;
            notification.style.display = 'flex';
            
            // Auto hide after 8 seconds
            setTimeout(() => {
                hideNotification();
            }, 8000);
        }
        
        function hideNotification() {
            const notification = document.getElementById('orderNotification');
            notification.classList.add('hide');
            setTimeout(() => {
                notification.style.display = 'none';
                notification.classList.remove('hide');
            }, 500);
        }
        
        function updateOrdersCounter(count) {
            const liveOrders = document.getElementById('liveOrders');
            const ordersCount = document.getElementById('ordersCount');
            
            ordersCount.textContent = count;
            liveOrders.style.display = 'flex';
            
            // Add bounce animation
            liveOrders.style.animation = 'none';
            setTimeout(() => {
                liveOrders.style.animation = 'bounce 2s infinite';
            }, 10);
        }
        
        // Start checking for new orders
        document.addEventListener('DOMContentLoaded', function() {
            // Initial check
            checkNewOrders();
            
            // Check every 10 seconds
            orderCheckInterval = setInterval(checkNewOrders, 10000);
            
            // Show live orders counter if there are orders today
            fetch('api/get_orders_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.count > 0) {
                        updateOrdersCounter(data.count);
                    }
                });
        });
        
        // Stop checking when page is not visible
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(orderCheckInterval);
            } else {
                orderCheckInterval = setInterval(checkNewOrders, 10000);
                checkNewOrders(); // Immediate check when returning to page
            }
        });
        
        // Smooth scrolling for navigation links
        document.querySelectorAll('nav a').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId.startsWith('#')) {
                    const targetElement = document.querySelector(targetId);
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
        
        // Add active class to nav items on scroll
        window.addEventListener('scroll', () => {
            const sections = document.querySelectorAll('section');
            const navLinks = document.querySelectorAll('nav a');
            
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.clientHeight;
                if (scrollY >= (sectionTop - 100)) {
                    current = section.getAttribute('id');
                }
            });
            
            navLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === `#${current}`) {
                    link.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>