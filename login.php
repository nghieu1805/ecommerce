<?php
include_once 'config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to profile
if (isset($_SESSION['user_id'])) {
    header("Location: user-profile.php");
    exit();
}

$error = '';
$email_value = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']) ? 1 : 0;

    // Validation
    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password';
    } else {
        $email_value = htmlspecialchars($email);
        
        // Check user in database
        $stmt = $dbconnection->prepare("SELECT id, password, first_name, last_name, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Password correct - set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $email;
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['role'] = $user['role'];

                // Handle remember me
                if ($remember_me) {
                    setcookie('user_email', $email, time() + (86400 * 30), '/'); // 30 days
                }

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin/index.php");
                } else {
                    header("Location: user-profile.php");
                }
                exit();
            } else {
                $error = 'Email or password is incorrect';
            }
        } else {
            $error = 'Email or password is incorrect';
        }
        $stmt->close();
    }
}

// Check for remember me cookie
if (isset($_COOKIE['user_email'])) {
    $email_value = htmlspecialchars($_COOKIE['user_email']);
}
?>
<?php include_once 'header.php'; ?>

    <!--------------- login-section --------------->
    <section class="login footer-padding">
        <div class="container">
            <div class="login-section">
                <div class="review-form">
                    <h5 class="comment-title">Login</h5>
                    
                    <?php if (!empty($_SESSION['checkout_error'])): ?>
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($_SESSION['checkout_error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php unset($_SESSION['checkout_error']); ?>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <div class="review-inner-form">
                            <div class="review-form-name">
                                <label for="email" class="form-label">Email Address*</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="Email" value="<?php echo $email_value; ?>" required>
                            </div>
                            <div class="review-form-name">
                                <label for="password" class="form-label">Password*</label>
                                <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                            </div>
                            <div class="review-form-name checkbox">
                                <div class="checkbox-item">
                                    <input type="checkbox" id="remember_me" name="remember_me" value="1">
                                    <label for="remember_me" class="address" style="margin-left: 10px;">
                                        Remember me
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="login-btn text-center">
                            <button type="submit" class="shop-btn" style="border: none; cursor: pointer;">Login</button>
                            <span class="shop-account">Don't have an account? <a href="create-account.php">Sign Up Free</a></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <!--------------- login-section-end ----------------->

<?php include_once 'footer.php'; ?>