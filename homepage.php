<?php
session_start();

// Check if the user is logged in
$is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

// Handle logout request
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: homepage.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serenity Spa- Manicure, Pedicure & Wellness</title>
    <link rel="stylesheet" href="home.css">
    <style>
        .auth-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .login-btn, .logout-btn {
            background: #ff6b6b;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s ease;
            display: inline-block;
        }

        .login-btn:hover, .logout-btn:hover {
            background: #ff5252;
        }

        .user-info {
            color: #333;
            font-size: 14px;
            font-weight: 500;
        }

        /* Make service cards clickable */
        .service-card {
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border-color: #ff6b6b;
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 107, 107, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .service-card:hover::before {
            left: 100%;
        }

        .service-card .book-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            margin-top: 15px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s ease;
        }

        .service-card:hover .book-btn {
            opacity: 1;
            transform: translateY(0);
        }

        .service-card .book-btn:hover {
            background: #ff5252;
        }

        .service-card.selected {
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.05);
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .auth-section {
                margin-left: auto;
            }

            .user-info {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <nav>
            <a href="#" class="logo">🌸Serenity Spa</a>
            <ul class="nav-links">
                <li><a href="#home">Home</a></li>
                <li><a href="#services">Services</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <div class="auth-section">
                <?php if ($is_logged_in): ?>
                    <span class="user-info">Welcome, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="?logout=1" class="logout-btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Login</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-content">
            <h1>Welcome to The Skin Room</h1>
            <p>Experience the ultimate relaxation with our professional manicure, pedicure, and spa services. Your wellness journey starts here.</p>
            <a href="" class="cta-button">Book Your Appointment</a>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services" id="services">
        <h2>Our Services</h2>
        <div class="services-grid">
            <div class="service-card" data-service="manicure" onclick="selectService('manicure')">
                <div class="service-icon">💅</div>
                <h3>Manicure</h3>
                <p>A manicure is more than just a beauty treatment; it's a moment of relaxation and self-care. Our manicure offerings cater to a wide range of customer preferences from classic nail maintenance to advanced spa treatments and creative nail art.</p>
                <div class="price">Starting from RS.500</div>
                <button class="book-btn" onclick="event.stopPropagation(); selectServiceAndBook('manicure')">Book Now</button>
            </div>
            <div class="service-card" data-service="pedicure" onclick="selectService('pedicure')">
                <div class="service-icon">🦶</div>
                <h3>Pedicure</h3>
                <p>Pedicure services play a vital role in the beauty and wellness industry by offering professional care for the feet, nails, and skin. Our pedicure treatments range from basic cleaning and nail shaping to luxurious spa pedicures.</p>
                <div class="price">Starting from RS.800</div>
                <button class="book-btn" onclick="event.stopPropagation(); selectServiceAndBook('pedicure')">Book Now</button>
            </div>
            <div class="service-card" data-service="spa" onclick="selectService('spa')">
                <div class="service-icon">🧖‍♀️</div>
                <h3>Spa Treatments</h3>
                <p>Spa treatments are at the heart of the wellness and beauty industry, offering clients a holistic approach to relaxation, rejuvenation, and self-care. Our spa services provide a peaceful retreat where clients can unwind and restore balance.</p>
                <div class="price">Starting from RS.1000</div>
                <button class="book-btn" onclick="event.stopPropagation(); selectServiceAndBook('spa')">Book Now</button>
            </div>
            <div class="service-card" data-service="combo" onclick="selectService('combo')">
                <div class="service-icon">✨</div>
                <h3>Combo Package</h3>
                <p>Get the ultimate pampering experience with our combo packages. Combine multiple services for a complete wellness journey at a discounted rate. Perfect for special occasions or when you want to treat yourself.</p>
                <div class="price">Starting from RS.1500</div>
                <button class="book-btn" onclick="event.stopPropagation(); selectServiceAndBook('combo')">Book Now</button>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="about" id="about">
        <div class="about-content">
            <div class="about-text">
                <h2>About The Skin Room</h2>
                <p>As a dedicated beauty therapy student, I've created The Skin Room to provide high-quality, affordable beauty and wellness services to our community. With a focus on cleanliness, professionalism, and customer satisfaction, we strive to make every visit a rejuvenating experience.</p>
                <p>Our small, intimate setting ensures personalized attention and a relaxing atmosphere where you can unwind and pamper yourself.</p>
            </div>
            <div class="about-image">
                <p>Professional Beauty Therapy Student<br>Certified in Nail Care & Spa Treatments<br>Committed to Excellence</p>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact" id="contact">
        <h2>Contact Us</h2>
        <div class="contact-info">
            <h3>Get in Touch</h3>
            <div class="contact-item">📍 Basantpur Freakstreet, KTM</div>
            <div class="contact-item">📞 977+9810098674</div>
            <div class="contact-item">📧 info@theskinroom.com</div>
            <div class="contact-item">🕒 Mon-Sat: 9AM-7PM | Sun: 10AM-5PM</div>
            <div class="contact-item">💳 Cash, Card, and Digital Payments Accepted</div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="social-links">
                <a href="#">📘</a>
                <a href="#">📷</a>
                <a href="#">🐦</a>
            </div>
            <p>&copy; 2024 The Skin Room. All rights reserved. | Student-operated beauty therapy practice</p>
        </div>
    </footer>

    <script>
        // Function to select a service
        function selectService(serviceType) {
            // Check if user is logged in
            <?php if (!$is_logged_in): ?>
            alert('Please login to book an appointment.');
            window.location.href = 'login.php';
            return;
            <?php endif; ?>
            
            // Handle manicure service redirect
            if (serviceType === 'manicure') {
                window.location.href = 'manicurebooking.php';
                return;
            }
            
            // For other services, keep the original behavior
            // Remove selected class from all cards
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            document.querySelector(`[data-service="${serviceType}"]`).classList.add('selected');
            
            // Scroll to contact section
            document.getElementById('contact').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }

        // Function to select service and book immediately
        function selectServiceAndBook(serviceType) {
            <?php if (!$is_logged_in): ?>
            alert('Please login to book an appointment.');
            window.location.href = 'login.php';
            return;
            <?php endif; ?>
            
            // Handle manicure service redirect
            if (serviceType === 'manicure') {
                window.location.href = 'manicurebooking.php';
                return;
            }
            
            selectService(serviceType);
        }

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Entry animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        document.querySelectorAll('.service-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(card);
        });
    </script>
</body>
</html>