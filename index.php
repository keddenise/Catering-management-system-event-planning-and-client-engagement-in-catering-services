<?php
session_start();

$loginError = ""; 
$signupError = ""; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'catering_db');

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Handle Sign In
    if (isset($_POST['username']) && isset($_POST['password']) && !isset($_POST['confirm_password'])) {
        $username = $conn->real_escape_string($_POST['username']);
        $password = $_POST['password'];

        $sql = "SELECT * FROM users WHERE username = '$username'";
        $result = $conn->query($sql);

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] == 'admin') {
                    echo json_encode(['redirect' => 'Admindashb.php']); 
                    exit();
                } else {
                    echo json_encode(['redirect' => 'Reservation.php']);
                    exit();
                }
            } else {
                $loginError = "Incorrect password! Please try again.";
            }
        } else {
            $loginError = "User does not exist! Please try again.";
        }
    }

    // Handle Sign Up
    if (isset($_POST['username']) && isset($_POST['password']) && isset($_POST['confirm_password'])) {
        $username = $conn->real_escape_string($_POST['username']);
        $name = $conn->real_escape_string($_POST['name']);
        $email = $conn->real_escape_string($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        $sql = "SELECT * FROM users WHERE username = '$username'";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            $signupError = "Username already exists!";
        } else {
            if ($password !== $confirm_password) {
                $signupError = "Password does not match!";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $insertSql = "INSERT INTO users (username, email, name, password) VALUES ('$username', '$email','$name', '$hashedPassword')";
                if ($conn->query($insertSql) === TRUE) {
                    echo json_encode(['success' => "Registration successful! You can now log in."]);
                    exit();
                } else {
                    $signupError = "Error occurred during registration. Please try again.";
                }
            }
        }
    }

    $conn->close();

    if ($loginError) {
        echo json_encode(['error' => $loginError]);
        exit();
    }

    if ($signupError) {
        echo json_encode(['error' => $signupError]);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delicious Bite - Your Culinary Journey</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="index.css">
</head>

<body>
    <header class="py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="logo fw-bold">Delicious Bite</div>
            <nav>
                <a href="#about" class="text-white text-decoration-none me-4">About</a>
                <a href="#features" class="text-white text-decoration-none me-4">Features</a>
                <a href="#contact" class="text-white text-decoration-none">Contact</a>
            </nav>
        </div>
    </header>

    <section class="main text-center">
        <div class="container">
            <h1 class="display-4 fw-bold mb-4">Welcome to Delicious Bite</h1>
            <p class="lead mb-5">Join us in exploring mouthwatering recipes and culinary tips from around the world.</p>
            <div class="d-flex justify-content-center gap-3">
                <button class="btn btn-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#loginModal">Sign In</button>
                <button class="btn btn-outline-primary px-4 py-2" data-bs-toggle="modal" data-bs-target="#signupModal">Sign Up</button>
            </div>
        </div>
    </section>

    <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="loginModalLabel">Sign In</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="errorMessage" class="alert alert-danger" style="display: none;"></div>
                <form method="POST" id="loginForm" onsubmit="return handleLoginFormSubmit(event)">
                    <div class="mb-3">
                        <label for="loginUsername" class="form-label">Username</label>
                        <input type="text" class="form-control" id="loginUsername" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="loginPassword" class="form-label">Password</label>
                        <input type="password" class="form-control" id="loginPassword" name="password" required>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="showLoginPassword" onclick="toggleLoginPassword()">
                        <label class="form-check-label" for="showLoginPassword">Show Password</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Sign In</button>
                </form>

                
                <p class="mt-3">Not registered yet? <a href="#" data-bs-toggle="modal" data-bs-target="#signupModal">Sign Up</a></p>
            </div>
        </div>
    </div>
</div>

    <div class="modal fade" id="signupModal" tabindex="-1" aria-labelledby="signupModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="signupModalLabel">Sign Up</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="signupErrorMessage" class="alert alert-danger" style="display: none;"></div>
                    <form method="POST" id="signupForm" onsubmit="return handleSignupFormSubmit(event)">
                    <p class="text-secondary mb-3">
    Kindly review your details carefully before signing up. Changes to your information won't be possible after registration.
</p>
                        <div class="mb-3">
                            <label for="signupUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="signupUsername" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="signupname" class="form-label">Full Name 
                                <span class="text-muted" style="font-size: 0.875em;">(LN, FN M.)</span>
                            </label>
                            <input type="text" class="form-control" id="signupname" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="signupEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="signupEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="signupPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="signupPassword" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="signupConfirmPassword" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="signupConfirmPassword" name="confirm_password" required>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="showSignupPassword" onclick="toggleSignupPassword()">
                            <label class="form-check-label" for="showSignupPassword">Show Password</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Sign Up</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    
   <!-- About Section -->
<section id="about" class="about-section py-5">
    <div class="container">
        <div class="row align-items-center mb-5">
            <!-- About Image -->
            <div class="col-lg-6 text-center">
                <img src="https://cloudkitchens.com/static/3bbb9400de0c3a2668dcf2abb8d9f499/Blog-Stock-Images-26-convert.io_.webp" class="img-fluid rounded shadow-lg" alt="Catering Event">
            </div>
            
            <!-- About Text Content -->
            <div class="col-lg-6 text-lg-start text-center mt-4 mt-lg-0">
                <h2 class="mb-4">About Us</h2>
                <p class="lead">At <span class="highlight">Delicious Bites Catering</span>, we believe every event deserves a touch of culinary excellence. From intimate gatherings to grand celebrations, we bring passion, creativity, and precision to every dish we serve.</p>
            </div>
        </div>

        <!-- Decorative Icons Section -->
        <div class="row justify-content-center g-5">
            <!-- Personalized Service -->
            <div class="col-md-4">
                <div class="about-card p-4 border rounded shadow-sm text-center position-relative">
                    <i class="bi bi-people-fill display-3 text-warning mb-4"></i>
                    <h5>Personalized Service</h5>
                    <p>We tailor our menus to your unique vision, making every event a personalized experience.</p>
                    <img src="https://media.istockphoto.com/id/1091698288/photo/catering-service-table-set-with-food-in-event.jpg?s=612x612&w=0&k=20&c=_2D5n_j1Yq3AoZ_kPkr0dGsLgtnLO7dTQPLHG-bhP2I=" class="card-bg-img">
                </div>
            </div>

            <!-- Fresh & Quality Ingredients -->
            <div class="col-md-4">
                <div class="about-card p-4 border rounded shadow-sm text-center position-relative">
                    <i class="bi bi-award-fill display-3 text-warning mb-4"></i>
                    <h5>Fresh & Quality Ingredients</h5>
                    <p>We use only the freshest, highest-quality ingredients to ensure every bite is a delight.</p>
                    <img src="https://media.istockphoto.com/id/1364257571/photo/fresh-garden-herbs-placed-on-a-wooden-table.jpg?s=612x612&w=0&k=20&c=boNYjQDNbvXjB88edm_AmuFIfCaOOGb8E7hAbFbZaiQ=" class="card-bg-img">
                </div>
            </div>

            <!-- Expertise & Experience -->
            <div class="col-md-4">
                <div class="about-card p-4 border rounded shadow-sm text-center position-relative">
                    <i class="bi bi-calendar-event-fill display-3 text-warning mb-4"></i>
                    <h5>Experienced Team</h5>
                    <p>Our experienced team takes care of every detail, so you can enjoy your event stress-free.</p>
                    <img src="https://media.istockphoto.com/id/1287784557/photo/event-planner-and-catering-at-luxury-event.jpg?s=612x612&w=0&k=20&c=r5RHv7GVnGu5WdcKLGRo_FH_qP9UM8AC_ysbvoC5HHM=" class="card-bg-img">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Events We Cater</h2>
        <p class="text-center mb-5">Whether it's a grand wedding, a fun-filled kids' party, or a professional corporate gathering, <span class="highlight">Delicious Bites Catering</span> ensures every event is a success with our exceptional service and delightful menus.</p>
        <div class="row g-4">
            <!-- Weddings Card -->
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <img src="https://www.robertcamba.com/gallery/10.jpg" class="card-img-top uniform-img" alt="Weddings">
                    <div class="card-body">
                        <h5 class="card-title">Weddings</h5>
                        <p class="card-text">Create unforgettable moments on your special day with our elegant and customized wedding catering services.</p>
                    </div>
                </div>
            </div>

            <!-- Kids' Parties Card -->
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <img src="https://i.ytimg.com/vi/Lx0GK_yZYBs/maxresdefault.jpg" class="card-img-top uniform-img" alt="Kids' Party">
                    <div class="card-body">
                        <h5 class="card-title">Kids' Parties</h5>
                        <p class="card-text">Make your child's celebration fun and memorable with kid-friendly menus and exciting treats that everyone will enjoy.</p>
                    </div>
                </div>
            </div>

            <!-- Debut Events Card -->
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <img src="https://hizonscatering.com/wp-content/uploads/2017/11/philippineweddingplanner55eventsplace03.jpg" class="card-img-top uniform-img" alt="Corporate Events">
                    <div class="card-body">
                        <h5 class="card-title">Milestone Celebration</h5>
                        <p class="card-text">Celebrate your special milestone with an unforgettable debut party. Our catering services are designed to make your 18th birthday a momentous occasion.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

    <!-- Contact Section -->
        <section id="contact" class="py-5" style="background-color: #ffecb3;">
        <div class="container">
            <h2 class="text-center mb-4 text-warning">
                <i class="bi bi-telephone-fill"></i> Contact Us: 09458147240
            </h2>
            <h2 class="text-center mb-4 text-warning">
                <i class="bi bi-envelope-fill"></i> 
                Email: <a href="mailto:deliciousbite.reservation@gmail.com" class="text-warning text-decoration-none">deliciousbite.reservation@gmail.com</a>
            </h2>
        
                <div class="social-icons mt-3 d-flex justify-content-center gap-3">
                    
                        <a href="https://www.google.com/maps/place/25V4%2BX9G+Batangas+State+University+Jose+P.+Laurel+Polytechnic+College,+Malvar,+Batangas/@14.0449448,121.1559532,15z/data=!4m6!3m5!1s0x33bd6ed9735068d7:0x97fd25b226e150e7!8m2!3d14.0449448!4d121.1559532!16s%2Fg%2F11d_889hb0" target="_blank" class="text-decoration-none text-dark">
                            <i class="bi bi-geo-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>


   
<!-- Privacy Policy Modal -->
<div class="modal fade" id="privacyPolicyModal" tabindex="-1" aria-labelledby="privacyPolicyModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="privacyPolicyModalLabel">Privacy Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>
                    At Delicious Bites, we respect your privacy and are committed to protecting your personal information.
                    This Privacy Policy explains how we collect, use, and protect your data.
                </p>
                
                <h5>Data Collection</h5>
                <p>
                    We collect personal data such as your name, email address, phone number, and event details when you 
                    make a reservation or interact with our website.
                </p>

                <h5>Data Usage</h5>
                <p>
                    Your data is used to process reservations, communicate with you about your bookings, and improve 
                    our services.
                </p>

                <h5>Data Protection</h5>
                <p>
                    We use industry-standard security measures to protect your personal data and ensure it is stored safely.
                </p>

                <h5>Third Parties</h5>
                <p>
                    We may share your data with trusted third parties to complete your 
                    reservations. We will never sell your personal information to third parties.
                </p>

                <h5>Your Rights</h5>
                <p>
                    You have the right to request  for deletion of your personal information from our system. If you have any questions 
                    about your data or wish to exercise your rights, please contact us.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- New Terms and Conditions Modal -->
<div class="modal fade" id="termsAndConditionsModal" tabindex="-1" aria-labelledby="termsAndConditionsModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsAndConditionsModalLabel">Terms and Conditions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>
                    Please ensure all information entered is accurate. Any changes to the reservation must be 
                    communicated at least 7 days before the event date.
                </p>
                
                <h5>Cancellation Policy</h5>
                <p>
                    Cancellations must be made at least 7 days in advance. Cancellations 
                    made after this period may incur penalties.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<footer class="py-4">
    <div class="container d-flex justify-content-between align-items-center">
        <p class="text-white mb-0">&copy; 2024 Delicious Bites</p>
        <nav>
            <a href="#" class="text-white text-decoration-none me-3" data-bs-toggle="modal" data-bs-target="#termsAndConditionsModal">Terms & Conditions</a>
            <a href="#" class="text-white text-decoration-none" data-bs-toggle="modal" data-bs-target="#privacyPolicyModal">Privacy Policy</a>
        </nav>
    </div>
</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleLoginPassword() {
            const passwordField = document.getElementById('loginPassword');
            const showPasswordCheckbox = document.getElementById('showLoginPassword');
            passwordField.type = showPasswordCheckbox.checked ? 'text' : 'password';
        }

        function toggleSignupPassword() {
            const passwordField = document.getElementById('signupPassword');
            const confirmPasswordField = document.getElementById('signupConfirmPassword');
            const showPasswordCheckbox = document.getElementById('showSignupPassword');
            passwordField.type = confirmPasswordField.type = showPasswordCheckbox.checked ? 'text' : 'password';
        }

        function handleLoginFormSubmit(event) {
            event.preventDefault();

            const formData = new FormData(document.getElementById('loginForm'));
            const errorMessage = document.getElementById('errorMessage');

            fetch('', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data.error) {
                        errorMessage.style.display = 'block';
                        errorMessage.textContent = data.error;
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function handleSignupFormSubmit(event) {
            event.preventDefault();

            const formData = new FormData(document.getElementById('signupForm'));
            const errorMessage = document.getElementById('signupErrorMessage');
            const successMessage = document.createElement('div');
            successMessage.className = 'alert alert-success mt-3';
            successMessage.style.display = 'none';

            // Remove any previous success message
            const existingSuccessMessage = document.querySelector('.alert-success');
            if (existingSuccessMessage) {
                existingSuccessMessage.remove();
            }

            document.querySelector('#signupModal .modal-body').appendChild(successMessage);

            fetch('', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        successMessage.style.display = 'block';
                        successMessage.textContent = data.success;
                        errorMessage.style.display = 'none';
                    } else if (data.error) {
                        errorMessage.style.display = 'block';
                        errorMessage.textContent = data.error;
                        successMessage.style.display = 'none';
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Restrict numeric input in 'Full Name' field
document.getElementById('signupname').addEventListener('input', function(e) {
    this.value = this.value.replace(/[0-9]/g, '');
});
    </script>
</body>

</html>
