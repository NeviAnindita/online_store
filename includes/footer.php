<?php
// File: includes/footer.php
?>
    </div> <!-- close container -->

    <footer class="footer">
        <!-- Wave Effect -->
        <div class="wave-container">
            <div class="wave"></div>
        </div>

        <div class="footer-content">
            <!-- Brand Section -->
            <div class="footer-brand">
                <div class="brand-logo">
                    <div class="brand-logo-icon">F</div>
                    <div class="brand-logo-text">FashionStore</div>
                </div>
                <p>Toko baju online terpercaya dengan kualitas terbaik.</p>
                
                <div class="social-media">
                    <a href="#" class="social-link facebook" title="Facebook">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="#" class="social-link instagram" title="Instagram">
                        <i class="bi bi-instagram"></i>
                    </a>
                    <a href="#" class="social-link twitter" title="Twitter">
                        <i class="bi bi-twitter"></i>
                    </a>
                </div>
            </div>

            <!-- Contact Section -->
            <div class="footer-section">
                <h3 class="section-title">Kontak</h3>
                <div class="contact-info">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="bi bi-envelope"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Email</h4>
                            <a href="mailto:info@fashionstore.com">info@fashionstore.com</a>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="bi bi-telephone"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Telepon</h4>
                            <a href="tel:+62211234567">(021) 123-4567</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-section">
                <h3 class="section-title">Link Cepat</h3>
                <ul class="quick-links">
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="contact.php">Kontak</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="profile.php">Profile</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <div class="copyright">
                © <?php echo date('Y'); ?> FashionStore. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- CSS untuk Footer - TAMBAHKAN INI -->
    <style>
    /* ===== FOOTER STYLES ===== */
    :root {
        --primary: #4361ee;
        --accent: #7209b7;
        --border-radius: 8px;
        --transition: 0.3s ease;
    }

    .footer {
        background: linear-gradient(135deg, #2d3748, #1a202c);
        color: white;
        padding: 40px 0 20px;
        margin-top: 60px;
        position: relative;
        overflow: hidden;
    }

    .footer::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(to right, var(--primary), var(--accent));
    }

    .footer-content {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
        position: relative;
        z-index: 1;
    }

    /* Brand Section */
    .footer-brand {
        flex: 2;
    }

    .brand-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }

    .brand-logo-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        font-weight: 800;
        color: white;
    }

    .brand-logo-text {
        font-size: 1.5rem;
        font-weight: 800;
        background: linear-gradient(to right, #fff, #a5b4fc);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    .footer-brand p {
        color: rgba(255, 255, 255, 0.8);
        line-height: 1.6;
        margin-bottom: 20px;
        font-size: 0.95rem;
        max-width: 300px;
    }

    /* Social Media */
    .social-media {
        display: flex;
        gap: 12px;
    }

    .social-link {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1rem;
        transition: all 0.3s ease;
        text-decoration: none;
        border: 2px solid transparent;
    }

    .social-link:hover {
        background: var(--primary);
        transform: translateY(-3px);
        border-color: white;
    }

    /* Contact Section */
    .footer-section {
        flex: 1;
    }

    .section-title {
        font-size: 1.1rem;
        font-weight: 700;
        margin-bottom: 20px;
        color: white;
        position: relative;
        padding-bottom: 10px;
    }

    .section-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 30px;
        height: 3px;
        background: var(--primary);
        border-radius: 2px;
    }

    .contact-info {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .contact-item {
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .contact-icon {
        width: 32px;
        height: 32px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 1rem;
        flex-shrink: 0;
    }

    .contact-details h4 {
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 3px;
        color: rgba(255, 255, 255, 0.9);
    }

    .contact-details p, 
    .contact-details a {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        line-height: 1.4;
        margin: 0;
        text-decoration: none;
    }

    .contact-details a:hover {
        color: var(--primary);
        text-decoration: underline;
    }

    /* Quick Links */
    .quick-links {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .quick-links li {
        margin-bottom: 12px;
        position: relative;
        padding-left: 18px;
    }

    .quick-links li::before {
        content: '→';
        position: absolute;
        left: 0;
        color: var(--primary);
        font-weight: bold;
        transition: transform 0.3s;
    }

    .quick-links li:hover::before {
        transform: translateX(5px);
    }

    .quick-links a {
        color: rgba(255, 255, 255, 0.8);
        text-decoration: none;
        font-size: 0.95rem;
        transition: all 0.3s;
        display: inline-block;
    }

    .quick-links a:hover {
        color: white;
        transform: translateX(8px);
        padding-left: 5px;
    }

    /* Footer Bottom */
    .footer-bottom {
        max-width: 1200px;
        margin: 30px auto 0;
        padding: 20px 20px 0;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        text-align: center;
    }

    .copyright {
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
    }

    /* Wave Effect */
    .wave-container {
        position: absolute;
        top: -40px;
        left: 0;
        right: 0;
        height: 40px;
        overflow: hidden;
    }

    .wave {
        position: absolute;
        top: 0;
        left: 0;
        width: 200%;
        height: 100%;
        background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 320'%3E%3Cpath fill='%232d3748' fill-opacity='1' d='M0,128L48,138.7C96,149,192,171,288,165.3C384,160,480,128,576,138.7C672,149,768,203,864,213.3C960,224,1056,192,1152,186.7C1248,181,1344,203,1392,213.3L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z'%3E%3C/path%3E%3C/svg%3E") repeat-x;
        animation: wave 20s linear infinite;
    }

    @keyframes wave {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .footer {
            padding: 30px 0 15px;
        }
        
        .footer-content {
            grid-template-columns: 1fr;
            gap: 25px;
            text-align: center;
        }
        
        .footer-brand p {
            margin: 0 auto 20px;
        }
        
        .social-media {
            justify-content: center;
        }
        
        .section-title::after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .contact-item {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        
        .quick-links li::before {
            display: none;
        }
        
        .quick-links li {
            padding-left: 0;
        }
    }

    @media (max-width: 480px) {
        .brand-logo-text {
            font-size: 1.3rem;
        }
        
        .brand-logo-icon {
            width: 35px;
            height: 35px;
            font-size: 1rem;
        }
        
        .social-link {
            width: 32px;
            height: 32px;
            font-size: 0.9rem;
        }
    }

    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .footer-content > * {
        animation: fadeInUp 0.5s ease forwards;
        animation-delay: calc(var(--item-index, 0) * 0.1s);
        opacity: 0;
    }
    </style>

    <!-- JavaScript untuk Footer -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Footer animations
        const footerItems = document.querySelectorAll('.footer-content > *');
        footerItems.forEach((item, index) => {
            item.style.setProperty('--item-index', index);
        });
    });
    </script>
</body>
</html>