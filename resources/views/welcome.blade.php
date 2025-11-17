@extends('layouts.app')

@section('title', 'Welcome')
@push('styles')
    <style>
        /* Custom CSS for PillPal Application */

        :root {
            --primary: #4facfe;
            --primary-dark: #3a8fd4;
            --secondary: #00c6fb;
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            --light-bg: #f8faff;
            --dark-text: #2d3748;
            --light-text: #718096;
            --white: #ffffff;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            --radius: 16px;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            color: var(--dark-text);
            background-color: var(--light-bg);
            overflow-x: hidden;
        }

        /* Hero Section with Background Image */
        .hero {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #fff;
            position: relative;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.4)), url('/assets/images/2.jpg') no-repeat center center/cover;
            padding: 20px;
        }

        /* Gradient Overlay */
        .hero::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom right, rgba(0, 80, 255, 0.7), rgba(0, 0, 0, 0.6));
            z-index: 1;
        }

        /* LOGO (responsive positioning) */
        .logo {
            position: absolute;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 3;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-size: 50px;
            color: #fff;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            margin-top: 120px;
            /* Adjusted for mobile */
            max-width: 100%;
        }

        .hero p {
            font-size: 1.1rem;
            background: linear-gradient(180deg, #ffffff 20%, #d9f1ff 60%, #a0e0ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        /* Typing text effect - responsive */
        #typing-text {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(180deg, #ffffff 20%, #d9f1ff 60%, #a0e0ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 3px 6px rgba(0, 0, 0, 0.3);
            white-space: nowrap;
            border-right: 3px solid #fff;
            display: inline-block;
            animation: blink 0.7s infinite;
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        @keyframes blink {

            0%,
            50%,
            100% {
                border-color: transparent;
            }

            25%,
            75% {
                border-color: #fff;
            }
        }

        .btn-custom {
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease-in-out;
            font-size: 1rem;
            margin: 5px;
        }

        .btn-custom:hover {
            transform: scale(1.05);
        }

        /* Features Section */
        .features {
            background: #fff;
            padding: 60px 20px;
            border-top-left-radius: 30px;
            border-top-right-radius: 30px;
            box-shadow: 0px -5px 15px rgba(0, 0, 0, 0.1);
            margin-top: -40px;
            position: relative;
            z-index: 3;
        }

        .feature-box {
            padding: 25px 20px;
            border-radius: 15px;
            transition: 0.3s;
            background: #fff;
            margin-bottom: 20px;
            height: 100%;
        }

        .feature-box:hover {
            background: #f8f9fa;
            transform: translateY(-8px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .feature-icon {
            font-size: 40px;
            color: #4facfe;
            margin-bottom: 15px;
        }

        /* How It Works Section */
        .how-it-works {
            padding: 60px 20px;
            background: var(--light-bg);
        }

        .step-box {
            text-align: center;
            padding: 30px 20px;
            position: relative;
            margin-bottom: 20px;
        }

        .step-number {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 25px;
            box-shadow: var(--shadow);
        }

        /* CTA Section */
        .cta-section {
            padding: 60px 20px;
            background: var(--gradient);
            color: white;
            text-align: center;
        }

        .cta-section h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .cta-section p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto 2.5rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        footer {
            padding: 30px 20px;
            text-align: center;
            background: #f8f9fa;
            color: #666;
            font-size: 14px;
        }

        /* Social icons */
        .social-icons {
            margin-top: 15px;
        }

        .social-icons a {
            color: #4facfe;
            margin: 0 10px;
            font-size: 22px;
            transition: 0.3s;
            display: inline-block;
        }

        .social-icons a:hover {
            color: #0066cc;
            transform: scale(1.2);
        }

        /* Mobile-specific adjustments */
        @media (min-width: 576px) {
            .logo {
                width: 120px;
                height: 120px;
                font-size: 70px;
                top: 50px;
            }

            .hero-content {
                margin-top: 180px;
            }

            #typing-text {
                font-size: 3.5rem;
            }

            .hero p {
                font-size: 1.3rem;
            }
        }

        @media (min-width: 768px) {
            #typing-text {
                font-size: 4rem;
            }

            .hero p {
                font-size: 1.5rem;
            }

            .btn-custom {
                margin: 0 10px;
            }

            .features,
            .how-it-works,
            .cta-section {
                padding: 80px 20px;
            }
        }

        @media (min-width: 992px) {
            #typing-text {
                font-size: 4.8rem;
            }

            .logo {
                top: 150px;
            }

            .hero-content {
                margin-top: 220px;
            }
        }

        /* Prevent horizontal scrolling on mobile */
        @media (max-width: 575px) {
            #typing-text {
                white-space: normal;
                border-right: none;
                animation: none;
                font-size: 2rem;
            }

            .hero-buttons {
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .btn-custom {
                width: 80%;
                max-width: 250px;
                margin-bottom: 10px;
            }
        }
    </style>
@endpush
@section('content')

    <!-- Hero Section -->
    <section class="hero">
        <!-- Logo sa taas steady -->
        <div class="logo"><i class="fa-solid fa-pills"></i></div>

        <!-- Content -->
        <div class="hero-content container" data-aos="fade-up">
            <h1 id="typing-text"></h1>
            <p class="mb-4" data-aos="fade-up" data-aos-delay="400">
                Your personal assistant for medication reminders and health monitoring.
                Never miss a dose again with our intelligent tracking system.
            </p>

            <div class="hero-buttons">
                <a href="{{ route('login') }}" class="btn btn-primary btn-custom" data-aos="fade-right"
                    data-aos-delay="600">
                    <i class="fa-solid fa-play"></i> Get Started
                </a>
                <a href="#features" class="btn btn-outline-light btn-custom" data-aos="fade-left" data-aos-delay="600">
                    <i class="fa-solid fa-circle-info"></i> Learn More
                </a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features text-center">
        <div class="container">
            <h2 class="fw-bold mb-4" data-aos="fade-down">Features</h2>
            <div class="row g-4">
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="200">
                    <div class="feature-box shadow-sm">
                        <div class="feature-icon"><i class="fa-solid fa-bell"></i></div>
                        <h5>Smart Medication Reminders</h5>
                        <p class="text-muted">Get notified on time to take your medicines and stay on track with your
                            treatment. Customizable alerts adapt to your schedule.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="400">
                    <div class="feature-box shadow-sm">
                        <div class="feature-icon"><i class="fa-solid fa-chart-line"></i></div>
                        <h5>Monitoring</h5>
                        <p class="text-muted">Track your health data and monitor progress with easy-to-read reports and
                            charts. Understand patterns in your health journey.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="zoom-in" data-aos-delay="600">
                    <div class="feature-box shadow-sm">
                        <div class="feature-icon"><i class="fa-solid fa-user-shield"></i></div>
                        <h5>Secure & Private</h5>
                        <p class="text-muted">Your medical information is safe with our secure and encrypted platform. We
                            prioritize your privacy above all else.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works text-center">
        <div class="container">
            <h2 class="fw-bold mb-5" data-aos="fade-down">How It Works</h2>
            <div class="row g-4">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-box">
                        <div class="step-number">1</div>
                        <h4>Set Up Your Profile</h4>
                        <p class="text-muted">Add your medications, dosages, and schedule in our easy-to-use interface.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="step-box">
                        <div class="step-number">2</div>
                        <h4>Customize Reminders</h4>
                        <p class="text-muted">Choose how and when you want to be notified about your medications.</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="step-box">
                        <div class="step-number">3</div>
                        <h4>Track Your Progress</h4>
                        <p class="text-muted">Monitor your adherence and health metrics with our intuitive dashboard.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 data-aos="fade-down">Ready to Take Control of Your Health?</h2>
            <p data-aos="fade-up" data-aos-delay="200">Join thousands of users who are managing their medications
                effectively with PillPal.</p>
            <a href="{{ route('register') }}" class="btn btn-light btn-custom" data-aos="zoom-in" data-aos-delay="400">
                <i class="fa-solid fa-user-plus me-2"></i> Create Your Account
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer data-aos="fade-up">
        <div class="mb-2">
            &copy; {{ date('Y') }} {{ config('app.name', 'PillPal') }}. All rights reserved.
        </div>
        <div class="social-icons">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-x-twitter"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-linkedin-in"></i></a>
        </div>
    </footer>

@endsection

@push('scripts')
    <script>
        // Set the typing text for the welcome page
        document.addEventListener('DOMContentLoaded', function() {
            const typingElement = document.getElementById("typing-text");
            if (typingElement) {
                typingElement.dataset.text = "Welcome to {{ config('app.name', 'PillPal') }}!";
            }
        });

        // Custom JavaScript for PillPal Application

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize AOS with mobile-friendly settings
            if (typeof AOS !== 'undefined') {
                AOS.init({
                    duration: 800,
                    once: true,
                    offset: 100,
                    disable: function() {
                        return window.innerWidth < 768;
                    }
                });
            }

            // Typing Effect Script
            const typingElement = document.getElementById("typing-text");
            if (typingElement) {
                const text = typingElement.dataset.text || "Welcome to PillPal!";
                let index = 0;
                let isDeleting = false;

                function typeEffect() {
                    // On very small screens, just display the text without animation
                    if (window.innerWidth < 576) {
                        typingElement.textContent = text;
                        typingElement.style.borderRight = "none";
                        typingElement.style.animation = "none";
                        return;
                    }

                    if (!isDeleting) {
                        typingElement.textContent = text.substring(0, index + 1);
                        index++;
                        if (index === text.length) {
                            setTimeout(() => isDeleting = true, 1500);
                        }
                    } else {
                        typingElement.textContent = text.substring(0, index - 1);
                        index--;
                        if (index === 0) {
                            isDeleting = false;
                        }
                    }
                    setTimeout(typeEffect, isDeleting ? 80 : 120);
                }

                // Start typing effect
                typeEffect();

                // Adjust typing animation on window resize
                window.addEventListener('resize', function() {
                    if (window.innerWidth < 576) {
                        typingElement.textContent = text;
                        typingElement.style.borderRight = "none";
                        typingElement.style.animation = "none";
                    } else {
                        typingElement.style.borderRight = "3px solid #fff";
                        typingElement.style.animation = "blink 0.7s infinite";
                    }
                });
            }
        });
    </script>
@endpush
