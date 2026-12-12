<?php
declare(strict_types=1);

$page_title = 'Shop Category | Alma Tech Consults';
$active = 'shop';

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/gate.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$slug = trim((string)($_GET['slug'] ?? ''));
if ($slug === '') {
    http_response_code(404);
    exit('Category not found');
}

$categoryStmt = db()->prepare('SELECT * FROM categories WHERE slug = :slug AND status = 1 LIMIT 1');
$categoryStmt->execute([':slug' => $slug]);
$category = $categoryStmt->fetch();

if (!$category) {
    http_response_code(404);
    exit('Category not found');
}

$sort = $_GET['sort'] ?? 'newest';
$q = trim((string)($_GET['q'] ?? ''));
$sortSql = 'p.created_at DESC';
if ($sort === 'price_asc') {
    $sortSql = 'COALESCE(p.discount_price, p.price) ASC';
} elseif ($sort === 'price_desc') {
    $sortSql = 'COALESCE(p.discount_price, p.price) DESC';
}

$showOutOfStock = setting('show_out_of_stock', '1') === '1';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(1, (int)setting('products_per_page', '15'));

$where = 'p.status = 1 AND p.category_id = :category_id';
$queryParams = [':category_id' => (int)$category['id']];
if (!$showOutOfStock) {
    $where .= ' AND (p.stock_qty IS NULL OR p.stock_qty > 0)';
}
if ($q !== '') {
    $where .= ' AND (p.name LIKE :search_name OR p.short_description LIKE :search_short OR p.description LIKE :search_description)';
    $queryParams[':search_name'] = '%' . $q . '%';
    $queryParams[':search_short'] = '%' . $q . '%';
    $queryParams[':search_description'] = '%' . $q . '%';
}

$countStmt = db()->prepare("SELECT COUNT(*) FROM products p WHERE {$where}");
$countStmt->execute($queryParams);
$total = (int)$countStmt->fetchColumn();
$pagination = pagination_meta($total, $page, $perPage);

$sliderStmt = db()->prepare("SELECT p.* FROM products p WHERE {$where} ORDER BY p.featured DESC, p.created_at DESC LIMIT 8");
$sliderStmt->execute($queryParams);
$sliderProducts = $sliderStmt->fetchAll();

$productsStmt = db()->prepare("SELECT p.* FROM products p WHERE {$where} ORDER BY {$sortSql} LIMIT :limit OFFSET :offset");
$productsStmt->bindValue(':category_id', (int)$category['id'], PDO::PARAM_INT);
if ($q !== '') {
    $productsStmt->bindValue(':search_name', $queryParams[':search_name']);
    $productsStmt->bindValue(':search_short', $queryParams[':search_short']);
    $productsStmt->bindValue(':search_description', $queryParams[':search_description']);
}
$productsStmt->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
$productsStmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$productsStmt->execute();
$products = $productsStmt->fetchAll();

$BASE = site_base_path();
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'www.almatechconsults.com';
$ORIGIN = $scheme . '://' . $host;
$categoryHeroCover = '';
if (!empty($category['cover_image'])) {
    $categoryHeroCover = rtrim((string)$BASE, '/') . '/uploads/categories/' . rawurlencode((string)$category['cover_image']);
}
if ($categoryHeroCover === '') {
    $categoryHeroCover = shop_hero_cover_url(setting('shop_hero_cover', '')) ?? '';
}
$page_title = (string)$category['name'] . ' | Shop | Alma Tech Consults';
$meta_description = 'Shop ' . $category['name'] . ' at Alma Tech Shop in Uganda. Compare prices and product details, find the right item for your needs and order on WhatsApp.';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero<?= $categoryHeroCover !== '' ? ' shop-hero-cover hero-scroll-blur' : '' ?>"<?= $categoryHeroCover !== '' ? ' style="--shop-hero-cover:url(\'' . h($categoryHeroCover) . '\');"' : '' ?>>
  <div class="container py-5">
    <div class="badge-soft mb-3"><i class="bi bi-tags-fill me-1"></i> Category</div>
    <h1 class="display-6 fw-bold mb-2"><?= h((string)$category['name']) ?></h1>
    <p class="lead text-muted mb-0"><?= h((string)$category['description']) ?></p>
  </div>
</section>

<section class="section shop-page-section">
  <div class="container-fluid shop-market-container">
    <?php if ($sliderProducts): ?>
      <div class="category-featured-strip mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
          <div><div class="shop-kicker">Explore this category</div><h2 class="h4 mb-0">Popular items</h2></div>
          <div class="category-slider-controls">
            <button type="button" class="btn btn-sm btn-outline-orange" data-category-slider="prev" aria-label="Previous category items"><i class="bi bi-chevron-left"></i></button>
            <button type="button" class="btn btn-sm btn-outline-orange" data-category-slider="next" aria-label="Next category items"><i class="bi bi-chevron-right"></i></button>
          </div>
        </div>
        <div class="category-slider-track" data-category-slider-track>
          <?php foreach ($sliderProducts as $sliderProduct): ?>
            <a class="category-slider-card" href="<?= h($BASE) ?>/shop/product/<?= rawurlencode((string)$sliderProduct['slug']) ?>">
              <img src="<?= h(product_image_url((string)$sliderProduct['main_image'])) ?>" alt="<?= h((string)$sliderProduct['name']) ?>" loading="lazy">
              <span class="category-slider-card-body">
                <strong><?= h((string)$sliderProduct['name']) ?></strong>
                <span><?= h(format_currency((float)($sliderProduct['discount_price'] ?: $sliderProduct['price']))) ?></span>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form class="row g-2 mb-4 align-items-end" id="categorySearchForm">
      <input type="hidden" name="slug" value="<?= h($slug) ?>">
      <div class="col-12 col-md-6">
        <label class="form-label small text-muted" for="categorySearch">Search this category</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input class="form-control" type="search" name="q" id="categorySearch" value="<?= h($q) ?>" placeholder="Search <?= h((string)$category['name']) ?>" autocomplete="off">
        </div>
      </div>
      <div class="col-6 col-md-2">
        <select class="form-select" name="sort" onchange="this.form.submit()">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price low to high</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price high to low</option>
        </select>
      </div>
      <div class="col-6 col-md-auto">
        <a class="btn btn-outline-orange" href="<?= h($BASE) ?>/shop/">Back to Shop</a>
      </div>
      <div class="col-6 col-md-auto">
        <a class="btn btn-orange" href="<?= h($BASE) ?>/shop/request"><i class="bi bi-plus-circle me-1"></i>Request a Gadget</a>
      </div>
    </form>

    <div class="small text-muted mb-3" id="categorySearchStatus" aria-live="polite">
      <?= $q !== '' ? h((string)$total) . ' matching item' . ($total === 1 ? '' : 's') : h((string)$total) . ' item' . ($total === 1 ? '' : 's') ?>
    </div>

    <div class="row g-3 g-lg-4" id="categoryProducts">
      <?php if (!$products): ?>
        <div class="col-12">
          <div class="service-card p-4 text-center">
            <h2 class="h5 mb-2">No products available in this category</h2>
            <p class="text-muted mb-0">Try another category or check back later.</p>
          </div>
        </div>
      <?php endif; ?>

      <?php foreach ($products as $product): ?>
        <div class="col-6 col-md-4 col-xl-3 category-product-item" data-product-search="<?= h(strtolower((string)$product['name'] . ' ' . (string)$product['short_description'] . ' ' . (string)$product['description'])) ?>">
          <div class="project-card h-100 d-flex flex-column">
            <div class="project-cover">
              <img src="<?= h(product_image_url((string)$product['main_image'])) ?>" alt="<?= h((string)$product['name']) ?>">
            </div>
            <div class="project-body p-3 d-flex flex-column flex-grow-1">
              <h3 class="h5 fw-bold mb-2"><?= h((string)$product['name']) ?></h3>
              <p class="text-muted mb-3"><?= h((string)$product['short_description']) ?></p>
              <div class="mb-3">
                <div class="fw-semibold"><?= h(format_currency((float)$product['price'])) ?></div>
                <?php if (!empty($product['discount_price'])): ?>
                  <div class="small text-success">Sale: <?= h(format_currency((float)$product['discount_price'])) ?></div>
                <?php endif; ?>
              </div>
              <div class="d-flex gap-2 mt-auto">
                <a href="<?= h($BASE) ?>/shop/product/<?= rawurlencode((string)$product['slug']) ?>" class="btn btn-outline-orange flex-fill"><i class="bi bi-eye me-1"></i>View</a>
                <button type="button" class="btn btn-whatsapp flex-fill" data-wa-order data-wa-number="<?= h((string)whatsapp_number()) ?>" data-product-name="<?= h((string)($product['name'] ?? 'Product')) ?>" data-price-label="<?= h(format_currency((float)($product['price'] ?? 0))) ?>" data-discount-label="<?= h(!empty($product['discount_price']) ? format_currency((float)$product['discount_price']) : '') ?>" data-product-link="<?= h($ORIGIN . $BASE . '/shop/product/' . rawurlencode((string)($product['slug'] ?? ''))) ?>"><i class="bi bi-whatsapp me-1"></i>Order</button>
                <button type="button" class="btn btn-share-icon" data-product-share data-share-title="<?= h((string)$product['name']) ?>" data-share-text="<?= h('Check out this product from Alma Tech Consults: ' . (string)$product['name']) ?>" data-share-url="<?= h($ORIGIN . $BASE . '/shop/product/' . rawurlencode((string)($product['slug'] ?? ''))) ?>" data-share-image="<?= h(product_image_url((string)$product['main_image'])) ?>" aria-label="Share <?= h((string)$product['name']) ?>" title="Share product"><i class="bi bi-share-fill"></i></button>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="service-card p-4 text-center mt-3 d-none" id="categoryNoMatches">
      <h2 class="h5 mb-2">No matching items on this page</h2>
      <p class="text-muted mb-0">Try another search term or press Enter to search the full category.</p>
    </div>

    <?php if ($pagination['total_pages'] > 1): ?>
      <nav class="mt-4">
        <ul class="pagination mb-0">
          <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= h('?' . http_build_query(['q' => $q, 'sort' => $sort, 'slug' => $slug, 'page' => $pagination['current_page'] - 1])) ?>">Previous</a></li>
          <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
            <li class="page-item <?= $p === $pagination['current_page'] ? 'active' : '' ?>"><a class="page-link" href="<?= h('?' . http_build_query(['q' => $q, 'sort' => $sort, 'slug' => $slug, 'page' => $p])) ?>"><?= $p ?></a></li>
          <?php endfor; ?>
          <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>"><a class="page-link" href="<?= h('?' . http_build_query(['q' => $q, 'sort' => $sort, 'slug' => $slug, 'page' => $pagination['current_page'] + 1])) ?>">Next</a></li>
        </ul>
      </nav>
    <?php endif; ?>
  </div>
</section>

<script src="<?= h($BASE) ?>/assets/js/shop.js"></script>
<script>
(function () {
  var track = document.querySelector('[data-category-slider-track]');
  var prev = document.querySelector('[data-category-slider="prev"]');
  var next = document.querySelector('[data-category-slider="next"]');
  if (track) {
    var distance = function () { return Math.max(220, Math.floor(track.clientWidth * .72)); };
    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -distance(), behavior: 'smooth' }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: distance(), behavior: 'smooth' }); });
  }

  var input = document.getElementById('categorySearch');
  var items = Array.prototype.slice.call(document.querySelectorAll('.category-product-item'));
  var empty = document.getElementById('categoryNoMatches');
  var status = document.getElementById('categorySearchStatus');
  if (!input || !items.length) return;
  input.addEventListener('input', function () {
    var term = input.value.trim().toLowerCase();
    var visible = 0;
    items.forEach(function (item) {
      var match = term === '' || (item.getAttribute('data-product-search') || '').indexOf(term) !== -1;
      item.classList.toggle('d-none', !match);
      if (match) visible++;
    });
    if (empty) empty.classList.toggle('d-none', visible > 0);
    if (status) status.textContent = visible + ' item' + (visible === 1 ? '' : 's') + ' shown on this page';
  });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
