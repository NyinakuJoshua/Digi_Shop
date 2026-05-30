<?php
// ─────────────────────────────────────────────
//  Digi Shop — Checkout Page
//  Path: /digishop/checkout.php
// ─────────────────────────────────────────────
session_start();
require_once 'admin/includes/db.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit();
}

$uid      = (int)$_SESSION['user_id'];
$username = htmlspecialchars($_SESSION['name'] ?? '');

// ── Ensure cart table ─────────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

// ── "Buy Now" single product shortcut ─────────
$buy_id = (int)($_GET['buy'] ?? 0);
if ($buy_id) {
    // Temporarily add to cart and proceed
    $conn->query("INSERT INTO cart (user_id, product_id, quantity)
        VALUES ($uid, $buy_id, 1)
        ON DUPLICATE KEY UPDATE quantity = 1");
}

// ── Fetch cart items ──────────────────────────
$result = $conn->query("
    SELECT c.product_id, c.quantity, p.name, p.price, p.image, p.stock,
           cat.name AS category
    FROM cart c
    JOIN products p ON p.id = c.product_id
    LEFT JOIN categories cat ON cat.id = p.category_id
    WHERE c.user_id = $uid AND p.status = 'approved'
    ORDER BY c.added_at DESC
");

$items    = [];
$subtotal = 0;
while ($row = $result->fetch_assoc()) {
    $items[]   = $row;
    $subtotal += $row['price'] * $row['quantity'];
}

// Redirect if cart empty
if (empty($items)) {
    header('Location: cart.php');
    exit();
}

$item_count = array_sum(array_column($items, 'quantity'));
$delivery   = 15.00;
$total      = $subtotal + $delivery;

// ── Handle Order Placement ────────────────────
$errors = [];
$order_placed = false;
$order_id_placed = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $fname   = trim($_POST['fname']   ?? '');
    $lname   = trim($_POST['lname']   ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $email   = trim($_POST['email']   ?? '');
    $region  = trim($_POST['region']  ?? '');
    $city    = trim($_POST['city']    ?? '');
    $address = trim($_POST['address'] ?? '');
    $payment = trim($_POST['payment'] ?? '');
    $momo_num  = trim($_POST['momo_num']  ?? '');
    $momo_net  = trim($_POST['momo_net']  ?? '');

    // Validate
    if (!$fname)    $errors[] = 'First name is required.';
    if (!$lname)    $errors[] = 'Last name is required.';
    if (!$phone)    $errors[] = 'Phone number is required.';
    if (!$region)   $errors[] = 'Region is required.';
    if (!$city)     $errors[] = 'City / town is required.';
    if (!$address)  $errors[] = 'Delivery address is required.';
    if (!$payment)  $errors[] = 'Please select a payment method.';
    if (in_array($payment, ['momo']) && !$momo_num) $errors[] = 'Mobile Money number is required.';

    if (empty($errors)) {
        $full_address = "$fname $lname\n$phone\n$address, $city, $region";
        $safe_address = $conn->real_escape_string($full_address);
        $safe_payment = $conn->real_escape_string($payment);

        // Create order
        $conn->query("INSERT INTO orders (customer_id, total, status, payment, address)
            VALUES ($uid, $total, 'pending', '$safe_payment', '$safe_address')");
        $order_id_placed = $conn->insert_id;

        // Create order items
        foreach ($items as $item) {
            $pid   = (int)$item['product_id'];
            $qty   = (int)$item['quantity'];
            $price = (float)$item['price'];
            $conn->query("INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                VALUES ($order_id_placed, $pid, $qty, $price)");
            // Reduce stock
            $conn->query("UPDATE products SET stock = GREATEST(0, stock - $qty) WHERE id = $pid");
        }

        // Clear cart
        $conn->query("DELETE FROM cart WHERE user_id = $uid");

        $order_placed = true;
    }
}

$ghana_regions = [
    'Greater Accra','Ashanti','Western','Eastern','Central','Volta',
    'Northern','Upper East','Upper West','Brong-Ahafo','Oti','Bono East',
    'Ahafo','Savannah','North East','Western North'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout — Digi Shop</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  :root {
    --accent:#F59E0B; --accent-dark:#D97706; --dark:#0E1117;
    --text:#111827; --muted:#6B7280; --border:#E5E7EB;
    --bg:#F3F4F8; --white:#FFFFFF; --radius:12px; --radius-lg:16px;
  }
  *{box-sizing:border-box;margin:0;padding:0;}
  body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text);overflow-x:hidden;}

  /* ── NAV ── */
  .navbar{background:var(--dark);height:64px;display:flex;align-items:center;padding:0 24px;gap:16px;position:sticky;top:0;z-index:200;}
  .nav-logo{display:flex;align-items:center;gap:8px;text-decoration:none;}
  .nav-logo-icon{width:32px;height:32px;border-radius:7px;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:900;color:#000;}
  .nav-logo-text{font-size:18px;font-weight:800;color:#fff;letter-spacing:-0.02em;}
  .nav-logo-text span{color:var(--accent);}
  .nav-right{margin-left:auto;display:flex;align-items:center;gap:8px;}
  .nav-link-back{display:flex;align-items:center;gap:6px;color:rgba(255,255,255,.6);text-decoration:none;font-size:13px;font-weight:600;transition:color .15s;}
  .nav-link-back:hover{color:#fff;}

  /* ── STEPS ── */
  .steps-bar{background:var(--white);border-bottom:1px solid var(--border);padding:16px 0;}
  .steps-inner{max-width:900px;margin:0 auto;padding:0 24px;display:flex;align-items:center;justify-content:center;gap:0;}
  .step{display:flex;align-items:center;gap:8px;}
  .step-num{width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0;}
  .step-label{font-size:12px;font-weight:600;}
  .step.done .step-num{background:var(--dark);color:#fff;}
  .step.active .step-num{background:var(--accent);color:#000;}
  .step.pending .step-num{background:var(--border);color:var(--muted);}
  .step.active .step-label{color:var(--text);font-weight:700;}
  .step.pending .step-label{color:var(--muted);}
  .step-line{flex:1;height:1px;background:var(--border);min-width:40px;max-width:80px;}

  /* ── LAYOUT ── */
  .page-wrap{max-width:1000px;margin:0 auto;padding:32px 24px;}
  .checkout-grid{display:grid;grid-template-columns:1fr 360px;gap:28px;align-items:start;}
  @media(max-width:768px){.checkout-grid{grid-template-columns:1fr;}}

  /* ── CARDS ── */
  .card-section{background:var(--white);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;margin-bottom:20px;}
  .card-title{font-size:14px;font-weight:800;text-transform:uppercase;letter-spacing:.06em;color:var(--text);margin-bottom:20px;display:flex;align-items:center;gap:8px;}
  .card-title i{color:var(--accent);font-size:16px;}

  /* ── FORM ── */
  .form-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text);margin-bottom:6px;display:block;}
  .form-control{border:1px solid var(--border);border-radius:8px;padding:10px 14px;font-family:'Plus Jakarta Sans',sans-serif;font-size:14px;color:var(--text);width:100%;background:var(--white);transition:border-color .15s,box-shadow .15s;}
  .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(245,158,11,0.12);outline:none;}
  .form-control.is-invalid{border-color:#EF4444;}
  select.form-control{cursor:pointer;}

  /* ── PAYMENT OPTIONS ── */
  .payment-options{display:flex;flex-direction:column;gap:10px;}
  .pay-option{position:relative;}
  .pay-option input{position:absolute;opacity:0;width:0;height:0;}
  .pay-label{display:flex;align-items:center;gap:14px;padding:14px 16px;border:1.5px solid var(--border);border-radius:10px;cursor:pointer;transition:all .15s;}
  .pay-label:hover{border-color:#D1D5DB;background:#FAFAFA;}
  .pay-option input:checked + .pay-label{border-color:var(--accent);background:#FFFBEB;}
  .pay-icon{width:40px;height:40px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
  .pay-info{flex:1;}
  .pay-name{font-size:14px;font-weight:700;color:var(--text);}
  .pay-desc{font-size:12px;color:var(--muted);}
  .pay-check{width:18px;height:18px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .15s;}
  .pay-option input:checked + .pay-label .pay-check{border-color:var(--accent);background:var(--accent);}
  .pay-option input:checked + .pay-label .pay-check::after{content:'';width:6px;height:6px;border-radius:50%;background:#000;}

  /* Momo sub-fields */
  .momo-fields{display:none;margin-top:12px;padding:14px;background:#FFFBEB;border-radius:8px;border:1px solid #FDE68A;}
  .momo-fields.show{display:block;}

  /* ── ORDER SUMMARY ── */
  .summary-sticky{position:sticky;top:84px;}
  .order-items{display:flex;flex-direction:column;gap:12px;margin-bottom:16px;}
  .order-item{display:flex;align-items:center;gap:12px;}
  .oi-img{width:48px;height:48px;border-radius:8px;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;overflow:hidden;}
  .oi-img img{width:100%;height:100%;object-fit:cover;}
  .oi-info{flex:1;min-width:0;}
  .oi-name{font-size:13px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
  .oi-qty{font-size:11px;color:var(--muted);}
  .oi-price{font-size:13px;font-weight:700;color:var(--text);flex-shrink:0;}

  .summary-divider{height:1px;background:var(--border);margin:14px 0;}
  .summary-row{display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:8px;}
  .summary-row .lbl{color:var(--muted);}
  .summary-row.total{font-size:17px;font-weight:800;padding-top:12px;border-top:2px solid var(--text);margin-top:4px;}
  .summary-row.total .lbl{color:var(--text);}

  .btn-place{width:100%;background:var(--dark);color:#fff;border:none;border-radius:10px;padding:15px;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:background .15s;margin-top:16px;letter-spacing:.01em;}
  .btn-place:hover{background:#1C2030;}

  .secure-note{display:flex;align-items:center;justify-content:center;gap:6px;font-size:11px;color:var(--muted);margin-top:10px;}
  .secure-note i{color:var(--accent);}

  /* ── ERRORS ── */
  .errors-box{background:#FEE2E2;border:1px solid #FECACA;border-radius:10px;padding:14px 16px;margin-bottom:20px;}
  .errors-box h6{font-size:13px;font-weight:700;color:#991B1B;margin-bottom:6px;display:flex;align-items:center;gap:6px;}
  .errors-box ul{list-style:none;display:flex;flex-direction:column;gap:4px;}
  .errors-box ul li{font-size:12px;color:#B91C1C;padding-left:14px;position:relative;}
  .errors-box ul li::before{content:'•';position:absolute;left:0;}

  /* ── SUCCESS ── */
  .success-overlay{display:none;position:fixed;inset:0;background:rgba(15,17,23,0.7);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(4px);}
  .success-overlay.show{display:flex;}
  .success-card{background:var(--white);border-radius:var(--radius-lg);padding:48px 40px;max-width:460px;width:90%;text-align:center;animation:popIn .4s cubic-bezier(.175,.885,.32,1.275);}
  @keyframes popIn{from{opacity:0;transform:scale(.88)}to{opacity:1;transform:scale(1)}}
  .success-icon{width:72px;height:72px;border-radius:50%;background:#D1FAE5;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 20px;}
  .success-card h2{font-size:22px;font-weight:800;letter-spacing:-.02em;margin-bottom:8px;}
  @media(max-width:768px){
    .navbar{height:auto;padding:12px 16px;flex-wrap:wrap;}
    .nav-right{width:100%;justify-content:flex-end;}
    .steps-inner,.page-wrap{padding-left:16px;padding-right:16px;}
    .steps-inner{justify-content:flex-start;overflow-x:auto;}
    .step-line{min-width:32px;}
    .summary-sticky{position:static;}
  }
  @media(max-width:480px){
    .card-section{padding:18px;}
    .card-title{margin-bottom:16px;}
    .pay-label{padding:12px;}
    .pay-name{font-size:13px;}
    .success-card{padding:34px 22px;}
  }
  .success-card p{font-size:14px;color:var(--muted);line-height:1.6;margin-bottom:6px;}
  .order-ref{font-family:monospace;font-size:18px;font-weight:700;background:var(--bg);border-radius:8px;padding:10px 20px;display:inline-block;margin:12px 0 20px;color:var(--text);letter-spacing:.06em;}
  .success-btns{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;}
  .btn-track{background:var(--dark);color:#fff;border:none;border-radius:8px;padding:10px 22px;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
  .btn-continue{background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:8px;padding:10px 22px;font-family:'Plus Jakarta Sans',sans-serif;font-size:13px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
</style>
</head>
<body>

<!-- ── NAVBAR ── -->
<nav class="navbar">
  <a href="index.php" class="nav-logo">
    <div class="nav-logo-icon">D</div>
    <div class="nav-logo-text">Digi<span>Shop</span></div>
  </a>
  <div class="nav-right">
    <a href="cart.php" class="nav-link-back"><i class="bi bi-arrow-left"></i> Back to Cart</a>
  </div>
</nav>

<!-- ── STEPS ── -->
<div class="steps-bar">
  <div class="steps-inner">
    <div class="step done">
      <div class="step-num"><i class="bi bi-check" style="font-size:13px;"></i></div>
      <div class="step-label">Cart</div>
    </div>
    <div class="step-line"></div>
    <div class="step active">
      <div class="step-num">2</div>
      <div class="step-label">Checkout</div>
    </div>
    <div class="step-line"></div>
    <div class="step pending">
      <div class="step-num">3</div>
      <div class="step-label">Confirmation</div>
    </div>
  </div>
</div>

<!-- ── PAGE ── -->
<div class="page-wrap">

  <?php if (!empty($errors)): ?>
  <div class="errors-box">
    <h6><i class="bi bi-exclamation-triangle-fill"></i> Please fix the following:</h6>
    <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <form method="POST" id="checkout-form">
    <div class="checkout-grid">

      <!-- ── LEFT: FORMS ── -->
      <div>

        <!-- Delivery Info -->
        <div class="card-section">
          <div class="card-title"><i class="bi bi-geo-alt-fill"></i>Delivery Information</div>
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label">First Name</label>
              <input type="text" name="fname" class="form-control <?= isset($errors) && !trim($_POST['fname'] ?? '') ? 'is-invalid' : '' ?>"
                placeholder="Kwame" value="<?= htmlspecialchars($_POST['fname'] ?? explode(' ', $username)[0] ?? '') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Last Name</label>
              <input type="text" name="lname" class="form-control"
                placeholder="Asante" value="<?= htmlspecialchars($_POST['lname'] ?? (explode(' ', $username)[1] ?? '')) ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Phone Number</label>
              <input type="tel" name="phone" class="form-control"
                placeholder="024 000 0000" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
            </div>
            <div class="col-6">
              <label class="form-label">Email (optional)</label>
              <input type="email" name="email" class="form-control"
                placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email'] ?? $_SESSION['email'] ?? '') ?>">
            </div>
            <div class="col-6">
              <label class="form-label">Region</label>
              <select name="region" class="form-control" required>
                <option value="">Select region…</option>
                <?php foreach ($ghana_regions as $r): ?>
                  <option value="<?= $r ?>" <?= ($_POST['region'] ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label">City / Town</label>
              <input type="text" name="city" class="form-control"
                placeholder="Accra" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Street Address</label>
              <input type="text" name="address" class="form-control"
                placeholder="House no., street name, landmark…" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" required>
            </div>
            <div class="col-12">
              <label class="form-label">Delivery Notes (optional)</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="E.g. Call before delivery, gate is blue…"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Payment Method -->
        <div class="card-section">
          <div class="card-title"><i class="bi bi-credit-card-fill"></i>Payment Method</div>
          <div class="payment-options">

            <!-- MTN MoMo -->
            <div class="pay-option">
              <input type="radio" name="payment" id="pay-momo" value="momo"
                <?= ($_POST['payment'] ?? '') === 'momo' ? 'checked' : '' ?>
                onchange="toggleMoMo('mtn')">
              <label class="pay-label" for="pay-momo">
                <div class="pay-icon" style="background:#FFF0CC;">📱</div>
                <div class="pay-info">
                  <div class="pay-name">MTN Mobile Money</div>
                  <div class="pay-desc">Pay instantly with your MTN MoMo wallet</div>
                </div>
                <div class="pay-check"></div>
              </label>
            </div>

            <!-- Vodafone Cash -->
            <div class="pay-option">
              <input type="radio" name="payment" id="pay-voda" value="vodafone"
                <?= ($_POST['payment'] ?? '') === 'vodafone' ? 'checked' : '' ?>
                onchange="toggleMoMo('vodafone')">
              <label class="pay-label" for="pay-voda">
                <div class="pay-icon" style="background:#FFE5E5;">📲</div>
                <div class="pay-info">
                  <div class="pay-name">Vodafone Cash</div>
                  <div class="pay-desc">Pay with your Vodafone Cash account</div>
                </div>
                <div class="pay-check"></div>
              </label>
            </div>

            <!-- AirtelTigo -->
            <div class="pay-option">
              <input type="radio" name="payment" id="pay-airtel" value="airteltigo"
                <?= ($_POST['payment'] ?? '') === 'airteltigo' ? 'checked' : '' ?>
                onchange="toggleMoMo('airteltigo')">
              <label class="pay-label" for="pay-airtel">
                <div class="pay-icon" style="background:#E5F0FF;">💳</div>
                <div class="pay-info">
                  <div class="pay-name">AirtelTigo Money</div>
                  <div class="pay-desc">Pay with your AirtelTigo Money wallet</div>
                </div>
                <div class="pay-check"></div>
              </label>
            </div>

            <!-- Card -->
            <div class="pay-option">
              <input type="radio" name="payment" id="pay-card" value="card"
                <?= ($_POST['payment'] ?? '') === 'card' ? 'checked' : '' ?>
                onchange="toggleMoMo('card')">
              <label class="pay-label" for="pay-card">
                <div class="pay-icon" style="background:#EDE9FE;">🏦</div>
                <div class="pay-info">
                  <div class="pay-name">Debit / Credit Card</div>
                  <div class="pay-desc">Visa, Mastercard — processed securely via Paystack</div>
                </div>
                <div class="pay-check"></div>
              </label>
            </div>

            <!-- Mock / Cash on Delivery -->
            <div class="pay-option">
              <input type="radio" name="payment" id="pay-mock" value="mock"
                <?= (($_POST['payment'] ?? '') === 'mock' || !isset($_POST['payment'])) ? 'checked' : '' ?>
                onchange="toggleMoMo('mock')">
              <label class="pay-label" for="pay-mock">
                <div class="pay-icon" style="background:#D1FAE5;">🤝</div>
                <div class="pay-info">
                  <div class="pay-name">Cash on Delivery</div>
                  <div class="pay-desc">Pay in cash when your order arrives</div>
                </div>
                <div class="pay-check"></div>
              </label>
            </div>

          </div><!-- /payment-options -->

          <!-- MoMo number field (shown for mobile money options) -->
          <div class="momo-fields <?= in_array($_POST['payment'] ?? '', ['momo','vodafone','airteltigo']) ? 'show' : '' ?>" id="momo-fields">
            <div class="row g-3">
              <div class="col-6">
                <label class="form-label">Mobile Money Number</label>
                <input type="tel" name="momo_num" id="momo-num" class="form-control"
                  placeholder="024 000 0000" value="<?= htmlspecialchars($_POST['momo_num'] ?? '') ?>">
              </div>
              <div class="col-6">
                <label class="form-label">Network</label>
                <select name="momo_net" class="form-control" id="momo-net">
                  <option value="mtn"       <?= ($_POST['momo_net'] ?? 'mtn') === 'mtn'       ? 'selected':'' ?>>MTN MoMo</option>
                  <option value="vodafone"  <?= ($_POST['momo_net'] ?? '') === 'vodafone'  ? 'selected':'' ?>>Vodafone Cash</option>
                  <option value="airteltigo"<?= ($_POST['momo_net'] ?? '') === 'airteltigo'? 'selected':'' ?>>AirtelTigo Money</option>
                </select>
              </div>
            </div>
            <p style="font-size:11px;color:var(--muted);margin-top:8px;"><i class="bi bi-info-circle"></i> You will receive a prompt on your phone to approve the payment.</p>
          </div>

        </div><!-- /payment card -->

      </div><!-- /left -->

      <!-- ── RIGHT: ORDER SUMMARY ── -->
      <div class="summary-sticky">
        <div class="card-section">
          <div class="card-title"><i class="bi bi-receipt"></i>Order Summary</div>

          <div class="order-items">
            <?php foreach ($items as $item):
              $emoji = match($item['category'] ?? '') {
                'Electronics'=>'📱','Fashion'=>'👗','Food & Drink'=>'🍫','Home & Living'=>'🏠',default=>'📦'
              };
            ?>
            <div class="order-item">
              <div class="oi-img">
                <?php if ($item['image'] && file_exists('uploads/'.$item['image'])): ?>
                  <img src="uploads/<?= htmlspecialchars($item['image']) ?>" alt="">
                <?php else: ?>
                  <?= $emoji ?>
                <?php endif; ?>
              </div>
              <div class="oi-info">
                <div class="oi-name"><?= htmlspecialchars($item['name']) ?></div>
                <div class="oi-qty">Qty: <?= $item['quantity'] ?> &nbsp;·&nbsp; GH₵<?= number_format($item['price'], 2) ?> each</div>
              </div>
              <div class="oi-price">GH₵<?= number_format($item['price'] * $item['quantity'], 2) ?></div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="summary-divider"></div>

          <div class="summary-row">
            <span class="lbl">Subtotal (<?= $item_count ?> item<?= $item_count !== 1 ? 's' : '' ?>)</span>
            <span>GH₵<?= number_format($subtotal, 2) ?></span>
          </div>
          <div class="summary-row">
            <span class="lbl">Delivery fee</span>
            <span>GH₵<?= number_format($delivery, 2) ?></span>
          </div>
          <div class="summary-row total">
            <span class="lbl">Total</span>
            <span>GH₵<?= number_format($total, 2) ?></span>
          </div>

          <button type="submit" name="place_order" class="btn-place" id="place-btn">
            <i class="bi bi-lock-fill"></i>
            Place Order — GH₵<?= number_format($total, 2) ?>
          </button>

          <div class="secure-note">
            <i class="bi bi-shield-lock-fill"></i>
            Encrypted &amp; secure checkout
          </div>
        </div>
      </div>

    </div><!-- /checkout-grid -->
  </form>

</div><!-- /page-wrap -->

<!-- ── SUCCESS OVERLAY ── -->
<div class="success-overlay <?= $order_placed ? 'show' : '' ?>" id="success-overlay">
  <div class="success-card">
    <div class="success-icon">✅</div>
    <h2>Order Placed!</h2>
    <p>Thank you, <strong><?= strtok($username, ' ') ?></strong>! Your order has been received and is being processed.</p>
    <p style="font-size:13px;color:var(--muted);">Your order reference:</p>
    <div class="order-ref">DS-<?= str_pad($order_id_placed ?: '0000', 5, '0', STR_PAD_LEFT) ?></div>

    <?php
    $payment_label = match($_POST['payment'] ?? 'mock') {
        'momo'       => 'MTN Mobile Money',
        'vodafone'   => 'Vodafone Cash',
        'airteltigo' => 'AirtelTigo Money',
        'card'       => 'Debit / Credit Card',
        default      => 'Cash on Delivery',
    };
    ?>
    <p style="font-size:13px;color:var(--muted);margin-bottom:20px;">
      Payment: <strong style="color:var(--text);"><?= $payment_label ?></strong><br>
      Total: <strong style="color:var(--text);">GH₵<?= number_format($total, 2) ?></strong>
    </p>

    <div class="success-btns">
      <a href="orders.php" class="btn-track"><i class="bi bi-bag-check-fill"></i>Track Order</a>
      <a href="index.php"  class="btn-continue"><i class="bi bi-shop"></i>Continue Shopping</a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Show MoMo fields for mobile money methods
function toggleMoMo(method) {
  const fields  = document.getElementById('momo-fields');
  const netSel  = document.getElementById('momo-net');
  const isMoMo  = ['mtn','vodafone','airteltigo'].includes(method) ||
                  ['momo','vodafone','airteltigo'].includes(method);
  fields.classList.toggle('show', isMoMo);

  // Auto-select correct network
  if (method === 'vodafone')   netSel.value = 'vodafone';
  else if (method === 'airteltigo') netSel.value = 'airteltigo';
  else if (method === 'mtn' || method === 'momo') netSel.value = 'mtn';
}

// Show loading on submit
document.getElementById('checkout-form').addEventListener('submit', function() {
  const btn = document.getElementById('place-btn');
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing…';
  btn.disabled = true;
});

// Close success overlay on outside click
document.getElementById('success-overlay').addEventListener('click', function(e) {
  if (e.target === this) {
    if (window.DigiLoader) {
      window.DigiLoader.navigate('index.php', 450);
      return;
    }
    window.location.href = 'index.php';
  }
});
</script>
<?php include __DIR__ . '/includes/compact_ui.php'; ?>
<?php include __DIR__ . '/includes/elite_motion.php'; ?>
<?php include __DIR__ . '/includes/loading_ui.php'; ?>
<?php include __DIR__ . '/includes/help_widget.php'; ?>
</body>
</html>
