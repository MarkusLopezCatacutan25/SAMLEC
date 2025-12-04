<?php  
session_start();  

ini_set('display_errors', 0);  
ini_set('log_errors', 1);  

include 'connections.php';  
include 'connections_user.php';  

function getAdminDb($connUser, $connPrimary) {  
    if (isset($connUser) && $connUser instanceof mysqli) return $connUser;  
    if (isset($connPrimary) && $connPrimary instanceof mysqli) return $connPrimary;  
    return null;  
}  

$dbAdmin = getAdminDb($connections_user ?? null, $connections ?? null);  
if (!$dbAdmin) {  
    error_log('user.php: FATAL - no DB connection available');  
    die('Database connection error');  
}  

if (!isset($_SESSION['email'])) {  
    header('Location: index.php');  
    exit;  
}  
$user_email = $_SESSION['email'];  

function findPrefConnection($connPrimary, $connAdmin) {  
    if (isset($connAdmin) && $connAdmin instanceof mysqli) {  
        $r = @mysqli_query($connAdmin, "SHOW TABLES LIKE 'user_preferences'");  
        if ($r && mysqli_num_rows($r) > 0) return $connAdmin;  
    }  
    if (isset($connPrimary) && $connPrimary instanceof mysqli) {  
        $r = @mysqli_query($connPrimary, "SHOW TABLES LIKE 'user_preferences'");  
        if ($r && mysqli_num_rows($r) > 0) return $connPrimary;  
    }  
    return null;  
}  

function returnJson($arr) {  
    header('Content-Type: application/json; charset=utf-8');  
    header('Cache-Control: no-cache, no-store, must-revalidate');  
    echo json_encode($arr);  
    exit;  
}  

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {  
    if ($_POST['action'] === 'save_preferences') {  
        error_log('user.php: save_preferences AJAX called');  
        
        $activity = trim($_POST['step1_activity'] ?? '');  
        $fit      = trim($_POST['step2_fit'] ?? '');  
        $colors   = $_POST['step3_colors'] ?? [];  
        $size     = trim($_POST['step4_size'] ?? '');  
        $features = $_POST['step5_features'] ?? [];  
        $budget   = trim($_POST['step6_budget'] ?? '');  
        $extra    = trim($_POST['step7_extra'] ?? '');  

        if (!$activity || !$fit || !$size || !$budget) {  
            error_log('user.php: validation failed - missing required fields');  
            returnJson(['success' => false, 'error' => 'Missing required fields']);  
        }  

        $prefConn = findPrefConnection($connections ?? null, $dbAdmin ?? null);  
        if (!$prefConn) {  
            error_log('user.php: user_preferences table not found');  
            returnJson(['success' => false, 'error' => 'Preferences table not found']);  
        }  

        $emailEsc = mysqli_real_escape_string($prefConn, $user_email);  
        $activityEsc = mysqli_real_escape_string($prefConn, $activity);  
        $fitEsc = mysqli_real_escape_string($prefConn, $fit);  
        $colorsStr = mysqli_real_escape_string($prefConn, implode(',', array_filter((array)$colors)));  
        $sizeEsc = mysqli_real_escape_string($prefConn, $size);  
        $featuresStr = mysqli_real_escape_string($prefConn, implode(',', array_filter((array)$features)));  
        $budgetEsc = mysqli_real_escape_string($prefConn, $budget);  
        $extraEsc = mysqli_real_escape_string($prefConn, $extra);  

        $checkSql = "SELECT user_email FROM user_preferences WHERE user_email = '{$emailEsc}' LIMIT 1";  
        $checkResult = mysqli_query($prefConn, $checkSql);  
        if ($checkResult === false) {  
            error_log('user.php: check query failed: ' . mysqli_error($prefConn));  
            returnJson(['success' => false, 'error' => 'DB check error: ' . mysqli_error($prefConn)]);  
        }  

        $exists = mysqli_num_rows($checkResult) > 0;  

        if ($exists) {  
            $upsertSql = "UPDATE user_preferences SET  
                activity = '{$activityEsc}',  
                fit = '{$fitEsc}',  
                colors = '{$colorsStr}',  
                size = '{$sizeEsc}',  
                features = '{$featuresStr}',  
                budget = '{$budgetEsc}',  
                extra = '{$extraEsc}',  
                updated_at = CURRENT_TIMESTAMP  
            WHERE user_email = '{$emailEsc}'";  
        } else {  
            $upsertSql = "INSERT INTO user_preferences   
                (user_email, activity, fit, colors, size, features, budget, extra)  
            VALUES   
                ('{$emailEsc}', '{$activityEsc}', '{$fitEsc}', '{$colorsStr}', '{$sizeEsc}', '{$featuresStr}', '{$budgetEsc}', '{$extraEsc}')";  
        }  

        $upsertResult = mysqli_query($prefConn, $upsertSql);  
        if ($upsertResult === false) {  
            error_log('user.php: upsert query failed: ' . mysqli_error($prefConn));  
            returnJson(['success' => false, 'error' => 'DB upsert error: ' . mysqli_error($prefConn)]);  
        }  

        error_log('user.php: upsert success');  
        returnJson(['success' => true]);  
    }  

    elseif ($_POST['action'] === 'clear_preferences') {  
        error_log('user.php: clear_preferences AJAX called');  
        
        $prefConn = findPrefConnection($connections ?? null, $dbAdmin ?? null);  
        if (!$prefConn) {  
            error_log('user.php: user_preferences table not found (clear)');  
            returnJson(['success' => false, 'error' => 'Preferences table not found']);  
        }  

        $emailEsc = mysqli_real_escape_string($prefConn, $user_email);  
        $deleteSql = "DELETE FROM user_preferences WHERE user_email = '{$emailEsc}'";  
        
        $deleteResult = mysqli_query($prefConn, $deleteSql);  
        if ($deleteResult === false) {  
            error_log('user.php: delete query failed: ' . mysqli_error($prefConn));  
            returnJson(['success' => false, 'error' => 'DB delete error: ' . mysqli_error($prefConn)]);  
        }  

        error_log('user.php: delete success');  
        returnJson(['success' => true]);  
    }  
}  

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];  
$cart_count = count($_SESSION['cart']);  

$pref = null;  
if (isset($connections) && $connections instanceof mysqli) {  
    $emailEsc = mysqli_real_escape_string($connections, $user_email);  
    $prefSql = "SELECT * FROM user_preferences WHERE user_email = '{$emailEsc}' LIMIT 1";  
    $prefResult = @mysqli_query($connections, $prefSql);  
    if ($prefResult && mysqli_num_rows($prefResult) > 0) {  
        $pref = mysqli_fetch_assoc($prefResult);  
    }  
}  
if ($pref === null && isset($dbAdmin) && $dbAdmin instanceof mysqli && $dbAdmin !== $connections) {  
    $emailEsc = mysqli_real_escape_string($dbAdmin, $user_email);  
    $prefSql = "SELECT * FROM user_preferences WHERE user_email = '{$emailEsc}' LIMIT 1";  
    $prefResult = @mysqli_query($dbAdmin, $prefSql);  
    if ($prefResult && mysqli_num_rows($prefResult) > 0) {  
        $pref = mysqli_fetch_assoc($prefResult);  
    }  
}  
$hasPreferences = ($pref !== null) ? 1 : 0;  

$categories = [];  
$products = [];  
$bestSellers = [];  

if (isset($dbAdmin) && $dbAdmin instanceof mysqli) {  
    $catResult = @mysqli_query($dbAdmin, "SELECT category_id, category_name FROM categories ORDER BY category_name ASC");  
    if ($catResult) $categories = mysqli_fetch_all($catResult, MYSQLI_ASSOC);  

    $prodResult = @mysqli_query($dbAdmin, "SELECT * FROM products");  
    if ($prodResult) $products = mysqli_fetch_all($prodResult, MYSQLI_ASSOC);  

    $orderItemsExists = false;  
    $t = @mysqli_query($dbAdmin, "SHOW TABLES LIKE 'order_items'");  
    if ($t && mysqli_num_rows($t) > 0) $orderItemsExists = true;  

    if ($orderItemsExists) {  
        $bestSql = "SELECT p.*, COALESCE(SUM(oi.qty),0) AS total_sold   
                    FROM products p   
                    LEFT JOIN order_items oi ON oi.product_id = p.product_id   
                    GROUP BY p.product_id   
                    ORDER BY total_sold DESC LIMIT 12";  
        $bestResult = @mysqli_query($dbAdmin, $bestSql);  
        if ($bestResult) $bestSellers = mysqli_fetch_all($bestResult, MYSQLI_ASSOC);  
    } else {  
        $colCheck = @mysqli_query($dbAdmin, "SHOW COLUMNS FROM products LIKE 'solds'");  
        if ($colCheck && mysqli_num_rows($colCheck) > 0) {  
            $bestResult = @mysqli_query($dbAdmin, "SELECT * FROM products ORDER BY solds DESC LIMIT 12");  
            if ($bestResult) $bestSellers = mysqli_fetch_all($bestResult, MYSQLI_ASSOC);  
        }  
    }  
}  

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {  
    $pid = intval($_POST['product_id'] ?? 0);  
    if ($pid > 0) {  
        $_SESSION['cart'][] = $pid;  
    }  
    header('Location: user.php');  
    exit;  
}  

$personalizedProducts = [];  
if ($pref && !empty($products)) {  
    $preferredActivity = strtolower($pref['activity'] ?? '');  
    $preferredBudget   = strtolower($pref['budget'] ?? '');  

    foreach ($products as $p) {  
        $score = 0;  
        $nameLower = strtolower($p['product_name'] ?? '');  
        $price = (float)($p['product_price'] ?? 0);  
        
        if ($preferredActivity === 'gym' && (strpos($nameLower,'gym')!==false || strpos($nameLower,'dumbbell')!==false)) $score += 3;  
        if ($preferredActivity === 'basketball' && strpos($nameLower,'basketball')!==false) $score += 3;  
        if ($preferredActivity === 'running' && (strpos($nameLower,'running')!==false || strpos($nameLower,'shoe')!==false)) $score += 3;  
        if ($preferredActivity === 'yoga' && (strpos($nameLower,'yoga')!==false || strpos($nameLower,'mat')!==false)) $score += 3;  
        
        if ($preferredBudget === 'low'  && $price >= 500  && $price <= 1500) $score += 2;  
        if ($preferredBudget === 'mid'  && $price > 1500 && $price <= 3000) $score += 2;  
        if ($preferredBudget === 'high' && $price > 3000) $score += 2;  
        
        if ($score > 0) {  
            $p['_score'] = $score;  
            $personalizedProducts[] = $p;  
        }  
    }  
    usort($personalizedProducts, function($a,$b){ return ($b['_score'] ?? 0) <=> ($a['_score'] ?? 0); });  
    $personalizedProducts = array_slice($personalizedProducts, 0, 8);  
}  
?><!doctype html>  
<html lang="en">  
<head>  
<meta charset="utf-8">  
<meta name="viewport" content="width=device-width,initial-scale=1">  
<title>Radiant Fitness</title>  
<link rel="stylesheet" href="user_style.css">  
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">  
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">  
<style>  
.pref-indicator { max-width:1100px; margin:18px auto; display:flex; align-items:center; justify-content:space-between; padding:12px 16px; background:#f9f9f9; border-radius:8px; }  
.edit-pref-btn { padding:8px 12px; background:#3498db; color:#fff; border:none; border-radius:6px; cursor:pointer; font-size:14px; transition:all 0.3s; }  
.edit-pref-btn:hover { background:#2980b9; transform:scale(1.05); }  
.btn-danger { background:#e74c3c; }  
.btn-danger:hover { background:#c0392b; }  
.products { display:flex; flex-wrap:wrap; gap:16px; justify-content:center; }  
.product { width:200px; background:#fff; border-radius:8px; padding:10px; box-shadow:0 6px 16px rgba(0,0,0,0.06); text-align:center; }  
.product img { width:100%; height:140px; object-fit:cover; border-radius:6px; }  
.no-scroll { overflow:hidden; }  
.modal { position:fixed; inset:0; display:none; align-items:center; justify-content:center; z-index:999; }  
.modal.active { display:flex; }  
.modal-content { background:#fff; border-radius:8px; width:90%; max-width:900px; padding:20px; box-shadow:0 10px 40px rgba(0,0,0,0.3); max-height:90vh; overflow-y:auto; }  
.option-card { display:inline-block; margin:6px; cursor:pointer; }  
.option-card input { display:none; }  
.option-card .option-content { padding:10px 14px; border-radius:6px; border:2px solid #ddd; min-width:100px; text-align:center; transition:all 0.2s; }  
.option-card input:checked + .option-content { border-color:#3498db; background:#e8f4f8; color:#2980b9; font-weight:600; }  
</style>  
</head>  
<body>  
<header class="header">  
  <h1 class="site-title"><a href="user.php">RADIANT FITNESS</a></h1>  
  <div class="search-container">  
    <input type="text" id="search" placeholder="Search products...">  
    <button type="button" class="search-button"><i class="fas fa-search"></i></button>  
  </div>  
  <div class="header-info">  
    <nav class="navbar">  
      <ul>  
        <li><a href="user.php">Home</a></li>  
        <li class="cart-summary"><a href="cart.php"><i class="fas fa-shopping-cart"></i> <span><?php echo $cart_count; ?></span></a></li>  
        <li><a href="logout.php">Logout</a></li>  
      </ul>  
    </nav>  
  </div>  
</header>  

<div class="slideshow-container" id="slides">  
  <div class="slide active"><img src="gym1.jpg" alt="Slide 1"></div>  
  <div class="slide"><img src="gym2.jpg" alt="Slide 2"></div>  
  <div class="slide"><img src="gym3.png" alt="Slide 3"></div>  
  <div class="overlay-content">  
    <h2>Your Partner in Fitness</h2>  
    <p>Shop our range of high-quality fitness products and start your journey today.</p>  
    <a href="shop.php"><button class="cta-button">SHOP NOW</button></a>  
  </div>  
</div>  

<?php if ($hasPreferences): ?>  
  <div class="pref-indicator">  
    <div><strong>✓ Preferences saved</strong> <span style="margin-left:8px;color:#666;font-size:0.9rem;">(private)</span></div>  
    <div>  
      <button class="edit-pref-btn" type="button" onclick="openSurveyModal(true)">Edit</button>  
      &nbsp;  
      <button class="edit-pref-btn btn-danger" type="button" onclick="clearPreferences()">Clear</button>  
    </div>  
  </div>  
<?php else: ?>  
  <div style="max-width:1100px;margin:16px auto;text-align:center;">  
    <button class="edit-pref-btn" type="button" onclick="openSurveyModal(false)">Set Personal Preferences</button>  
  </div>  
<?php endif; ?>  

<section class="categories-container" aria-label="Shop by Category">  
  <div class="categories" style="display:flex; flex-wrap:wrap; gap:16px; justify-content:center;">  
    <?php if (!empty($categories)) : ?>  
      <?php foreach ($categories as $category): ?>  
        <a href="category.php?id=<?php echo (int)$category['category_id']; ?>" class="category" style="text-decoration:none; color:inherit; width:180px; text-align:center;">  
          <div class="category-icon" style="font-size:28px; margin-bottom:6px;">  
            <?php  
            $icons = ['Basketball'=>'fa-basketball-ball','Gym'=>'fa-dumbbell','Running'=>'fa-running','Swimming'=>'fa-swimmer','Volleyball'=>'fa-volleyball-ball'];  
            $icon = isset($icons[$category['category_name']]) ? $icons[$category['category_name']] : 'fa-tag';  
            ?>  
            <i class="fas <?php echo $icon; ?>"></i>  
          </div>  
          <p><?php echo htmlspecialchars($category['category_name']); ?></p>  
        </a>  
      <?php endforeach; ?>  
    <?php else: ?>  
      <p>No categories available.</p>  
    <?php endif; ?>  
  </div>  
</section>  

<?php if (!empty($personalizedProducts)): ?>  
<section class="products-container" aria-label="Personalized Picks">  
  <h3>Personalized Picks Just for You</h3>  
  <p style="margin-bottom:10px;color:#555;font-size:0.95rem;">Based on your preferences</p>  
  <div class="products">  
    <?php foreach ($personalizedProducts as $product): ?>  
      <div class="product">  
        <a href="product.php?id=<?php echo htmlspecialchars($product['product_id']); ?>">  
          <?php  
          $thumb = 'placeholder.jpg';  
          if (!empty($product['images'])) {  
            $imgs = array_filter(array_map('trim', explode(',', $product['images'])));  
            if (!empty($imgs)) { $candidate = 'uploads/'.$imgs[0]; if (file_exists($candidate)) $thumb = $candidate; }  
          }  
          ?>  
          <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">  
          <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>  
        </a>  
        <p class="price">₱<?php echo number_format((float)$product['product_price'],2); ?></p>  
        <form method="post"><input type="hidden" name="product_id" value="<?php echo (int)$product['product_id']; ?>"><button name="add_to_cart" class="add-to-cart-btn" type="submit">Add to cart</button></form>  
      </div>  
    <?php endforeach; ?>  
  </div>  
</section>  
<?php endif; ?>  

<section class="products-container" aria-label="Best Sellers">  
  <h3>Best Sellers</h3>  
  <div class="products">  
    <?php if (!empty($bestSellers)): foreach ($bestSellers as $product): ?>  
      <div class="product">  
        <a href="product.php?id=<?php echo htmlspecialchars($product['product_id']); ?>">  
          <?php  
          $thumb = 'placeholder.jpg';  
          if (!empty($product['images'])) {  
            $imgs = array_filter(array_map('trim', explode(',', $product['images'])));  
            if (!empty($imgs)) { $candidate = 'uploads/'.$imgs[0]; if (file_exists($candidate)) $thumb = $candidate; }  
          }  
          ?>  
          <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">  
          <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>  
        </a>  
        <p class="price">₱<?php echo number_format((float)$product['product_price'],2); ?></p>  
        <form method="post"><input type="hidden" name="product_id" value="<?php echo (int)$product['product_id']; ?>"><button name="add_to_cart" class="add-to-cart-btn" type="submit">Add to cart</button></form>  
      </div>  
    <?php endforeach; else: ?>  
      <p>No products available.</p>  
    <?php endif; ?>  
  </div>  
</section>  

<section><div class="about-me"><h1>ABOUT US</h1><div class="about-content"><div class="about-text"><p>Welcome to Radiant Fitness! We are passionate about helping you achieve your fitness goals with high-quality products and expert advice.</p></div><div class="about-gallery-grid"><img src="images/1.jpg" class="about-img-large" alt="Large" /><img src="images/2.jpg" class="about-img-small" alt="Small 1" /><img src="images/3.png" class="about-img-small" alt="Small 2" /></div></div></div></section>  

<footer class="footer"><p>&copy; 2025 Radiant Fitness. All rights reserved.</p></footer>  

<div id="overlayBlur" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:998;"></div>  
<div id="survey-modal" class="modal">  
  <div class="modal-content">  
    <span class="close-survey" type="button" onclick="closeSurveyModal()" style="position:absolute; right:16px; top:16px; cursor:pointer; font-size:24px; color:#999;">&times;</span>  
    <h2 style="text-align:center; margin-bottom:12px;">Personalize Your Fit</h2>  
    <div id="survey-progress" style="height:6px; background:#eee; border-radius:3px; overflow:hidden; margin:12px 0;">  
      <div id="progress-bar" style="width:0%; height:100%; background:#27ae60; transition:width 0.3s;"></div>  
    </div>  

    <form id="preference-form" onsubmit="return false;">  
      <div class="survey-step" id="step-1">  
        <h3>1) What is your primary workout activity?</h3>  
        <div class="options">  
          <label class="option-card"><input type="radio" name="step1_activity" value="gym" required><div class="option-content">Gym/Weightlifting</div></label>  
          <label class="option-card"><input type="radio" name="step1_activity" value="running"><div class="option-content">Running/Cardio</div></label>  
          <label class="option-card"><input type="radio" name="step1_activity" value="yoga"><div class="option-content">Yoga/Pilates</div></label>  
          <label class="option-card"><input type="radio" name="step1_activity" value="basketball"><div class="option-content">Basketball</div></label>  
        </div>  
      </div>  

      <div class="survey-step" id="step-2" style="display:none;">  
        <h3>2) What fit do you prefer in workout clothes?</h3>  
        <div class="options">  
          <label class="option-card"><input type="radio" name="step2_fit" value="slim" required><div class="option-content">Slim</div></label>  
          <label class="option-card"><input type="radio" name="step2_fit" value="regular"><div class="option-content">Regular</div></label>  
          <label class="option-card"><input type="radio" name="step2_fit" value="loose"><div class="option-content">Loose</div></label>  
        </div>  
      </div>  

      <div class="survey-step" id="step-3" style="display:none;">  
        <h3>3) What colors do you prefer?</h3>  
        <div class="options">  
          <label class="option-card"><input type="checkbox" name="step3_colors[]" value="black"><div class="option-content">Black</div></label>  
          <label class="option-card"><input type="checkbox" name="step3_colors[]" value="blue"><div class="option-content">Blue</div></label>  
          <label class="option-card"><input type="checkbox" name="step3_colors[]" value="red"><div class="option-content">Red</div></label>  
          <label class="option-card"><input type="checkbox" name="step3_colors[]" value="white"><div class="option-content">White</div></label>  
        </div>  
      </div>  

      <div class="survey-step" id="step-4" style="display:none;">  
        <h3>4) What is your typical size range?</h3>  
        <div class="options">  
          <label class="option-card"><input type="radio" name="step4_size" value="XS" required><div class="option-content">XS</div></label>  
          <label class="option-card"><input type="radio" name="step4_size" value="S"><div class="option-content">S</div></label>  
          <label class="option-card"><input type="radio" name="step4_size" value="M"><div class="option-content">M</div></label>  
          <label class="option-card"><input type="radio" name="step4_size" value="L"><div class="option-content">L</div></label>  
          <label class="option-card"><input type="radio" name="step4_size" value="XL"><div class="option-content">XL</div></label>  
          <label class="option-card"><input type="radio" name="step4_size" value="XXL"><div class="option-content">XXL</div></label>  
        </div>  
      </div>  

      <div class="survey-step" id="step-5" style="display:none;">  
        <h3>5) What features matter most to you?</h3>  
        <div class="options">  
          <label class="option-card"><input type="checkbox" name="step5_features[]" value="moisture"><div class="option-content">Moisture-wicking</div></label>  
          <label class="option-card"><input type="checkbox" name="step5_features[]" value="breathable"><div class="option-content">Breathable</div></label>  
          <label class="option-card"><input type="checkbox" name="step5_features[]" value="stretch"><div class="option-content">Stretch</div></label>  
          <label class="option-card"><input type="checkbox" name="step5_features[]" value="pockets"><div class="option-content">Pockets</div></label>  
        </div>  
      </div>  

      <div class="survey-step" id="step-6" style="display:none;">  
        <h3>6) What's your budget range per item?</h3>  
        <div class="options">  
          <label class="option-card"><input type="radio" name="step6_budget" value="low" required><div class="option-content">₱500 - ₱1500</div></label>  
          <label class="option-card"><input type="radio" name="step6_budget" value="mid"><div class="option-content">₱1500 - ₱3000</div></label>  
          <label class="option-card"><input type="radio" name="step6_budget" value="high"><div class="option-content">₱3000+</div></label>  
        </div>  
      </div>  

      <div class="survey-step" id="step-7" style="display:none;">  
        <h3>7) Optional: Any other preferences?</h3>  
        <textarea id="step7-extra" rows="4" style="width:100%; border:1px solid #ccc; border-radius:6px; padding:8px; font-family:inherit;" placeholder="Tell us more..."></textarea>  
      </div>  
    </form>  

    <div style="text-align:center; margin-top:16px; display:flex; gap:8px; justify-content:center;">  
      <button id="prevBtn" type="button" onclick="prevStep()" style="display:none; padding:8px 16px; background:#95a5a6; color:#fff; border:none; border-radius:6px; cursor:pointer;">Back</button>  
      <button id="nextBtn" type="button" onclick="nextStep()" style="padding:8px 16px; background:#3498db; color:#fff; border:none; border-radius:6px; cursor:pointer;">Next</button>  
      <button type="button" onclick="skipSurvey()" style="padding:8px 16px; background:#999; color:#fff; border:none; border-radius:6px; cursor:pointer;">Skip</button>  
    </div>  
  </div>  
</div>  

<script>  
const TOTAL_STEPS = 7;  
let currentStep = 1;  
let currentPref = <?php echo json_encode($pref ?: null); ?>;  
let hasPrefs = <?php echo $hasPreferences ? 'true' : 'false'; ?>;  

function showStep(n) {  
  for (let i=1; i<=TOTAL_STEPS; i++) {  
    const el = document.getElementById('step-'+i);  
    if (el) el.style.display = (i===n) ? 'block' : 'none';  
  }  
  const pct = Math.round(((n-1)/(TOTAL_STEPS-1))*100);  
  const bar = document.getElementById('progress-bar');  
  if (bar) bar.style.width = pct + '%';  
  document.getElementById('prevBtn').style.display = (n>1) ? 'inline-block' : 'none';  
  document.getElementById('nextBtn').textContent = (n===TOTAL_STEPS) ? 'Submit' : 'Next';  
}  

document.addEventListener('DOMContentLoaded', () => {
  showStep(currentStep);
  // Auto-open survey for users without preferences
  if (!hasPrefs) {
    setTimeout(() => openSurveyModal(false), 500);
  }
});  

function openSurveyModal(fromEdit) {  
  if (fromEdit && currentPref) prefillSurvey(currentPref);  
  currentStep = 1;  
  showStep(currentStep);  
  document.getElementById('survey-modal').classList.add('active');  
  document.getElementById('overlayBlur').style.display = 'block';  
  document.body.classList.add('no-scroll');  
}  

function closeSurveyModal() {  
  document.getElementById('survey-modal').classList.remove('active');  
  document.getElementById('overlayBlur').style.display = 'none';  
  document.body.classList.remove('no-scroll');  
}  

function prefillSurvey(pref) {  
  if (!pref) return;  
  const form = document.getElementById('preference-form');  
  form.querySelectorAll('input').forEach(i => i.checked = false);  
  document.getElementById('step7-extra').value = pref.extra || '';  
  
  if (pref.activity) {
    const actInput = document.querySelector('input[name="step1_activity"][value="'+pref.activity+'"]');
    if (actInput) actInput.checked = true;
  }
  if (pref.fit) {
    const fitInput = document.querySelector('input[name="step2_fit"][value="'+pref.fit+'"]');
    if (fitInput) fitInput.checked = true;
  }
  if (pref.colors) pref.colors.split(',').forEach(c => {
    const colorInput = document.querySelector('input[name="step3_colors[]"][value="'+c.trim()+'"]');
    if (colorInput) colorInput.checked = true;
  });
  if (pref.size) {
    const sizeInput = document.querySelector('input[name="step4_size"][value="'+pref.size+'"]');
    if (sizeInput) sizeInput.checked = true;
  }
  if (pref.features) pref.features.split(',').forEach(f => {
    const featureInput = document.querySelector('input[name="step5_features[]"][value="'+f.trim()+'"]');
    if (featureInput) featureInput.checked = true;
  });
  if (pref.budget) {
    const budgetInput = document.querySelector('input[name="step6_budget"][value="'+pref.budget+'"]');
    if (budgetInput) budgetInput.checked = true;
  }
}  

function validateRequired() {  
  const form = document.getElementById('preference-form');  
  return !![  
    form.querySelector('input[name="step1_activity"]:checked'),  
    form.querySelector('input[name="step2_fit"]:checked'),  
    form.querySelector('input[name="step4_size"]:checked'),  
    form.querySelector('input[name="step6_budget"]:checked')  
  ].every(x => x);  
}  

function collectData() {  
  const form = document.getElementById('preference-form');  
  const fd = new FormData();  
  const s1 = form.querySelector('input[name="step1_activity"]:checked'); if (s1) fd.append('step1_activity', s1.value);  
  const s2 = form.querySelector('input[name="step2_fit"]:checked'); if (s2) fd.append('step2_fit', s2.value);  
  form.querySelectorAll('input[name="step3_colors[]"]:checked').forEach(ch => fd.append('step3_colors[]', ch.value));  
  const s4 = form.querySelector('input[name="step4_size"]:checked'); if (s4) fd.append('step4_size', s4.value);  
  form.querySelectorAll('input[name="step5_features[]"]:checked').forEach(ch => fd.append('step5_features[]', ch.value));  
  const s6 = form.querySelector('input[name="step6_budget"]:checked'); if (s6) fd.append('step6_budget', s6.value);  
  fd.append('step7_extra', document.getElementById('step7-extra').value || '');  
  fd.append('action', 'save_preferences');  
  return fd;  
}  

function nextStep() {  
  if (currentStep < TOTAL_STEPS) { currentStep++; showStep(currentStep); return; }  
  if (!validateRequired()) { alert('Please complete all required fields'); return; }  
  
  const fd = collectData();  
  const nextBtn = document.getElementById('nextBtn');
  nextBtn.disabled = true;  
  const originalText = nextBtn.textContent;
  nextBtn.textContent = 'Saving...';  
  
  fetch('user.php', { method: 'POST', body: fd })  
    .then(r => r.text())  
    .then(text => {  
      try {  
        const res = JSON.parse(text);  
        if (res.success) {  
          closeSurveyModal();  
          alert('Preferences saved!');  
          window.location.reload();  
        } else {  
          alert('Error: ' + (res.error || 'Unknown'));  
          console.error('Error response:', res);  
        }  
      } catch (err) {  
        console.error('JSON parse error:', text);  
        alert('Server error. Check console.');  
      }  
      nextBtn.disabled = false;  
      nextBtn.textContent = originalText;  
    })  
    .catch(err => { alert('Network error'); console.error(err); nextBtn.disabled = false; nextBtn.textContent = originalText; });  
}  

function prevStep() { if (currentStep > 1) { currentStep--; showStep(currentStep); } }  
function skipSurvey() { closeSurveyModal(); }  

function clearPreferences() {  
  if (!confirm('Clear saved preferences?')) return;  
  const fd = new FormData();  
  fd.append('action', 'clear_preferences');  
  fetch('user.php', { method: 'POST', body: fd })  
    .then(r => r.text())  
    .then(text => {  
      try {  
        const res = JSON.parse(text);  
        if (res.success) {  
          alert('Preferences cleared');  
          window.location.reload();  
        } else {  
          alert('Error: ' + (res.error || 'Unknown'));  
        }  
      } catch(err) {  
        console.error('JSON parse error:', text);  
        alert('Server error');  
      }  
    })  
    .catch(err => { alert('Network error'); console.error(err); });  
}  

document.addEventListener('click', e => {  
  if (e.target?.classList?.contains('close-survey')) closeSurveyModal();  
});  

// Close modal when clicking overlay
document.getElementById('overlayBlur').addEventListener('click', closeSurveyModal);

(function() {  
  const slides = document.querySelectorAll('#slides .slide');  
  if (!slides || slides.length <= 1) return;  
  let idx = 0;  
  setInterval(() => {  
    slides[idx].classList.remove('active');  
    idx = (idx + 1) % slides.length;  
    slides[idx].classList.add('active');  
  }, 5000);  
})();  
</script>  
</body>  
</html>