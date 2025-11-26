<?php
session_start();
require_once 'includes/config.php';
$page_title = 'Register as Receiver - Blood Bank';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and process form data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $blood_group = $_POST['blood_group'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $contact_number = trim($_POST['contact_number'] ?? '');
    $hospital_name = trim($_POST['hospital_name'] ?? '');
    $doctor_name = trim($_POST['doctor_name'] ?? '');
    $required_date = $_POST['required_date'] ?? '';
    $units_required = (int)($_POST['units_required'] ?? 1);
    $medical_condition = trim($_POST['medical_condition'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');

    // Validation (similar to donor registration with receiver-specific fields)
    if (empty($username) || strlen($username) < 4) {
        $errors[] = 'Username must be at least 4 characters long';
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }

    if (empty($full_name)) {
        $errors[] = 'Full name is required';
    }

    if (empty($blood_group) || !in_array($blood_group, ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])) {
        $errors[] = 'Valid blood group is required';
    }

    if (empty($hospital_name)) {
        $errors[] = 'Hospital name is required';
    }

    if (empty($doctor_name)) {
        $errors[] = "Doctor's name is required";
    }

    if (empty($required_date) || strtotime($required_date) < strtotime('today')) {
        $errors[] = 'Valid required date is required';
    }

    if ($units_required < 1) {
        $errors[] = 'At least 1 unit is required';
    }

    // Check if username or email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $errors[] = 'Username or email already exists';
    }
    $stmt->close();

    // If no errors, proceed with registration
    if (empty($errors)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert into users table
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $user_type = 'receiver';
            
            $stmt = $conn->prepare("INSERT INTO users (username, password, email, user_type) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $hashed_password, $email, $user_type);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();
            
            // Insert into receivers table
            $stmt = $conn->prepare("INSERT INTO receivers (user_id, full_name, blood_group, gender, date_of_birth, contact_number, hospital_name, doctor_name, required_date, units_required, medical_condition, address, city, state, postal_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssssisssss", $user_id, $full_name, $blood_group, $gender, $date_of_birth, $contact_number, $hospital_name, $doctor_name, $required_date, $units_required, $medical_condition, $address, $city, $state, $postal_code);
            $stmt->execute();
            $receiver_id = $conn->insert_id;
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['user_type'] = 'receiver';
            
            // Redirect to receiver dashboard
            header('Location: receiver/dashboard.php');
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = 'Registration failed. Please try again.';
            error_log('Receiver registration error: ' . $e->getMessage());
        }
    }
}
?>

<!-- HTML form similar to donor registration but with receiver-specific fields -->
<!-- This is a simplified version - in a real application, you'd want to include all the same validation and UI elements as the donor form -->

<!-- [Previous HTML structure similar to donor registration] -->

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Register as a Blood Receiver</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="needs-validation" novalidate>
                        <!-- Account Information Section -->
                        <h5 class="mb-4">Account Information</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <div class="invalid-feedback">Please choose a username (min 4 characters).</div>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" required>
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required minlength="8">
                                <div id="password-strength" class="form-text"></div>
                                <div class="invalid-feedback">Password must be at least 8 characters long.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <div class="invalid-feedback">Passwords must match.</div>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h5 class="mb-4">Patient Information</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label">Patient's Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                                <div class="invalid-feedback">Please enter patient's full name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="blood_group" class="form-label">Required Blood Group <span class="text-danger">*</span></label>
                                <select class="form-select" id="blood_group" name="blood_group" required>
                                    <option value="" disabled selected>Select Blood Group</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                                <div class="invalid-feedback">Please select required blood group.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
                                <select class="form-select" id="gender" name="gender" required>
                                    <option value="" disabled selected>Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div class="invalid-feedback">Please select gender.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="date_of_birth" class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" required>
                                <div class="invalid-feedback">Please enter date of birth.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="contact_number" class="form-label">Contact Number <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="contact_number" name="contact_number" pattern="[0-9]{10}" required>
                                <div class="invalid-feedback">Please enter a valid 10-digit phone number.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="hospital_name" class="form-label">Hospital Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="hospital_name" name="hospital_name" required>
                                <div class="invalid-feedback">Please enter hospital name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="doctor_name" class="form-label">Doctor's Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="doctor_name" name="doctor_name" required>
                                <div class="invalid-feedback">Please enter doctor's name.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="required_date" class="form-label">Required By Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="required_date" name="required_date" min="<?php echo date('Y-m-d'); ?>" required>
                                <div class="invalid-feedback">Please select a future date.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="units_required" class="form-label">Units Required <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="units_required" name="units_required" min="1" value="1" required>
                                <div class="invalid-feedback">Please enter at least 1 unit.</div>
                            </div>
                            <div class="col-12">
                                <label for="medical_condition" class="form-label">Medical Condition <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="medical_condition" name="medical_condition" rows="2" required></textarea>
                                <div class="invalid-feedback">Please describe the medical condition.</div>
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Hospital/Patient Address <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="address" name="address" rows="2" required></textarea>
                                <div class="invalid-feedback">Please enter the address.</div>
                            </div>
                            <div class="col-md-4">
                                <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="city" name="city" required>
                                <div class="invalid-feedback">Please enter city.</div>
                            </div>
                            <div class="col-md-4">
                                <label for="state" class="form-label">State <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="state" name="state" required>
                                <div class="invalid-feedback">Please enter state.</div>
                            </div>
                            <div class="col-md-4">
                                <label for="postal_code" class="form-label">Postal Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="postal_code" name="postal_code" pattern="[0-9]{6}" required>
                                <div class="invalid-feedback">Please enter a valid 6-digit postal code.</div>
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the <a href="terms.php" target="_blank">Terms and Conditions</a> and <a href="privacy.php" target="_blank">Privacy Policy</a> <span class="text-danger">*</span>
                            </label>
                            <div class="invalid-feedback">You must agree to the terms and conditions.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Register as Receiver</button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include the same JavaScript validation as in donor registration -->
<script>
// Client-side form validation
(function () {
    'use strict';
    
    // Fetch all the forms we want to apply custom Bootstrap validation styles to
    var forms = document.querySelectorAll('.needs-validation');
    
    // Loop over them and prevent submission
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            // Check if passwords match
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (password && confirmPassword && password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity("Passwords do not match");
            } else if (confirmPassword) {
                confirmPassword.setCustomValidity("");
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // Set minimum date for required date field
    const requiredDateInput = document.getElementById('required_date');
    if (requiredDateInput) {
        const today = new Date().toISOString().split('T')[0];
        requiredDateInput.setAttribute('min', today);
    }
    
    // Password strength indicator (same as in donor registration)
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Check length
            if (password.length >= 8) strength++;
            
            // Check for lowercase letters
            if (/[a-z]/.test(password)) strength++;
            
            // Check for uppercase letters
            if (/[A-Z]/.test(password)) strength++;
            
            // Check for numbers
            if (/[0-9]/.test(password)) strength++;
            
            // Check for special characters
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Update strength indicator
            const strengthText = document.getElementById('password-strength');
            if (strengthText) {
                let strengthLabel = '';
                let strengthClass = '';
                
                switch(strength) {
                    case 0:
                    case 1:
                        strengthLabel = 'Very Weak';
                        strengthClass = 'text-danger';
                        break;
                    case 2:
                        strengthLabel = 'Weak';
                        strengthClass = 'text-warning';
                        break;
                    case 3:
                        strengthLabel = 'Moderate';
                        strengthClass = 'text-info';
                        break;
                    case 4:
                        strengthLabel = 'Strong';
                        strengthClass = 'text-primary';
                        break;
                    case 5:
                        strengthLabel = 'Very Strong';
                        strengthClass = 'text-success';
                        break;
                }
                
                strengthText.textContent = `Strength: ${strengthLabel}`;
                strengthText.className = `form-text ${strengthClass} fw-bold`;
            }
        });
    }
})();
</script>

<?php include 'includes/footer.php'; ?>
