<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

$userId = $_SESSION['user_id'] ?? null;
$sessionPhone = $_SESSION['tracked_phone'] ?? null;

// Allow manual lookup via GET parameters
$lookupId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$lookupPhone = isset($_GET['phone']) ? trim($_GET['phone']) : '';

$orders = [];
$error = '';
$isManualSearch = false;

if ($lookupId && $lookupPhone) {
    $isManualSearch = true;
    // Look up the single order matching ID and Phone Number
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id AND customer_phone = :phone AND NOT (status = 'delivered' AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY))");
    $stmt->execute(['id' => $lookupId, 'phone' => $lookupPhone]);
    $order = $stmt->fetch();

    if ($order) {
        $orders = [$order];
        $_SESSION['tracked_phone'] = $lookupPhone; // Save phone number to session
    } else {
        $error = 'No active order found with the provided details. Please verify your Order ID and Phone Number.';
    }
} else {
    // Automatic lookup based on logged-in user or session phone number
    if ($userId || $sessionPhone) {
        if ($userId && $sessionPhone) {
            $stmt = $db->prepare("SELECT * FROM orders WHERE (user_id = :uid OR customer_phone = :phone) AND NOT (status = 'delivered' AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)) ORDER BY created_at DESC");
            $stmt->execute(['uid' => $userId, 'phone' => $sessionPhone]);
        } elseif ($userId) {
            $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = :uid AND NOT (status = 'delivered' AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)) ORDER BY created_at DESC");
            $stmt->execute(['uid' => $userId]);
        } else {
            $stmt = $db->prepare("SELECT * FROM orders WHERE customer_phone = :phone AND NOT (status = 'delivered' AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY)) ORDER BY created_at DESC");
            $stmt->execute(['phone' => $sessionPhone]);
        }
        $orders = $stmt->fetchAll();
    }
}

$pageTitle = 'Track Order';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 40px; padding-bottom: 60px;">
    
    <div class="page-title" style="text-align: center; margin-bottom: 40px;">
        <h1 style="font-family: var(--font-heading); font-size: 28px; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 8px;">Order Tracking</h1>
        <p style="color: var(--text-muted); font-size: 14px;">Real-time shipment updates, ETAs, and package status.</p>
    </div>

    <!-- Error Message -->
    <?php if ($error): ?>
        <div class="alert alert--error" style="max-width: 800px; margin: 0 auto 24px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Display Active Orders -->
    <?php if (!empty($orders)): ?>
        <div style="display: flex; flex-direction: column; gap: 40px; max-width: 800px; margin: 0 auto;">
            <?php foreach ($orders as $order): 
                $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $itemsStmt->execute([$order['id']]);
                $orderItems = $itemsStmt->fetchAll();
            ?>
                <!-- Individual Order Tracking Card -->
                <div style="background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px; padding: 40px; box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
                    
                    <!-- Tracking Header -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 20px; border-bottom: 1px solid var(--border); padding-bottom: 24px; margin-bottom: 32px;">
                        <div>
                            <h2 style="font-family: var(--font-heading); font-size: 20px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 4px; color: var(--text-primary);">Order #<?= $order['id'] ?></h2>
                            <p style="color: var(--text-muted); font-size: 13px;">Placed on: <?= date('M d, Y \a\t g:i A', strtotime($order['created_at'])) ?></p>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 4px;">Delivery Method</div>
                            <span style="font-weight: 700; color: var(--text-primary); text-transform: uppercase; font-size: 14px;">
                                <?= $order['delivery_method'] === 'pickup' ? 'Store Pickup' : 'Doorstep Delivery' ?>
                            </span>
                        </div>
                    </div>

                    <!-- Status Timeline -->
                    <div style="margin-bottom: 48px;">
                        <h3 style="font-family: var(--font-heading); font-size: 14px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 24px; color: var(--text-secondary);">Shipment Progress</h3>
                        
                        <?php if ($order['status'] === 'cancelled'): ?>
                            <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; border-radius: 4px; padding: 20px; text-align: center; color: #ef4444;">
                                <h4 style="margin-bottom: 4px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Order Cancelled</h4>
                                <p style="font-size: 14px; margin: 0;">This order has been cancelled. Please contact customer support for further assistance.</p>
                            </div>
                        <?php else: 
                            $statuses = ['pending', 'processing', 'shipped', 'delivered'];
                            $currentIdx = array_search($order['status'], $statuses);
                            if ($currentIdx === false) $currentIdx = 0;
                            
                            $labels = [
                                'pending'    => 'Order Placed',
                                'processing' => 'Preparing Order',
                                'shipped'    => $order['delivery_method'] === 'pickup' ? 'Ready for Pick-up' : 'Out for Delivery',
                                'delivered'  => 'Delivered & Completed'
                            ];
                            
                            $desc = [
                                'pending'    => 'We have received your order.',
                                'processing' => 'We are preparing your items.',
                                'shipped'    => $order['delivery_method'] === 'pickup' ? 'Your package is ready at our main branch.' : 'Your package is on its way to you.',
                                'delivered'  => 'Order has been successfully completed.'
                            ];
                        ?>
                            <!-- Timeline UI -->
                            <div style="display: grid; grid-template-columns: repeat(4, 1fr); position: relative; margin-top: 20px;">
                                <!-- Progress Connecting Line -->
                                <div style="position: absolute; top: 15px; left: 12.5%; right: 12.5%; height: 4px; background: var(--border); z-index: 1;">
                                    <div style="height: 100%; width: <?= ($currentIdx / 3) * 100 ?>%; background: #4ade80; transition: width 0.4s ease;"></div>
                                </div>

                                <?php foreach ($statuses as $idx => $s): 
                                    $isCompleted = $idx <= $currentIdx;
                                    $isActive = $idx === $currentIdx;
                                ?>
                                    <div style="text-align: center; z-index: 2; position: relative;">
                                        <div style="width: 32px; height: 32px; border-radius: 50%; background: <?= $isActive ? '#4ade80' : ($isCompleted ? '#22c55e' : 'var(--bg-secondary)') ?>; border: 2px solid <?= $isCompleted ? '#22c55e' : 'var(--border)' ?>; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; color: <?= $isCompleted ? '#fff' : 'var(--text-muted)' ?>; font-weight: bold; font-size: 14px;">
                                            <?php if ($isCompleted && !$isActive): ?>
                                                ✓
                                            <?php else: ?>
                                                <?= $idx + 1 ?>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-weight: <?= $isCompleted ? '700' : '400' ?>; font-size: 13px; color: <?= $isCompleted ? 'var(--text-primary)' : 'var(--text-muted)' ?>; margin-bottom: 4px;"><?= $labels[$s] ?></div>
                                        <div style="font-size: 10px; color: var(--text-muted); padding: 0 10px;"><?= $desc[$s] ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ETA and Instructions section -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 48px; background: var(--bg-secondary); border: 1px solid var(--border); border-radius: 4px; padding: 24px;">
                        <div>
                            <h4 style="font-family: var(--font-heading); font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 8px;">Estimated Delivery / Pick-up Date</h4>
                            <div style="font-size: 18px; font-weight: 700; color: var(--text-primary);">
                                <?php if (!empty($order['delivery_date'])): ?>
                                    <?= date('l, M d, Y', strtotime($order['delivery_date'])) ?>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 14px; font-weight: 400;">Awaiting date assignment from Admin</span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size: 12px; color: var(--text-muted); margin-top: 6px; line-height: 1.5;">
                                Note: The delivery date will be finalized once order processing starts.
                            </p>
                        </div>
                        <div>
                            <h4 style="font-family: var(--font-heading); font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: var(--text-muted); margin-bottom: 8px;">Tracking / Handover Information</h4>
                            <p style="font-size: 13px; color: var(--text-secondary); line-height: 1.5; margin: 0;">
                                <?php if ($order['delivery_method'] === 'pickup'): ?>
                                    <strong>Store Pickup Selected:</strong> You will pick up your package from our main branch. Bring your Order ID #<?= $order['id'] ?> and a valid photo ID when pick-up is ready.
                                <?php else: ?>
                                    <strong>Doorstep Delivery Selected:</strong> Your package will be delivered to: <br>
                                    <span style="color: var(--text-primary); font-style: italic;"><?= htmlspecialchars($order['shipping_address']) ?></span>
                                    <?php if ($order['delivery_distance'] > 0): ?>
                                        <br><small style="color: var(--text-muted);">Distance away from Accra: <?= $order['delivery_distance'] ?> km</small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <!-- Ordered Items & Cost Summary -->
                    <div>
                        <h3 style="font-family: var(--font-heading); font-size: 14px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 16px; color: var(--text-secondary);">Order Breakdown</h3>
                        
                        <table style="width: 100%; border-collapse: collapse; text-align: left; margin-bottom: 24px;">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--border); font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted);">
                                    <th style="padding: 12px 0;">Item Details</th>
                                    <th style="padding: 12px 0; text-align: center;">Size</th>
                                    <th style="padding: 12px 0; text-align: center;">Qty</th>
                                    <th style="padding: 12px 0; text-align: right;">Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr style="border-bottom: 1px solid var(--border); font-size: 14px; color: var(--text-primary);">
                                        <td style="padding: 16px 0; display: flex; align-items: center; gap: 16px;">
                                            <?php if (!empty($item['product_image'])): ?>
                                                <img src="<?= htmlspecialchars($item['product_image']) ?>" alt="" style="width: 45px; height: 55px; object-fit: cover; border: 1px solid var(--border); border-radius: 2px;">
                                            <?php endif; ?>
                                            <div>
                                                <div style="font-weight: 600;"><?= htmlspecialchars($item['product_name']) ?></div>
                                            </div>
                                        </td>
                                        <td style="padding: 16px 0; text-align: center; color: var(--text-secondary);"><?= htmlspecialchars($item['size']) ?></td>
                                        <td style="padding: 16px 0; text-align: center; color: var(--text-secondary);"><?= $item['quantity'] ?></td>
                                        <td style="padding: 16px 0; text-align: right; font-weight: 500;">GH₵<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <!-- Summary pricing calculations -->
                        <div style="max-width: 300px; margin-left: auto; font-size: 14px;">
                            <?php 
                            $subtotal = 0;
                            foreach ($orderItems as $item) {
                                $subtotal += $item['unit_price'] * $item['quantity'];
                            }
                            ?>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: var(--text-secondary);">
                                <span>Subtotal:</span>
                                <span>GH₵<?= number_format($subtotal, 2) ?></span>
                            </div>
                            <?php if ($order['delivery_method'] === 'delivery'): ?>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: var(--text-secondary);">
                                    <span>Delivery Fee:</span>
                                    <span>
                                        <?php if ($order['delivery_fee'] > 0): ?>
                                            GH₵<?= number_format($order['delivery_fee'], 2) ?>
                                        <?php else: ?>
                                            Free
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <hr style="border: 0; border-top: 1px solid var(--border); margin: 12px 0;">
                            <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 16px; color: var(--text-primary);">
                                <span>Grand Total:</span>
                                <span>GH₵<?= number_format($order['total'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Collapsible manual lookup link -->
            <div style="text-align: center; margin-top: 24px;">
                <a href="javascript:void(0)" onclick="document.getElementById('manual-lookup-container').style.display='block'; this.style.display='none';" style="font-size: 13px; color: var(--text-muted); text-decoration: underline;">Track a different order manually</a>
            </div>
            
            <div id="manual-lookup-container" style="display: none; margin-top: 20px;">
                <div class="form-card" style="max-width: 500px; margin: 0 auto; padding: 24px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px;">
                    <form method="GET" action="track-order.php">
                        <div class="form-group">
                            <label for="id">Order ID</label>
                            <input type="number" id="id" name="id" required placeholder="e.g. 1024" style="width:100%;">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" required placeholder="e.g. +233 24 123 4567" style="width:100%;">
                        </div>
                        <button type="submit" class="btn btn--filled" style="width: 100%; text-align: center;">Track Order Status</button>
                    </form>
                </div>
            </div>
        </div>

    <!-- Welcome Block when no orders are found (doesn't show negative/empty error) -->
    <?php else: ?>
        <div style="max-width: 600px; margin: 0 auto 40px; text-align: center; background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px; padding: 48px; box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
            <div style="font-size: 48px; margin-bottom: 24px;">🛍️</div>
            <h2 style="font-family: var(--font-heading); font-size: 22px; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 16px; color: var(--text-primary);">Your Tracking Dashboard</h2>
            <p style="color: var(--text-secondary); font-size: 14px; line-height: 1.6; margin-bottom: 32px;">
                Welcome to YOURSTORE! Once you place an order, you can track its packaging progress, shipping status, and estimated delivery dates right here in real-time.
            </p>
            <a href="/tcs/index.php" class="btn btn--filled" style="display: inline-block; padding: 12px 32px;">Start Shopping</a>
        </div>

        <!-- Inline Lookup form below the welcome message -->
        <div class="form-card" style="max-width: 500px; margin: 0 auto; padding: 32px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px;">
            <h3 style="font-family: var(--font-heading); font-size: 14px; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 20px; text-align: center; color: var(--text-secondary);">Manual Lookup</h3>
            <form method="GET" action="track-order.php">
                <div class="form-group">
                    <label for="id">Order ID</label>
                    <input type="number" id="id" name="id" required placeholder="e.g. 1024" style="width:100%;">
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number (registered during checkout)</label>
                    <input type="tel" id="phone" name="phone" required placeholder="e.g. +233 24 123 4567" style="width:100%;">
                </div>
                <button type="submit" class="btn btn--filled" style="width: 100%; text-align: center;">Track Order Status</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
