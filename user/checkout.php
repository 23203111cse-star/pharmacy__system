<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

$user_id = $_SESSION['user_id'];

// Get user info
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));

// Get cart items
$cart_items = mysqli_query($conn, "SELECT c.*, m.name, m.price, m.image, m.quantity as stock FROM cart c JOIN medicines m ON c.medicine_id = m.id WHERE c.user_id = $user_id");
$cart_count = mysqli_num_rows($cart_items);

// If cart is empty, redirect
if ($cart_count == 0) {
    header("Location: cart.php");
    exit();
}

// Calculate total
$total = 0;
$items = [];
while ($item = mysqli_fetch_assoc($cart_items)) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $total += $item['subtotal'];
    $items[] = $item;
}

$shipping = 5.00;
$tax = $total * 0.05; // 5% tax
$grand_total = $total + $shipping + $tax;

$error = '';
$success = '';

// Process Order
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $zip = mysqli_real_escape_string($conn, $_POST['zip']);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);

    $shipping_address = "$full_name\n$address\n$city, $state $zip\nPhone: $phone\nEmail: $email";

    // Validate stock
    $stock_error = false;
    $cart_refresh = mysqli_query($conn, "SELECT c.*, m.name, m.price, m.quantity as stock FROM cart c JOIN medicines m ON c.medicine_id = m.id WHERE c.user_id = $user_id");
    
    while ($check = mysqli_fetch_assoc($cart_refresh)) {
        if ($check['quantity'] > $check['stock']) {
            $error = "Sorry, '{$check['name']}' only has {$check['stock']} items in stock.";
            $stock_error = true;
            break;
        }
    }

    if (!$stock_error) {
        // Start transaction
        mysqli_begin_transaction($conn);

        try {
            // 1. Create order
            $order_query = "INSERT INTO orders (user_id, total_amount, status, shipping_address, payment_method, created_at) 
                           VALUES ($user_id, $grand_total, 'pending', '$shipping_address', '$payment_method', NOW())";
            mysqli_query($conn, $order_query);
            $order_id = mysqli_insert_id($conn);

            // 2. Insert order items & update stock
            $cart_final = mysqli_query($conn, "SELECT c.*, m.price FROM cart c JOIN medicines m ON c.medicine_id = m.id WHERE c.user_id = $user_id");
            
            while ($cart_item = mysqli_fetch_assoc($cart_final)) {
                $item_total = $cart_item['price'] * $cart_item['quantity'];
                
                // Insert order item
                mysqli_query($conn, "INSERT INTO order_items (order_id, medicine_id, quantity, price) 
                                     VALUES ($order_id, {$cart_item['medicine_id']}, {$cart_item['quantity']}, {$cart_item['price']})");
                
                // Reduce stock
                mysqli_query($conn, "UPDATE medicines SET quantity = quantity - {$cart_item['quantity']} WHERE id = {$cart_item['medicine_id']}");
            }

            // 3. Clear cart
            mysqli_query($conn, "DELETE FROM cart WHERE user_id = $user_id");

            // Commit transaction
            mysqli_commit($conn);

            // Redirect to order confirmation
            header("Location: order_confirmation.php?order_id=$order_id");
            exit();

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - PharmaCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .checkout-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .checkout-card h5 {
            color: #1a5276;
            border-bottom: 2px solid #0f9b8e;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .checkout-card h5 i { color: #0f9b8e; margin-right: 8px; }
        .order-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .order-item:last-child { border-bottom: none; }
        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
            margin-right: 15px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
        }
        .summary-row.total {
            border-top: 2px solid #0f9b8e;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 20px;
            font-weight: bold;
            color: #0f9b8e;
        }
        .payment-option {
            border: 2px solid #dee2e6;
            border-radius: 12px;
            padding: 15px 20px;
            cursor: pointer;
            transition: 0.3s;
            margin-bottom: 10px;
        }
        .payment-option:hover { border-color: #0f9b8e; }
        .payment-option input:checked + .payment-label {
            color: #0f9b8e;
        }
        .payment-option:has(input:checked) {
            border-color: #0f9b8e;
            background: #e8f8f5;
        }
        .btn-place-order {
            background: linear-gradient(135deg, #0f9b8e, #1a5276);
            border: none;
            color: white;
            padding: 15px;
            border-radius: 12px;
            font-size: 18px;
            width: 100%;
            transition: 0.3s;
        }
        .btn-place-order:hover {
            background: linear-gradient(135deg, #1a5276, #0f9b8e);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(15, 155, 142, 0.4);
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .step {
            display: flex;
            align-items: center;
            margin: 0 15px;
            color: #adb5bd;
        }
        .step.active { color: #0f9b8e; }
        .step .step-number {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            font-weight: bold;
            color: white;
        }
        .step.active .step-number { background: #0f9b8e; }
        .step.completed .step-number { background: #28a745; }
        .step-line {
            width: 50px;
            height: 2px;
            background: #dee2e6;
            margin: 0 5px;
            align-self: center;
        }
        .step-line.active { background: #0f9b8e; }
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0f9b8e;
            box-shadow: 0 0 0 0.2rem rgba(15, 155, 142, 0.15);
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container py-4">

    <!-- Step Indicator -->
    <div class="step-indicator">
        <div class="step completed">
            <div class="step-number"><i class="fas fa-check"></i></div>
            <span>Cart</span>
        </div>
        <div class="step-line active"></div>
        <div class="step active">
            <div class="step-number">2</div>
            <span>Checkout</span>
        </div>
        <div class="step-line"></div>
        <div class="step">
            <div class="step-number">3</div>
            <span>Confirmation</span>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" id="checkoutForm">
        <div class="row">
            <!-- Left Column - Forms -->
            <div class="col-lg-8">

                <!-- Shipping Information -->
                <div class="checkout-card">
                    <h5><i class="fas fa-truck"></i> Shipping Information</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone *</label>
                            <input type="text" name="phone" class="form-control" 
                                   value="<?= htmlspecialchars($user['phone']) ?>" required 
                                   placeholder="Enter phone number">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Zip Code *</label>
                            <input type="text" name="zip" class="form-control" required 
                                   placeholder="Enter zip code">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Street Address *</label>
                            <input type="text" name="address" class="form-control" 
                                   value="<?= htmlspecialchars($user['address']) ?>" required 
                                   placeholder="House number, street name">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">City *</label>
                            <input type="text" name="city" class="form-control" required 
                                   placeholder="Enter city">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">State *</label>
                            <input type="text" name="state" class="form-control" required 
                                   placeholder="Enter state">
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="checkout-card">
                    <h5><i class="fas fa-credit-card"></i> Payment Method</h5>

                    <div class="payment-option">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="cod" value="Cash on Delivery" checked>
                            <label class="form-check-label payment-label d-flex align-items-center" for="cod">
                                <i class="fas fa-money-bill-wave fa-lg me-3 text-success"></i>
                                <div>
                                    <strong>Cash on Delivery</strong>
                                    <p class="mb-0 text-muted small">Pay when you receive your order</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="payment-option">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="card" value="Credit/Debit Card">
                            <label class="form-check-label payment-label d-flex align-items-center" for="card">
                                <i class="fas fa-credit-card fa-lg me-3 text-primary"></i>
                                <div>
                                    <strong>Credit / Debit Card</strong>
                                    <p class="mb-0 text-muted small">Visa, MasterCard, American Express</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Card Details (hidden by default) -->
                    <div id="cardDetails" style="display: none; margin-top: 15px; padding: 20px; background: #f8f9fa; border-radius: 12px;">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Card Number</label>
                                <input type="text" class="form-control" placeholder="1234 5678 9012 3456" 
                                       maxlength="19" id="cardNumber">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Expiry Date</label>
                                <input type="text" class="form-control" placeholder="MM/YY" maxlength="5" id="cardExpiry">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">CVV</label>
                                <input type="password" class="form-control" placeholder="***" maxlength="3" id="cardCVV">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Name on Card</label>
                                <input type="text" class="form-control" placeholder="Full name on card" id="cardName">
                            </div>
                        </div>
                    </div>

                    <div class="payment-option">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="bkash" value="bKash">
                            <label class="form-check-label payment-label d-flex align-items-center" for="bkash">
                                <i class="fas fa-mobile-alt fa-lg me-3 text-danger"></i>
                                <div>
                                    <strong>bKash / Mobile Banking</strong>
                                    <p class="mb-0 text-muted small">Pay via mobile banking</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- bKash Details (hidden by default) -->
                    <div id="bkashDetails" style="display: none; margin-top: 15px; padding: 20px; background: #f8f9fa; border-radius: 12px;">
                        <div class="alert alert-info mb-3">
                            <i class="fas fa-info-circle"></i> Send payment to: <strong>01XXXXXXXXX</strong> (Merchant)
                        </div>
                        <div class="mb-3">
                            <label class="form-label">bKash Number</label>
                            <input type="text" class="form-control" placeholder="01XXXXXXXXX" id="bkashNumber">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Transaction ID</label>
                            <input type="text" class="form-control" placeholder="Enter Transaction ID" id="bkashTxn">
                        </div>
                    </div>
                </div>

                <!-- Order Notes -->
                <div class="checkout-card">
                    <h5><i class="fas fa-sticky-note"></i> Order Notes (Optional)</h5>
                    <textarea name="notes" class="form-control" rows="3" 
                              placeholder="Any special instructions for your order..."></textarea>
                </div>

            </div>

            <!-- Right Column - Order Summary -->
            <div class="col-lg-4">
                <div class="checkout-card" style="position: sticky; top: 80px;">
                    <h5><i class="fas fa-receipt"></i> Order Summary</h5>

                    <!-- Order Items -->
                    <?php foreach ($items as $item): ?>
                    <div class="order-item">
                        <img src="../assets/images/<?= $item['image'] ?: 'default.png' ?>" alt="<?= $item['name'] ?>">
                        <div class="flex-grow-1">
                            <strong class="d-block"><?= $item['name'] ?></strong>
                            <small class="text-muted">Qty: <?= $item['quantity'] ?> × <?= number_format($item['price'], 2) ?>৳</small>
                        </div>
                        <strong><?= number_format($item['subtotal'], 2) ?>৳</strong>
                    </div>
                    <?php endforeach; ?>

                    <hr>

                    <!-- Price Breakdown -->
                    <div class="summary-row">
                        <span class="text-muted">Subtotal (<?= $cart_count ?> items)</span>
                        <strong><?= number_format($total, 2) ?>৳</strong>
                    </div>
                    <div class="summary-row">
                        <span class="text-muted">Shipping</span>
                        <strong><?= number_format($shipping, 2) ?>৳</strong>
                    </div>
                    <div class="summary-row">
                        <span class="text-muted">Tax (5%)</span>
                        <strong><?= number_format($tax, 2) ?>৳</strong>
                    </div>

                    <!-- Coupon Code -->
                    <div class="input-group my-3">
                        <input type="text" class="form-control" placeholder="Coupon code">
                        <button class="btn btn-outline-secondary" type="button">Apply</button>
                    </div>

                    <div class="summary-row total">
                        <span>Total</span>
                        <span><?= number_format($grand_total, 2) ?>৳</span>
                    </div>

                    <!-- Place Order Button -->
                    <button type="submit" class="btn btn-place-order mt-4" id="placeOrderBtn">
                        <i class="fas fa-lock me-2"></i> Place Order — <?= number_format($grand_total, 2) ?>৳
                    </button>

                    <p class="text-center text-muted mt-3 small">
                        <i class="fas fa-shield-alt"></i> Your payment information is secure
                    </p>

                    <!-- Back to Cart -->
                    <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="fas fa-arrow-left"></i> Back to Cart
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3 mt-5">
    <p class="mb-0">&copy; <?= date('Y') ?> PharmaCare. All rights reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle payment details
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const cardDetails = document.getElementById('cardDetails');
    const bkashDetails = document.getElementById('bkashDetails');

    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            cardDetails.style.display = 'none';
            bkashDetails.style.display = 'none';

            if (this.value === 'Credit/Debit Card') {
                cardDetails.style.display = 'block';
            } else if (this.value === 'bKash') {
                bkashDetails.style.display = 'block';
            }
        });
    });

    // Card number formatting
    document.getElementById('cardNumber')?.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
        let formatted = value.match(/.{1,4}/g)?.join(' ') || value;
        e.target.value = formatted;
    });

    // Expiry date formatting
    document.getElementById('cardExpiry')?.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length >= 2) {
            value = value.substring(0, 2) + '/' + value.substring(2);
        }
        e.target.value = value;
    });

    // Form submit loading
    document.getElementById('checkoutForm').addEventListener('submit', function() {
        const btn = document.getElementById('placeOrderBtn');
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Processing...';
        btn.disabled = true;
    });
</script>
</body>
</html>