
<?php
include_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']) ? 1 : 0;

    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($address) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Password and confirm password do not match';
    } elseif (!$agree_terms) {
        $error = 'You must agree to the terms of service';
    } else {
        // Check if email already exists
        $stmt = $dbconnection->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'This email is already registered';
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            $insert_stmt = $dbconnection->prepare("INSERT INTO users (first_name, last_name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, ?, 'user')");
            $insert_stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $address, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $success = 'Account created successfully! You can now log in.';
                // Clear form
                $first_name = $last_name = $email = $phone = $address = $password = $confirm_password = '';
            } else {
                $error = 'Error creating account. Please try again.';
            }
            $insert_stmt->close();
        }
        $stmt->close();
    }
}
?>
<?php include_once 'header.php'; ?>

    <!--------------- login-section--------------->
    <section class="login account footer-padding">
        <div class="container">
            <div class="login-section account-section">
                <div class="review-form">
                    <h5 class="comment-title">Create Account</h5>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="create-account.php">
                        <div class="account-inner-form">
                            <div class="review-form-name">
                                <label for="first_name" class="form-label">First Name*</label>
                                <input type="text" id="first_name" name="first_name" class="form-control" placeholder="First Name" value="<?php echo htmlspecialchars($first_name ?? ''); ?>">
                            </div>
                            <div class="review-form-name">
                                <label for="last_name" class="form-label">Last Name*</label>
                                <input type="text" id="last_name" name="last_name" class="form-control" placeholder="Last Name" value="<?php echo htmlspecialchars($last_name ?? ''); ?>">
                            </div>
                        </div>
                        <div class="account-inner-form">
                            <div class="review-form-name">
                                <label for="email" class="form-label">Email*</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="user@gmail.com" value="<?php echo htmlspecialchars($email ?? ''); ?>">
                            </div>
                            <div class="review-form-name">
                                <label for="phone" class="form-label">Phone*</label>
                                <input type="tel" id="phone" name="phone" class="form-control" placeholder="+880388**0899" value="<?php echo htmlspecialchars($phone ?? ''); ?>">
                            </div>
                        </div>
                        <div class="review-form-name address-form">
                            <label for="address" class="form-label">Address*</label>
                            <input type="text" id="address" name="address" class="form-control" placeholder="Enter your address" value="<?php echo htmlspecialchars($address ?? ''); ?>">
                        </div>
                        <div class="account-inner-form">
                            <div class="review-form-name">
                                <label for="password" class="form-label">Password*</label>
                                <input type="password" id="password" name="password" class="form-control" placeholder="Password">
                            </div>
                            <div class="review-form-name">
                                <label for="confirm_password" class="form-label">Confirm Password*</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm Password">
                            </div>
                        </div>

                        <div class="review-form-name checkbox">
                            <div class="checkbox-item">
                                <input type="checkbox" id="agree_terms" name="agree_terms" value="1" <?php echo isset($agree_terms) && $agree_terms ? 'checked' : ''; ?>>
                                <label for="agree_terms" class="remember" style="margin-left: 10px;">
                                    I agree to the terms of service
                                </label>
                            </div>
                        </div>
                        <div class="login-btn text-center">
                            <button type="submit" class="shop-btn" style="border: none; cursor: pointer;">Create Account</button>
                            <span class="shop-account">Already have an account? <a href="login.php">Login</a></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <!--------------- login-section-end ----------------->

<?php include_once 'footer.php'; ?>
