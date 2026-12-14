<?php
declare(strict_types=1);

$page_title = "Projects | Alma Tech Consults";
$active = "projects";

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/gate.php';

$db = $GLOBALS['db'] ?? $mysqli ?? null;

// -------------------------------
// Fetch projects + categories
// -------------------------------
$projects = [];
$categories = ['All'];

if ($db instanceof mysqli) {

  $sql = "
    SELECT title, slug, short_desc, category, cover_image, project_url, created_at
    FROM projects
    WHERE status = 'completed'
    ORDER BY created_at DESC
  ";

  $stmt = $db->prepare($sql);

  if ($stmt) {
    $stmt->execute();
    $stmt->bind_result($title, $slug, $short_desc, $category, $cover_image, $project_url, $created_at);

    while ($stmt->fetch()) {
      $projects[] = [
        'title'    => (string)$title,
        'slug'     => (string)$slug,
        'desc'     => (string)$short_desc,
        'category' => $category ? (string)$category : 'Other',
        'year'     => $created_at ? date('Y', strtotime((string)$created_at)) : date('Y'),
        'client'   => 'Client', // optional: replace with DB field later
        'cover'    => !empty($cover_image) ? (string)$cover_image : 'assets/img/project-placeholder-1.jpg',
        'project_url' => !empty($project_url) ? (string)$project_url : null,
      ];
    }

    $stmt->close();
  }

  // categories
  $unique = [];
  foreach ($projects as $p) {
    $cat = (string)$p['category'];
    if (!in_array($cat, $unique, true)) {
      $unique[] = $cat;
    }
  }
  $categories = array_merge(['All'], $unique);
}

require_once __DIR__ . '/includes/header.php';

// Base URL safe join
$BASE = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';

$projectsHeroCover = '';
$projectsHeroTextClass = 'text-muted';
if ($db instanceof mysqli && function_exists('setting_get')) {
  $projectsCover = trim((string)setting_get($db, 'projects_cover_image', ''));
  if ($projectsCover !== '') {
    $projectsHeroCover = (strpos($projectsCover, 'http') === 0)
      ? $projectsCover
      : $BASE . '/' . ltrim($projectsCover, '/');
    $projectsHeroTextClass = '';
  }
}
?>

<!-- Page Hero -->
<section class="hero<?= $projectsHeroCover !== '' ? ' hero-cover-blur hero-scroll-blur' : '' ?>"<?= $projectsHeroCover !== '' ? ' style="--hero-cover-image:url(\'' . h($projectsHeroCover) . '\');"' : '' ?>>
  <div class="container py-5">
    <div class="row g-4 align-items-center">
      <div class="col-lg-8">
        <div class="eyebrow">Our work</div>
        <h1 class="display-6 fw-bold mb-3">Real projects. Real businesses. Real results.</h1>
        <p class="lead <?= $projectsHeroTextClass ?> mb-0">
          From school and SACCO systems to company websites and brands, see how we help organisations work faster and win more customers.
        </p>
      </div>

      <div class="col-lg-4">
        <div class="hero-card p-4">
          <h2 class="h5 mb-2">Want results like these?</h2>
          <p class="text-muted small mb-3">Tell us about your project and we will recommend the best approach, with a clear quote.</p>
          <a href="contact.php" class="btn btn-orange w-100 btn-lg">
            Get a free quote <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Projects -->
<section class="section">
  <div class="container">

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
      <div>
        <h2 class="h3 fw-bold mb-1">Browse our projects</h2>
        <p class="text-muted mb-0">Filter by category to find work like yours.</p>
      </div>

      <div class="d-flex flex-wrap gap-2" id="projectFilters">
        <?php foreach ($categories as $c): ?>
          <button type="button"
                  class="btn btn-filter <?= $c === 'All' ? 'active' : '' ?>"
                  data-filter="<?= h($c) ?>">
            <?= h($c) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="row g-3 g-lg-4" id="projectGrid">
      <?php foreach ($projects as $p): ?>
        <?php
          $cat = (string)$p['category'];
          $cover = (string)$p['cover'];

          // safe join for image + project url
          $image_url = $BASE ? (rtrim((string)$BASE, '/') . '/' . ltrim($cover, '/')) : ltrim($cover, '/');

          $liveUrl = (string)($p['project_url'] ?? '');
          $liveHost = strtolower((string)parse_url($liveUrl, PHP_URL_HOST));
          $isEkoFm = $p['slug'] === 'eko-fm' || in_array($liveHost, ['ekoradio.fm', 'www.ekoradio.fm'], true);
          $detailUrl = $BASE . '/projects/' . rawurlencode((string)$p['slug']);
          $project_url = $isEkoFm || $liveUrl === '' ? $detailUrl : $liveUrl;
        ?>
        <div class="col-md-6 col-lg-4 project-item" data-category="<?= h($cat) ?>">
          <div class="project-card h-100 d-flex flex-column">
            <div class="project-cover">
              <?php if (!empty($image_url)): ?>
                <img src="<?= h($image_url) ?>" alt="<?= h($p['title']) ?>">
              <?php else: ?>
                <div class="project-cover-fallback">
                  <i class="bi bi-image"></i>
                </div>
              <?php endif; ?>
              <span class="project-badge"><?= h($cat) ?></span>
            </div>

            <div class="project-body d-flex flex-column flex-grow-1">
              <h5 class="fw-bold mb-2"><?= h($p['title']) ?></h5>
              <p class="text-muted mb-3"><?= h($p['desc']) ?></p>

              <div class="project-meta mt-auto mb-3">
                <span><i class="bi bi-calendar3 me-1"></i><?= h($p['year']) ?></span>
                <span><i class="bi bi-building me-1"></i><?= h($p['client']) ?></span>
              </div>

              <div class="d-grid gap-2">
                <a href="<?= h($project_url) ?>" class="btn btn-orange w-100">
                  View Project
                </a>
                <a href="contact.php?service=<?= urlencode((string)$p['title']) ?>" class="btn btn-outline-orange w-100">
                  Get Quote
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if (empty($projects)): ?>
        <div class="col-12">
          <div class="text-center py-5">
            <h3 class="mb-2">No projects found</h3>
            <p class="text-muted mb-0">New case studies are on the way. Ask us for examples in your industry.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>

  </div>
</section>

<!-- CTA -->
<section class="section section-soft">
  <div class="container">
    <div class="cta p-4 p-md-5">
      <div class="row align-items-center g-3">
        <div class="col-lg-8">
          <h2 class="h4 fw-bold mb-2">Your project could be next.</h2>
          <p class="mb-0 text-muted">Tell us what you want to achieve. We will design it, build it and support it, so you can focus on running your business.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="contact.php" class="btn btn-orange btn-lg w-100 w-lg-auto">
            Start my project <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Page styles (keep here or move to your CSS file) -->

<!-- Simple filter JS -->
<script>
  (function(){
    const filters = document.querySelectorAll('#projectFilters .btn-filter');
    const items = document.querySelectorAll('#projectGrid .project-item');

    function setActive(btn){
      filters.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    }

    function applyFilter(cat){
      items.forEach(it => {
        const c = it.getAttribute('data-category');
        const shouldShow = (cat === 'All' || c === cat);
        it.style.display = shouldShow ? '' : 'none';
      });
    }

    filters.forEach(btn => {
      btn.addEventListener('click', () => {
        const cat = btn.getAttribute('data-filter') || 'All';
        setActive(btn);
        applyFilter(cat);
      });
    });
  })();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
