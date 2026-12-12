<?php
declare(strict_types=1);

$page_title = 'Shop | Alma Tech Consults';
$active = 'shop';

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/gate.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$showOutOfStock = setting('show_out_of_stock', '1') === '1';

$categories = db()->query('SELECT id, name, slug FROM categories WHERE status = 1 ORDER BY name ASC')->fetchAll();

$featuredSql = 'SELECT p.*, c.name AS category_name
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE p.status = 1 AND c.status = 1 AND p.featured = 1';
if (!$showOutOfStock) {
    $featuredSql .= ' AND (p.stock_qty IS NULL OR p.stock_qty > 0)';
}
$featuredSql .= ' ORDER BY p.created_at DESC LIMIT 12';

$products = db()->query($featuredSql)->fetchAll();
$BASE = site_base_path();
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'www.almatechconsults.com';
$ORIGIN = $scheme . '://' . $host;
$shopHeroCover = shop_hero_cover_url(setting('shop_hero_cover', ''));
$promoSlides = json_decode(setting('shop_promos', '[]'), true);
$promoSlides = is_array($promoSlides) ? array_values(array_filter($promoSlides, 'is_array')) : [];
if (!$promoSlides) {
    $promoSlides = [
        ['eyebrow' => 'Alma Tech Shop', 'title' => 'Tech that fits your everyday life', 'text' => 'Browse practical gadgets, accessories, and home tech, then order directly on WhatsApp.', 'link_label' => 'Explore products', 'link_url' => '/shop/', 'image' => ''],
        ['eyebrow' => 'Need something specific?', 'title' => 'Tell us what you are looking for', 'text' => 'Cannot see it in the catalogue? Send a request and our team will help you source it.', 'link_label' => 'Request a gadget', 'link_url' => '/shop/request', 'image' => ''],
    ];
}
$promoLink = static function (string $url) use ($BASE): string {
    $url = trim($url);
    if ($url === '') return $BASE . '/shop/';
    if (preg_match('#^https?://#i', $url) === 1) return $url;
    return $BASE . '/' . ltrim($url, '/');
};
$categoryPreview = array_slice($categories, 0, 8);
$saleProducts = array_values(array_filter($products, static function (array $product): bool {
    return !empty($product['discount_price']) && (float)$product['discount_price'] < (float)$product['price'];
}));
$saleCount = count($saleProducts);

require_once __DIR__ . '/../includes/header.php';
?>

<section class="shop-market-hero<?= $shopHeroCover ? ' shop-hero-cover hero-scroll-blur' : '' ?>"<?= $shopHeroCover ? ' style="--shop-hero-cover:url(\'' . h($shopHeroCover) . '\');"' : '' ?>>
  <div class="container-fluid shop-market-container py-4">
    <div class="shop-market-heading d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <div class="badge-soft mb-2"><i class="bi bi-bag-fill me-1"></i> Alma Tech Shop</div>
        <h1 class="display-6 fw-bold mb-2">Find your next useful upgrade.</h1>
        <p class="mb-0 text-muted">Browse the catalogue, compare prices, and order with a quick WhatsApp message.</p>
      </div>
      <a class="btn btn-orange" href="<?= h($BASE) ?>/shop/search"><i class="bi bi-search me-1"></i>Search products</a>
    </div>

    <div class="row g-3 align-items-stretch">
      <div class="col-lg-8">
        <div id="shopPromoCarousel" class="carousel slide shop-promo-carousel h-100" data-bs-interval="false">
          <div class="carousel-indicators">
            <?php foreach ($promoSlides as $promoIndex => $_promo): ?>
              <button type="button" data-bs-target="#shopPromoCarousel" data-bs-slide-to="<?= $promoIndex ?>" class="<?= $promoIndex === 0 ? 'active' : '' ?>" aria-current="<?= $promoIndex === 0 ? 'true' : 'false' ?>" aria-label="Banner <?= $promoIndex + 1 ?>"></button>
            <?php endforeach; ?>
          </div>
          <div class="carousel-inner h-100">
            <?php foreach ($promoSlides as $promoIndex => $promo):
                $promoImage = shop_hero_cover_url((string)($promo['image'] ?? ''));
                $promoStyle = $promoImage ? ' style="--promo-image:url(\'' . h($promoImage) . '\');"' : '';
            ?>
              <div class="carousel-item h-100 <?= $promoIndex === 0 ? 'active' : '' ?> shop-promo-slide<?= $promoImage ? ' has-image' : '' ?>"<?= $promoStyle ?>>
                <div class="shop-promo-content">
                  <?php if (!empty($promo['eyebrow'])): ?><div class="shop-promo-eyebrow"><?= h((string)$promo['eyebrow']) ?></div><?php endif; ?>
                  <h2><?= h((string)($promo['title'] ?? 'Shop smarter')) ?></h2>
                  <?php if (!empty($promo['text'])): ?><p><?= h((string)$promo['text']) ?></p><?php endif; ?>
                  <?php if (!empty($promo['link_label'])): ?><a class="btn btn-light" href="<?= h($promoLink((string)($promo['link_url'] ?? ''))) ?>"><?= h((string)$promo['link_label']) ?><i class="bi bi-arrow-right ms-2"></i></a><?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($promoSlides) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#shopPromoCarousel" data-bs-slide="prev" aria-label="Previous banner"><span class="carousel-control-prev-icon"></span></button>
            <button class="carousel-control-next" type="button" data-bs-target="#shopPromoCarousel" data-bs-slide="next" aria-label="Next banner"><span class="carousel-control-next-icon"></span></button>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-4">
        <aside class="shop-category-panel h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Shop by category</h2>
            <a href="#categories" class="small text-orange">View all</a>
          </div>
          <div class="shop-category-list">
            <?php foreach ($categoryPreview as $category): ?>
              <a href="<?= h($BASE) ?>/shop/category/<?= rawurlencode((string)$category['slug']) ?>"><span><?= h((string)$category['name']) ?></span><i class="bi bi-chevron-right"></i></a>
            <?php endforeach; ?>
          </div>
          <a class="btn btn-outline-orange w-100 mt-3" href="<?= h($BASE) ?>/shop/request"><i class="bi bi-plus-circle me-1"></i>Request a gadget</a>
        </aside>
      </div>
    </div>
  </div>
</section>

<section class="section shop-page-section shop-market-products" id="categories">
  <div class="container-fluid shop-market-container">
    <div class="shop-section-heading d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
      <div><div class="shop-kicker">Browse the catalogue</div><h2 class="h3 mb-0">Popular picks</h2></div>
      <a class="btn btn-sm btn-outline-orange" href="<?= h($BASE) ?>/shop/search">Advanced search</a>
    </div>
    <div class="shop-category-chips mb-4">
      <a class="shop-category-chip active" href="<?= h($BASE) ?>/shop/">All products</a>
      <?php foreach ($categories as $category): ?>
        <a class="shop-category-chip" href="<?= h($BASE) ?>/shop/category/<?= rawurlencode((string)$category['slug']) ?>"><?= h((string)$category['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($saleCount > 0): ?>
      <div class="shop-deal-strip mb-4"><i class="bi bi-lightning-charge-fill"></i><span><strong>Deals worth a look</strong> <?= $saleCount ?> featured item<?= $saleCount === 1 ? '' : 's' ?> currently on sale.</span><a href="#products">See deals</a></div>
    <?php endif; ?>

    <div class="row g-3 g-lg-4" id="products">
      <?php if (!$products): ?>
        <div class="col-12">
          <div class="service-card p-4 text-center">
            <h2 class="h5 mb-2">No featured products yet</h2>
            <p class="text-muted mb-0">Featured products will appear here after they are enabled in admin.</p>
          </div>
        </div>
      <?php endif; ?>

      <?php foreach ($products as $product): ?>
        <div class="col-6 col-md-4 col-xl-3">
          <article class="shop-product-card h-100 d-flex flex-column">
            <a class="shop-product-media" href="<?= h($BASE) ?>/shop/product/<?= rawurlencode((string)$product['slug']) ?>">
              <img src="<?= h(product_image_url((string)$product['main_image'])) ?>" alt="<?= h((string)$product['name']) ?>" loading="lazy" decoding="async">
              <span class="shop-product-category"><?= h((string)$product['category_name']) ?></span>
            </a>

            <div class="shop-product-body d-flex flex-column flex-grow-1 p-3">
              <h3 class="shop-product-name"><a href="<?= h($BASE) ?>/shop/product/<?= rawurlencode((string)$product['slug']) ?>"><?= h((string)$product['name']) ?></a></h3>
              <p class="shop-product-description"><?= h((string)$product['short_description']) ?></p>

              <div class="shop-product-price mb-3">
                <div class="fw-bold"><?= h(format_currency((float)($product['discount_price'] ?: $product['price']))) ?></div>
                <?php if (!empty($product['discount_price'])): ?>
                  <div class="shop-product-old-price"><?= h(format_currency((float)$product['price'])) ?></div>
                <?php endif; ?>
              </div>

              <div class="shop-product-actions mt-auto">
                <a class="btn btn-outline-orange flex-fill" href="<?= h($BASE) ?>/shop/product/<?= rawurlencode((string)$product['slug']) ?>">View</a>
                <button
                  type="button"
                  class="btn btn-whatsapp flex-fill"
                  data-wa-order
                  data-wa-number="<?= h(whatsapp_number()) ?>"
                  data-product-name="<?= h((string)$product['name']) ?>"
                  data-price-label="<?= h(format_currency((float)$product['price'])) ?>"
                  data-discount-label="<?= !empty($product['discount_price']) ? h(format_currency((float)$product['discount_price'])) : '' ?>"
                  data-product-link="<?= h($ORIGIN . $BASE . '/shop/product/' . rawurlencode((string)($product['slug'] ?? ''))) ?>"
                ><i class="bi bi-whatsapp"></i><span class="d-none d-sm-inline ms-1">Order</span></button>
                <button
                  type="button"
                  class="btn btn-share-icon"
                  data-product-share
                  data-share-title="<?= h((string)$product['name']) ?>"
                  data-share-text="<?= h('Check out this product from Alma Tech Consults: ' . (string)$product['name']) ?>"
                  data-share-url="<?= h($ORIGIN . $BASE . '/shop/product/' . rawurlencode((string)($product['slug'] ?? ''))) ?>"
                  data-share-image="<?= h(product_image_url((string)$product['main_image'])) ?>"
                  aria-label="Share <?= h((string)$product['name']) ?>"
                  title="Share product"
                ><i class="bi bi-share-fill"></i></button>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script src="<?= h($BASE) ?>/assets/js/shop.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
