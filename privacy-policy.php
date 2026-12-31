<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/privacy_policy.php';
require_once __DIR__ . '/config/config.php';

$db = $GLOBALS['db'] ?? ($mysqli ?? null);
$policy = privacy_policy_default();

if ($db instanceof mysqli) {
    try {
        $saved = privacy_policy_load($db);
        if ($saved !== null) {
            if ($saved['status'] !== 'published') {
                http_response_code(404);
                require __DIR__ . '/includes/404.php';
                exit;
            }
            $policy = $saved;
        }
    } catch (Throwable $e) {
        error_log('[privacy-policy] ' . $e->getMessage());
    }
}

$page_title = (string)($policy['meta_title'] ?: $policy['title'] . ' | Alma Tech Consults');
$page_description = (string)($policy['meta_description'] ?: strip_tags((string)$policy['content']));
$canonical_url = rtrim((string)BASE_URL, '/') . '/privacy-policy';

require_once __DIR__ . '/includes/header.php';
?>
<section class="section section-soft">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-10">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4 p-md-5">
            <h1 class="mb-4"><?= h($policy['title']) ?></h1>
            <div class="page-content"><?= $policy['content'] /* HTML managed by authenticated admins */ ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
