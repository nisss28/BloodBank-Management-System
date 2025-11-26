<?php
session_start();
require_once 'includes/config.php';
$page_title = 'Home - Blood Bank Management System';
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero-section text-center text-white py-5" style="background: linear-gradient(rgba(220, 53, 69, 0.9), rgba(220, 53, 69, 0.9)), url('assets/images/hero-bg.jpg') no-repeat center center/cover; padding: 100px 0;">
    <div class="container">
        <h1 class="display-4 fw-bold mb-4">Donate Blood, Save Lives</h1>
        <p class="lead mb-5">Join our community of blood donors and help save lives today. Your single donation can save up to 3 lives.</p>
        <div class="d-flex justify-content-center gap-3">
            <a href="donate.php" class="btn btn-light btn-lg px-4">Donate Blood</a>
            <a href="request.php" class="btn btn-outline-light btn-lg px-4">Request Blood</a>
        </div>
    </div>
</section>

<!-- Blood Donation Process -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">How It Works</h2>
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="p-4 border rounded h-100">
                    <div class="icon-wrapper bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-user-plus fa-2x"></i>
                    </div>
                    <h4>1. Register</h4>
                    <p>Create an account as a donor or receiver to get started.</p>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="p-4 border rounded h-100">
                    <div class="icon-wrapper bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-search fa-2x"></i>
                    </div>
                    <h4>2. Find a Match</h4>
                    <p>Search for blood donors or blood banks near your location.</p>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="p-4 border rounded h-100">
                    <div class="icon-wrapper bg-danger bg-opacity-10 text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="fas fa-heartbeat fa-2x"></i>
                    </div>
                    <h4>3. Save Lives</h4>
                    <p>Donate blood or receive the blood you need to save lives.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Blood Donation Requirements -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h2 class="mb-4">Who Can Donate Blood?</h2>
                <p>To donate blood, you need to meet the following requirements:</p>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Age between 18 and 65 years</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Weight at least 50 kg (110 lbs)</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Good health condition</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> No tattoos or piercings in the last 6 months</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> No major surgery in the last 6 months</li>
                    <li class="mb-2"><i class="fas fa-check text-success me-2"></i> Not pregnant or breastfeeding</li>
                </ul>
                <a href="donate.php" class="btn btn-danger mt-3">Become a Donor</a>
            </div>
            <div class="col-lg-6">
                <img src="assets/images/donation-process.jpg" alt="Blood Donation Process" class="img-fluid rounded">
            </div>
        </div>
    </div>
</section>

<!-- Blood Types -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Blood Types</h2>
        <div class="row g-4">
            <?php
            $blood_types = [
                ['A+', 'A positive (A+)', 'Can receive A+, A-, O+, O-'],
                ['A-', 'A negative (A-)', 'Can receive A-, O-'],
                ['B+', 'B positive (B+)', 'Can receive B+, B-, O+, O-'],
                ['B-', 'B negative (B-)', 'Can receive B-, O-'],
                ['AB+', 'AB positive (AB+)', 'Can receive all blood types'],
                ['AB-', 'AB negative (AB-)', 'Can receive AB-, A-, B-, O-'],
                ['O+', 'O positive (O+)', 'Can receive O+, O-'],
                ['O-', 'O negative (O-)', 'Can only receive O-']
            ];

            foreach ($blood_types as $type) {
                echo '<div class="col-md-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <div class="blood-type bg-danger text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px; font-size: 24px; font-weight: bold;">' . $type[0] . '</div>
                            <h5 class="card-title">' . $type[1] . '</h5>
                            <p class="card-text text-muted">' . $type[2] . '</p>
                        </div>
                    </div>
                </div>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Emergency Blood Request -->
<section class="py-5 bg-danger text-white">
    <div class="container text-center">
        <h2 class="mb-4">Need Blood Urgently?</h2>
        <p class="lead mb-4">Post a blood request and get immediate help from our community of donors.</p>
        <a href="request.php" class="btn btn-light btn-lg px-4">Request Blood Now</a>
    </div>
</section>

<!-- Testimonials -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">What Donors Say</h2>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <img src="https://randomuser.me/api/portraits/women/32.jpg" class="rounded-circle mb-3" width="80" alt="Donor">
                        <h5 class="card-title">Sarah Johnson</h5>
                        <p class="text-muted">Regular Donor</p>
                        <p class="card-text">"Donating blood is one of the most rewarding experiences. Knowing that I can help save lives keeps me coming back."</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <img src="https://randomuser.me/api/portraits/men/45.jpg" class="rounded-circle mb-3" width="80" alt="Donor">
                        <h5 class="card-title">Michael Chen</h5>
                        <p class="text-muted">Blood Donor</p>
                        <p class="card-text">"The process is simple and the staff is very professional. I donate regularly because it's a small act that makes a big difference."</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <img src="https://randomuser.me/api/portraits/women/68.jpg" class="rounded-circle mb-3" width="80" alt="Recipient">
                        <h5 class="card-title">Emily Rodriguez</h5>
                        <p class="text-muted">Blood Recipient</p>
                        <p class="card-text">"I'm forever grateful to the anonymous donors who saved my life. Their selfless act gave me a second chance."</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Blood Donation Centers -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Find a Donation Center</h2>
        <div class="row">
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">City Blood Bank</h5>
                        <p class="card-text">
                            <i class="fas fa-map-marker-alt text-danger me-2"></i> 123 Health St, City Center<br>
                            <i class="fas fa-phone text-danger me-2"></i> (555) 123-4567<br>
                            <i class="fas fa-clock text-danger me-2"></i> Mon-Sat: 8:00 AM - 6:00 PM
                        </p>
                        <a href="#" class="btn btn-outline-danger">View on Map</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">Community Blood Center</h5>
                        <p class="card-text">
                            <i class="fas fa-map-marker-alt text-danger me-2"></i> 456 Donation Ave, Downtown<br>
                            <i class="fas fa-phone text-danger me-2"></i> (555) 234-5678<br>
                            <i class="fas fa-clock text-danger me-2"></i> Mon-Fri: 9:00 AM - 7:00 PM, Sat: 9:00 AM - 3:00 PM
                        </p>
                        <a href="#" class="btn btn-outline-danger">View on Map</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">General Hospital Blood Bank</h5>
                        <p class="card-text">
                            <i class="fas fa-map-marker-alt text-danger me-2"></i> 789 Medical Blvd, Health District<br>
                            <i class="fas fa-phone text-danger me-2"></i> (555) 345-6789<br>
                            <i class="fas fa-clock text-danger me-2"></i> Open 24/7
                        </p>
                        <a href="#" class="btn btn-outline-danger">View on Map</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="text-center mt-4">
            <a href="#" class="btn btn-danger">View All Centers</a>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-5 bg-primary text-white">
    <div class="container text-center">
        <h2 class="mb-4">Ready to Make a Difference?</h2>
        <p class="lead mb-4">Join thousands of donors who are saving lives every day.</p>
        <div class="d-flex justify-content-center gap-3">
            <a href="register.php?type=donor" class="btn btn-light btn-lg px-4">Become a Donor</a>
            <a href="about.php" class="btn btn-outline-light btn-lg px-4">Learn More</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
