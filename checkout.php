<?php
include_once "config.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    $_SESSION['checkout_error'] = 'Vui lòng đăng nhập để mua hàng.';
    header('Location: login.php');
    exit;
}

$errors = [];
$successMessage = $_SESSION['checkout_success'] ?? '';
unset($_SESSION['checkout_success']);

$formData = [
    'fname' => '',
    'lname' => '',
    'email' => '',
    'phone' => '',
    'country' => 'United Kingdom',
    'address' => '',
    'city' => 'London',
    'postcode' => '',
    'payment_method' => 'cash',
];

$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId > 0) {
    $stmt = mysqli_prepare($dbconnection, "SELECT first_name, last_name, email, phone, address FROM users WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result && $result->num_rows === 1) {
            $user = mysqli_fetch_assoc($result);
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $formData['fname'] = $user['first_name'] ?? '';
                $formData['lname'] = $user['last_name'] ?? '';
                $formData['email'] = $user['email'] ?? '';
                $formData['phone'] = $user['phone'] ?? '';
                $formData['address'] = $user['address'] ?? '';
            }
        }
        mysqli_stmt_close($stmt);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $defaultValue) {
        $formData[$key] = trim($_POST[$key] ?? '');
    }

    $allowedPayments = ['bank', 'cash', 'credit'];
    if (!in_array($formData['payment_method'], $allowedPayments, true)) {
        $formData['payment_method'] = 'cash';
    }
}

$cartItems = $_SESSION['cart'] ?? [];
$checkoutProducts = [];
$subtotalAmount = 0;
$shippingAmount = 0;
$totalQuantity = 0;

foreach ($cartItems as $productId => $quantity) {
    $product = get_product_by_id($productId);
    if (!$product) {
        continue;
    }

    $quantity = max(1, (int) $quantity);
    $lineTotal = $quantity * (float) $product['price'];
    $subtotalAmount += $lineTotal;
    $totalQuantity += $quantity;

    $productImage = 'assets/images/homepage-one/product-img/product-img-1.webp';
    if (!empty($product['image'])) {
        $productImage = 'assets/images/homepage-one/product-img/' . basename($product['image']);
    }

    $checkoutProducts[] = [
        'id' => (int) $productId,
        'name' => $product['product_name'],
        'category' => $product['category_name'] ?? '',
        'price' => (float) $product['price'],
        'quantity' => $quantity,
        'line_total' => $lineTotal,
        'image' => $productImage,
    ];
}

$totalAmount = $subtotalAmount + $shippingAmount;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($checkoutProducts)) {
        $errors[] = 'Gio hang dang trong.';
    }
    if ($formData['fname'] === '') {
        $errors[] = 'Vui long nhap first name.';
    }
    if ($formData['lname'] === '') {
        $errors[] = 'Vui long nhap last name.';
    }
    if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email khong hop le.';
    }
    if ($formData['phone'] === '') {
        $errors[] = 'Vui long nhap phone.';
    }
    if ($formData['country'] === '' || $formData['country'] === 'Choose...') {
        $errors[] = 'Vui long chon country.';
    }
    if ($formData['address'] === '') {
        $errors[] = 'Vui long nhap address.';
    }
    if ($formData['city'] === '' || $formData['city'] === 'Choose...') {
        $errors[] = 'Vui long chon city.';
    }
    if ($formData['postcode'] === '') {
        $errors[] = 'Vui long nhap postcode / ZIP.';
    }

    if (empty($errors)) {
        mysqli_begin_transaction($dbconnection);

        try {
            $orderCode = 'ORD' . date('YmdHis') . rand(100, 999);
            $fullAddress = $formData['address'] . ', ' . $formData['city'] . ', ' . $formData['country'] . ', ' . $formData['postcode'];
            $paymentLabels = [
                'bank' => 'Direct Bank Transfer',
                'cash' => 'Cash on Delivery',
                'credit' => 'Credit/Debit Cards or Paypal',
            ];
            $paymentLabel = $paymentLabels[$formData['payment_method']] ?? 'Cash on Delivery';
            $note = 'Customer: ' . $formData['fname'] . ' ' . $formData['lname'] . ' | Email: ' . $formData['email'];
            $vatAmount = 0;
            $orderStatus = 'Pending';

            $orderSql = "INSERT INTO orders (code, user_id, address, phone, total_quantity, note, subtotal, shipping_fee, VAT, total, payment, status, created_at, update_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $orderStmt = mysqli_prepare($dbconnection, $orderSql);
            if (!$orderStmt) {
                throw new Exception('Khong the tao don hang.');
            }

            mysqli_stmt_bind_param(
                $orderStmt,
                'sissisddddss',
                $orderCode,
                $userId,
                $fullAddress,
                $formData['phone'],
                $totalQuantity,
                $note,
                $subtotalAmount,
                $shippingAmount,
                $vatAmount,
                $totalAmount,
                $paymentLabel,
                $orderStatus
            );

            if (!mysqli_stmt_execute($orderStmt)) {
                throw new Exception('Khong the luu don hang.');
            }

            $orderId = mysqli_insert_id($dbconnection);
            mysqli_stmt_close($orderStmt);

            $detailSql = "INSERT INTO order_details (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $detailStmt = mysqli_prepare($dbconnection, $detailSql);
            if (!$detailStmt) {
                throw new Exception('Khong the tao chi tiet don hang.');
            }

            foreach ($checkoutProducts as $item) {
                $productId = $item['id'];
                $quantity = $item['quantity'];
                $price = $item['price'];

                mysqli_stmt_bind_param($detailStmt, 'iiid', $orderId, $productId, $quantity, $price);
                if (!mysqli_stmt_execute($detailStmt)) {
                    throw new Exception('Khong the luu san pham trong don hang.');
                }
            }

            mysqli_stmt_close($detailStmt);
            mysqli_commit($dbconnection);

            unset($_SESSION['cart']);
            $_SESSION['checkout_success'] = 'Dat hang thanh cong. Ma don hang cua ban la ' . $orderCode . '.';
            header('Location: checkout.php');
            exit;
        } catch (Throwable $exception) {
            mysqli_rollback($dbconnection);
            $errors[] = $exception->getMessage();
        }
    }
}

include "header.php";
?>
    <!--------------- blog-tittle-section---------------->
    <section class="blog about-blog">
        <div class="container">
            <div class="blog-bradcrum">
                <span><a href="index.php">Home</a></span>
                <span class="devider">/</span>
                <span><a href="#">Checkout</a></span>
            </div>
            <div class="blog-heading about-heading">
                <h1 class="heading">Checkout</h1>
            </div>
        </div>
    </section>
    <!--------------- blog-tittle-section-end---------------->

    <!--------------- checkout-section---------------->
    <section class="checkout product footer-padding">
        <div class="container">
            <?php if ($successMessage !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="checkout-section">
                <form method="post">
                    <div class="row gy-5">
                        <div class="col-lg-6">
                            <div class="checkout-wrapper">
                                <a href="user-profile.php" class="shop-btn">Bạn đang đăng nhập: <?php echo htmlspecialchars($_SESSION['first_name'] ?? ''); ?> <?php echo htmlspecialchars($_SESSION['last_name'] ?? ''); ?></a>
                                <div class="account-section billing-section">
                                    <h5 class="wrapper-heading">Billing Details</h5>
                                    <div class="review-form">
                                        <div class="account-inner-form">
                                            <div class="review-form-name">
                                                <label for="fname" class="form-label">First Name*</label>
                                                <input type="text" name="fname" id="fname" class="form-control" placeholder="First Name" value="<?php echo htmlspecialchars($formData['fname']); ?>" required>
                                            </div>
                                            <div class="review-form-name">
                                                <label for="lname" class="form-label">Last Name*</label>
                                                <input type="text" name="lname" id="lname" class="form-control" placeholder="Last Name" value="<?php echo htmlspecialchars($formData['lname']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="account-inner-form">
                                            <div class="review-form-name">
                                                <label for="email" class="form-label">Email*</label>
                                                <input type="email" name="email" id="email" class="form-control" placeholder="user@gmail.com" value="<?php echo htmlspecialchars($formData['email']); ?>" required>
                                            </div>
                                            <div class="review-form-name">
                                                <label for="phone" class="form-label">Phone*</label>
                                                <input type="tel" name="phone" id="phone" class="form-control" placeholder="+880388**0899" value="<?php echo htmlspecialchars($formData['phone']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="review-form-name">
                                            <label for="country" class="form-label">Country*</label>
                                            <select name="country" id="country" class="form-select" required>
                                                <option value="">Choose...</option>
                                                <option value="Bangladesh" <?php echo $formData['country'] === 'Bangladesh' ? 'selected' : ''; ?>>Bangladesh</option>
                                                <option value="United States" <?php echo $formData['country'] === 'United States' ? 'selected' : ''; ?>>United States</option>
                                                <option value="United Kingdom" <?php echo $formData['country'] === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                            </select>
                                        </div>
                                        <div class="review-form-name address-form">
                                            <label for="address" class="form-label">Address*</label>
                                            <input type="text" name="address" id="address" class="form-control" placeholder="Enter your Address" value="<?php echo htmlspecialchars($formData['address']); ?>" required>
                                        </div>
                                        <div class="account-inner-form city-inner-form">
                                            <div class="review-form-name">
                                                <label for="city" class="form-label">Town / City*</label>
                                                <select name="city" id="city" class="form-select" required>
                                                    <option value="">Choose...</option>
                                                    <option value="Newyork" <?php echo $formData['city'] === 'Newyork' ? 'selected' : ''; ?>>Newyork</option>
                                                    <option value="Dhaka" <?php echo $formData['city'] === 'Dhaka' ? 'selected' : ''; ?>>Dhaka</option>
                                                    <option value="London" <?php echo $formData['city'] === 'London' ? 'selected' : ''; ?>>London</option>
                                                </select>
                                            </div>
                                            <div class="review-form-name">
                                                <label for="postcode" class="form-label">Postcode / ZIP*</label>
                                                <input type="text" name="postcode" id="postcode" class="form-control" placeholder="0000" value="<?php echo htmlspecialchars($formData['postcode']); ?>" required>
                                            </div>
                                        </div>

                                        <div class="review-form-name checkbox">
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="account" disabled>
                                                <label for="account" class="form-label">Create an account?</label>
                                            </div>
                                        </div>
                                        <div class="review-form-name shipping">
                                            <h5 class="wrapper-heading">Shipping Address</h5>
                                            <div class="checkbox-item">
                                                <input type="checkbox" id="remember" disabled>
                                                <label for="remember" class="form-label">Create an account?</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="checkout-wrapper">
                                <a href="#" class="shop-btn">Enter Coupon Code</a>
                                <div class="account-section billing-section">
                                    <h5 class="wrapper-heading">Order Summary</h5>
                                    <div class="order-summery">
                                        <div class="subtotal product-total">
                                            <h5 class="wrapper-heading">PRODUCT</h5>
                                            <h5 class="wrapper-heading">TOTAL</h5>
                                        </div>
                                        <hr>
                                        <div class="subtotal product-total">
                                            <ul class="product-list">
                                                <?php if (empty($checkoutProducts)): ?>
                                                    <li>
                                                        <div class="product-info">
                                                            <h5 class="wrapper-heading">Gio hang dang trong</h5>
                                                            <p class="paragraph">Vui long them san pham truoc khi thanh toan.</p>
                                                        </div>
                                                        <div class="price">
                                                            <h5 class="wrapper-heading">$0.00</h5>
                                                        </div>
                                                    </li>
                                                <?php else: ?>
                                                    <?php foreach ($checkoutProducts as $item): ?>
                                                        <li>
                                                            <div class="product-info">
                                                                <div class="wrapper">
                                                                    <div class="wrapper-img">
                                                                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                                                    </div>
                                                                    <div class="wrapper-content">
                                                                        <h5 class="wrapper-heading"><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></h5>
                                                                        <p class="paragraph"><?php echo !empty($item['category']) ? htmlspecialchars($item['category']) : 'San pham trong gio hang'; ?></p>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="price">
                                                                <h5 class="wrapper-heading">$<?php echo number_format($item['line_total'], 2); ?></h5>
                                                            </div>
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                        <hr>
                                        <div class="subtotal product-total">
                                            <h5 class="wrapper-heading">SUBTOTAL</h5>
                                            <h5 class="wrapper-heading">$<?php echo number_format($subtotalAmount, 2); ?></h5>
                                        </div>
                                        <div class="subtotal product-total">
                                            <ul class="product-list">
                                                <li>
                                                    <div class="product-info">
                                                        <p class="paragraph">SHIPPING</p>
                                                        <h5 class="wrapper-heading">Free Shipping</h5>
                                                    </div>
                                                    <div class="price">
                                                        <h5 class="wrapper-heading">+$<?php echo number_format($shippingAmount, 2); ?></h5>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                        <hr>
                                        <div class="subtotal total">
                                            <h5 class="wrapper-heading">TOTAL</h5>
                                            <h5 class="wrapper-heading price">$<?php echo number_format($totalAmount, 2); ?></h5>
                                        </div>
                                        <div class="subtotal payment-type">
                                            <div class="checkbox-item">
                                                <input type="radio" id="bank" name="payment_method" value="bank" <?php echo $formData['payment_method'] === 'bank' ? 'checked' : ''; ?>>
                                                <div class="bank">
                                                    <h5 class="wrapper-heading">Direct Bank Transfer</h5>
                                                    <p class="paragraph">Make your payment directly into our bank account. Please use <span class="inner-text">your Order ID as the payment reference.</span></p>
                                                </div>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="radio" id="cash" name="payment_method" value="cash" <?php echo $formData['payment_method'] === 'cash' ? 'checked' : ''; ?>>
                                                <div class="cash">
                                                    <h5 class="wrapper-heading">Cash on Delivery</h5>
                                                </div>
                                            </div>
                                            <div class="checkbox-item">
                                                <input type="radio" id="credit" name="payment_method" value="credit" <?php echo $formData['payment_method'] === 'credit' ? 'checked' : ''; ?>>
                                                <div class="credit">
                                                    <h5 class="wrapper-heading">Credit/Debit Cards or Paypal</h5>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="submit" class="shop-btn" <?php echo empty($checkoutProducts) ? 'disabled' : ''; ?>>Place Order Now</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
    <!--------------- checkout-section-end---------------->

<?php
include "footer.php";
?>
