<?php
require_once "includes/functions.php";
$pageTitle = "About SkyWay";
include "includes/header.php";
?>
<section class="page-banner page-banner-image">
    <div class="banner-image"><img src="assets/images/hero-airplane.jpg" alt="Travel essentials ready for a journey"></div>
    <div class="container banner-content"><span class="eyebrow">The story behind the trip</span><h1>Travel planning should feel simple.</h1><p>Meet SkyWay: a flight-booking learning project designed around clarity, useful details and a smoother journey.</p></div>
</section>
<section class="section">
    <div class="container about-grid">
        <div class="about-photo"><img src="assets/images/rome.jpg" alt="Airplane flying over a scenic coastline" loading="lazy"></div>
        <div class="about-copy"><span class="eyebrow eyebrow-dark">Our idea</span><h2>Make every step easier to understand.</h2><p>SkyWay is a college project that demonstrates a complete flight-booking flow using PHP Native, MySQL and procedural MySQLi. The experience brings flight search, passenger information, demo checkout and booking follow-up together.</p><p>We focus on clear route information, transparent sample fares and a straightforward interface that works across desktop and mobile screens.</p><a class="btn" href="index.php">Explore flights <span>→</span></a></div>
    </div>
</section>
<section class="section about-values">
    <div class="container"><div class="section-head"><div><span class="eyebrow eyebrow-dark">What matters here</span><h2>Built around the traveler</h2><p>Useful details first, without making the process feel complicated.</p></div></div>
        <div class="feature-grid">
            <article class="feature-card"><span class="feature-icon">⌕</span><h3>Clear discovery</h3><p>Search by airport, date and passenger count, then compare the available schedule.</p></article>
            <article class="feature-card"><span class="feature-icon">▤</span><h3>One trip view</h3><p>Keep passenger details, booking references and ticket status together.</p></article>
            <article class="feature-card"><span class="feature-icon">♡</span><h3>Human support</h3><p>Questions and feedback can be sent through the contact form.</p></article>
        </div>
    </div>
</section>
<section class="section"><div class="container about-disclaimer"><strong>A note about this project</strong><p>SkyWay is a demonstration system. Flight records and fares are sample data, and payment options simulate a result only. No real flight ticket is issued and no real payment is processed.</p><a class="text-link" href="contact.php">Send us a message →</a></div></section>
<?php include "includes/footer.php"; ?>
