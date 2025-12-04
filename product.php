<?php
session_start();
include("connections_user.php");

/* ---------- Normalize DB connection ---------- */
$conn = isset($connections) && $connections ? $connections
       : (isset($connections_user) && $connections_user ? $connections_user : null);

if (!$conn) {
    die("Database connection not available.");
}

/* ---------- Ensure cart exists ---------- */
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$cart_count = count($_SESSION['cart']);

/* ---------- Validate product id ---------- */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: user.php");
    exit;
}
$product_id = (int)$_GET['id'];

/* ---------- Fetch product ---------- */
$product_q = mysqli_query($conn, "SELECT * FROM products WHERE product_id = $product_id");
if (!$product_q) {
    echo "<script>alert('Failed to retrieve product.'); window.location.href='user.php';</script>";
    exit;
}
$product = mysqli_fetch_assoc($product_q);
if (!$product) {
    echo "<script>alert('Product not found.'); window.location.href='user.php';</script>";
    exit;
}

/* ---------- Fetch color variants if they exist ---------- */
$colors = [];
$color_q = mysqli_query($conn, 
    "SELECT color_id, color_name, sizeXS, sizeS, sizeM, sizeL, sizeXL, sizeXXL 
     FROM product_colors 
     WHERE product_id = $product_id 
     ORDER BY color_id ASC"
);

if ($color_q && mysqli_num_rows($color_q) > 0) {
    while ($row = mysqli_fetch_assoc($color_q)) {
        $colors[] = [
            'id' => (int)$row['color_id'],
            'name' => $row['color_name'],
            'sizeXS' => (int)$row['sizeXS'],
            'sizeS' => (int)$row['sizeS'],
            'sizeM' => (int)$row['sizeM'],
            'sizeL' => (int)$row['sizeL'],
            'sizeXL' => (int)$row['sizeXL'],
            'sizeXXL' => (int)$row['sizeXXL']
        ];
    }
}

/* ---------- Prepare sizes (from base product or selected color) ---------- */
$sizes = [
    "XS"  => isset($product['sizeXS'])  ? (int)$product['sizeXS']  : 0,
    "S"   => isset($product['sizeS'])   ? (int)$product['sizeS']   : 0,
    "M"   => isset($product['sizeM'])   ? (int)$product['sizeM']   : 0,
    "L"   => isset($product['sizeL'])   ? (int)$product['sizeL']   : 0,
    "XL"  => isset($product['sizeXL'])  ? (int)$product['sizeXL']  : 0,
    "XXL" => isset($product['sizeXXL']) ? (int)$product['sizeXXL'] : 0
];

/* ---------- Quantity ---------- */
$quantity = 1;

/* ---------- Add to cart ---------- */
if (isset($_POST['add_to_cart'])) {
    $selected_size = $_POST['size'] ?? null;
    $selected_color = $_POST['color'] ?? null;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    if ($product['product_type'] === 'Gym Equipments') {
        if (($product['stock'] ?? 0) <= 0) {
            echo "<script>alert('This product is out of stock.');</script>";
        } else {
            $_SESSION['cart'][] = [
                'product_id' => $product['product_id'],
                'size' => null,
                'color' => null,
                'quantity' => $quantity
            ];
            echo "<script>alert('Product added to cart!');</script>";
        }
    } else { // clothing wear
        if (empty($selected_color) && !empty($colors)) {
            echo "<script>alert('Please select a color.');</script>";
        } elseif (isset($sizes[$selected_size])) {
            $available = $sizes[$selected_size];
            if ($available <= 0) {
                echo "<script>alert('Selected size $selected_size is out of stock. Please choose another size.');</script>";
            } else {
                $_SESSION['cart'][] = [
                    'product_id' => $product['product_id'],
                    'size' => $selected_size,
                    'color' => !empty($selected_color) ? $selected_color : null,
                    'quantity' => $quantity
                ];
                $color_text = !empty($selected_color) ? " Color: $selected_color," : "";
                echo "<script>alert('Product added to cart!$color_text Size: $selected_size');</script>";
            }
        } else {
            echo "<script>alert('Selected size is not valid.');</script>";
        }
    }
}

/* ---------- Buy Now ---------- */
if (isset($_POST['buy_now'])) {
    $selected_size = $_POST['size'] ?? null;
    $selected_color = $_POST['color'] ?? null;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    if ($product['product_type'] === 'Gym Equipments') {
        if (($product['stock'] ?? 0) <= 0) {
            echo "<script>alert('This product is out of stock.');</script>";
        } else {
            $_SESSION['checkout_now'] = [
                ['product_id' => $product['product_id'], 'size' => null, 'color' => null, 'quantity' => $quantity]
            ];
            header("Location: checkout.php?buynow=1");
            exit;
        }
    } else {
        if (empty($selected_color) && !empty($colors)) {
            echo "<script>alert('Please select a color.');</script>";
        } elseif (isset($sizes[$selected_size])) {
            $available = $sizes[$selected_size];
            if ($available <= 0) {
                echo "<script>alert('Selected size $selected_size is out of stock. Please choose another size.');</script>";
            } else {
                $_SESSION['checkout_now'] = [
                    ['product_id' => $product['product_id'], 'size' => $selected_size, 'color' => !empty($selected_color) ? $selected_color : null, 'quantity' => $quantity]
                ];
                header("Location: checkout.php?buynow=1");
                exit;
            }
        } else {
            echo "<script>alert('Selected size is not valid.');</script>";
        }
    }
}

/* ---------- Description ---------- */
$description = isset($product['product_description'])
    ? htmlspecialchars($product['product_description'])
    : 'No description available.';

/* ---------- Build a clean image list ---------- */
$imageArray = [];
if (!empty($product['images'])) {
    $raw = explode(',', $product['images']);
    foreach ($raw as $img) {
        $img = trim($img);
        if ($img === '') continue;
        $fullPath = __DIR__ . '/uploads/' . $img;
        if (file_exists($fullPath)) {
            $imageArray[] = $img;
        }
    }
}

$usePlaceholder = empty($imageArray);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title><?php echo htmlspecialchars($product['product_name']); ?></title>
  <link rel="stylesheet" href="products_style.css" />
  <style>
    .color-selector {
      margin: 15px 0;
    }
    .color-selector label {
      display: block;
      font-weight: 600;
      margin-bottom: 10px;
      color: #333;
    }
    .color-options {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }
    .color-option {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 10px 12px;
      border: 2px solid #ddd;
      border-radius: 6px;
      cursor: pointer;
      transition: all 0.3s;
    }
    .color-option input[type="radio"] {
      cursor: pointer;
    }
    .color-option:hover {
      border-color: #3498db;
      background-color: #f0f8ff;
    }
    .color-option input[type="radio"]:checked + .color-label {
      font-weight: 600;
      color: #3498db;
    }
    .color-option input[type="radio"]:checked {
      accent-color: #3498db;
    }
    .color-label {
      cursor: pointer;
      user-select: none;
    }
  </style>
</head>
<body>
<header class="header">
  <h1 class="site-title">
    <a href="user.php" style="text-decoration:none; color:inherit;">RADIANT FITNESS</a>
  </h1>
  <div class="header-info">
    <div class="cart-summary">
      <a href="cart.php" style="text-decoration:none; color:inherit;">
        <span>Cart (<?php echo $cart_count; ?>)</span>
      </a>
    </div>
    <nav class="navbar">
      <ul>
        <li><a href="user.php">Home</a></li>
        <li><a href="logout.php">Logout</a></li>
      </ul>
    </nav>
  </div>
</header>

<div class="product-container">
  <div class="image-gallery">
    <?php if ($usePlaceholder): ?>
      <img src="assets/no-image.png"
           alt="No image available"
           class="main-image active"
           id="image-0">
    <?php else: ?>
      <?php foreach ($imageArray as $index => $image): ?>
        <img src="uploads/<?php echo htmlspecialchars($image); ?>"
             alt="<?php echo htmlspecialchars($product['product_name']); ?>"
             class="main-image <?php echo $index === 0 ? 'active' : ''; ?>"
             id="image-<?php echo $index; ?>" />
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!$usePlaceholder && count($imageArray) > 1): ?>
      <div class="navigation-buttons">
        <button class="nav-button" onclick="changeImage(-1)">&#10094;</button>
        <button class="nav-button" onclick="changeImage(1)">&#10095;</button>
      </div>

      <div class="thumbnail-images">
        <?php foreach ($imageArray as $index => $image): ?>
          <img src="uploads/<?php echo htmlspecialchars($image); ?>"
               alt="<?php echo htmlspecialchars($product['product_name']); ?>"
               class="thumbnail"
               onclick="setActiveImage(<?php echo $index; ?>)" />
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="product-details">
    <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>
    <p class="price">₱<?php echo number_format($product['product_price'], 2); ?></p>

    <?php if ($product['product_type'] === 'clothing wear' || $product['product_type'] === 'Gym Equipments'): ?>
      <form method="POST">
        <!-- COLOR SELECTOR (Only if product has color variants) -->
        <?php if (!empty($colors)): ?>
          <div class="color-selector">
            <label for="color">CHOOSE YOUR COLOR:</label>
            <div class="color-options">
              <?php foreach ($colors as $color): ?>
                <label class="color-option">
                  <input type="radio" name="color" value="<?php echo htmlspecialchars($color['name']); ?>" required>
                  <span class="color-label"><?php echo htmlspecialchars($color['name']); ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- SIZE SELECTOR -->
        <?php if ($product['product_type'] === 'clothing wear'): ?>
          <label for="size">CHOOSE YOUR SIZE:</label>
          <select name="size" id="size" required>
            <option value="">Select Size</option>
            <?php foreach ($sizes as $size => $stock): ?>
              <option value="<?php echo $size; ?>" <?php echo $stock <= 0 ? 'disabled' : ''; ?>>
                <?php echo $size; ?> <?php echo $stock <= 0 ? '(Out of Stock)' : ''; ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>

        <!-- QUANTITY CONTROL -->
        <div class="quantity-control">
          <button type="button" class="quantity-button" onclick="changeQuantity(-1)">-</button>
          <input type="number" name="quantity" id="quantity" value="<?php echo $quantity; ?>" min="1" readonly>
          <button type="button" class="quantity-button" onclick="changeQuantity(1)">+</button>
        </div>

        <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
        <button type="submit" name="add_to_cart" class="add-to-cart-button">ADD TO CART</button>
        <button type="submit" name="buy_now" class="checkout-button">BUY NOW</button>
      </form>
    <?php else: ?>
      <p>Available: <?php echo ($product['stock'] > 0) ? $product['stock'] : 'Out of Stock'; ?></p>
      <form method="POST">
        <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
        <div class="quantity-control">
          <button type="button" class="quantity-button" onclick="changeQuantity(-1)">-</button>
          <input type="number" name="quantity" id="quantity" value="<?php echo $quantity; ?>" min="1" readonly>
          <button type="button" class="quantity-button" onclick="changeQuantity(1)">+</button>
        </div>
        <button type="submit" name="add_to_cart" class="add-to-cart-button">ADD TO CART</button>
        <button type="submit" name="buy_now" class="checkout-button">BUY NOW</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="product-description">
  <h2>Product Description</h2>
  <p><?php echo nl2br($description); ?></p>
</div>

<footer class="footer" style="margin-top:40px;">
  <p>&copy; 2025 RADIANT FITNESS. All rights reserved.</p>
</footer>

<script>
let currentImageIndex = 0;
const images = document.querySelectorAll('.main-image');

function changeImage(n){
  if (!images.length) return;
  images[currentImageIndex].classList.remove('active');
  currentImageIndex += n;
  if (currentImageIndex >= images.length) currentImageIndex = 0;
  if (currentImageIndex < 0) currentImageIndex = images.length - 1;
  images[currentImageIndex].classList.add('active');
}

function setActiveImage(index){
  if (!images.length) return;
  images[currentImageIndex].classList.remove('active');
  currentImageIndex = index;
  images[currentImageIndex].classList.add('active');
}

setInterval(() => {
  if (images.length > 1) changeImage(1);
}, 3000);

function changeQuantity(dir){
  const q = document.getElementById('quantity');
  let val = parseInt(q.value) || 1;
  val = dir > 0 ? val + 1 : Math.max(1, val - 1);
  q.value = val;
}

// Optional: Update sizes when color changes (if you want color-specific stock)
document.addEventListener('change', function(e) {
  if (e.target.name === 'color') {
    console.log('Selected color:', e.target.value);
    // You could add logic here to update size availability based on selected color
  }
});
</script>
</body>
</html>