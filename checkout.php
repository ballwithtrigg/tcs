<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

$cart  = $_SESSION['cart'] ?? [];
$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}

$error   = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name           = trim($_POST['name'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $deliveryMethod = trim($_POST['delivery_method'] ?? 'delivery');
    $locationType   = trim($_POST['location_type'] ?? 'accra');
    $distance       = ($deliveryMethod === 'delivery' && $locationType === 'outside') ? (int)($_POST['distance'] ?? 0) : 0;

    // Server-side delivery fee calculation
    $deliveryFee = 0.00;
    if ($deliveryMethod === 'delivery') {
        if ($locationType === 'outside') {
            if ($distance <= 15) {
                $deliveryFee = 50.00;
            } elseif ($distance <= 30) {
                $deliveryFee = 75.00;
            } else {
                $deliveryFee = 100.00;
            }
        }
    }

    $grandTotal = $total + $deliveryFee;

    if (empty($cart)) {
        $error = 'Your cart is empty.';
    } elseif (!$name || !$phone || ($deliveryMethod === 'delivery' && !$address)) {
        $error = 'Please fill in all required fields.';
    } else {
        if ($deliveryMethod === 'pickup' && !$address) {
            $address = 'Store Pickup';
        }
        try {
            $db->beginTransaction();

            $userId = $_SESSION['user_id'] ?? null;

            $stmt = $db->prepare("INSERT INTO orders (user_id, customer_name, customer_phone, shipping_address, total, delivery_method, delivery_fee, delivery_distance) VALUES (:uid, :name, :phone, :addr, :total, :dm, :df, :dist)");
            $stmt->execute([
                'uid'   => $userId,
                'name'  => $name,
                'phone' => $phone,
                'addr'  => $address,
                'total' => $grandTotal,
                'dm'    => $deliveryMethod,
                'df'    => $deliveryFee,
                'dist'  => $distance,
            ]);
            $orderId = $db->lastInsertId();

            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, product_image, size, quantity, unit_price) VALUES (:oid, :pid, :pname, :pimg, :size, :qty, :price)");
            foreach ($cart as $item) {
                $itemStmt->execute([
                    'oid'   => $orderId,
                    'pid'   => $item['id'],
                    'pname' => $item['name'],
                    'pimg'  => $item['image'],
                    'size'  => $item['size'],
                    'qty'   => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }

            $db->commit();
            $_SESSION['cart'] = [];
            $_SESSION['tracked_phone'] = $phone;
            $success = true;
            $savedPhone = $phone; // Keep for the success redirect
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Something went wrong. Please try again. ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-title"><h1>Checkout</h1></div>

    <?php if ($success): ?>
        <div class="empty-state">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="1.5"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <p style="color:#4ade80;font-size:18px;font-family:var(--font-heading);letter-spacing:3px;text-transform:uppercase">Order Placed Successfully!</p>
            <p>Thank you for your purchase.</p>
            <div style="margin: 20px 0; padding: 20px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px; text-align: center;">
                <p style="margin-bottom: 15px; color: var(--text-primary);">Order ID: <strong>#<?= $orderId ?></strong></p>
                <a href="/tcs/track-order.php?id=<?= $orderId ?>&phone=<?= urlencode($savedPhone) ?>" class="btn btn--filled btn--sm" style="display: inline-block;">Track Your Order Status</a>
            </div>
            <a href="/tcs/index.php" class="btn btn--sm">Continue Shopping</a>
        </div>
    <?php elseif (empty($cart)): ?>
        <div class="empty-state">
            <p>Your cart is empty.</p>
            <a href="/tcs/index.php" class="btn btn--sm">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div style="max-width:560px;margin:0 auto">
            <?php if ($error): ?>
                <div class="alert alert--error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="form-card" style="max-width:100%">
                <h1>Shipping & Delivery Details</h1>

                <div class="order-summary" style="background: var(--bg-secondary); border: 1px solid var(--border); padding: 20px; margin-bottom: 24px; border-radius: 4px;">
                    <h3 style="margin-bottom: 12px; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-primary);">Order Summary</h3>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: var(--text-secondary);">
                        <span>Subtotal (<?= array_sum(array_column($cart, 'quantity')) ?> items):</span>
                        <span>GH₵<?= number_format($total, 2) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; color: var(--text-secondary);">
                        <span>Delivery Fee:</span>
                        <span>GH₵<span id="summary-fee">0.00</span></span>
                    </div>
                    <hr style="border: 0; border-top: 1px solid var(--border); margin: 12px 0;">
                    <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 16px; color: var(--text-primary);">
                        <span>Grand Total:</span>
                        <span>GH₵<span id="summary-total"><?= number_format($total, 2) ?></span></span>
                    </div>
                </div>

                <form method="POST" id="checkout-form">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="John Doe">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="+1 234 567 890">
                    </div>

                    <div class="form-group">
                        <label style="margin-bottom: 8px; display: block; font-weight: 600;">Delivery Option</label>
                        <div style="display: flex; gap: 24px; margin-top: 8px;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--text-primary);">
                                <input type="radio" name="delivery_method" value="delivery" checked onclick="toggleDeliveryOptions(true)"> Doorstep Delivery
                            </label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: var(--text-primary);">
                                <input type="radio" name="delivery_method" value="pickup" onclick="toggleDeliveryOptions(false)"> Store Pickup
                            </label>
                        </div>
                    </div>

                    <div id="delivery-location-group">
                        <div class="form-group">
                            <label for="location_type">Delivery Location</label>
                            <select id="location_type" name="location_type" onchange="toggleDistanceInput(this.value)" style="width: 100%; padding: 12px; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); border-radius: 4px;">
                                <option value="accra">Within Accra (Free)</option>
                                <option value="outside">Outside Accra (Delivery Fee applies)</option>
                            </select>
                        </div>
                        <div id="distance-group" class="form-group" style="display: none;">
                            <label for="distance">Distance from Accra (km)</label>
                            <input type="number" id="distance" name="distance" min="1" max="500" value="1" oninput="updateDeliveryFee()">
                            <p style="font-size: 12px; color: var(--text-muted); margin-top: 6px;">
                                Delivery fee tier: 1-15km = GH₵50 | 16-30km = GH₵75 | 31km+ = GH₵100
                            </p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Shipping Address</label>
                        <textarea id="address" name="address" rows="4" required placeholder="123 Street, City, Country"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn--filled" style="width:100%;text-align:center">Place Order</button>
                </form>
            </div>

            <script>
            function toggleDeliveryOptions(isDelivery) {
                const deliveryLocGroup = document.getElementById('delivery-location-group');
                const addressLabel = document.querySelector('label[for="address"]');
                const addressInput = document.getElementById('address');
                
                if (isDelivery) {
                    deliveryLocGroup.style.display = 'block';
                    const locType = document.getElementById('location_type').value;
                    toggleDistanceInput(locType);
                    addressLabel.innerText = "Shipping Address";
                    addressInput.required = true;
                    addressInput.placeholder = "123 Street, City, Country";
                } else {
                    deliveryLocGroup.style.display = 'none';
                    addressLabel.innerText = "Billing Address (for receipt)";
                    addressInput.required = false;
                    addressInput.placeholder = "123 Street, City, Country (Optional for Pickup)";
                    updateFee(0);
                }
            }

            function toggleDistanceInput(value) {
                const distanceGroup = document.getElementById('distance-group');
                if (value === 'outside') {
                    distanceGroup.style.display = 'block';
                    updateDeliveryFee();
                } else {
                    distanceGroup.style.display = 'none';
                    updateFee(0);
                }
            }

            function updateDeliveryFee() {
                const distanceVal = parseInt(document.getElementById('distance').value) || 0;
                let fee = 0;
                if (distanceVal > 0) {
                    if (distanceVal <= 15) {
                        fee = 50;
                    } else if (distanceVal <= 30) {
                        fee = 75;
                    } else {
                        fee = 100;
                    }
                }
                updateFee(fee);
            }

            function updateFee(fee) {
                const subtotal = parseFloat("<?= $total ?>");
                const total = subtotal + fee;
                document.getElementById('summary-fee').innerText = fee.toFixed(2);
                document.getElementById('summary-total').innerText = total.toFixed(2);
            }

            // Run initial calculation check
            document.addEventListener('DOMContentLoaded', () => {
                toggleDeliveryOptions(true);
            });
            </script>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
