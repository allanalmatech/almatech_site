<?php
declare(strict_types=1);

$page_title = "Alma Tech Consults | ICT, Web, Branding & Digital Growth";
$active = "home";

// Load config first (BASE_URL etc.)
require_once __DIR__ . '/config/config.php';

// Core includes
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/gate.php';

// Settings lib (prefer public)
$settingsLib = __DIR__ . '/includes/settings_lib.php';
if (is_file($settingsLib)) {
  require_once $settingsLib;
} else {
  $adminSettingsLib = __DIR__ . '/admin/includes/settings_lib.php';
  if (is_file($adminSettingsLib)) require_once $adminSettingsLib;
}

// Header (after $page_title/$active set)
require_once __DIR__ . '/includes/header.php';

// DB handle
$db = $GLOBALS['db'] ?? ($mysqli ?? null);

// Load settings (safe)
$home = [];
if ($db instanceof mysqli && function_exists('setting_get_json')) {
  $home = setting_get_json($db, 'home_settings', []);
}
if (!is_array($home)) $home = [];

// Load contact settings for WhatsApp
$contact_whatsapp = '';
$recaptcha_site_key = '';
if ($db instanceof mysqli && function_exists('setting_get')) {
  $contact_whatsapp = setting_get($db, 'contact_whatsapp', '+256755123456');
  $recaptcha_site_key = trim((string)setting_get($db, 'recaptcha_site_key', ''));
}
$quickFormUsesRecaptcha = ($recaptcha_site_key !== '');

// ---------------- Defaults ----------------
$defaults = [
  'hero' => [
    'badge_icon' => 'bi bi-lightning-charge-fill',
    'badge_text' => 'ICT & digital studio · Mbarara, Uganda',
    'title'      => 'Technology that wins you customers, not headaches.',
    'subtitle'   => 'We design websites, build custom systems and keep your IT running, so you look world-class online and work faster offline. One accountable team, from first idea to everyday support.',
    'btn1_text'  => 'Get a free consultation',
    'btn1_link'  => 'contact.php',
    'btn2_text'  => 'See our work',
    'btn2_link'  => 'projects.php',
  ],
  'quick_request' => [
    'title'        => 'Tell us what you need',
    'subtitle'     => 'Free advice, no pressure. We usually reply on WhatsApp within a few hours.',
    'services'     => [
      'Website Design',
      'Digital Marketing',
      'Branding & Graphics',
      'IT Support & Maintenance',
      'Internet / Connectivity',
    ],
    'consent_text' => 'We only use your details to reply to your request.',
  ],
  'services_preview' => [
    'title'         => 'Everything your business needs to grow online, under one roof.',
    'subtitle'      => 'Pick one service or let us handle the lot. Either way you get one team that knows your business.',
    'view_all_text' => 'All services',
    'view_all_link' => 'services.php',
    'cards' => [
      ['icon'=>'bi bi-globe2','title'=>'Websites that sell','desc'=>'Fast, mobile-first websites built to turn visitors into calls, orders and bookings.'],
      ['icon'=>'bi bi-megaphone','title'=>'Digital marketing','desc'=>'Get found on Google and social media by the people already looking for what you sell.'],
      ['icon'=>'bi bi-palette2','title'=>'Branding & design','desc'=>'Logos, profiles and content that make people trust you at first glance and remember you.'],
      ['icon'=>'bi bi-tools','title'=>'IT support','desc'=>'Repairs, networks, setup and upgrades, handled fast so your team never stops working.'],
    ],
  ],
  'stats' => [
    ['value'=>'127', 'label'=>'Happy Clients', 'icon'=>'bi-people-fill'],
    ['value'=>'183', 'label'=>'Projects Delivered', 'icon'=>'bi-briefcase-fill'],
    ['value'=>'24/7', 'label'=>'Support Available', 'icon'=>'bi-headset'],
    ['value'=>'8+', 'label'=>'Years Experience', 'icon'=>'bi-award-fill']
  ],
  'cta' => [
    'title'    => 'Not sure where to start?',
    'subtitle' => 'Book a free 20-minute call. We will look at your business, tell you honestly what will make the biggest difference, and give you a clear quote. No jargon, no obligation.',
    'btn_text' => 'Book my free consultation',
    'btn_link' => 'contact.php',
  ],
  'slider' => [
    'enabled'          => false,
    'interval'         => 5000,
    'transition'       => 'fade',   // fade|slide
    'overlay_enabled'  => true,
    'overlay_opacity'  => 0.45,     // 0..1
    'overlay_gradient' => 'linear-gradient(120deg, rgba(0,0,0,.65), rgba(0,0,0,.15))',
    'show_indicators'  => true,
    'show_arrows'      => true,
    'slides' => [
      [
        'is_active'     => true,
        'sort_order'    => 1,
        'image'         => '',
        'alt'           => 'Alma Tech Consults',
        'caption_title' => 'Build your business online',
        'caption_text'  => 'Websites, dashboards, ICT support, branding, and growth.',
        'btn1_text'     => 'Explore Services',
        'btn1_link'     => 'services.php',
        'btn2_text'     => 'Contact Us',
        'btn2_link'     => 'contact.php',
        'caption_align' => 'left', // left|center|right
      ],
    ],
  ],
];

// Merge home with defaults (deep merge for known keys)
$hero  = array_merge($defaults['hero'], is_array($home['hero'] ?? null) ? $home['hero'] : []);
$qr    = array_merge($defaults['quick_request'], is_array($home['quick_request'] ?? null) ? $home['quick_request'] : []);
$sp    = array_merge($defaults['services_preview'], is_array($home['services_preview'] ?? null) ? $home['services_preview'] : []);
$cta   = array_merge($defaults['cta'], is_array($home['cta'] ?? null) ? $home['cta'] : []);

$stats = $home['stats'] ?? [];
if (!is_array($stats) || empty($stats)) $stats = $defaults['stats'];

// Services preview cards - fetch from database
$cards = [];
if ($db instanceof mysqli) {
  $stmt = $db->prepare("
    SELECT title, slug, short_desc, icon, is_active
    FROM services
    WHERE is_active = 1
    ORDER BY id DESC
    LIMIT 4
  ");
  if ($stmt) {
    $stmt->execute();
    
    if (method_exists($stmt, 'get_result')) {
      $res = $stmt->get_result();
      $services = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    } else {
      $stmt->bind_result($title, $slug, $short_desc, $icon, $is_active);
      $services = [];
      while ($stmt->fetch()) {
        $services[] = [
          'title' => $title,
          'slug' => $slug,
          'short_desc' => $short_desc,
          'icon' => $icon,
          'is_active' => $is_active
        ];
      }
    }
    $stmt->close();
    
    // Convert to card format
    foreach ($services as $service) {
      $desc = !empty($service['short_desc']) ? $service['short_desc'] : 
               (isset($service['description']) ? substr(strip_tags($service['description']), 0, 100) . '...' : '');
      
      // Handle icon vs image
      $iconValue = $service['icon'] ?? '';
      $hasImage = false;
      $imageUrl = '';
      
      if ($iconValue !== '') {
        // Check if icon is an uploaded file
        $iconFilePath = __DIR__ . '/uploads/services/' . $iconValue;
        $hasImage = is_file($iconFilePath);
        if ($hasImage) {
          $imageUrl = rtrim((string)BASE_URL, '/') . '/uploads/services/' . rawurlencode($iconValue);
        }
      }
      
      $cards[] = [
        'icon' => $iconValue,
        'title' => $service['title'] ?? 'Service',
        'desc' => $desc,
        'slug' => $service['slug'] ?? '',
        'has_image' => $hasImage,
        'image_url' => $imageUrl
      ];
    }
  }
}

// Fallback to defaults if no services found
if (empty($cards)) {
  $cards = $sp['cards'] ?? [];
  // Ensure fallback cards have required keys
  foreach ($cards as &$card) {
    $card['has_image'] = false;
    $card['image_url'] = '';
  }
}

// Slider merge + sanitize
$slider = array_merge($defaults['slider'], is_array($home['slider'] ?? null) ? $home['slider'] : []);

// If no slides in database, add some defaults
if (empty($home['slider']['slides']) || !is_array($home['slider']['slides'])) {
  $slider['slides'] = $defaults['slider']['slides'];
} else {
  $slider['slides'] = $home['slider']['slides'];
}

$slider['transition'] = ($slider['transition'] === 'slide') ? 'slide' : 'fade';
$slider['interval'] = max(1000, (int)($slider['interval'] ?? 5000));

$overlayOpacity = (float)($slider['overlay_opacity'] ?? 0.45);
if ($overlayOpacity < 0) $overlayOpacity = 0;
if ($overlayOpacity > 1) $overlayOpacity = 1;
$slider['overlay_opacity'] = $overlayOpacity;

$slides = $slider['slides'] ?? [];
if (!is_array($slides)) $slides = [];

$cleanSlides = [];
foreach ($slides as $s) {
  if (!is_array($s)) continue;
  if (empty($s['is_active'])) continue;

  $align = (string)($s['caption_align'] ?? 'left');
  if (!in_array($align, ['left','center','right'], true)) $align = 'left';

  $cleanSlides[] = [
    'sort_order'    => (int)($s['sort_order'] ?? 0),
    'image'         => trim((string)($s['image'] ?? '')),
    'alt'           => trim((string)($s['alt'] ?? '')),
    'caption_title' => trim((string)($s['caption_title'] ?? '')),
    'caption_text'  => trim((string)($s['caption_text'] ?? '')),
    'btn1_text'     => trim((string)($s['btn1_text'] ?? '')),
    'btn1_link'     => trim((string)($s['btn1_link'] ?? '')),
    'btn2_text'     => trim((string)($s['btn2_text'] ?? '')),
    'btn2_link'     => trim((string)($s['btn2_link'] ?? '')),
    'caption_align' => $align,
  ];
}
usort($cleanSlides, function ($a, $b) {
  return $a['sort_order'] <=> $b['sort_order'];
});
$slider['slides'] = $cleanSlides;

$statsBackgroundImage = '';
foreach ($slider['slides'] as $slide) {
  $imgPath = trim((string)($slide['image'] ?? ''));
  if ($imgPath === '') {
    continue;
  }

  if (preg_match('#^https?://#i', $imgPath)) {
    $statsBackgroundImage = $imgPath;
    break;
  }

  if (strpos($imgPath, 'uploads/') !== 0) {
    $imgPath = 'uploads/slider/' . ltrim($imgPath, '/');
  }

  if (is_file(__DIR__ . '/' . $imgPath)) {
    $statsBackgroundImage = rtrim((string)BASE_URL, '/') . '/' . ltrim($path ?? $imgPath, '/');
    break;
  }
}

$statsSectionClass = 'section section-soft stats-glass-section';
if ($statsBackgroundImage !== '') {
  $statsSectionClass .= ' stats-has-bg';
}
?>

<?php if (!empty($slider['enabled']) && !empty($slider['slides'])): ?>
<section class="home-slider-wrap" aria-roledescription="carousel" aria-label="Highlights">
  <div id="homeSlider"
       class="carousel <?= ($slider['transition'] === 'fade') ? 'carousel-fade' : '' ?> slide"
       data-bs-ride="carousel"
       data-bs-interval="<?= (int)$slider['interval'] ?>">

    <?php if (!empty($slider['show_indicators'])): ?>
      <div class="carousel-indicators">
        <?php foreach ($slider['slides'] as $i => $_): ?>
          <button type="button"
                  data-bs-target="#homeSlider"
                  data-bs-slide-to="<?= (int)$i ?>"
                  class="<?= $i === 0 ? 'active' : '' ?>"
                  aria-current="<?= $i === 0 ? 'true' : 'false' ?>"
                  aria-label="Slide <?= (int)($i + 1) ?>"></button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="carousel-inner">
      <?php foreach ($slider['slides'] as $i => $s): ?>
        <?php
          $img = (string)$s['image'];

          // normalize to uploads/slider/...
          $imgPath = $img;
          if ($imgPath !== '' && strpos($imgPath, 'uploads/') !== 0) {
            $imgPath = 'uploads/slider/' . ltrim($imgPath, '/');
          }

          $fileOk = ($imgPath !== '' && is_file(__DIR__ . '/' . $imgPath));
          $fullImg = $fileOk ? (rtrim((string)BASE_URL, '/') . '/' . ltrim($imgPath, '/')) : '';

          $align = (string)$s['caption_align'];
          $alignClass = $align === 'center' ? 'text-center' : ($align === 'right' ? 'text-end' : 'text-start');

          $textBoxClass = 'home-slide-text';
          if ($align === 'center') $textBoxClass .= ' mx-auto text-center';
          if ($align === 'right')  $textBoxClass .= ' ms-auto text-end';
        ?>

        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
          <div class="home-slide position-relative">

            <?php if ($fileOk): ?>
              <img class="home-slide-img" src="<?= h($fullImg) ?>" alt="<?= h((string)$s['alt']) ?>">
            <?php else: ?>
              <div class="home-slide-fallback" aria-hidden="true"></div>
            <?php endif; ?>

            <?php if (!empty($slider['overlay_enabled'])): ?>
              <div class="home-slide-overlay"
                   style="background: <?= h((string)$slider['overlay_gradient']) ?>; opacity: <?= h((string)$slider['overlay_opacity']) ?>;"></div>
            <?php endif; ?>

            <div class="home-slide-content">
              <div class="container">
                <div class="<?= $alignClass ?>">
                  <div class="<?= h($textBoxClass) ?>">

                    <?php if ($s['caption_title'] !== ''): ?>
                      <h2 class="home-slide-title"><?= h((string)$s['caption_title']) ?></h2>
                    <?php endif; ?>

                    <?php if ($s['caption_text'] !== ''): ?>
                      <p class="home-slide-sub"><?= h((string)$s['caption_text']) ?></p>
                    <?php endif; ?>

                    <div class="d-flex gap-2 flex-wrap <?= $align === 'center' ? 'justify-content-center' : ($align === 'right' ? 'justify-content-end' : 'justify-content-start') ?>">
                      <?php if ($s['btn1_text'] !== '' && $s['btn1_link'] !== ''): ?>
                        <a href="<?= h((string)$s['btn1_link']) ?>" class="btn btn-orange btn-lg">
                          <?= h((string)$s['btn1_text']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                      <?php endif; ?>

                      <?php if ($s['btn2_text'] !== '' && $s['btn2_link'] !== ''): ?>
                        <a href="<?= h((string)$s['btn2_link']) ?>" class="btn btn-ghost-light btn-lg">
                          <?= h((string)$s['btn2_text']) ?>
                        </a>
                      <?php endif; ?>
                    </div>

                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <button type="button" class="slider-pause" data-slider-pause aria-pressed="false" aria-label="Pause slideshow"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>

    <?php if (!empty($slider['show_arrows'])): ?>
      <button class="carousel-control-prev" type="button" data-bs-target="#homeSlider" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#homeSlider" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    <?php endif; ?>

  </div>
</section>
<?php endif; ?>


<!-- Intro: promise + quick request -->
<header class="hero home-hero">
  <div class="container">
    <div class="row align-items-center g-5">

      <div class="col-lg-7">
        <?php if (!empty($hero['badge_text'])): ?>
          <div class="eyebrow"><?= h((string)$hero['badge_text']) ?></div>
        <?php endif; ?>

        <h1><?= h((string)$hero['title']) ?></h1>

        <?php if (!empty($hero['subtitle'])): ?>
          <p class="lead mb-4"><?= h((string)$hero['subtitle']) ?></p>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 hero-actions">
          <?php if (!empty($hero['btn1_text'])): ?>
            <a href="<?= h((string)($hero['btn1_link'] ?: 'contact.php')) ?>" class="btn btn-orange btn-lg">
              <?= h((string)$hero['btn1_text']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
          <?php endif; ?>
          <?php if (!empty($hero['btn2_text'])): ?>
            <a href="<?= h((string)($hero['btn2_link'] ?: 'projects.php')) ?>" class="btn btn-outline-orange btn-lg">
              <?= h((string)$hero['btn2_text']) ?>
            </a>
          <?php endif; ?>
        </div>

        <?php
          // Social proof line built from the same stats the admin manages
          $proof = array_slice(array_values(array_filter($stats, 'is_array')), 0, 3);
        ?>
        <?php if ($proof): ?>
          <ul class="hero-proof list-unstyled" aria-label="At a glance">
            <?php foreach ($proof as $pf): ?>
              <li><strong><?= h((string)($pf['value'] ?? '')) ?></strong> <?= h(strtolower((string)($pf['label'] ?? ''))) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="col-lg-5">
        <div class="hero-card p-4 p-md-5">
          <h2 class="h4" id="qrTitle"><?= h((string)($qr['title'] ?? 'Tell us what you need')) ?></h2>
          <p class="text-muted small mb-4"><?= h((string)($qr['subtitle'] ?? '')) ?></p>

          <form id="quickRequestForm" class="row g-3" aria-labelledby="qrTitle" novalidate>
            <div class="col-sm-6">
              <label class="form-label" for="qrName">Your name</label>
              <input class="form-control" id="qrName" name="name" autocomplete="name" placeholder="e.g. Sarah Nankunda" required>
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="qrPhone">Phone / WhatsApp</label>
              <input class="form-control" id="qrPhone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+256 7..." required>
            </div>

            <div class="col-12">
              <label class="form-label" for="qrService">What can we help with?</label>
              <select class="form-select" id="qrService" name="service" required>
                <option value="">Choose a service</option>
                <?php
                  $qrServices = $qr['services'] ?? [];
                  if (!is_array($qrServices)) $qrServices = [];
                  foreach ($qrServices as $sv):
                ?>
                  <option value="<?= h((string)$sv) ?>"><?= h((string)$sv) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <?php if (!$quickFormUsesRecaptcha): ?>
              <div class="col-12">
                <label class="form-label" for="qrCaptcha">Quick check: <span id="qrCaptchaQuestion"></span></label>
                <input type="text" inputmode="numeric" class="form-control" id="qrCaptcha" placeholder="Your answer" required aria-describedby="qrCaptchaHelp">
                <div class="form-text" id="qrCaptchaHelp">This keeps spam robots out.</div>
              </div>
            <?php endif; ?>

            <div class="col-12">
              <div id="qrStatus" class="small text-danger fw-semibold" role="alert" aria-live="assertive"></div>
              <button type="submit" class="btn btn-whatsapp btn-lg w-100">
                <i class="bi bi-whatsapp" aria-hidden="true"></i> Send my request on WhatsApp
              </button>
            </div>

            <div class="col-12">
              <div class="small text-muted">
                <?php if ($quickFormUsesRecaptcha): ?>Protected by Google reCAPTCHA. <?php endif; ?>
                <?= h((string)($qr['consent_text'] ?? '')) ?>
              </div>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</header>

<!-- Quick Request WhatsApp Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('quickRequestForm');
  const captchaInput = document.getElementById('qrCaptcha');
  const captchaQuestion = document.getElementById('qrCaptchaQuestion');
  const statusEl = document.getElementById('qrStatus');
  const useRecaptcha = <?= $quickFormUsesRecaptcha ? 'true' : 'false' ?>;
  const recaptchaVerifyUrl = <?= json_encode(rtrim((string)BASE_URL, '/') . '/recaptcha-verify.php') ?>;
  let qrCaptchaAnswer = null;

  function say(msg, field) {
    if (statusEl) statusEl.textContent = msg;
    form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
    if (field) { field.setAttribute('aria-invalid', 'true'); field.focus(); }
  }

  function resetQuickRequestCaptcha() {
    const a = Math.floor(Math.random() * 8) + 2;
    const b = Math.floor(Math.random() * 8) + 1;
    qrCaptchaAnswer = a + b;
    if (captchaQuestion) captchaQuestion.textContent = 'what is ' + a + ' + ' + b + '?';
    if (captchaInput) captchaInput.value = '';
  }

  resetQuickRequestCaptcha();
  if (!form) return;

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    const nameEl = document.getElementById('qrName');
    const phoneEl = document.getElementById('qrPhone');
    const serviceEl = document.getElementById('qrService');
    const name = nameEl.value.trim();
    const phone = phoneEl.value.trim();
    const service = serviceEl.value;

    if (!name) return say('Please tell us your name.', nameEl);
    if (!phone) return say('Please add a phone or WhatsApp number so we can reply.', phoneEl);
    if (!service) return say('Please choose the service you need.', serviceEl);
    say('');

    if (useRecaptcha) {
      if (!window.grecaptcha || typeof window.grecaptcha.execute !== 'function' || !window.RECAPTCHA_SITE_KEY) {
        return say('The spam check is still loading. Please wait a moment and try again.');
      }
      window.grecaptcha.ready(async function () {
        try {
          const token = await window.grecaptcha.execute(window.RECAPTCHA_SITE_KEY, { action: 'quick_request' });
          fetch(recaptchaVerifyUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ token: token, action: 'quick_request' })
          })
          .then(function(res) { return res.json(); })
          .then(function(data) {
            if (!data || !data.success) return say('The spam check failed. Please try again.');
            openWhatsApp(name, phone, service);
          })
          .catch(function() { say('We could not reach the spam check. Please check your connection and try again.'); });
        } catch (error) {
          say('The spam check failed. Please try again.');
        }
      });
      return;
    }

    const captchaValue = parseInt((captchaInput ? captchaInput.value : '').trim(), 10);
    if (!captchaInput || Number.isNaN(captchaValue) || captchaValue !== qrCaptchaAnswer) {
      resetQuickRequestCaptcha();
      return say('That answer was not right. Please try the new sum.', captchaInput);
    }
    openWhatsApp(name, phone, service);
    resetQuickRequestCaptcha();
  });

  function openWhatsApp(name, phone, service) {
    const businessPhone = <?= json_encode((string)($contact_whatsapp ?: '+256755123456')) ?>;
    const message = "Hello Alma Tech! I'd like a free consultation.\n\n" +
                    'Name: ' + name + '\n' +
                    'Phone: ' + phone + '\n' +
                    'Service: ' + service + '\n\n' +
                    'Please get in touch. Thank you!';
    const whatsappUrl = 'https://wa.me/' + businessPhone.replace(/[^\d]/g, '') + '?text=' + encodeURIComponent(message);
    window.open(whatsappUrl, '_blank', 'noopener');
    if (statusEl) { statusEl.classList.remove('text-danger'); statusEl.classList.add('text-success'); statusEl.textContent = 'WhatsApp is opening with your message ready. Just press send.'; }
  }
});
</script>


<!-- Services preview -->
<section class="section" aria-labelledby="servicesTitle">
  <div class="container">
    <div class="section-head">
      <div>
        <div class="eyebrow">What we do</div>
        <h2 id="servicesTitle"><?= h((string)$sp['title']) ?></h2>
        <?php if (!empty($sp['subtitle'])): ?><p><?= h((string)$sp['subtitle']) ?></p><?php endif; ?>
      </div>
      <a class="btn btn-outline-orange" href="<?= h((string)$sp['view_all_link']) ?>">
        <?= h((string)$sp['view_all_text']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i>
      </a>
    </div>

    <div class="row g-3 g-lg-4">
      <?php foreach ($cards as $card): if (!is_array($card)) continue; ?>
        <div class="col-sm-6 col-lg-3">
          <?php $cardTag = !empty($card['slug']) ? 'a' : 'div'; ?>
          <<?= $cardTag ?> class="service-card d-flex flex-column text-decoration-none"<?= $cardTag === 'a' ? ' href="service.php?slug=' . h((string)$card['slug']) . '"' : '' ?>>
            <span class="service-icon" aria-hidden="true">
              <?php if (!empty($card['has_image']) && !empty($card['image_url'])): ?>
                <img src="<?= h((string)$card['image_url']) ?>" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block;">
              <?php else: ?>
                <i class="<?= h((string)($card['icon'] ?? 'bi bi-star')) ?>"></i>
              <?php endif; ?>
            </span>
            <?php if ($cardTag === 'a'): ?><span class="card-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span><?php endif; ?>
            <h3 class="h6"><?= h((string)($card['title'] ?? 'Service')) ?></h3>
            <p class="mb-3"><?= h((string)($card['desc'] ?? '')) ?></p>
            <?php if ($cardTag === 'a'): ?><span class="service-read-more mt-auto">Learn more</span><?php endif; ?>
          </<?= $cardTag ?>>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Why us -->
<section class="section pt-0" aria-labelledby="whyTitle">
  <div class="container">
    <div class="row g-3 g-lg-4">
      <div class="col-lg-6">
        <div class="panel">
          <div class="eyebrow">The opportunity</div>
          <p class="big-figure">6 billion</p>
          <p class="fs-5 fw-semibold mb-2">people are online today, nearly three in every four people on earth.</p>
          <p class="text-muted mb-4">They are searching, comparing and buying right now. If they cannot find you online, they find your competitor instead. A fast, trustworthy website is how you get chosen.</p>
          <p class="small text-muted mb-0">Source: <a href="https://www.itu.int/itu-d/reports/statistics/2025/10/15/ff25-internet-use" target="_blank" rel="noopener">ITU Facts and Figures 2025</a></p>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="panel panel-muted">
          <div class="eyebrow">Why clients stay with us</div>
          <h2 class="h3" id="whyTitle">A technology partner you can actually reach.</h2>
          <ul class="feature-list">
            <li><i class="bi bi-patch-check" aria-hidden="true"></i><div><strong>One team, start to finish.</strong><span>Design, development, hosting and support with a single point of contact. No passing you around.</span></div></li>
            <li><i class="bi bi-graph-up-arrow" aria-hidden="true"></i><div><strong>Built to bring in business.</strong><span>Every page is planned around the action you want customers to take: call, order, book or visit.</span></div></li>
            <li><i class="bi bi-headset" aria-hidden="true"></i><div><strong>Support that answers.</strong><span>Real people on WhatsApp and phone, long after launch day.</span></div></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Stats -->
<section class="section section-night stats-band" aria-labelledby="proofTitle">
  <div class="grid-glow" aria-hidden="true"></div>
  <div class="container">
    <div class="eyebrow eyebrow-night">Proof, not promises</div>
    <h2 class="h1 mb-5" id="proofTitle" style="max-width:20ch;font-size:var(--text-3xl)">Helping Ugandan businesses look better and work smarter.</h2>
    <div class="row g-4">
      <?php foreach ($stats as $st): if (!is_array($st)) continue; ?>
        <?php
          $statLabel = trim((string)($st['label'] ?? ''));
          $labelLower = strtolower($statLabel);
          $defaultIcon = 'bi-graph-up-arrow';
          if (strpos($labelLower, 'client') !== false) {
            $defaultIcon = 'bi-people';
          } elseif (strpos($labelLower, 'project') !== false) {
            $defaultIcon = 'bi-briefcase';
          } elseif (strpos($labelLower, 'support') !== false) {
            $defaultIcon = 'bi-headset';
          } elseif (strpos($labelLower, 'year') !== false || strpos($labelLower, 'experience') !== false) {
            $defaultIcon = 'bi-award';
          }
          // Pick an icon that matches the label (admin icons were all the same graph)
          $rawIcon = trim((string)($st['icon'] ?? ''));
          if ($rawIcon === '' || $rawIcon === 'bi-graph-up' || $rawIcon === 'bi bi-graph-up') {
            $rawIcon = $defaultIcon;
          }
          $iconClass = (strpos($rawIcon, 'bi ') === 0) ? $rawIcon : ((strpos($rawIcon, 'bi-') === 0) ? 'bi ' . $rawIcon : 'bi ' . $defaultIcon);
        ?>
        <div class="col-6 col-lg-3">
          <div class="stat-card">
            <div class="stat-icon" aria-hidden="true"><i class="<?= h($iconClass) ?>"></i></div>
            <div class="stat-num" data-stat-counter data-count="<?= h((string)($st['value'] ?? '0')) ?>" data-duration="2000">
              <?= h((string)($st['value'] ?? '0')) ?>
            </div>
            <div class="stat-label"><?= h($statLabel) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="section" aria-labelledby="ctaTitle">
  <div class="container">
    <div class="cta">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <h2 id="ctaTitle"><?= h((string)$cta['title']) ?></h2>
          <p class="mb-0 mt-3"><?= h((string)$cta['subtitle']) ?></p>
        </div>
        <div class="col-lg-5 text-lg-end">
          <a href="<?= h((string)$cta['btn_link']) ?>" class="btn btn-orange btn-lg">
            <?= h((string)$cta['btn_text']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </a>
          <?php if (!empty($contact_whatsapp)): ?>
            <span class="cta-note">Prefer chatting? <a href="https://wa.me/<?= h(preg_replace('/\D+/', '', (string)$contact_whatsapp)) ?>" target="_blank" rel="noopener">Message us on WhatsApp</a></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
