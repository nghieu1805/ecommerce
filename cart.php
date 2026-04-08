<?php
session_start();
include_once 'config.php';

// Mặc định giỏ hàng là mảng [product_id => quantity]
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Th�m s?n ph?m v�o gi? h�ng
if (isset($_GET['add-to-cart']) && isset($_GET['product-id'])) {
    $productId = (int) $_GET['product-id'];

    if ($productId > 0) {
        $product = get_product_by_id($productId);

        if ($product) {
            if (!isset($_SESSION['cart'][$productId])) {
                $_SESSION['cart'][$productId] = 0;
            }
            $_SESSION['cart'][$productId] += 1;
        }
    }

    header('Location: cart.php');
    exit;
}

// X�a to�n b? gi? h�ng
if (isset($_GET['clear-cart'])) {
    unset($_SESSION['cart']);
    header('Location: cart.php');
    exit;
}

// X�a m?t s?n ph?m
if (isset($_GET['remove']) && isset($_GET['product-id'])) {
    $productId = (int) $_GET['product-id'];
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
    }
    header('Location: cart.php');
    exit;
}

$cartItems = $_SESSION['cart'] ?? [];
$cartProducts = [];
$totalAmount = 0;

foreach ($cartItems as $productId => $quantity) {
    $product = get_product_by_id($productId);
    if (!$product) {
        continue;
    }

    $quantity = max(1, (int) $quantity);
    $lineTotal = $quantity * floatval($product['price']);
    $totalAmount += $lineTotal;

    $productImage = 'assets/images/homepage-one/product-img/product-img-1.webp';
    $imgQuery = mysqli_query($dbconnection, "SELECT filename FROM product_images WHERE product_id = {$productId} ORDER BY id ASC LIMIT 1");
    if ($imgQuery && ($imgRow = mysqli_fetch_assoc($imgQuery)) && !empty($imgRow['filename'])) {
        $productImage = 'assets/images/homepage-one/product-img/' . basename($imgRow['filename']);
    }

    $cartProducts[] = [
        'id' => $productId,
        'name' => $product['product_name'],
        'price' => floatval($product['price']),
        'quantity' => $quantity,
        'line_total' => $lineTotal,
        'image' => $productImage,
    ];
}

include 'header.php';
?>

<!--------------- cart-section---------------->
<section class="product-cart product footer-padding">
    <div class="container">
        <h2>My Cart</h2>

        <?php if (empty($cartProducts)): ?>
            <div class="alert alert-info">Your cart is empty. <a href="index.php">Continue shopping</a></div>
        <?php else: ?>
            <div class="cart-section">
                <table>
                    <tbody>
                        <tr class="table-row table-top-row">
                            <td class="table-wrapper wrapper-product"><h5 class="table-heading">PRODUCT</h5></td>
                            <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="table-heading">PRICE</h5></div></td>
                            <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="table-heading">QUANTITY</h5></div></td>
                            <td class="table-wrapper wrapper-total"><div class="table-wrapper-center"><h5 class="table-heading">TOTAL</h5></div></td>
                            <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="table-heading">ACTION</h5></div></td>
                        </tr>

                        <?php foreach ($cartProducts as $item): ?>
                            <tr class="table-row ticket-row">
                                <td class="table-wrapper wrapper-product">
                                    <div class="wrapper">
                                        <div class="wrapper-img">
                                            <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        </div>
                                        <div class="wrapper-content">
                                            <h5 class="heading"><?php echo htmlspecialchars($item['name']); ?></h5>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-wrapper"><div class="table-wrapper-center"><h5 class="heading">$<?php echo number_format($item['price'], 2); ?></h5></div></td>
                                <td class="table-wrapper"><div class="table-wrapper-center"><div class="quantity"><span class="number"><?php echo $item['quantity']; ?></span></div></div></td>
                                <td class="table-wrapper wrapper-total"><div class="table-wrapper-center"><h5 class="heading">$<?php echo number_format($item['line_total'], 2); ?></h5></div></td>
                                <td class="table-wrapper"><div class="table-wrapper-center"><a href="cart.php?remove=1&product-id=<?php echo urlencode($item['id']); ?>">Remove</a></div></td>
                            </tr>
                        <?php endforeach; ?>

                        <tr class="table-row">
                            <td colspan="3" style="text-align:right;"><strong>Grand Total</strong></td>
                            <td class="table-wrapper wrapper-total"><div class="table-wrapper-center"><h5 class="heading">$<?php echo number_format($totalAmount, 2); ?></h5></div></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="wishlist-btn cart-btn">
                <a href="cart.php?clear-cart=1" class="clean-btn">Clear Cart</a>
                <a href="checkout.php" class="shop-btn">Proceed to Checkout</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<!--------------- cart-section-end---------------->

<?php include 'footer.php'; ?>
