<?php
session_start();
require_once 'admin/includes/db.php';
require_once 'admin/includes/settings.php';

$settings = get_admin_settings($conn);
$support_email = htmlspecialchars($settings['support_email'] ?? 'support@digishop.com');
$support_phone = htmlspecialchars($settings['support_phone'] ?? '+233 20 000 0000');
$business_address = htmlspecialchars($settings['business_address'] ?? 'Accra, Ghana');
$store_name = htmlspecialchars($settings['store_name'] ?? 'Digi Shop');
$support_phone_link = preg_replace('/[^0-9+]/', '', $settings['support_phone'] ?? '+233200000000');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer Service - <?= $store_name ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root{--accent:#F59E0B;--dark:#0E1117;--text:#111827;--muted:#6B7280;--border:#E5E7EB;--bg:#F3F4F8;--white:#fff;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text);}
.wrap{max-width:980px;margin:0 auto;padding:32px 20px 48px;}
.topbar{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:24px;}
.back-link{text-decoration:none;color:var(--muted);font-size:13px;font-weight:700;display:inline-flex;align-items:center;gap:8px;}
.hero{background:linear-gradient(135deg,#0f172a 0%,#1f2937 100%);border-radius:22px;padding:28px;color:#fff;box-shadow:0 20px 40px rgba(15,23,42,.16);}
.hero h1{font-size:28px;font-weight:800;letter-spacing:-.03em;margin-bottom:10px;}
.hero p{font-size:14px;color:rgba(255,255,255,.72);max-width:640px;line-height:1.6;}
.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:24px;}
.card{background:var(--white);border:1px solid var(--border);border-radius:18px;padding:18px;box-shadow:0 12px 28px rgba(15,23,42,.05);}
.card h3{font-size:15px;font-weight:800;margin-bottom:8px;}
.card p{font-size:13px;color:var(--muted);line-height:1.6;margin-bottom:14px;}
.action{display:inline-flex;align-items:center;gap:8px;text-decoration:none;background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:10px 12px;color:var(--text);font-size:13px;font-weight:700;}
.faq{margin-top:24px;display:grid;gap:12px;}
.faq-item{background:var(--white);border:1px solid var(--border);border-radius:16px;padding:16px 18px;}
.faq-item strong{display:block;font-size:14px;margin-bottom:6px;}
.faq-item span{font-size:13px;color:var(--muted);line-height:1.6;}
@media(max-width:860px){.grid{grid-template-columns:1fr;}}
</style>
</head>
<body>
<div class="wrap">
  <div class="topbar">
    <a href="index.php" class="back-link"><i class="bi bi-arrow-left"></i> Back to shop</a>
  </div>

  <div class="hero">
    <h1>Customer Service</h1>
    <p>If you need help with an order, delivery, payment, returns, or your account, use one of the support options below and the team can assist you.</p>
  </div>

  <div class="grid">
    <div class="card">
      <h3>Call Support</h3>
      <p>Speak with customer service directly for urgent order or payment issues.</p>
      <a href="tel:<?= htmlspecialchars($support_phone_link) ?>" class="action"><i class="bi bi-telephone-fill"></i> <?= $support_phone ?></a>
    </div>
    <div class="card">
      <h3>Email Support</h3>
      <p>Send details like your order number, issue, and contact information.</p>
      <a href="mailto:<?= $support_email ?>" class="action"><i class="bi bi-envelope-fill"></i> <?= $support_email ?></a>
    </div>
    <div class="card">
      <h3>Store Address</h3>
      <p>For store-related inquiries and official support contact details.</p>
      <a href="#" class="action" data-no-loader><i class="bi bi-geo-alt-fill"></i> <?= $business_address ?></a>
    </div>
  </div>

  <div class="faq">
    <div class="faq-item"><strong>Order tracking</strong><span>Sign in and open the Orders page to review your order status and history.</span></div>
    <div class="faq-item"><strong>Returns and refunds</strong><span>Contact support with your order reference and reason for the request so the team can guide you properly.</span></div>
    <div class="faq-item"><strong>Payment help</strong><span>If your payment fails or you are unsure what to do at checkout, customer service can help confirm the correct next step.</span></div>
  </div>
</div>
<?php include __DIR__ . '/includes/compact_ui.php'; ?>
<?php include __DIR__ . '/includes/elite_motion.php'; ?>
<?php include __DIR__ . '/includes/loading_ui.php'; ?>
<?php include __DIR__ . '/includes/help_widget.php'; ?>
</body>
</html>
