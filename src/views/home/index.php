<?php
// Shakisha aho ifoto ya background iherereye muri public/images/
$bgImageUrl = 'images/car-wash.jpg';
$publicDir  = __DIR__ . '/../../../public/';
foreach (['images/car-wash.jpg', 'images/car-wash.jpg', 'images/car-wash-bg.jpeg'] as $candidate) {
    if (file_exists($publicDir . $candidate)) {
        $bgImageUrl = str_replace(' ', '%20', $candidate);
        break;
    }
}
?>

<div style="
    background-image: linear-gradient(180deg, rgba(9, 39, 61, 0.72) 0%, rgba(9, 39, 61, 0.60) 50%, rgba(9, 39, 61, 0.82) 100%), url('<?= htmlspecialchars($bgImageUrl) ?>');
    background-size: cover;
    background-position: center center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    width: 100%;
">

    <!-- 1. HERO SECTION -->
    <section class="hero-section" style="background: transparent; padding: 54px 0 40px;">
        <div class="container hero-grid">
            <div class="hero-copy">
                <span class="hero-pill">Premium Monthly Car Care • Rwanda</span>
                <h1>Keep Your Vehicle Spotless Every Week Without the Queue</h1>
                <p>
                    Subscribe once a month, register your vehicle plate number, upload your car photo,
                    and track every wash digitally with transparent pricing and admin-verified care.
                </p>
                <div class="hero-actions">
                    <?php if (Auth::check()): ?>
                        <?php $dashRoute = Auth::isAdmin() ? 'admin-dashboard' : 'customer-dashboard'; ?>
                        <a href="index.php?route=<?= $dashRoute ?>" class="btn btn-primary hero-btn">Go to My Dashboard</a>
                    <?php else: ?>
                        <a href="index.php?route=register" class="btn btn-primary hero-btn">Register Now</a>
                        <a href="index.php?route=login" class="btn btn-outline-light hero-btn">Login</a>
                    <?php endif; ?>
                </div>
                <div class="hero-stats">
                    <div><strong>100%</strong><span>Digital Wash Tracking</span></div>
                    <div><strong>30-Day</strong><span>Locked Plan Pricing</span></div>
                    <div><strong>4–20</strong><span>Washes Per Month</span></div>
                </div>
            </div>

            <div class="hero-showcase">
                <div class="showcase-card" style="background: transparent; border-radius: 10px; overflow: hidden; height: 300px; width: 100%;">
                    <img src="<?= htmlspecialchars($bgImageUrl) ?>" alt="SparkleRide Car Wash" style="width: 100%; height: 100%; object-fit: cover; object-position: center; display: block;">
                </div>
            </div>
        </div>
    </section>

    <!-- 2. FEATURED HIGHLIGHTS -->
    <section class="home-section" style="background: rgba(9, 39, 61, 0.28);">
        <div class="container">
            <div class="section-heading">
                <h2 style="color: #ffffff;">Featured Platform Highlights</h2>
                <p style="color: #e2e8f0;">Everything built to make monthly vehicle care fast, fair, and transparent.</p>
            </div>

            <div class="grid-cards">
                <article class="card feature-box" style="background: rgba(255, 255, 255, 0.94);">
                    <div class="feature-icon">01</div>
                    <h3>One-Vehicle Monthly Protection</h3>
                    <p>Each registered plate number is protected against duplicate active subscriptions until its current cycle or wash quota finishes.</p>
                </article>

                <article class="card feature-box" style="background: rgba(255, 255, 255, 0.94);">
                    <div class="feature-icon">02</div>
                    <h3>Price-Lock &amp; Custom Discounts</h3>
                    <p>Your subscribed rate stays locked for your entire 30-day cycle even if catalog rates change, with admin-approved discounts.</p>
                </article>

                <article class="card feature-box" style="background: rgba(255, 255, 255, 0.94);">
                    <div class="feature-icon">03</div>
                    <h3>Real-Time Wash Countdown</h3>
                    <p>Monitor remaining washes after every bay visit—automatically expiring once all monthly washes are used so you can renew cleanly.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- 3. FEATURED MONTHLY PLANS -->
    <section id="featured-plans" class="home-section" style="background: rgba(9, 39, 61, 0.42);">
        <div class="container">
            <div class="section-heading">
                <h2 style="color: #ffffff;">Featured Monthly Subscription Plans</h2>
                <p style="color: #e2e8f0;">Register or log in to subscribe your vehicle to any plan below.</p>
            </div>

            <div class="table-responsive card" style="background: rgba(255, 255, 255, 0.95);">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Plan Name</th>
                            <th>Monthly Price</th>
                            <th>Washes / Month</th>
                            <th>Cycle Duration</th>
                            <th>Get Started</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($plans)): ?>
                            <tr><td colspan="5">Plans will appear here once configured by Company Admin.</td></tr>
                        <?php else: ?>
                            <?php foreach ($plans as $p): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                    <td><strong><?= number_format((float) $p['price'], 0) ?> RWF</strong></td>
                                    <td><?= (int) $p['washes_per_month'] ?> washes</td>
                                    <td>30 Days</td>
                                    <td>
                                        <?php if (Auth::check()): ?>
                                            <a href="index.php?route=customer-dashboard&subscribe_plan=<?= (int) $p['plan_id'] ?>#subscribe-form-box" class="btn btn-primary btn-small">Subscribe Now</a>
                                        <?php else: ?>
                                            <a href="index.php?route=register" class="btn btn-primary btn-small">Register</a>
                                            <a href="index.php?route=login" class="btn btn-secondary btn-small">Login</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- 4. ABOUT US -->
    <section id="about-us" class="home-section" style="background: rgba(9, 39, 61, 0.28);">
        <div class="container about-grid">
            <div class="card" style="background: rgba(255, 255, 255, 0.94);">
                <h2>About Us — SparkleRide CarWash</h2>
                <p style="margin-bottom: 10px;">
                    <strong>SparkleRide CarWash</strong> is a modern subscription-based vehicle care platform built for drivers, families, and fleet owners who value consistent cleanliness and predictable monthly budgeting.
                </p>
                <p style="margin-bottom: 10px;">
                    Instead of paying per visit or losing paper wash tickets, customers register their vehicle once, upload a verification photo, and manage their wash balance online from any phone or computer.
                </p>
                <p class="muted">
                    Operating Hours: Monday – Sunday, 7:30 AM – 7:00 PM • Support: support@sparkleride.rw
                </p>
            </div>

            <div class="card highlight-card" style="background: rgba(255, 255, 255, 0.94);">
                <h3>How It Works in 3 Steps</h3>
                <ol class="steps-list">
                    <li><strong>Create an Account:</strong> Click <em>Register</em> or <em>Login</em> to access your customer portal.</li>
                    <li><strong>Pick a Plan &amp; Upload Car Photo:</strong> Enter your unique plate number, model, contact details, and vehicle photo.</li>
                    <li><strong>Wash &amp; Track:</strong> Once confirmed by our admin team, redeem your washes and track your balance in real time.</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- 5. TERMS & CONDITIONS + SECURITY & PRIVACY -->
    <section id="legal-section" class="home-section" style="background: rgba(9, 39, 61, 0.45);">
        <div class="container legal-grid">
            <article id="terms-conditions" class="card" style="background: rgba(255, 255, 255, 0.94);">
                <h2>Terms &amp; Conditions</h2>
                <ul class="legal-list">
                    <li><strong>Monthly Validity:</strong> Each subscription runs for 30 calendar days from the selected start date or until all allocated monthly washes reach zero, whichever comes first.</li>
                    <li><strong>Single Vehicle Rule:</strong> A plate number may hold only one ongoing (pending or confirmed) subscription at a time.</li>
                    <li><strong>Admin Verification:</strong> New subscriptions start as <em>Pending</em> and become active upon vehicle photo and plate verification by Company Admin.</li>
                    <li><strong>Price Protection:</strong> Subscribed rates remain locked for the active period; promotional discounts apply only upon approved customer request.</li>
                </ul>
            </article>

            <article id="security-privacy" class="card" style="background: rgba(255, 255, 255, 0.94);">
                <h2>Security &amp; Privacy</h2>
                <ul class="legal-list">
                    <li><strong>Encrypted Authentication:</strong> All user passwords are hashed using strong industry-standard PHP password hashing (bcrypt/Argon2) and are never stored in plain text.</li>
                    <li><strong>CSRF &amp; SQL Injection Defense:</strong> Every form submission is protected by session-bound CSRF tokens and prepared PDO SQL statements.</li>
                    <li><strong>Data Confidentiality:</strong> Customer emails, phone numbers, addresses, and vehicle photos are used strictly for subscription verification and service delivery—never sold to third parties.</li>
                    <li><strong>Role-Based Access Control:</strong> Strict separation ensures customers manage only their own vehicles while administrative controls remain restricted to authorized staff.</li>
                </ul>
            </article>
        </div>
    </section>

</div>