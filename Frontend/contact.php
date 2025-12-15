<?php
$pageTitle = "Contact";
include 'header.php';
?>

<style>
    .contact-section {
      text-align: center;
      padding: 40px;
      margin-top: 80px; /* Added margin to prevent header overlap */
    }
    .contact-section h2 {
      color: #0077b6;
      margin-bottom: 10px;
      font-size: 2.5rem;
    }
    .contact-section > p {
      font-size: 1.2rem;
      color: #666;
      margin-bottom: 20px;
    }
    .cards {
      display: flex;
      justify-content: center;
      gap: 25px;
      flex-wrap: wrap;
      margin-top: 35px;
    }
    .card {
      background: #fff;
      padding: 25px;
      width: 320px;
      height: 220px;
      border-radius: 12px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      transition: transform 0.2s ease-in-out;
      border-top: 4px solid #0077b6;
    }
    .card:hover {
      transform: translateY(-5px);
    }
    .card h3 {
      margin: 10px 0;
      color: #0077b6;
      font-size: 1.4rem;
    }
    .card p {
      margin: 8px 0;
      color: #444;
      font-size: 1rem;
    }
    .social-icons {
      margin-top: 15px;
    }
    .social-icons a {
      text-decoration: none;
      margin: 0 8px;
      font-size: 24px;
      color: #0077b6;
      transition: color 0.3s ease;
    }
    .social-icons a:hover {
      color: #ff6b6b;
    }
    .faq-section {
      margin-top: 40px;
      background: white;
      padding: 3rem;
      border-radius: 10px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      max-width: 1200px;
      margin-left: auto;
      margin-right: auto;
    }
    .faq-section h2{
      text-align: center;
      color: #0077b6;
      margin-bottom: 2rem;
      font-size: 2.2rem;
    }
    .faq-grid{
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
    }
    .faq-item h4{
      color: #0077b6;
      margin-bottom: 0.5rem;
      font-size: 1.2rem;
    }
    .faq-item p {
      line-height: 1.6;
      color: #555;
      font-size: 1rem;
    }
    .contact-info {
      background: #0077b6;
      color: white;
      padding: 30px;
      border-radius: 10px;
      margin-top: 30px;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
      text-align: center;
    }
    .contact-info h3 {
      margin-bottom: 15px;
      font-size: 1.5rem;
    }
    .contact-info p {
      margin: 10px 0;
      font-size: 1.1rem;
    }
    .contact-info i {
      margin-right: 10px;
      width: 20px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .contact-section {
        padding: 20px;
        margin-top: 70px;
      }
      .cards {
        gap: 15px;
      }
      .card {
        width: 100%;
        max-width: 350px;
        height: auto;
        min-height: 200px;
      }
      .faq-section {
        padding: 2rem 1rem;
        margin: 20px 10px;
      }
      .faq-grid {
        grid-template-columns: 1fr;
      }
    }
</style>

<div class="contact-section">
    <h2>Contact Our Team</h2>
    <p>Get in touch with our hotel management team</p>
    <div class="cards">
      <div class="card">
        <h3>Pooja Tharu Chaudhary</h3>
        <p><i class="fa-solid fa-envelope"></i> pooja@paradise.com</p>
        <p><i class="fa-solid fa-phone-volume"></i> +977-9841234567</p>
        <div class="social-icons">
            <a href="#"><i class="fa-brands fa-github"></i></a>
            <a href="#"><i class="fa-brands fa-facebook"></i></a>
            <a href="#"><i class="fa-brands fa-instagram"></i></a>
        </div>
      </div>
      <div class="card">
        <h3>Yunil Pulami</h3>
        <p><i class="fa-solid fa-envelope"></i> yunil@paradise.com</p>
        <p><i class="fa-solid fa-phone-volume"></i> +977-9856789012</p>
        <div class="social-icons">
            <a href="#"><i class="fa-brands fa-github"></i></a>
            <a href="#"><i class="fa-brands fa-facebook"></i></a>
            <a href="#"><i class="fa-brands fa-instagram"></i></a>
        </div>
      </div>
    </div>
   
    <div class="contact-info">
      <h3><i class="fa-solid fa-hotel"></i> Paradise Hotel</h3>
      <p><i class="fa-solid fa-location-dot"></i> Kathmandu, Nepal</p>
      <p><i class="fa-solid fa-phone"></i> +977-1-4567890</p>
      <p><i class="fa-solid fa-envelope"></i> info@paradise.com</p>
    </div>
  </div>

  <!-- Frequently Asked Questions -->
   <section class="faq-section">
    <h2>Frequently Asked Questions</h2>
        <div class="faq-grid">
            <div class="faq-item">
                <h4>What are your check-in/check-out times?</h4>
                <p>Check-in: 2:00 PM, Check-out: 12:00 PM. Early check-in/late check-out available on request.</p>
            </div>
            <div class="faq-item">
                <h4>Do you have parking facility?</h4>
                <p>Yes, we provide free secured parking for all our guests. Ample space available.</p>
            </div>
            <div class="faq-item">
                <h4>Can I book event halls?</h4>
                <p>Yes, we have event halls for meetings, parties and weddings. Contact for booking.</p>
            </div>
            <div class="faq-item">
                <h4>What room types available?</h4>
                <p>We offer Standard, Deluxe and Suite rooms. All with modern amenities.</p>
            </div>
             <div class="faq-item">
                <h4>Are pets allowed in the hotel?</h4>
                <p>We welcome pets in designated rooms. Additional charges and prior notification are required for pet accommodation.</p>
            </div>
            <div class="faq-item">
                <h4>What dining options are available?</h4>
                <p>We have 3 restaurants offering international cuisine, a coffee shop, and 24-hour room service for your dining pleasure.</p>
            </div>
        </div>
    </section>

<?php include 'footer.php'; ?>