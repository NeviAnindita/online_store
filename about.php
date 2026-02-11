<?php
// File: about.php
require_once 'config.php';
require_once 'includes/header.php';
?>

<div class="page-content">
    <div class="container">
        <!-- Breadcrumb Navigation -->
        <nav class="breadcrumb" aria-label="breadcrumb">
            <ol class="breadcrumb-list">
                <li class="breadcrumb-item"><a href="index.php">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tentang Kami</li>
            </ol>
        </nav>

        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-content">
                <h1 class="hero-title">Tentang FashionStore</h1>
                <p class="hero-subtitle">Menyediakan Fashion Terbaik</p>
                <p class="hero-description">
                    FashionStore adalah toko baju online terpercaya yang berkomitmen untuk memberikan 
                    pengalaman berbelanja fashion terbaik dengan kualitas produk premium dan harga terjangkau.
                </p>
            </div>
            <div class="hero-image">
                <img src="https://images.unsplash.com/photo-1445205170230-053b83016050?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                     alt="FashionStore Team">
            </div>
        </div>

        <!-- Mission Vision Section -->
        <div class="mission-vision-section">
            <div class="mission-card">
                <div class="card-icon">
                    <i class="bi bi-bullseye"></i>
                </div>
                <h3>Misi Kami</h3>
                <p>Menyediakan produk fashion berkualitas tinggi dengan harga terjangkau untuk semua kalangan, 
                   serta memberikan pengalaman berbelanja online yang mudah, aman, dan menyenangkan.</p>
            </div>
            
            <div class="vision-card">
                <div class="card-icon">
                    <i class="bi bi-eye"></i>
                </div>
                <h3>Visi Kami</h3>
                <p>Menjadi platform e-commerce fashion terdepan di Indonesia yang dikenal dengan kualitas produk, 
                   pelayanan terbaik, dan inovasi dalam industri fashion.</p>
            </div>
        </div>

        <!-- Values Section -->
        <div class="values-section">
            <h2 class="section-title">Nilai-Nilai Kami</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="bi bi-award"></i>
                    </div>
                    <h4>Kualitas Terbaik</h4>
                    <p>Kami hanya menyediakan produk dengan bahan berkualitas dan craftsmanship terbaik.</p>
                </div>
                
                <div class="value-card">
                    <div class="value-icon">
                        <i class="bi bi-heart"></i>
                    </div>
                    <h4>Kepuasan Pelanggan</h4>
                    <p>Kepuasan pelanggan adalah prioritas utama dalam setiap transaksi.</p>
                </div>
                
                <div class="value-card">
                    <div class="value-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h4>Terpercaya</h4>
                    <p>Transaksi aman, produk original, dan garansi kepuasan 100%.</p>
                </div>
                
                <div class="value-card">
                    <div class="value-icon">
                        <i class="bi bi-truck"></i>
                    </div>
                    <h4>Pengiriman Cepat</h4>
                    <p>Pengiriman ke seluruh Indonesia dengan sistem tracking real-time.</p>
                </div>
            </div>
        </div>

       
        <!-- Stats Section -->
        <!-- <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Pelanggan</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-number">500+</div>
                    <div class="stat-label">Produk</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-number">34</div>
                    <div class="stat-label">Kota</div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-number">99%</div>
                    <div class="stat-label">Kepuasan</div>
                </div>
            </div>
        </div> -->

        <!-- CTA Section -->
        <div class="cta-section">
            <div class="cta-content">
                <h2>Siap Berbelanja Fashion Terbaik?</h2>
                <p>Temukan koleksi fashion terbaru kami dengan kualitas premium dan harga terbaik.</p>
                <div class="cta-buttons">
                    <a href="products.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-bag"></i> Lihat Produk
                    </a>
                    <a href="contact.php" class="btn btn-outline btn-lg">
                        <i class="bi bi-chat"></i> Hubungi Kami
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ===== ABOUT PAGE STYLES ===== */
:root {
    --primary: #4361ee;
    --secondary: #3f37c9;
    --accent: #7209b7;
    --success: #4cc9f0;
    --danger: #f72585;
    --warning: #f8961e;
    --info: #4895ef;
    --dark: #212529;
    --gray: #6c757d;
    --light: #f8f9fa;
    --white: #ffffff;
    
    --border-radius: 12px;
    --border-radius-lg: 20px;
    --transition: 0.3s ease;
    --shadow: 0 10px 30px rgba(0,0,0,0.1);
    --shadow-lg: 0 20px 50px rgba(0,0,0,0.15);
}

.page-content {
    padding: 40px 0 80px;
    background: linear-gradient(135deg, #f8fafc 0%, #e9ecef 100%);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

/* Breadcrumb */
.breadcrumb {
    margin-bottom: 30px;
}

.breadcrumb-list {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 10px;
    font-size: 0.9rem;
}

.breadcrumb-item a {
    color: var(--gray);
    text-decoration: none;
    transition: var(--transition);
}

.breadcrumb-item a:hover {
    color: var(--primary);
}

.breadcrumb-item.active {
    color: var(--dark);
    font-weight: 600;
}

.breadcrumb-item::after {
    content: "/";
    margin-left: 10px;
    color: var(--gray);
}

.breadcrumb-item:last-child::after {
    content: "";
}

/* Hero Section */
.hero-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
    margin-bottom: 80px;
    animation: fadeIn 1s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

.hero-content {
    padding-right: 30px;
}

.hero-title {
    font-size: 3.5rem;
    font-weight: 800;
    color: var(--dark);
    margin-bottom: 20px;
    line-height: 1.2;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.hero-subtitle {
    font-size: 1.5rem;
    color: var(--gray);
    margin-bottom: 25px;
    font-weight: 600;
}

.hero-description {
    font-size: 1.1rem;
    line-height: 1.8;
    color: var(--gray);
    margin-bottom: 30px;
}

.hero-image {
    position: relative;
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow-lg);
}

.hero-image img {
    width: 100%;
    height: 400px;
    object-fit: cover;
    transition: var(--transition);
}

.hero-image:hover img {
    transform: scale(1.05);
}

/* Mission Vision Section */
.mission-vision-section {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 40px;
    margin-bottom: 80px;
}

.mission-card, .vision-card {
    background: var(--white);
    padding: 40px;
    border-radius: var(--border-radius-lg);
    box-shadow: var(--shadow);
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.mission-card:hover, .vision-card:hover {
    transform: translateY(-10px);
    box-shadow: var(--shadow-lg);
}

.mission-card::before, .vision-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 6px;
    height: 100%;
    background: linear-gradient(to bottom, var(--primary), var(--accent));
}

.vision-card::before {
    background: linear-gradient(to bottom, var(--accent), var(--primary));
}

.card-icon {
    width: 70px;
    height: 70px;
    background: rgba(67, 97, 238, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 25px;
    color: var(--primary);
    font-size: 2rem;
}

.mission-card h3, .vision-card h3 {
    font-size: 1.8rem;
    color: var(--dark);
    margin-bottom: 20px;
    font-weight: 700;
}

.mission-card p, .vision-card p {
    color: var(--gray);
    line-height: 1.8;
    font-size: 1.05rem;
}

/* Values Section */
.values-section {
    margin-bottom: 80px;
}

.section-title {
    font-size: 2.5rem;
    color: var(--dark);
    text-align: center;
    margin-bottom: 50px;
    font-weight: 700;
    position: relative;
    display: inline-block;
    left: 50%;
    transform: translateX(-50%);
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(to right, var(--primary), var(--accent));
    border-radius: 2px;
}

.values-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
}

.value-card {
    background: var(--white);
    padding: 30px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    text-align: center;
    transition: var(--transition);
    border: 2px solid transparent;
}

.value-card:hover {
    transform: translateY(-10px);
    border-color: var(--primary);
    box-shadow: var(--shadow-lg);
}

.value-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    color: white;
    font-size: 2rem;
}

.value-card h4 {
    font-size: 1.3rem;
    color: var(--dark);
    margin-bottom: 15px;
    font-weight: 600;
}

.value-card p {
    color: var(--gray);
    line-height: 1.6;
    font-size: 0.95rem;
}

/* Timeline Section */
.timeline-section {
    margin-bottom: 80px;
}

.timeline {
    position: relative;
    max-width: 800px;
    margin: 0 auto;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 50%;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(to bottom, var(--primary), var(--accent));
    transform: translateX(-50%);
}

.timeline-item {
    display: flex;
    align-items: center;
    margin-bottom: 40px;
    position: relative;
}

.timeline-item:nth-child(odd) {
    flex-direction: row-reverse;
}

.timeline-date {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: 700;
    box-shadow: var(--shadow);
    z-index: 2;
    flex-shrink: 0;
}

.timeline-content {
    background: var(--white);
    padding: 25px 30px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    flex: 1;
    margin: 0 30px;
    position: relative;
    transition: var(--transition);
}

.timeline-content:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-lg);
}

.timeline-content::before {
    content: '';
    position: absolute;
    top: 50%;
    width: 20px;
    height: 20px;
    background: var(--white);
    transform: translateY(-50%) rotate(45deg);
    box-shadow: var(--shadow);
}

.timeline-item:nth-child(odd) .timeline-content::before {
    right: -10px;
}

.timeline-item:nth-child(even) .timeline-content::before {
    left: -10px;
}

.timeline-content h4 {
    font-size: 1.3rem;
    color: var(--dark);
    margin-bottom: 10px;
    font-weight: 600;
}

.timeline-content p {
    color: var(--gray);
    line-height: 1.6;
}

/* Team Section */
.team-section {
    margin-bottom: 80px;
}

.team-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
}

.team-card {
    background: var(--white);
    border-radius: var(--border-radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.team-card:hover {
    transform: translateY(-10px);
    box-shadow: var(--shadow-lg);
}

.team-image {
    height: 250px;
    overflow: hidden;
}

.team-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: var(--transition);
}

.team-card:hover .team-image img {
    transform: scale(1.1);
}

.team-info {
    padding: 25px;
    text-align: center;
}

.team-info h4 {
    font-size: 1.3rem;
    color: var(--dark);
    margin-bottom: 5px;
    font-weight: 600;
}

.team-role {
    color: var(--primary);
    font-weight: 600;
    margin-bottom: 15px;
    font-size: 0.9rem;
}

.team-desc {
    color: var(--gray);
    font-size: 0.95rem;
    line-height: 1.6;
}

/* Stats Section */
.stats-section {
    background: linear-gradient(135deg, var(--primary), var(--accent));
    padding: 60px 0;
    border-radius: var(--border-radius-lg);
    margin-bottom: 80px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    text-align: center;
}

.stat-item {
    color: white;
}

.stat-number {
    font-size: 3rem;
    font-weight: 800;
    margin-bottom: 10px;
    text-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.stat-label {
    font-size: 1.1rem;
    opacity: 0.9;
    font-weight: 500;
}

/* CTA Section */
.cta-section {
    background: var(--white);
    padding: 60px;
    border-radius: var(--border-radius-lg);
    text-align: center;
    box-shadow: var(--shadow);
    border: 2px solid var(--primary);
}

.cta-content h2 {
    font-size: 2.5rem;
    color: var(--dark);
    margin-bottom: 20px;
    font-weight: 700;
}

.cta-content p {
    font-size: 1.1rem;
    color: var(--gray);
    margin-bottom: 30px;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

.cta-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 15px 35px;
    background: var(--primary);
    color: white;
    text-decoration: none;
    border-radius: var(--border-radius);
    font-weight: 600;
    font-size: 1rem;
    transition: var(--transition);
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 10px;
    justify-content: center;
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--accent));
}

.btn-outline {
    background: transparent;
    color: var(--primary);
    border: 2px solid var(--primary);
}

.btn-outline:hover {
    background: var(--primary);
    color: white;
}

.btn-lg {
    padding: 18px 40px;
    font-size: 1.1rem;
}

/* Responsive Design */
@media (max-width: 992px) {
    .hero-section {
        grid-template-columns: 1fr;
        gap: 40px;
        text-align: center;
    }
    
    .hero-content {
        padding-right: 0;
    }
    
    .hero-title {
        font-size: 2.8rem;
    }
    
    .timeline::before {
        left: 30px;
    }
    
    .timeline-item {
        flex-direction: row !important;
    }
    
    .timeline-content::before {
        left: -10px !important;
        right: auto !important;
    }
    
    .timeline-date {
        width: 100px;
        height: 100px;
        font-size: 1.2rem;
        margin-right: 20px;
    }
}

@media (max-width: 768px) {
    .hero-title {
        font-size: 2.3rem;
    }
    
    .hero-subtitle {
        font-size: 1.2rem;
    }
    
    .section-title {
        font-size: 2rem;
    }
    
    .mission-card, .vision-card {
        padding: 30px;
    }
    
    .cta-section {
        padding: 40px 20px;
    }
    
    .cta-content h2 {
        font-size: 2rem;
    }
    
    .cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-lg {
        width: 100%;
        max-width: 300px;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .team-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 576px) {
    .hero-title {
        font-size: 2rem;
    }
    
    .section-title {
        font-size: 1.8rem;
    }
    
    .value-card {
        padding: 20px;
    }
    
    .stat-number {
        font-size: 2.5rem;
    }
    
    .timeline-content {
        margin: 0 15px;
        padding: 20px;
    }
    
    .timeline-date {
        width: 80px;
        height: 80px;
        font-size: 1rem;
    }
}

/* Animations */
@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.hero-content {
    animation: slideInLeft 0.8s ease;
}

.hero-image {
    animation: slideInRight 0.8s ease;
}

.mission-card {
    animation: slideInLeft 0.8s ease;
}

.vision-card {
    animation: slideInRight 0.8s ease;
}

.value-card {
    animation: fadeIn 0.8s ease;
    animation-delay: calc(var(--card-index, 0) * 0.2s);
}

.timeline-item {
    animation: fadeIn 0.8s ease;
    animation-delay: calc(var(--item-index, 0) * 0.3s);
}

.team-card {
    animation: fadeIn 0.8s ease;
    animation-delay: calc(var(--team-index, 0) * 0.2s);
}

.stat-item {
    animation: fadeIn 0.8s ease;
    animation-delay: calc(var(--stat-index, 0) * 0.2s);
}

/* Apply animation delays */
.values-grid .value-card,
.timeline .timeline-item,
.team-grid .team-card,
.stats-grid .stat-item {
    opacity: 0;
    animation-fill-mode: forwards;
}

/* Initialize animation delays */
.values-grid .value-card:nth-child(1) { --card-index: 1; }
.values-grid .value-card:nth-child(2) { --card-index: 2; }
.values-grid .value-card:nth-child(3) { --card-index: 3; }
.values-grid .value-card:nth-child(4) { --card-index: 4; }

.timeline .timeline-item:nth-child(1) { --item-index: 1; }
.timeline .timeline-item:nth-child(2) { --item-index: 2; }
.timeline .timeline-item:nth-child(3) { --item-index: 3; }
.timeline .timeline-item:nth-child(4) { --item-index: 4; }
.timeline .timeline-item:nth-child(5) { --item-index: 5; }

.team-grid .team-card:nth-child(1) { --team-index: 1; }
.team-grid .team-card:nth-child(2) { --team-index: 2; }
.team-grid .team-card:nth-child(3) { --team-index: 3; }

.stats-grid .stat-item:nth-child(1) { --stat-index: 1; }
.stats-grid .stat-item:nth-child(2) { --stat-index: 2; }
.stats-grid .stat-item:nth-child(3) { --stat-index: 3; }
.stats-grid .stat-item:nth-child(4) { --stat-index: 4; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Smooth scroll for internal links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            if(targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            if(targetElement) {
                window.scrollTo({
                    top: targetElement.offsetTop - 100,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Counter animation for stats
    const statNumbers = document.querySelectorAll('.stat-number');
    statNumbers.forEach(stat => {
        const target = parseInt(stat.textContent);
        let current = 0;
        const increment = target / 50;
        
        const updateCounter = () => {
            if(current < target) {
                current += increment;
                stat.textContent = Math.floor(current) + (stat.textContent.includes('K') ? 'K+' : '+');
                setTimeout(updateCounter, 50);
            } else {
                stat.textContent = stat.textContent.replace('K+', 'K+').replace('++', '+');
            }
        };
        
        // Start counter when stats section is in view
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if(entry.isIntersecting) {
                    updateCounter();
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        
        observer.observe(stat);
    });
    
    // Initialize animations
    const valuesCards = document.querySelectorAll('.value-card');
    valuesCards.forEach((card, index) => {
        card.style.setProperty('--card-index', index);
    });
    
    const timelineItems = document.querySelectorAll('.timeline-item');
    timelineItems.forEach((item, index) => {
        item.style.setProperty('--item-index', index);
    });
    
    const teamCards = document.querySelectorAll('.team-card');
    teamCards.forEach((card, index) => {
        card.style.setProperty('--team-index', index);
    });
    
    const statItems = document.querySelectorAll('.stat-item');
    statItems.forEach((item, index) => {
        item.style.setProperty('--stat-index', index);
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>