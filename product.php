<?php
// ─────────────────────────────────────────────
//  Digi Shop — Product Detail Page
//  Path: /digishop/product.php
// ─────────────────────────────────────────────
session_start();
require_once 'admin/includes/db.php';
$conn->query("CREATE TABLE IF NOT EXISTS product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit(); }

// ── Fetch product ─────────────────────────────
$stmt = $conn->prepare("
    SELECT p.*, c.name AS category, c.slug AS cat_slug, u.name AS vendor
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN users u ON u.id = p.vendor_id
    WHERE p.id = ? AND p.status = 'approved'
");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) { header('Location: index.php'); exit(); }

// ── Reviews ───────────────────────────────────
// Create reviews table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    user_id     INT NOT NULL,
    rating      TINYINT NOT NULL DEFAULT 5,
    comment     TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    UNIQUE KEY uq_review (product_id, user_id)
)");

// ── Handle review submission ──────────────────
$review_error = $review_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_error = 'Please sign in to leave a review.';
    } else {
        $uid    = (int)$_SESSION['user_id'];
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $comment = trim($_POST['comment'] ?? '');
        if (!$comment) {
            $review_error = 'Please write a comment.';
        } else {
            $stmt2 = $conn->prepare("INSERT INTO reviews (product_id, user_id, rating, comment)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment), created_at=NOW()");
            $stmt2->bind_param('iiis', $id, $uid, $rating, $comment);
            $stmt2->execute();
            $review_success = 'Your review has been posted!';
        }
    }
}

// ── Handle add to wishlist ─────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, product_id INT NOT NULL,
    added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wish (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)");

$in_wishlist = false;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $r = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND product_id=$id");
    $in_wishlist = $r->num_rows > 0;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_wishlist'])) {
        if ($in_wishlist) {
            $conn->query("DELETE FROM wishlist WHERE user_id=$uid AND product_id=$id");
            $in_wishlist = false;
        } else {
            $conn->query("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES ($uid, $id)");
            $in_wishlist = true;
        }
    }
}

// ── Fetch reviews ─────────────────────────────
$reviews = $conn->query("
    SELECT r.*, u.name AS reviewer
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    WHERE r.product_id = $id
    ORDER BY r.created_at DESC
");
$review_count = $reviews->num_rows;

$avg_rating = 0;
if ($review_count > 0) {
    $r = $conn->query("SELECT AVG(rating) AS avg FROM reviews WHERE product_id=$id");
    $avg_rating = round($r->fetch_assoc()['avg'], 1);
}

// ── Rating breakdown ──────────────────────────
$rating_counts = [5=>0, 4=>0, 3=>0, 2=>0, 1=>0];
$reviews->data_seek(0);
while ($rev = $reviews->fetch_assoc()) {
    $rating_counts[$rev['rating']]++;
}
$reviews->data_seek(0);

// ── Related products ──────────────────────────
$related = $conn->query("
    SELECT p.id, p.name, p.price, p.image, c.name AS category
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.category_id = {$product['category_id']}
      AND p.id != $id
      AND p.status = 'approved'
    ORDER BY RAND()
    LIMIT 4
");

// ── Cart count ────────────────────────────────
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $r = $conn->query("SELECT COALESCE(SUM(quantity),0) AS c FROM cart WHERE user_id=$uid");
    $cart_count = (int)$r->fetch_assoc()['c'];
} else {
    $cart_count = array_sum($_SESSION['cart'] ?? []);
}

$is_logged  = isset($_SESSION['user_id']);
$user_name  = htmlspecialchars($_SESSION['name'] ?? '');

$img_emoji = match($product['category'] ?? '') {
    'Electronics'  => '📱', 'Fashion'     => '👗',
    'Food & Drink' => '🍫', 'Home & Living'=> '🏠', default => '📦'
};
$out_of_stock = $product['stock'] <= 0;
$low_stock    = !$out_of_stock && $product['stock'] <= 5;
$gallery = [];
$galleryRes = $conn->query("SELECT image FROM product_images WHERE product_id = $id ORDER BY sort_order ASC, id ASC");
if ($galleryRes) {
    while ($row = $galleryRes->fetch_assoc()) {
        if (!empty($row['image']) && file_exists('uploads/'.$row['image'])) {
            $gallery[] = $row['image'];
        }
    }
}
if (!$gallery && !empty($product['image']) && file_exists('uploads/'.$product['image'])) {
    $gallery[] = $product['image'];
}
$main_gallery_image = $gallery[0] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($product['name']) ?> — Digi Shop</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  :root {
    --accent: #F59E0B;
    --accent-dark: #D97706;
    --dark: #0E1117;
    --text: #111827;
    --muted: #6B7280;
    --border: #E5E7EB;
    --bg: #F3F4F8;
    --white: #FFFFFF;
    --radius: 12px;
    --radius-lg: 16px;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); overflow-x: hidden; }

  /* ── NAVBAR ── */
  .navbar { background: var(--dark); height: 64px; display: flex; align-items: center; padding: 0 24px; gap: 16px; position: sticky; top: 0; z-index: 200; }
  .nav-logo { display: flex; align-items: center; gap: 8px; text-decoration: none; flex-shrink: 0; }
  .nav-logo-icon { width: 32px; height: 32px; border-radius: 7px; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 900; color: #000; }
  .nav-logo-text { font-size: 18px; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
  .nav-logo-text span { color: var(--accent); }
  .nav-search { flex: 1; max-width: 420px; display: flex; align-items: center; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; overflow: hidden; }
  .nav-search input { flex: 1; background: transparent; border: none; outline: none; padding: 9px 14px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13.5px; color: #fff; }
  .nav-search input::placeholder { color: rgba(255,255,255,0.35); }
  .nav-search button { background: var(--accent); border: none; padding: 9px 14px; color: #000; font-size: 14px; cursor: pointer; }
  .nav-right { display: flex; align-items: center; gap: 8px; margin-left: auto; }
  .nav-btn { display: flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 7px; font-size: 13px; font-weight: 600; text-decoration: none; transition: background .15s; }
  .nav-btn-ghost { color: rgba(255,255,255,0.7); }
  .nav-btn-ghost:hover { background: rgba(255,255,255,0.08); color: #fff; }
  .nav-btn-accent { background: var(--accent); color: #000; }
  .nav-btn-accent:hover { background: var(--accent-dark); color: #000; }
  .cart-btn { position: relative; width: 38px; height: 38px; border-radius: 8px; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; font-size: 16px; transition: background .15s; }
  .cart-btn:hover { background: rgba(255,255,255,0.15); color: #fff; }
  .cart-count { position: absolute; top: -6px; right: -6px; width: 18px; height: 18px; border-radius: 50%; background: var(--accent); color: #000; font-size: 10px; font-weight: 800; display: flex; align-items: center; justify-content: center; }

  /* ── BREADCRUMB ── */
  .breadcrumb-bar { background: var(--white); border-bottom: 1px solid var(--border); padding: 12px 0; }
  .breadcrumb-inner { max-width: 1160px; margin: 0 auto; padding: 0 24px; display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); flex-wrap: wrap; }
  .breadcrumb-inner a { color: var(--muted); text-decoration: none; font-weight: 500; transition: color .15s; }
  .breadcrumb-inner a:hover { color: var(--text); }
  .breadcrumb-inner .sep { color: var(--border); }
  .breadcrumb-inner .current { color: var(--text); font-weight: 600; }

  /* ── PAGE LAYOUT ── */
  .page-wrap { max-width: 1160px; margin: 0 auto; padding: 32px 24px; }

  /* ── PRODUCT MAIN ── */
  .product-main { display: grid; grid-template-columns: 1fr 1fr; gap: 48px; margin-bottom: 48px; align-items: start; }
  @media(max-width: 768px) { .product-main { grid-template-columns: 1fr; gap: 24px; } }

  /* ── IMAGE SECTION ── */
  .image-section {}
  .main-image {
    width: 100%;
    aspect-ratio: 1;
    border-radius: var(--radius-lg);
    background: var(--white);
    border: 1px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    font-size: 100px;
    overflow: hidden;
    position: relative;
    margin-bottom: 12px;
  }
  .main-image img { width: 100%; height: 100%; object-fit: cover; }
  .stock-overlay {
    position: absolute; top: 14px; left: 14px;
    background: rgba(15,17,23,0.8);
    color: #fff; font-size: 11px; font-weight: 700;
    padding: 5px 12px; border-radius: 6px;
    backdrop-filter: blur(6px);
  }
  .stock-overlay.low { background: rgba(220,38,38,0.85); }
  .stock-overlay.oos { background: rgba(107,114,128,0.85); }

  .thumb-row { display: flex; gap: 8px; }
  .thumb {
    width: 72px; height: 72px; border-radius: 9px;
    border: 2px solid transparent;
    background: var(--white);
    display: flex; align-items: center; justify-content: center;
    font-size: 28px; cursor: pointer; overflow: hidden;
    transition: border-color .15s;
  }
  .thumb:hover, .thumb.active { border-color: var(--accent); }
  .thumb img { width: 100%; height: 100%; object-fit: cover; }

  /* ── INFO SECTION ── */
  .info-section {}
  .product-category { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--accent-dark); margin-bottom: 8px; }
  .product-name { font-size: 26px; font-weight: 800; letter-spacing: -0.025em; line-height: 1.2; color: var(--text); margin-bottom: 12px; }
  .product-vendor { font-size: 13px; color: var(--muted); margin-bottom: 16px; }
  .product-vendor a { color: var(--text); font-weight: 600; text-decoration: none; }

  /* ── RATING SUMMARY ── */
  .rating-summary { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
  .stars { display: flex; gap: 2px; }
  .star { font-size: 15px; color: #D1D5DB; }
  .star.filled { color: var(--accent); }
  .star.half { position: relative; color: #D1D5DB; }
  .star.half::after { content: '★'; position: absolute; left: 0; width: 50%; overflow: hidden; color: var(--accent); }
  .rating-num { font-size: 15px; font-weight: 800; color: var(--text); }
  .rating-count { font-size: 13px; color: var(--muted); }

  /* ── PRICE ── */
  .price-row { display: flex; align-items: baseline; gap: 12px; margin-bottom: 24px; }
  .price-main { font-size: 32px; font-weight: 800; color: var(--text); letter-spacing: -0.03em; }
  .price-main span { font-size: 18px; font-weight: 600; color: var(--muted); }
  .price-old { font-size: 18px; color: var(--muted); text-decoration: line-through; }
  .price-badge { font-size: 11px; font-weight: 700; background: #FEF3C7; color: #92400E; padding: 3px 9px; border-radius: 5px; }

  /* ── DIVIDER ── */
  .info-divider { height: 1px; background: var(--border); margin: 20px 0; }

  /* ── DESCRIPTION ── */
  .desc-text { font-size: 14px; color: var(--muted); line-height: 1.75; margin-bottom: 20px; }

  /* ── QTY + ADD TO CART ── */
  .qty-row { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; }
  .qty-control { display: flex; align-items: center; border: 1px solid var(--border); border-radius: 9px; overflow: hidden; }
  .qty-btn { width: 38px; height: 46px; border: none; background: var(--bg); cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center; color: var(--text); transition: background .12s; font-weight: 600; }
  .qty-btn:hover { background: var(--border); }
  .qty-val { width: 52px; height: 46px; text-align: center; font-size: 16px; font-weight: 700; border: none; outline: none; font-family: 'Plus Jakarta Sans', sans-serif; background: var(--white); color: var(--text); }

  .btn-add-cart {
    flex: 1; height: 46px; background: var(--dark); color: #fff; border: none;
    border-radius: 9px; font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px; font-weight: 700; cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    transition: background .15s, transform .1s;
  }
  .btn-add-cart:hover { background: #1C2030; }
  .btn-add-cart:active { transform: scale(0.98); }
  .btn-add-cart.added { background: #059669; }
  .btn-add-cart:disabled { opacity: 0.45; cursor: not-allowed; }

  .btn-wishlist {
    width: 46px; height: 46px; border-radius: 9px;
    border: 1px solid var(--border); background: var(--white);
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; cursor: pointer; transition: all .15s; color: var(--muted);
    flex-shrink: 0;
  }
  .btn-wishlist:hover, .btn-wishlist.active { border-color: #EF4444; color: #EF4444; background: #FEF2F2; }

  /* ── META TAGS ── */
  .meta-tags { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
  .meta-tag { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; background: var(--bg); border: 1px solid var(--border); border-radius: 7px; padding: 7px 12px; color: var(--text); }
  .meta-tag i { color: var(--accent); font-size: 13px; }

  /* ── TABS ── */
  .tabs-section { margin-bottom: 48px; }
  .tab-nav { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 28px; }
  .tab-btn { padding: 12px 20px; font-size: 13px; font-weight: 700; color: var(--muted); background: none; border: none; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all .15s; font-family: 'Plus Jakarta Sans', sans-serif; }
  .tab-btn:hover { color: var(--text); }
  .tab-btn.active { color: var(--text); border-bottom-color: var(--dark); }
  .tab-pane { display: none; }
  .tab-pane.active { display: block; }

  /* ── SPECS TABLE ── */
  .specs-table { width: 100%; border-collapse: collapse; }
  .specs-table tr { border-bottom: 1px solid var(--border); }
  .specs-table tr:last-child { border-bottom: none; }
  .specs-table td { padding: 12px 16px; font-size: 13.5px; }
  .specs-table td:first-child { font-weight: 600; color: var(--muted); width: 40%; background: #FAFAFA; }
  .specs-table td:last-child { color: var(--text); }

  /* ── REVIEWS ── */
  .reviews-header { display: flex; align-items: flex-start; gap: 40px; margin-bottom: 32px; flex-wrap: wrap; }
  .reviews-score { text-align: center; }
  .score-big { font-size: 56px; font-weight: 800; letter-spacing: -0.04em; line-height: 1; color: var(--text); }
  .score-stars { display: flex; gap: 3px; justify-content: center; margin: 6px 0 4px; }
  .score-count { font-size: 12px; color: var(--muted); }

  .rating-bars { flex: 1; min-width: 200px; display: flex; flex-direction: column; gap: 6px; }
  .rating-bar-row { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--muted); }
  .rating-bar-track { flex: 1; height: 6px; background: var(--border); border-radius: 3px; overflow: hidden; }
  .rating-bar-fill { height: 100%; background: var(--accent); border-radius: 3px; transition: width .5s ease; }
  .rating-bar-row .count { min-width: 20px; text-align: right; font-weight: 600; color: var(--text); }

  .review-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; margin-bottom: 14px; }
  .review-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 10px; gap: 12px; }
  .reviewer-info { display: flex; align-items: center; gap: 10px; }
  .reviewer-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--accent); display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; color: #000; flex-shrink: 0; }
  .reviewer-name { font-size: 14px; font-weight: 700; color: var(--text); }
  .reviewer-date { font-size: 11px; color: var(--muted); }
  .review-stars { display: flex; gap: 2px; }
  .review-star { font-size: 13px; }
  .review-text { font-size: 13.5px; color: var(--muted); line-height: 1.65; }

  /* ── WRITE REVIEW ── */
  .write-review { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-top: 24px; }
  .write-review h5 { font-size: 15px; font-weight: 700; margin-bottom: 16px; }
  .star-select { display: flex; gap: 6px; margin-bottom: 16px; }
  .star-select input { display: none; }
  .star-select label { font-size: 28px; color: #D1D5DB; cursor: pointer; transition: color .1s; }
  .star-select label:hover,
  .star-select label.selected { color: var(--accent); }
  .form-label-sm { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: var(--text); margin-bottom: 6px; display: block; }
  textarea.form-control { border: 1px solid var(--border); border-radius: 8px; padding: 11px 14px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; color: var(--text); resize: vertical; }
  textarea.form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(245,158,11,0.12); outline: none; }
  .btn-review-submit { background: var(--dark); color: #fff; border: none; border-radius: 8px; padding: 10px 22px; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 13px; font-weight: 700; cursor: pointer; transition: background .15s; }
  .btn-review-submit:hover { background: #1C2030; }
  .alert-success { background: #D1FAE5; border: 1px solid #6EE7B7; color: #065F46; border-radius: 8px; padding: 12px 16px; font-size: 13px; margin-bottom: 14px; }
  .alert-error { background: #FEE2E2; border: 1px solid #FECACA; color: #991B1B; border-radius: 8px; padding: 12px 16px; font-size: 13px; margin-bottom: 14px; }
  .login-prompt { background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 20px; text-align: center; }
  .login-prompt p { font-size: 13px; color: var(--muted); margin-bottom: 10px; }
  .login-prompt a { color: var(--text); font-weight: 700; text-decoration: none; }

  /* ── RELATED PRODUCTS ── */
  .related-section {}
  .section-title { font-size: 18px; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
  .section-title i { color: var(--accent); }
  .related-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
  @media(max-width: 900px) { .related-grid { grid-template-columns: repeat(2, 1fr); } }
  @media(max-width: 480px) { .related-grid { grid-template-columns: 1fr 1fr; } }

  .rel-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; text-decoration: none; display: block; transition: box-shadow .2s, transform .2s; }
  .rel-card:hover { box-shadow: 0 6px 20px rgba(0,0,0,0.08); transform: translateY(-2px); }
  .rel-img { width: 100%; aspect-ratio: 1; display: flex; align-items: center; justify-content: center; font-size: 42px; background: var(--bg); overflow: hidden; }
  .rel-img img { width: 100%; height: 100%; object-fit: cover; }
  .rel-body { padding: 12px; }
  .rel-cat { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: var(--accent-dark); margin-bottom: 3px; }
  .rel-name { font-size: 13px; font-weight: 700; color: var(--text); line-height: 1.3; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .rel-price { font-size: 14px; font-weight: 800; color: var(--text); }
  .rel-price span { font-size: 11px; font-weight: 600; color: var(--muted); }

  /* ── TOAST ── */
  .toast-container { position: fixed; bottom: 24px; right: 24px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
  .toast-msg { background: var(--dark); color: #fff; padding: 12px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; animation: slideIn .3s ease; box-shadow: 0 8px 24px rgba(0,0,0,0.2); }
  .toast-msg i { color: var(--accent); }
  @keyframes slideIn { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
  @media(max-width: 768px) {
    .navbar { height: auto; padding: 12px 16px; flex-wrap: wrap; }
    .nav-search { order: 3; width: 100%; max-width: none; }
    .nav-right { width: 100%; justify-content: flex-end; flex-wrap: wrap; }
    .breadcrumb-inner, .page-wrap { padding-left: 16px; padding-right: 16px; }
    .page-wrap { padding-top: 24px; }
    .product-name { font-size: 22px; }
    .price-main { font-size: 28px; }
    .qty-row { flex-wrap: wrap; }
    .qty-control, .btn-add-cart { width: 100%; }
    .btn-wishlist { width: 100%; }
    .thumb-row { overflow-x: auto; padding-bottom: 4px; }
    .thumb { flex: 0 0 64px; width: 64px; height: 64px; }
    .tab-nav { overflow-x: auto; white-space: nowrap; }
    .review-header { flex-direction: column; align-items: flex-start; }
    .toast-container { left: 16px; right: 16px; bottom: 16px; }
    .toast-msg { width: 100%; }
  }
  @media(max-width: 480px) {
    .nav-logo-text { font-size: 16px; }
    .nav-btn { padding: 7px 10px; font-size: 12px; }
    .main-image { font-size: 72px; }
    .meta-tag { width: 100%; justify-content: center; }
    .related-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<!-- ── NAVBAR ── -->
<nav class="navbar">
  <a href="index.php" class="nav-logo">
    <div class="nav-logo-icon">D</div>
    <div class="nav-logo-text">Digi<span>Shop</span></div>
  </a>
  <form class="nav-search" method="GET" action="index.php">
    <input type="text" name="q" placeholder="Search products…">
    <button type="submit"><i class="bi bi-search"></i></button>
  </form>
  <div class="nav-right">
    <a href="cart.php" class="cart-btn">
      <i class="bi bi-bag"></i>
      <?php if ($cart_count > 0): ?>
        <span class="cart-count"><?= $cart_count ?></span>
      <?php endif; ?>
    </a>
    <?php if ($is_logged): ?>
      <span class="nav-btn nav-btn-ghost" style="cursor:default;"><i class="bi bi-person-fill"></i><?= strtok($user_name, ' ') ?></span>
      <a href="logout.php" class="nav-btn nav-btn-ghost"><i class="bi bi-box-arrow-right"></i></a>
    <?php else: ?>
      <a href="login.php"    class="nav-btn nav-btn-ghost d-none d-md-flex">Sign in</a>
      <a href="login.php" class="nav-btn nav-btn-accent">Login</a>
    <?php endif; ?>
  </div>
</nav>

<!-- ── BREADCRUMB ── -->
<div class="breadcrumb-bar">
  <div class="breadcrumb-inner">
    <a href="index.php">Home</a>
    <span class="sep">›</span>
    <?php if ($product['category']): ?>
      <a href="index.php?cat=<?= $product['category_id'] ?>"><?= htmlspecialchars($product['category']) ?></a>
      <span class="sep">›</span>
    <?php endif; ?>
    <span class="current"><?= htmlspecialchars(mb_strimwidth($product['name'], 0, 50, '…')) ?></span>
  </div>
</div>

<!-- ── MAIN ── -->
<div class="page-wrap">

  <!-- Product Main Block -->
  <div class="product-main">

    <!-- LEFT: Images -->
    <div class="image-section">
      <div class="main-image" id="main-img">
        <?php if ($main_gallery_image): ?>
          <img src="uploads/<?= htmlspecialchars($main_gallery_image) ?>" alt="<?= htmlspecialchars($product['name']) ?>" id="main-img-el">
        <?php else: ?>
          <span id="main-img-el"><?= $img_emoji ?></span>
        <?php endif; ?>

        <?php if ($out_of_stock): ?>
          <div class="stock-overlay oos">Out of Stock</div>
        <?php elseif ($low_stock): ?>
          <div class="stock-overlay low">Only <?= $product['stock'] ?> left!</div>
        <?php endif; ?>
      </div>

      <!-- Thumbnails (static demo — swap with real images in production) -->
      <div class="thumb-row">
        <?php if ($gallery): ?>
          <?php foreach ($gallery as $index => $image): ?>
            <div class="thumb <?= $index === 0 ? 'active' : '' ?>" onclick="setMainImage('uploads/<?= htmlspecialchars($image) ?>', this)">
              <img src="uploads/<?= htmlspecialchars($image) ?>" alt="">
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="thumb active"><?= $img_emoji ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- RIGHT: Info -->
    <div class="info-section">
      <div class="product-category"><?= htmlspecialchars($product['category'] ?? 'General') ?></div>
      <h1 class="product-name"><?= htmlspecialchars($product['name']) ?></h1>
      <div class="product-vendor">
        Sold by <a href="index.php?vendor=<?= $product['vendor_id'] ?>"><?= htmlspecialchars($product['vendor']) ?></a>
      </div>

      <!-- Rating -->
      <div class="rating-summary">
        <div class="stars">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <span class="star <?= $i <= round($avg_rating) ? 'filled' : '' ?>">★</span>
          <?php endfor; ?>
        </div>
        <?php if ($avg_rating > 0): ?>
          <span class="rating-num"><?= $avg_rating ?></span>
          <span class="rating-count">(<?= $review_count ?> review<?= $review_count !== 1 ? 's' : '' ?>)</span>
        <?php else: ?>
          <span class="rating-count">No reviews yet</span>
        <?php endif; ?>
      </div>

      <!-- Price -->
      <div class="price-row">
        <div class="price-main"><span>GH₵</span><?= number_format($product['price'], 2) ?></div>
      </div>

      <div class="info-divider"></div>

      <!-- Description -->
      <?php if ($product['description']): ?>
        <p class="desc-text"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
      <?php else: ?>
        <p class="desc-text">Quality product available on Digi Shop. Add to cart to order now.</p>
      <?php endif; ?>

      <!-- Meta tags -->
      <div class="meta-tags">
        <div class="meta-tag"><i class="bi bi-box-seam"></i> <?= $out_of_stock ? 'Out of stock' : $product['stock'].' in stock' ?></div>
        <div class="meta-tag"><i class="bi bi-truck"></i> Fast Delivery</div>
        <div class="meta-tag"><i class="bi bi-shield-check"></i> Verified Seller</div>
        <div class="meta-tag"><i class="bi bi-arrow-counterclockwise"></i> Returns Accepted</div>
      </div>

      <!-- Qty + Cart -->
      <div class="qty-row">
        <div class="qty-control">
          <button class="qty-btn" onclick="changeQty(-1)" <?= $out_of_stock ? 'disabled' : '' ?>>−</button>
          <input class="qty-val" type="number" id="qty-input" value="1" min="1" max="<?= $product['stock'] ?>">
          <button class="qty-btn" onclick="changeQty(1)"  <?= $out_of_stock ? 'disabled' : '' ?>>+</button>
        </div>
        <button class="btn-add-cart" id="add-cart-btn"
          <?= $out_of_stock ? 'disabled' : '' ?>
          onclick="addToCart(<?= $product['id'] ?>, '<?= htmlspecialchars(addslashes($product['name'])) ?>')">
          <i class="bi bi-bag-plus-fill"></i>
          <?= $out_of_stock ? 'Out of Stock' : 'Add to Cart' ?>
        </button>

        <!-- Wishlist -->
        <form method="POST">
          <input type="hidden" name="toggle_wishlist" value="1">
          <button type="submit" class="btn-wishlist <?= $in_wishlist ? 'active' : '' ?>" title="<?= $in_wishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>">
            <i class="bi bi-heart<?= $in_wishlist ? '-fill' : '' ?>"></i>
          </button>
        </form>
      </div>

      <!-- Buy Now -->
      <?php if (!$out_of_stock): ?>
      <a href="checkout.php?buy=<?= $product['id'] ?>" style="display:block;text-align:center;background:var(--accent);color:#000;border-radius:9px;padding:12px;font-size:14px;font-weight:800;text-decoration:none;transition:background .15s;" onmouseover="this.style.background='#D97706'" onmouseout="this.style.background='#F59E0B'">
        <i class="bi bi-lightning-fill"></i> Buy Now
      </a>
      <?php endif; ?>
    </div>
  </div>

  <!-- ── TABS ── -->
  <div class="tabs-section">
    <div class="tab-nav">
      <button class="tab-btn active" onclick="switchTab('description', this)">Description</button>
      <button class="tab-btn" onclick="switchTab('specs', this)">Specifications</button>
      <button class="tab-btn" onclick="switchTab('reviews', this)">
        Reviews <?php if ($review_count): ?><span style="background:#FEF3C7;color:#92400E;font-size:10px;padding:1px 7px;border-radius:10px;margin-left:4px;"><?= $review_count ?></span><?php endif; ?>
      </button>
    </div>

    <!-- Description Tab -->
    <div class="tab-pane active" id="tab-description">
      <div style="max-width:680px;">
        <p style="font-size:14.5px;color:var(--muted);line-height:1.8;margin-bottom:16px;">
          <?= $product['description'] ? nl2br(htmlspecialchars($product['description'])) : 'This product is available from a verified seller on Digi Shop. We ensure all listed products meet our quality standards. Contact the seller for more details.' ?>
        </p>
        <ul style="list-style:none;display:flex;flex-direction:column;gap:10px;">
          <li style="display:flex;align-items:center;gap:10px;font-size:14px;color:var(--text);">
            <span style="width:22px;height:22px;border-radius:50%;background:#D1FAE5;display:flex;align-items:center;justify-content:center;font-size:11px;color:#059669;flex-shrink:0;">✓</span>
            Authentic product from verified seller
          </li>
          <li style="display:flex;align-items:center;gap:10px;font-size:14px;color:var(--text);">
            <span style="width:22px;height:22px;border-radius:50%;background:#D1FAE5;display:flex;align-items:center;justify-content:center;font-size:11px;color:#059669;flex-shrink:0;">✓</span>
            Secure payment via MTN MoMo, card &amp; more
          </li>
          <li style="display:flex;align-items:center;gap:10px;font-size:14px;color:var(--text);">
            <span style="width:22px;height:22px;border-radius:50%;background:#D1FAE5;display:flex;align-items:center;justify-content:center;font-size:11px;color:#059669;flex-shrink:0;">✓</span>
            Fast delivery across Ghana
          </li>
          <li style="display:flex;align-items:center;gap:10px;font-size:14px;color:var(--text);">
            <span style="width:22px;height:22px;border-radius:50%;background:#D1FAE5;display:flex;align-items:center;justify-content:center;font-size:11px;color:#059669;flex-shrink:0;">✓</span>
            Returns &amp; refunds accepted within 7 days
          </li>
        </ul>
      </div>
    </div>

    <!-- Specs Tab -->
    <div class="tab-pane" id="tab-specs">
      <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;max-width:560px;">
        <table class="specs-table">
          <tr><td>Product Name</td><td><?= htmlspecialchars($product['name']) ?></td></tr>
          <tr><td>Category</td><td><?= htmlspecialchars($product['category'] ?? '—') ?></td></tr>
          <tr><td>Price</td><td>GH₵<?= number_format($product['price'], 2) ?></td></tr>
          <tr><td>Stock</td><td><?= $product['stock'] > 0 ? $product['stock'].' units available' : 'Out of stock' ?></td></tr>
          <tr><td>Seller</td><td><?= htmlspecialchars($product['vendor']) ?></td></tr>
          <tr><td>Listed On</td><td><?= date('F j, Y', strtotime($product['created_at'])) ?></td></tr>
          <tr><td>Product ID</td><td style="font-family:monospace;font-size:12px;">#<?= str_pad($product['id'], 5, '0', STR_PAD_LEFT) ?></td></tr>
          <tr><td>Status</td><td><span style="background:#D1FAE5;color:#065F46;font-size:11px;font-weight:700;padding:3px 9px;border-radius:5px;">Approved ✓</span></td></tr>
        </table>
      </div>
    </div>

    <!-- Reviews Tab -->
    <div class="tab-pane" id="tab-reviews">

      <?php if ($review_count > 0): ?>
      <!-- Reviews summary -->
      <div class="reviews-header">
        <div class="reviews-score">
          <div class="score-big"><?= $avg_rating > 0 ? $avg_rating : '—' ?></div>
          <div class="score-stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span style="font-size:18px;color:<?= $i <= round($avg_rating) ? 'var(--accent)' : '#D1D5DB' ?>;">★</span>
            <?php endfor; ?>
          </div>
          <div class="score-count"><?= $review_count ?> review<?= $review_count !== 1 ? 's' : '' ?></div>
        </div>
        <div class="rating-bars">
          <?php for ($star = 5; $star >= 1; $star--): ?>
            <?php $pct = $review_count > 0 ? round(($rating_counts[$star] / $review_count) * 100) : 0; ?>
            <div class="rating-bar-row">
              <span style="min-width:14px;"><?= $star ?>★</span>
              <div class="rating-bar-track">
                <div class="rating-bar-fill" style="width:<?= $pct ?>%;"></div>
              </div>
              <span class="count"><?= $rating_counts[$star] ?></span>
            </div>
          <?php endfor; ?>
        </div>
      </div>

      <!-- Individual reviews -->
      <?php $reviews->data_seek(0); while ($rev = $reviews->fetch_assoc()): ?>
      <div class="review-card">
        <div class="review-header">
          <div class="reviewer-info">
            <div class="reviewer-avatar"><?= strtoupper(substr($rev['reviewer'], 0, 1)) ?></div>
            <div>
              <div class="reviewer-name"><?= htmlspecialchars($rev['reviewer']) ?></div>
              <div class="reviewer-date"><?= date('M j, Y', strtotime($rev['created_at'])) ?></div>
            </div>
          </div>
          <div class="review-stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <span class="review-star" style="color:<?= $i <= $rev['rating'] ? 'var(--accent)' : '#D1D5DB' ?>;">★</span>
            <?php endfor; ?>
          </div>
        </div>
        <p class="review-text"><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
      </div>
      <?php endwhile; ?>
      <?php endif; ?>

      <!-- Write a Review -->
      <div class="write-review">
        <h5><?= $review_count > 0 ? 'Write a Review' : 'Be the first to review this product' ?></h5>

        <?php if ($review_error):  ?><div class="alert-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($review_error) ?></div><?php endif; ?>
        <?php if ($review_success): ?><div class="alert-success"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($review_success) ?></div><?php endif; ?>

        <?php if ($is_logged): ?>
        <form method="POST">
          <label class="form-label-sm">Your Rating</label>
          <div class="star-select" id="star-select">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>">
              <label for="star<?= $i ?>" onclick="setStarRating(<?= $i ?>)">★</label>
            <?php endfor; ?>
          </div>
          <input type="hidden" name="rating" id="rating-val" value="5">
          <div style="margin-bottom:14px;">
            <label class="form-label-sm">Your Comment</label>
            <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience with this product…"><?= htmlspecialchars($_POST['comment'] ?? '') ?></textarea>
          </div>
          <button type="submit" name="submit_review" class="btn-review-submit">
            <i class="bi bi-send-fill"></i> Post Review
          </button>
        </form>
        <?php else: ?>
        <div class="login-prompt">
          <p>You need to be signed in to write a review.</p>
          <a href="login.php?redirect=product.php?id=<?= $id ?>">Sign In</a> &nbsp;·&nbsp; <a href="register.php">Create Account</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ── RELATED PRODUCTS ── -->
  <?php if ($related->num_rows > 0): ?>
  <div class="related-section">
    <div class="section-title"><i class="bi bi-grid-fill"></i>More from <?= htmlspecialchars($product['category'] ?? 'this category') ?></div>
    <div class="related-grid">
      <?php while ($rel = $related->fetch_assoc()):
        $rel_emoji = match($rel['category'] ?? '') {
          'Electronics' => '📱', 'Fashion' => '👗',
          'Food & Drink' => '🍫', 'Home & Living' => '🏠', default => '📦'
        };
      ?>
      <a href="product.php?id=<?= $rel['id'] ?>" class="rel-card">
        <div class="rel-img">
          <?php if ($rel['image'] && file_exists('uploads/'.$rel['image'])): ?>
            <img src="uploads/<?= htmlspecialchars($rel['image']) ?>" alt="">
          <?php else: ?>
            <?= $rel_emoji ?>
          <?php endif; ?>
        </div>
        <div class="rel-body">
          <div class="rel-cat"><?= htmlspecialchars($rel['category'] ?? '') ?></div>
          <div class="rel-name"><?= htmlspecialchars($rel['name']) ?></div>
          <div class="rel-price"><span>GH₵</span><?= number_format($rel['price'], 2) ?></div>
        </div>
      </a>
      <?php endwhile; ?>
    </div>
  </div>
  <?php endif; ?>

</div><!-- /page-wrap -->

<div class="toast-container" id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── TAB SWITCHING ─────────────────────────────
function switchTab(name, btn) {
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  btn.classList.add('active');
}

// ── QTY CONTROL ───────────────────────────────
function changeQty(delta) {
  const input = document.getElementById('qty-input');
  const max   = parseInt(input.max) || 99;
  input.value = Math.min(max, Math.max(1, parseInt(input.value) + delta));
}

// ── ADD TO CART ───────────────────────────────
function addToCart(productId, name) {
  const qty = parseInt(document.getElementById('qty-input').value) || 1;
  const btn = document.getElementById('add-cart-btn');

  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Adding…';
  btn.disabled = true;

  fetch('cart_action.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `action=add&product_id=${productId}&qty=${qty}`
  })
  .then(r => r.json())
  .then(data => {
    btn.innerHTML = '<i class="bi bi-check-lg"></i> Added to Cart!';
    btn.classList.add('added');

    const badge = document.querySelector('.cart-count');
    if (data.cart_count > 0) {
      if (badge) badge.textContent = data.cart_count;
      else {
        const cartBtn = document.querySelector('.cart-btn');
        const span = document.createElement('span');
        span.className = 'cart-count';
        span.textContent = data.cart_count;
        cartBtn.appendChild(span);
      }
    }
    showToast(`<i class="bi bi-bag-check-fill"></i> "${name}" × ${qty} added to cart`);

    setTimeout(() => {
      btn.innerHTML = '<i class="bi bi-bag-plus-fill"></i> Add to Cart';
      btn.classList.remove('added');
      btn.disabled = false;
    }, 2000);
  })
  .catch(() => {
    showToast('<i class="bi bi-exclamation-circle"></i> Please sign in to add items');
    btn.innerHTML = '<i class="bi bi-bag-plus-fill"></i> Add to Cart';
    btn.disabled = false;
  });
}

// ── THUMB SELECTOR ────────────────────────────
function selectThumb(el) {
  document.querySelectorAll('.thumb').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
}

function setMainImage(src, el) {
  const main = document.getElementById('main-img-el');
  if (!main) return;
  if (main.tagName !== 'IMG') return;
  main.src = src;
  selectThumb(el);
}

// ── STAR RATING ───────────────────────────────
function setStarRating(val) {
  document.getElementById('rating-val').value = val;
  const labels = document.querySelectorAll('#star-select label');
  labels.forEach((label, i) => {
    const starVal = 5 - i;
    label.classList.toggle('selected', starVal <= val);
  });
}
// Default 5 stars selected
setStarRating(5);

// ── TOAST ─────────────────────────────────────
function showToast(msg) {
  const container = document.getElementById('toast-container');
  const toast = document.createElement('div');
  toast.className = 'toast-msg';
  toast.innerHTML = msg;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 3500);
}

// Auto-switch to reviews tab if URL has #reviews
if (window.location.hash === '#reviews') {
  switchTab('reviews', document.querySelectorAll('.tab-btn')[2]);
}
</script>
<?php include __DIR__ . '/includes/compact_ui.php'; ?>
<?php include __DIR__ . '/includes/elite_motion.php'; ?>
<?php include __DIR__ . '/includes/loading_ui.php'; ?>
<?php include __DIR__ . '/includes/help_widget.php'; ?>
</body>
</html>
