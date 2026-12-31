<?php
// Load settings from database
require_once __DIR__ . '/../admin/includes/settings_lib.php';
require_once __DIR__ . '/db.php';

$db = $GLOBALS['db'] ?? $mysqli ?? null;

// Get company and contact settings
$company_name = setting_get($db, 'company_name', 'Alma Tech Consults');
$company_motto = setting_get($db, 'company_motto', 'Websites, custom systems and dependable IT support for growing businesses in Uganda and beyond.');
$address = setting_get($db, 'company_address', 'Mbarara, Uganda');
$email = setting_get($db, 'contact_email', 'info@almatechconsults.com');
$phone = setting_get($db, 'contact_phone', '+256 XXX XXX XXX');
$footer_note = setting_get($db, 'footer_note', 'Built with care in Mbarara, Uganda.');
$footer_whatsapp = preg_replace('/\D+/', '', (string)setting_get($db, 'contact_whatsapp', ''));

// Tawk.to live chat. Override from the settings table (keys tawk_property_id /
// tawk_widget_id); set tawk_property_id to "off" to disable it.
$tawk_property = trim((string)setting_get($db, 'tawk_property_id', '5d08d28453d10a56bd7aa2d5'));
$tawk_widget = trim((string)setting_get($db, 'tawk_widget_id', 'default'));
if (!preg_match('/^[a-f0-9]{24}$/i', $tawk_property)) $tawk_property = '';
if (!preg_match('/^[a-z0-9]+$/i', $tawk_widget)) $tawk_widget = 'default';

// Get social links
$social = setting_get_json($db, 'social_links', [
  'facebook' => '',
  'instagram' => '',
  'twitter' => '',
  'linkedin' => '',
  'youtube' => '',
  'tiktok' => '',
]);
?>

</main>

<?php
$social_icons = [
  'facebook' => ['bi-facebook', 'Facebook'],
  'twitter' => ['bi-twitter-x', 'X (Twitter)'],
  'instagram' => ['bi-instagram', 'Instagram'],
  'linkedin' => ['bi-linkedin', 'LinkedIn'],
  'youtube' => ['bi-youtube', 'YouTube'],
  'tiktok' => ['bi-tiktok', 'TikTok'],
];
$fbase = rtrim((string)BASE_URL, '/');
?>
<footer class="footer">
  <div class="container pt-5 pb-4">
    <div class="row g-5 pt-lg-4">
      <div class="col-lg-4">
        <div class="footer-brand mb-2"><?= h($company_name) ?></div>
        <p class="mb-4"><?= h($company_motto) ?></p>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($social_icons as $key => [$icon, $label]): ?>
            <?php if (empty($social[$key])) continue;
              $url = (string)$social[$key];
              if (!preg_match('/^https?:\/\//', $url)) $url = 'https://' . $url;
            ?>
            <a class="footer-link" href="<?= h($url) ?>" target="_blank" rel="noopener" aria-label="<?= h($company_name . ' on ' . $label) ?> (opens in a new tab)"><i class="bi <?= h($icon) ?>" aria-hidden="true"></i></a>
          <?php endforeach; ?>
        </div>
      </div>

      <nav class="col-6 col-lg-2" aria-label="Company">
        <div class="footer-title">Company</div>
        <ul class="list-unstyled m-0">
          <li><a class="footer-a" href="<?= h($fbase) ?>/about.php">About us</a></li>
          <li><a class="footer-a" href="<?= h($fbase) ?>/projects.php">Our work</a></li>
          <li><a class="footer-a" href="<?= h($fbase) ?>/team.php">Team</a></li>
          <li><a class="footer-a" href="<?= h($fbase) ?>/blog.php">Blog</a></li>
          <li><a class="footer-a" href="<?= h(site_base_path()) ?>/privacy-policy">Privacy Policy</a></li>
        </ul>
      </nav>

      <nav class="col-6 col-lg-2" aria-label="Services">
        <div class="footer-title">Services</div>
        <ul class="list-unstyled m-0">
          <li><a class="footer-a" href="<?= h($fbase) ?>/services.php">Website design</a></li>
          <li><a class="footer-a" href="<?= h($fbase) ?>/services.php">Custom software</a></li>
          <li><a class="footer-a" href="<?= h($fbase) ?>/services.php">Branding &amp; marketing</a></li>
          <li><a class="footer-a" href="<?= h($fbase) ?>/services.php">IT support &amp; hosting</a></li>
        </ul>
      </nav>

      <div class="col-lg-4">
        <div class="footer-title">Talk to a real person</div>
        <ul class="list-unstyled footer-contact m-0">
          <?php if (!empty($address)): ?>
            <li class="d-flex gap-2"><i class="bi bi-geo-alt" aria-hidden="true"></i> <span><?= h($address) ?></span></li>
          <?php endif; ?>
          <?php if (!empty($email)): ?>
            <li class="d-flex gap-2"><i class="bi bi-envelope" aria-hidden="true"></i> <a class="footer-a" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></li>
          <?php endif; ?>
          <?php if (!empty($phone)): ?>
            <li class="d-flex gap-2"><i class="bi bi-telephone" aria-hidden="true"></i> <a class="footer-a" href="tel:<?= h(preg_replace('/[^\d+]/', '', (string)$phone)) ?>"><?= h($phone) ?></a></li>
          <?php endif; ?>
        </ul>
        <a class="btn btn-orange w-100 mt-3" href="<?= h($fbase) ?>/contact.php">Get a free consultation <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
      </div>
    </div>

    <hr class="my-4">

    <div class="d-flex flex-column flex-md-row justify-content-between small gap-2">
      <div>&copy; <?= date('Y') ?> <?= h($company_name) ?>. All rights reserved.</div>
      <div class="d-flex flex-wrap gap-3 align-items-center">
        <button type="button" class="btn-link-plain" data-bs-toggle="offcanvas" data-bs-target="#a11yPanel" aria-controls="a11yPanel">Accessibility options</button>
        <span><?= $footer_note ?></span>
      </div>
    </div>
  </div>
</footer>

<?php if (!empty($footer_whatsapp)): ?>
  <a class="float-whatsapp<?= $tawk_property !== '' ? ' float-whatsapp-left' : '' ?>" href="https://wa.me/<?= h($footer_whatsapp) ?>?text=<?= rawurlencode('Hello Alma Tech, I would like to talk about a project.') ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp (opens in a new tab)">
    <i class="bi bi-whatsapp" aria-hidden="true"></i>
  </a>
<?php endif; ?>
<button type="button" class="to-top<?= $tawk_property !== '' ? ' to-top-raised' : '' ?>" aria-label="Back to top"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>

<!-- Accessibility panel -->
<div class="offcanvas offcanvas-end a11y-panel" tabindex="-1" id="a11yPanel" aria-labelledby="a11yPanelLabel">
  <div class="offcanvas-header">
    <h2 class="offcanvas-title" id="a11yPanelLabel"><i class="bi bi-universal-access me-1" aria-hidden="true"></i> Accessibility</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close accessibility options"></button>
  </div>
  <div class="offcanvas-body">
    <p class="text-muted small">Make this site easier to read and use. Your choices are saved on this device.</p>

    <div class="a11y-group" role="group" aria-labelledby="a11yTextLabel">
      <div class="a11y-group-title" id="a11yTextLabel">Text size</div>
      <div class="a11y-seg">
        <button type="button" data-a11y-text="0" aria-pressed="true">A <span class="visually-hidden">default size</span></button>
        <button type="button" data-a11y-text="1" aria-pressed="false" style="font-size:1.1em">A+ <span class="visually-hidden">larger</span></button>
        <button type="button" data-a11y-text="2" aria-pressed="false" style="font-size:1.2em">A++ <span class="visually-hidden">largest</span></button>
      </div>
    </div>

    <div class="a11y-group" role="group" aria-labelledby="a11yThemeLabel">
      <div class="a11y-group-title" id="a11yThemeLabel">Colour theme</div>
      <div class="a11y-seg" style="grid-template-columns:repeat(2,1fr)">
        <button type="button" data-a11y-theme="light" aria-pressed="false"><i class="bi bi-sun" aria-hidden="true"></i> Light</button>
        <button type="button" data-a11y-theme="dark" aria-pressed="false"><i class="bi bi-moon-stars" aria-hidden="true"></i> Dark</button>
      </div>
    </div>

    <div class="a11y-group">
      <div class="a11y-group-title">Reading and viewing</div>
      <button type="button" class="a11y-toggle" data-a11y-toggle="contrast" aria-pressed="false">
        <span class="ico"><i class="bi bi-circle-half" aria-hidden="true"></i></span>
        <span class="txt"><strong>High contrast</strong><span>Stronger colours and borders</span></span><span class="sw" aria-hidden="true"></span>
      </button>
      <button type="button" class="a11y-toggle" data-a11y-toggle="readable" aria-pressed="false">
        <span class="ico"><i class="bi bi-fonts" aria-hidden="true"></i></span>
        <span class="txt"><strong>Readable font</strong><span>Clearer letters, helpful for dyslexia and low vision</span></span><span class="sw" aria-hidden="true"></span>
      </button>
      <button type="button" class="a11y-toggle" data-a11y-toggle="spacing" aria-pressed="false">
        <span class="ico"><i class="bi bi-text-paragraph" aria-hidden="true"></i></span>
        <span class="txt"><strong>Text spacing</strong><span>More room between letters and lines</span></span><span class="sw" aria-hidden="true"></span>
      </button>
      <button type="button" class="a11y-toggle" data-a11y-toggle="links" aria-pressed="false">
        <span class="ico"><i class="bi bi-link-45deg" aria-hidden="true"></i></span>
        <span class="txt"><strong>Highlight links</strong><span>Underline every link so it is easy to spot</span></span><span class="sw" aria-hidden="true"></span>
      </button>
      <button type="button" class="a11y-toggle" data-a11y-toggle="no-motion" aria-pressed="false">
        <span class="ico"><i class="bi bi-pause-circle" aria-hidden="true"></i></span>
        <span class="txt"><strong>Stop animations</strong><span>Turn off movement and sliding effects</span></span><span class="sw" aria-hidden="true"></span>
      </button>
    </div>

    <button type="button" class="btn btn-outline-secondary w-100" data-a11y-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset all settings</button>
    <p class="visually-hidden" aria-live="polite" id="a11yStatus"></p>
  </div>
</div>

<!-- Product Share Modal -->
<div class="modal fade" id="productShareModal" tabindex="-1" aria-labelledby="productShareModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-0 pb-0">
        <h2 class="modal-title h5 fw-bold" id="productShareModalLabel">Share this product</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-4">
          <label for="sharePreviewText" class="form-label text-muted small fw-semibold">Message Preview</label>
          <div class="d-flex gap-3 align-items-start p-3 rounded border" style="background:var(--color-surface-2)">
            <img id="sharePreviewImage" src="" alt="Product" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; display: none;">
            <textarea id="sharePreviewText" class="form-control border-0 bg-transparent p-0" rows="8" readonly style="resize: none; box-shadow: none;"></textarea>
          </div>
        </div>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
          <button type="button" class="btn btn-outline-secondary px-4" id="btnShareCopy" title="Copy Link" aria-label="Copy Link">
            <i class="bi bi-clipboard"></i>
          </button>
          <a href="#" class="btn btn-whatsapp flex-fill" id="btnShareWhatsapp" target="_blank" rel="noopener">
            <i class="bi bi-whatsapp me-1"></i> WhatsApp
          </a>
          <button type="button" class="btn btn-primary flex-fill d-none" id="btnShareNative">
            <i class="bi bi-share me-1"></i> More
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= h($fbase) ?>/assets/js/stats-counter.js?v=2"></script>
<script src="<?= h($fbase) ?>/assets/js/main.js?v=3"></script>
<?php if ($tawk_property !== ''): ?>
<!--Start of Tawk.to Script-->
<script>
var Tawk_API = Tawk_API || {}, Tawk_LoadStart = new Date();
// Chat bubble sits bottom-right; the WhatsApp button moves bottom-left so they never overlap.
Tawk_API.customStyle = {
  zIndex: 1035,
  visibility: {
    desktop: { position: 'br', xOffset: 20, yOffset: 20 },
    mobile: { position: 'br', xOffset: 14, yOffset: 14 }
  }
};
Tawk_API.onLoad = function () {
  // Keep the bubble out of the way while the accessibility panel is open
  var panel = document.getElementById('a11yPanel');
  if (panel && Tawk_API.hideWidget) {
    panel.addEventListener('show.bs.offcanvas', function () { Tawk_API.hideWidget(); });
    panel.addEventListener('hidden.bs.offcanvas', function () { Tawk_API.showWidget(); });
  }
};
(function () {
  var s1 = document.createElement('script'), s0 = document.getElementsByTagName('script')[0];
  s1.async = true;
  s1.src = 'https://embed.tawk.to/<?= h($tawk_property) ?>/<?= h($tawk_widget) ?>';
  s1.charset = 'UTF-8';
  s1.setAttribute('crossorigin', '*');
  s0.parentNode.insertBefore(s1, s0);
})();
</script>
<!--End of Tawk.to Script-->
<?php endif; ?>
<script>
function slideById(id, dir=1){
  const el = document.getElementById(id);
  if(!el) return;
  const reduce = document.documentElement.classList.contains('a11y-no-motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  el.scrollBy({ left: dir * Math.max(260, el.clientWidth * 0.7), behavior: reduce ? 'auto' : 'smooth' });
}
</script>

</body>
</html>
