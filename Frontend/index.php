<?php
$pageTitle = "Luxury Hotel & Resort";
include 'header.php';
?>
<style>
:root {
    --primary: #0077b6;
    --primary-dark: #005885;
    --secondary: #ff6b6b;
    --accent: #ffd166;
    --light: #f8f9fa;
    --dark: #212529;
    --gray: #6c757d;
    --transition: all 0.3s ease;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    line-height: 1.6;
    color: var(--dark);
    overflow-x: hidden;
}

.hero {
    position: relative;
    height: 100vh;
    min-height: 600px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    text-align: center;
    overflow: hidden;
}

.hero-background {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, rgba(0,119,182,0.85) 0%, rgba(0,87,133,0.85) 100%), 
                url('https://images.unsplash.com/photo-1566073771259-6a8506099945?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') no-repeat center center/cover;
    z-index: -2;
}

.hero-content {
    max-width: 800px;
    padding: 0 20px;
    z-index: 1;
    animation: fadeInUp 1s ease-out;
}

.hero h1 {
    font-size: 3.5rem;
    font-weight: 700;
    margin-bottom: 20px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.3);
}

.hero p {
    font-size: 1.3rem;
    margin-bottom: 30px;
    font-weight: 300;
}

.cta-button {
    display: inline-block;
    background: var(--secondary);
    color: white;
    padding: 15px 35px;
    font-size: 1.1rem;
    font-weight: 600;
    border-radius: 50px;
    text-decoration: none;
    transition: var(--transition);
    box-shadow: 0 4px 15px rgba(255,107,107,0.4);
    border: none;
    cursor: pointer;
}

.cta-button:hover {
    background: #ff5252;
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(255,107,107,0.5);
}

.scroll-indicator {
    position: absolute;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    animation: bounce 2s infinite;
}

.scroll-indicator span {
    display: block;
    width: 30px;
    height: 50px;
    border: 2px solid white;
    border-radius: 15px;
    position: relative;
}

.scroll-indicator span:before {
    content: '';
    position: absolute;
    top: 10px;
    left: 50%;
    transform: translateX(-50%);
    width: 4px;
    height: 10px;
    background: white;
    border-radius: 2px;
    animation: scroll 2s infinite;
}

.features {
    padding: 100px 20px;
    background: var(--light);
}

.section-title {
    text-align: center;
    margin-bottom: 60px;
}

.section-title h2 {
    font-size: 2.5rem;
    color: var(--primary);
    margin-bottom: 15px;
    position: relative;
    display: inline-block;
}

.section-title h2:after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: var(--secondary);
    border-radius: 2px;
}

.section-title p {
    color: var(--gray);
    max-width: 600px;
    margin: 0 auto;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.feature-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    transition: var(--transition);
    text-align: center;
    padding: 40px 30px;
}

.feature-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}

.feature-icon {
    width: 80px;
    height: 80px;
    background: var(--primary);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 25px;
    color: white;
    font-size: 2rem;
}

.feature-card h3 {
    font-size: 1.5rem;
    margin-bottom: 15px;
    color: var(--primary);
}

.feature-card p {
    color: var(--gray);
}

.rooms-preview {
    padding: 100px 20px;
    background: white;
}

.rooms-slider {
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
}

.room-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    transition: var(--transition);
}

.room-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.12);
}

.room-image {
    height: 250px;
    background-size: cover;
    background-position: center;
}

.room-content {
    padding: 25px;
}

.room-content h3 {
    font-size: 1.4rem;
    margin-bottom: 10px;
    color: var(--primary);
}

.room-content p {
    color: var(--gray);
    margin-bottom: 20px;
}

.room-price {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.price {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--secondary);
}

.book-btn {
    background: var(--primary);
    color: white;
    padding: 8px 20px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: var(--transition);
    font-size: 0.9rem;
}

.book-btn:hover {
    background: var(--primary-dark);
}

.cta-section {
    padding: 100px 20px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    text-align: center;
}

.cta-section h2 {
    font-size: 2.5rem;
    margin-bottom: 20px;
}

.cta-section p {
    font-size: 1.2rem;
    max-width: 700px;
    margin: 0 auto 30px;
}

.cta-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.cta-button.secondary {
    background: transparent;
    border: 2px solid white;
}

.cta-button.secondary:hover {
    background: white;
    color: var(--primary);
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {
        transform: translateY(0) translateX(-50%);
    }
    40% {
        transform: translateY(-10px) translateX(-50%);
    }
    60% {
        transform: translateY(-5px) translateX(-50%);
    }
}

@keyframes scroll {
    0% {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
    }
    100% {
        transform: translateX(-50%) translateY(20px);
        opacity: 0;
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .hero h1 {
        font-size: 2.5rem;
    }
    
    .hero p {
        font-size: 1.1rem;
    }
    
    .section-title h2 {
        font-size: 2rem;
    }
    
    .features-grid {
        grid-template-columns: 1fr;
    }
    
    .cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .cta-button {
        width: 100%;
        max-width: 300px;
    }
}

/* Slick Slider Styles for Rooms */
.rooms-slider {
    position: relative;
}

.slick-prev, .slick-next {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 10;
    background: var(--primary);
    color: white;
    border: none;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.2rem;
    transition: var(--transition);
}

.slick-prev {
    left: -25px;
}

.slick-next {
    right: -25px;
}

.slick-prev:hover, .slick-next:hover {
    background: var(--primary-dark);
}

.slick-dots {
    display: flex;
    justify-content: center;
    margin-top: 30px;
    list-style: none;
}

.slick-dots li {
    margin: 0 5px;
}

.slick-dots button {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: none;
    background: #ddd;
    cursor: pointer;
    font-size: 0;
    transition: var(--transition);
}

.slick-dots .slick-active button {
    background: var(--primary);
}

/* Add slick slider CSS if needed */
</style>

<section class="hero">
    <div class="hero-background"></div>
    <div class="hero-content">
        <h1>Experience Luxury & Comfort</h1>
        <p>Discover our premium accommodations, world-class amenities, and exceptional service designed for your ultimate comfort.</p>
        <button class="cta-button" onclick="window.location.href='register.php'">Book Your Stay</button>
    </div>
    <div class="scroll-indicator">
        <span></span>
    </div>
</section>

<section class="features">
    <div class="section-title">
        <h2>Why Choose Us</h2>
        <p>We provide exceptional services and amenities to make your stay unforgettable</p>
    </div>
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">🏡</div>
            <h3>Luxury Rooms</h3>
            <p>Spacious and elegantly designed rooms with modern amenities and breathtaking views.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🍽️</div>
            <h3>Fine Dining</h3>
            <p>Exquisite culinary experiences with international cuisine prepared by award-winning chefs.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🏊</div>
            <h3>Premium Facilities</h3>
            <p>Relax and rejuvenate with our spa, pool, fitness center, and recreational activities.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">📍</div>
            <h3>Prime Location</h3>
            <p>Centrally located with easy access to major attractions, business districts, and transport.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">🎯</div>
            <h3>Personalized Service</h3>
            <p>Our dedicated staff ensures your every need is met with attention to detail.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">💼</div>
            <h3>Event Spaces</h3>
            <p>Host memorable events in our versatile venues with professional planning services.</p>
        </div>
    </div>
</section>

<section class="rooms-preview">
    <div class="section-title">
        <h2>Our Accommodations</h2>
        <p>Explore our selection of beautifully appointed rooms and suites</p>
    </div>
    <div class="rooms-slider">
        <div class="room-card">
            <div class="room-image" style="background-image: url('https://images.unsplash.com/photo-1611892440504-42a792e24d32?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80')"></div>
            <div class="room-content">
                <h3>Deluxe Room</h3>
                <p>Spacious room with king-sized bed, work desk, and stunning city views.</p>
                <div class="room-price">
                    <span class="price">$199/night</span>
                    <a href="register.php" class="book-btn">Book Now</a>
                </div>
            </div>
        </div>
        <div class="room-card">
            <div class="room-image" style="background-image: url('https://images.unsplash.com/photo-1587985064135-0366536eab42?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80')"></div>
            <div class="room-content">
                <h3>Executive Suite</h3>
                <p>Luxurious suite with separate living area, premium amenities, and balcony.</p>
                <div class="room-price">
                    <span class="price">$349/night</span>
                    <a href="register.php" class="book-btn">Book Now</a>
                </div>
            </div>
        </div>
        <div class="room-card">
            <div class="room-image" style="background-image: url('https://images.unsplash.com/photo-1566665797739-1674de7a421a?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80')"></div>
            <div class="room-content">
                <h3>Presidential Suite</h3>
                <p>Ultimate luxury with panoramic views, private dining, and butler service.</p>
                <div class="room-price">
                    <span class="price">$599/night</span>
                    <a href="register.php" class="book-btn">Book Now</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta-section">
    <h2>Ready for an Unforgettable Experience?</h2>
    <p>Book your stay today and discover why we're the preferred choice for discerning travelers.</p>
    <div class="cta-buttons">
        <button class="cta-button" onclick="window.location.href='register.php'">Book Now</button>
        <button class="cta-button secondary" onclick="window.location.href='contact.php'">Contact Us</button>
    </div>
</section>

<script>
// Simple animation for scroll indicator
document.addEventListener('DOMContentLoaded', function() {
    // Scroll to features section when clicking scroll indicator
    document.querySelector('.scroll-indicator').addEventListener('click', function() {
        document.querySelector('.features').scrollIntoView({ 
            behavior: 'smooth' 
        });
    });
    
    // Add scroll animation for feature cards
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.feature-card').forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(card);
    });
});
</script>

<?php include 'footer.php'; ?>