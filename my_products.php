<?php
// my_products.php — Admin: Manage Products

/* Handle AJAX for edit product (returns product + categories + colors) */
if (isset($_GET['action']) && $_GET['action'] === 'get_product' && isset($_GET['id'])) {
    require_once 'connections_user.php';
    header('Content-Type: application/json');

    $pid = (int)$_GET['id'];

    // Product
    $productQ = mysqli_query($connections_user, "SELECT * FROM products WHERE product_id = $pid");
    $product  = $productQ ? mysqli_fetch_assoc($productQ) : null;
    if (!$product) {
        echo json_encode(['success' => false, 'error' => 'Product not found']); exit;
    }

    // Assigned categories
    $assigned = [];
    $catQ = mysqli_query($connections_user, "SELECT category_id FROM product_categories WHERE product_id = $pid");
    while ($catQ && $r = mysqli_fetch_assoc($catQ)) {
        $assigned[] = (int)$r['category_id'];
    }

    // All categories
    $allCats = [];
    $catAll = mysqli_query($connections_user, "SELECT category_id, category_name FROM categories ORDER BY category_name");
    while ($catAll && $row = mysqli_fetch_assoc($catAll)) {
        $allCats[] = ['id' => (int)$row['category_id'], 'name' => $row['category_name']];
    }

    // Colors (optional)
    $colorRows = [];
    $colorQ = mysqli_query(
        $connections_user,
        "SELECT color_id, color_name, sizeXS, sizeS, sizeM, sizeL, sizeXL, sizeXXL
         FROM product_colors
         WHERE product_id = $pid
         ORDER BY color_id"
    );
    while ($colorQ && $cr = mysqli_fetch_assoc($colorQ)) {
        $colorRows[] = [
            'id'     => (int)$cr['color_id'],
            'name'   => $cr['color_name'],
            'sizeXS' => (int)$cr['sizeXS'],
            'sizeS'  => (int)$cr['sizeS'],
            'sizeM'  => (int)$cr['sizeM'],
            'sizeL'  => (int)$cr['sizeL'],
            'sizeXL' => (int)$cr['sizeXL'],
            'sizeXXL'=> (int)$cr['sizeXXL'],
        ];
    }

    // Existing images
    $existingImages = [];
    if (!empty($product['images'])) {
        $imgs = array_filter(array_map('trim', explode(',', $product['images'])));
        foreach ($imgs as $img) {
            $existingImages[] = [
                'path' => $img,
                'url' => 'uploads/' . $img,
                'exists' => file_exists(__DIR__ . '/uploads/' . $img)
            ];
        }
    }

    echo json_encode([
        'success'            => true,
        'product'            => $product,
        'categories'         => $allCats,
        'assignedCategories' => $assigned,
        'colors'             => $colorRows,
        'existingImages'     => $existingImages
    ]);
    exit;
}

/* Includes */
require_once 'connections_user.php';
require_once 'connections_orders.php';

/* Ensure uploads directory exists */
$uploadRoot = __DIR__ . '/uploads';
if (!is_dir($uploadRoot)) mkdir($uploadRoot, 0775, true);

/* Helpers */
function sanitize_filename($name) {
    return preg_replace('/[^\w\-.]+/', '_', trim($name)) ?: ('file_' . uniqid());
}
function save_uploaded_image($file, $cats = ['General']) {
    $base   = __DIR__ . '/uploads';
    $folder = preg_replace('/[^\w\-]/', '_', $cats[0] ?? 'General');
    $path   = $base . '/' . $folder;
    if (!is_dir($path)) mkdir($path, 0775, true);

    if (!is_uploaded_file($file['tmp_name'])) return null;

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $nameOnly = sanitize_filename(pathinfo($file['name'], PATHINFO_FILENAME));
    $filename = $nameOnly . '_' . time() . '.' . $ext;
    $target   = $path . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $target)) {
        return $folder . '/' . $filename;
    }
    return null;
}
function getCatNames($ids, $conn) {
    $names = [];
    foreach ($ids as $cid) {
        $r = mysqli_query($conn, "SELECT category_name FROM categories WHERE category_id=" . (int)$cid);
        if ($r && $row = mysqli_fetch_assoc($r)) $names[] = $row['category_name'];
    }
    return $names;
}
function getProductCategoryNames($pid, $conn) {
    $q = mysqli_query($conn, "SELECT c.category_name
                              FROM product_categories pc
                              JOIN categories c ON pc.category_id=c.category_id
                              WHERE pc.product_id=" . (int)$pid);
    $names = [];
    while ($q && $r = mysqli_fetch_assoc($q)) $names[] = $r['category_name'];
    return $names;
}

/* Delete product */
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    mysqli_query($connections_user, "DELETE FROM product_colors WHERE product_id=$id");
    mysqli_query($connections_user, "DELETE FROM product_categories WHERE product_id=$id");
    mysqli_query($connections_user, "DELETE FROM products WHERE product_id=$id");
    header("Location: my_products.php");
    exit;
}

/* Add/Edit Product */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = $_POST['id'] ?? null;
    $isAdd = empty($id);

    $name  = mysqli_real_escape_string($connections_user, $_POST['name']);
    $price = mysqli_real_escape_string($connections_user, $_POST['price']);
    $desc  = mysqli_real_escape_string($connections_user, $_POST['description']);

    $categories = $_POST['categories'] ?? [];
    $catNames   = getCatNames($categories, $connections_user);

    $sizes = $_POST['size'] ?? [];
    $XS    = (int)($sizes['XS'] ?? 0);
    $S     = (int)($sizes['S']  ?? 0);
    $M     = (int)($sizes['M']  ?? 0);
    $L     = (int)($sizes['L']  ?? 0);
    $XL    = (int)($sizes['XL'] ?? 0);
    $XXL   = (int)($sizes['XXL']?? 0);

    $product_type = 'clothing wear';

    $images = [];
    $errors = [];

    /* Image handling */
    if ($isAdd) {
        if (empty($_FILES['main_image']['name'])) {
            $errors[] = 'Main image required.';
        } else {
            $main = save_uploaded_image($_FILES['main_image'], $catNames);
            if ($main) $images[] = $main; else $errors[] = 'Main image upload failed.';
        }

        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['name'] as $k => $f) {
                if ($f) {
                    $file = [
                        'name'     => $f,
                        'type'     => $_FILES['images']['type'][$k],
                        'tmp_name' => $_FILES['images']['tmp_name'][$k],
                        'error'    => $_FILES['images']['error'][$k],
                        'size'     => $_FILES['images']['size'][$k]
                    ];
                    $saved = save_uploaded_image($file, $catNames);
                    if ($saved) $images[] = $saved;
                }
            }
        }
        if (count($images) < 5) {
            $errors[] = "Upload at least 4 additional images.";
        }
    } else {
        // Edit: preserve existing images unless explicitly removed
        $existingImages = $_POST['existing_images'] ?? [];
        $images = array_filter($existingImages);
        
        // Add new main image if provided
        if (!empty($_FILES['main_image']['name'])) {
            $img = save_uploaded_image($_FILES['main_image'], $catNames);
            if ($img) array_unshift($images, $img);
        }
        
        // Add new additional images
        if (!empty($_FILES['images']['name'][0])) {
            foreach ($_FILES['images']['name'] as $k => $f) {
                if ($f) {
                    $file = [
                        'name'     => $f,
                        'type'     => $_FILES['images']['type'][$k],
                        'tmp_name' => $_FILES['images']['tmp_name'][$k],
                        'error'    => $_FILES['images']['error'][$k],
                        'size'     => $_FILES['images']['size'][$k]
                    ];
                    $saved = save_uploaded_image($file, $catNames);
                    if ($saved) $images[] = $saved;
                }
            }
        }
    }

    if ($errors) {
        header("Location: my_products.php?error=" . urlencode(implode(' ', $errors)));
        exit;
    }

    $imgStr = mysqli_real_escape_string($connections_user, implode(',', array_filter($images)));

    /* Insert / Update product */
    if ($isAdd) {
        $sql = "INSERT INTO products
                (product_name, product_price, product_description, product_type,
                 sizeXS, sizeS, sizeM, sizeL, sizeXL, sizeXXL, images)
                VALUES
                ('$name', '$price', '$desc', '$product_type',
                 '$XS', '$S', '$M', '$L', '$XL', '$XXL', '$imgStr')";
        mysqli_query($connections_user, $sql);
        $pid = mysqli_insert_id($connections_user);
    } else {
        $upd = "UPDATE products SET
                product_name='$name',
                product_price='$price',
                product_description='$desc',
                product_type='$product_type',
                sizeXS='$XS',
                sizeS='$S',
                sizeM='$M',
                sizeL='$L',
                sizeXL='$XL',
                sizeXXL='$XXL'";
        
        if ($imgStr) {
            $upd .= ", images='$imgStr'";
        }
        mysqli_query($connections_user, $upd." WHERE product_id=".(int)$id);
        $pid = $id;
    }

    /* Categories - Multi-select support */
    mysqli_query($connections_user, "DELETE FROM product_categories WHERE product_id=$pid");
    foreach ($categories as $c) {
        $cid = (int)$c;
        mysqli_query(
            $connections_user,
            "INSERT IGNORE INTO product_categories(product_id, category_id)
             VALUES($pid, $cid)"
        );
    }

    /* Colors (optional) */
    mysqli_query($connections_user, "DELETE FROM product_colors WHERE product_id=$pid");

    if (!empty($_POST['colors']) && is_array($_POST['colors'])) {
        foreach ($_POST['colors'] as $colorRow) {
            $colorName = trim($colorRow['name'] ?? '');
            if ($colorName === '') continue;

            $cXS  = (int)($colorRow['sizeXS']  ?? 0);
            $cS   = (int)($colorRow['sizeS']   ?? 0);
            $cM   = (int)($colorRow['sizeM']   ?? 0);
            $cL   = (int)($colorRow['sizeL']   ?? 0);
            $cXL  = (int)($colorRow['sizeXL']  ?? 0);
            $cXXL = (int)($colorRow['sizeXXL'] ?? 0);

            $colorNameEsc = mysqli_real_escape_string($connections_user, $colorName);

            $sqlColor = "INSERT INTO product_colors
                         (product_id, color_name, sizeXS, sizeS, sizeM, sizeL, sizeXL, sizeXXL)
                         VALUES
                         ($pid, '$colorNameEsc', $cXS, $cS, $cM, $cL, $cXL, $cXXL)";
            mysqli_query($connections_user, $sqlColor);
        }
    }

    header("Location: my_products.php");
    exit;
}

/* Fetch products for listing */
$prods    = mysqli_query($connections_user, "SELECT * FROM products ORDER BY product_id DESC");
$products = $prods ? mysqli_fetch_all($prods, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Panel - Manage Products</title>
<link rel="stylesheet" href="css/my_product.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
input, textarea, select { font-family:'Poppins', sans-serif; font-size:14px; }
.image-gallery-edit { display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 10px; margin: 10px 0; }
.image-item { position: relative; width: 80px; height: 80px; border: 2px solid #ddd; border-radius: 6px; overflow: hidden; background: #f5f5f5; }
.image-item img { width: 100%; height: 100%; object-fit: cover; }
.image-item input[type="checkbox"] { position: absolute; top: 4px; left: 4px; width: 18px; height: 18px; cursor: pointer; }
.image-item.unchecked { opacity: 0.4; }
.remove-img { position: absolute; top: 4px; right: 4px; background: #dc3545; color: white; border: none; border-radius: 50%; width: 24px; height: 24px; cursor: pointer; font-size: 16px; display: none; }
.image-item:hover .remove-img { display: block; }
</style>
</head>
<body>
<?php include("nav1.php"); ?>
<h1 class="site-title" style="text-align:center;">RADIANT FIT</h1>

<div class="sidebar">
  <h2>Admin Menu</h2>
  <ul>
    <li><a href="admin.php">Dashboard</a></li>
    <li><a href="my_products.php">My Products</a></li>
    <li><a href="orders.php">Orders</a></li>
    <li><a href="modify_users.php">Users</a></li>
  </ul>
</div>

<main class="main-content" style="padding:16px;">
  <h1>Admin Panel - Manage Products</h1>
  <?php if (isset($_GET['error'])): ?>
    <div style="background:#ffe6e6;border:1px solid #f5c2c2;padding:12px;border-radius:6px;margin-bottom:10px;color:#721c24;">
      ❌ <?php echo htmlspecialchars($_GET['error']); ?>
    </div>
  <?php endif; ?>

  <button onclick="openAddProductModal()" style="background:#28a745;color:white;border:none;padding:10px 22px;border-radius:6px;cursor:pointer;font-weight:600;">
    + Add a New Product
  </button>

  <section style="margin-top:16px;">
    <?php foreach ($products as $p): ?>
      <?php
        $thumb = '';
        if (!empty($p['images'])) {
            $imgs = array_filter(explode(',', $p['images']));
            if ($imgs) $thumb = 'uploads/' . trim($imgs[0]);
        }
      ?>
      <article style="display:flex;align-items:center;justify-content:space-between;background:#fff;margin:8px 0;padding:12px;border:1px solid #eee;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.1);">
        <div style="display:flex;align-items:center;gap:12px;flex:1;">
          <div style="width:60px;height:60px;overflow:hidden;border-radius:6px;background:#f3f3f3;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <?php if ($thumb && file_exists($thumb)): ?>
              <img src="<?php echo $thumb; ?>" style="width:100%;height:auto;max-height:100%;object-fit:contain;">
            <?php else: ?>
              <span style="font-size:12px;color:#888;">No IMG</span>
            <?php endif; ?>
          </div>
          <div>
            <strong style="font-size:15px;"><?php echo htmlspecialchars($p['product_name']); ?></strong><br>
            <small style="color:#666;"><?php echo implode(', ', getProductCategoryNames($p['product_id'], $connections_user)); ?></small>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <strong style="font-size:14px;">₱<?php echo number_format($p['product_price'], 2); ?></strong>
          <button onclick="openEditModal(<?php echo $p['product_id']; ?>)" style="background:#007bff;color:#fff;border:none;padding:6px 12px;border-radius:4px;cursor:pointer;font-weight:600;">Edit</button>
          <a href="my_products.php?delete_id=<?php echo $p['product_id']; ?>"
             onclick="return confirm('Are you sure you want to delete this product?')"
             style="background:#dc3545;color:#fff;padding:6px 12px;border-radius:4px;text-decoration:none;cursor:pointer;font-weight:600;">Delete</a>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
</main>

<!-- Add Product Modal -->
<div id="addProductModal" class="modal"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;z-index:1000;overflow-y:auto;">
  <div class="modal-content"
       style="background:white;padding:24px;border-radius:8px;width:90%;max-width:500px;margin:20px auto;max-height:90vh;overflow-y:auto;">
    <span style="float:right;font-size:24px;cursor:pointer;font-weight:700;color:#666;"
          onclick="closeModal('addProductModal')">&times;</span>
    <h2 style="margin-top:0;">Add New Product</h2>

    <form action="my_products.php" method="POST" enctype="multipart/form-data"
          style="display:flex;flex-direction:column;gap:12px;">

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Product Name *</label>
        <input type="text" name="name" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
      </div>

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Price (₱) *</label>
        <input type="number" name="price" step="0.01" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
      </div>

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Description</label>
        <textarea name="description" rows="4" placeholder="Product details..." style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;resize:vertical;"></textarea>
      </div>

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Base Stock per Size</label>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
          <?php foreach (['XS','S','M','L','XL','XXL'] as $sz): ?>
            <div>
              <label style="font-size:12px;color:#666;"><?php echo $sz; ?></label>
              <input type="number" name="size[<?php echo $sz; ?>]" min="0" value="0" style="width:100%;padding:6px;border:1px solid #ddd;border-radius:4px;">
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div style="padding:12px;background:#f9f9f9;border-radius:4px;border:1px solid #eee;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
          <label style="font-weight:600;">Colors (Optional)</label>
          <button type="button" onclick="addColorRow('add')"
                  style="background:#17a2b8;color:#fff;border:none;padding:4px 8px;border-radius:4px;font-size:12px;cursor:pointer;">
            + Add Color
          </button>
        </div>
        <small style="color:#666;">Add colors only if product has multiple color variants.</small>
        <div id="colorRowsAdd" style="margin-top:8px;display:flex;flex-direction:column;gap:8px;"></div>
      </div>

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Main Image *</label>
        <input type="file" name="main_image" accept="image/*" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
      </div>

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Additional Images (min 4) *</label>
        <input type="file" name="images[]" multiple accept="image/*" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
      </div>

      <div>
        <label style="font-weight:600;display:block;margin-bottom:6px;">Categories (Select Multiple) *</label>
        <select name="categories[]" multiple required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;height:100px;">
          <?php
            $cQ = mysqli_query($connections_user, "SELECT * FROM categories ORDER BY category_name");
            while ($cQ && $r = mysqli_fetch_assoc($cQ)) {
                echo "<option value='{$r['category_id']}'>" . htmlspecialchars($r['category_name']) . "</option>";
            }
          ?>
        </select>
        <small style="color:#666;">Hold Ctrl/Cmd to select multiple</small>
      </div>

      <button type="submit" style="background:#28a745;color:#fff;padding:10px;border:none;border-radius:4px;cursor:pointer;font-weight:600;margin-top:10px;">
        Save Product
      </button>
    </form>
  </div>
</div>

<!-- Edit Product Modal -->
<div id="editProductModal" class="modal"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;z-index:1000;overflow-y:auto;">
  <div class="modal-content" id="editFormContainer"
       style="background:white;padding:24px;border-radius:8px;width:90%;max-width:500px;margin:20px auto;max-height:90vh;overflow-y:auto;">
  </div>
</div>

<script>
function openAddProductModal(){ 
  document.getElementById('addProductModal').style.display='flex'; 
}

function closeModal(id){ 
  document.getElementById(id).style.display='none'; 
}

function buildColorRowHTML(prefix, index, data) {
  data = data || {};
  const sizes = ['XS','S','M','L','XL','XXL'];
  let sizeInputs = sizes.map(sz => {
    const key = 'size' + sz;
    const val = data[key] != null ? data[key] : 0;
    return `
      <div>
        <label style="font-size:11px;">${sz}</label>
        <input type="number" name="colors[${index}][${key}]" min="0" value="${val}" style="width:100%;padding:6px;border:1px solid #ddd;border-radius:4px;">
      </div>
    `;
  }).join('');

  return `
    <div class="color-row" style="border:1px solid #ddd;border-radius:6px;padding:10px;position:relative;background:#fff;">
      <button type="button" onclick="removeColorRow(this)"
              style="position:absolute;top:4px;right:4px;border:none;background:transparent;color:#dc3545;font-size:18px;cursor:pointer;font-weight:bold;">&times;</button>
      <label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px;">Color Name</label>
      <input type="text" name="colors[${index}][name]" value="${data.name || ''}"
             placeholder="e.g. Red, Black, Blue" style="width:100%;padding:6px;margin-bottom:8px;border:1px solid #ddd;border-radius:4px;">
      <label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;">Stock per Size</label>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;">
        ${sizeInputs}
      </div>
    </div>
  `;
}

function addColorRow(prefix) {
  const containerId = (prefix === 'add') ? 'colorRowsAdd' : 'colorRowsEdit';
  const container = document.getElementById(containerId);
  if (!container) return;
  const index = container.children.length;
  const html = buildColorRowHTML(prefix, index, {});
  const wrapper = document.createElement('div');
  wrapper.innerHTML = html;
  container.appendChild(wrapper.firstElementChild);
}

function removeColorRow(btn) {
  const row = btn.closest('.color-row');
  if (row) row.remove();
}

function toggleImageSelection(checkbox) {
  const imageItem = checkbox.closest('.image-item');
  if (checkbox.checked) {
    imageItem.classList.remove('unchecked');
  } else {
    imageItem.classList.add('unchecked');
  }
}

function removeImage(btn) {
  const imageItem = btn.closest('.image-item');
  const checkbox = imageItem.querySelector('input[type="checkbox"]');
  checkbox.checked = false;
  imageItem.classList.add('unchecked');
}

function openEditModal(id){
  fetch('my_products.php?action=get_product&id=' + id)
    .then(r => r.json())
    .then(d => {
      if (!d.success) { 
        alert('Error: ' + (d.error || 'Failed to load product')); 
        return; 
      }

      let p    = d.product;
      let cats = d.categories || [];
      let sel  = d.assignedCategories || [];
      let colors = d.colors || [];
      let existingImages = d.existingImages || [];

      let opts = cats.map(x =>
        `<option value="${x.id}" ${sel.includes(x.id) ? 'selected' : ''}>${x.name}</option>`
      ).join('');

      let sizeGrid = ['XS','S','M','L','XL','XXL'].map(sz => `
        <div>
          <label style="font-size:12px;">${sz}</label>
          <input type="number" name="size[${sz}]" min="0" value="${p['size'+sz] || 0}" style="width:100%;padding:6px;border:1px solid #ddd;border-radius:4px;">
        </div>
      `).join('');

      let colorRowsHTML = '';
      colors.forEach((col, idx) => {
        const rowData = {
          name: col.name,
          sizeXS: col.sizeXS,
          sizeS: col.sizeS,
          sizeM: col.sizeM,
          sizeL: col.sizeL,
          sizeXL: col.sizeXL,
          sizeXXL: col.sizeXXL
        };
        colorRowsHTML += buildColorRowHTML('edit', idx, rowData);
      });

      let imagesHTML = '';
      if (existingImages.length > 0) {
        imagesHTML = '<div style="margin:10px 0;"><strong style="display:block;margin-bottom:8px;">✓ Existing Images (Check to keep):</strong>';
        imagesHTML += '<div class="image-gallery-edit">';
        existingImages.forEach((img, idx) => {
          const checked = img.exists ? 'checked' : '';
          imagesHTML += `
            <div class="image-item ${!img.exists ? 'unchecked' : ''}">
              <img src="${img.url}" alt="Product image">
              <input type="checkbox" name="existing_images[]" value="${img.path}" ${checked} onchange="toggleImageSelection(this)">
              <button type="button" class="remove-img" onclick="removeImage(event)" title="Uncheck to remove">×</button>
            </div>
          `;
        });
        imagesHTML += '</div></div>';
      }

      let formHTML = `
        <span style="float:right;font-size:24px;cursor:pointer;font-weight:700;color:#666;"
              onclick="closeModal('editProductModal')">&times;</span>
        <h2 style="margin-top:0;">Edit Product</h2>
        <form method="POST" action="my_products.php" enctype="multipart/form-data"
              style="display:flex;flex-direction:column;gap:12px;">

          <input type="hidden" name="id" value="${p.product_id}">

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Product Name *</label>
            <input type="text" name="name" value="${p.product_name.replace(/"/g, '&quot;')}" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
          </div>

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Price (₱) *</label>
            <input type="number" step="0.01" name="price" value="${p.product_price}" required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
          </div>

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Description</label>
            <textarea name="description" rows="4" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;resize:vertical;">${p.product_description || ''}</textarea>
          </div>

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Base Stock per Size</label>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
              ${sizeGrid}
            </div>
          </div>

          <div style="padding:12px;background:#f9f9f9;border-radius:4px;border:1px solid #eee;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
              <label style="font-weight:600;">Colors (Optional)</label>
              <button type="button" onclick="addColorRow('edit')"
                      style="background:#17a2b8;color:#fff;border:none;padding:4px 8px;border-radius:4px;font-size:12px;cursor:pointer;">
                + Add Color
              </button>
            </div>
            <small style="color:#666;">Leave empty if no color variants</small>
            <div id="colorRowsEdit" style="margin-top:8px;display:flex;flex-direction:column;gap:8px;">
              ${colorRowsHTML}
            </div>
          </div>

          <div style="padding:12px;background:#f0f8ff;border-radius:4px;border:1px solid #bee5eb;">
            ${imagesHTML}
          </div>

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Replace Main Image (Optional)</label>
            <input type="file" name="main_image" accept="image/*" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
          </div>

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Add More Images (Optional)</label>
            <input type="file" name="images[]" multiple accept="image/*" style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;">
          </div>

          <div>
            <label style="font-weight:600;display:block;margin-bottom:6px;">Categories (Select Multiple) *</label>
            <select name="categories[]" multiple required style="width:100%;padding:8px;border:1px solid #ddd;border-radius:4px;height:100px;">
              ${opts}
            </select>
            <small style="color:#666;">Hold Ctrl/Cmd to select multiple</small>
          </div>

          <button type="submit" style="background:#007bff;color:#fff;padding:10px;border:none;border-radius:4px;cursor:pointer;font-weight:600;margin-top:10px;">
            Save Changes
          </button>
        </form>
      `;

      document.getElementById('editFormContainer').innerHTML = formHTML;
      document.getElementById('editProductModal').style.display = 'flex';
    })
    .catch(e => {
      console.error('Error:', e);
      alert('Error loading product: ' + e);
    });
}
</script>
</body>
</html>