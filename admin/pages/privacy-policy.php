<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_admin_login();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/privacy_policy.php';

$db = $GLOBALS['db'] ?? ($mysqli ?? null);
$errors = [];
$policy = privacy_policy_default();

if (!($db instanceof mysqli)) {
    $errors[] = 'Database unavailable. The privacy policy cannot be edited right now.';
} else {
    try {
        $saved = privacy_policy_load($db);
        if ($saved !== null) $policy = $saved;
    } catch (Throwable $e) {
        error_log('[privacy-policy admin] ' . $e->getMessage());
        $errors[] = 'The privacy policy could not be loaded. Please try again later.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if ($token === '' || !csrf_validate($token)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $policy['title'] = trim((string)($_POST['title'] ?? ''));
    $policy['content'] = trim((string)($_POST['content'] ?? ''));
    $policy['meta_title'] = trim((string)($_POST['meta_title'] ?? ''));
    $policy['meta_description'] = trim((string)($_POST['meta_description'] ?? ''));
    $policy['status'] = (string)($_POST['status'] ?? 'published');

    if ($policy['title'] === '' || mb_strlen($policy['title']) > 255) $errors[] = 'Enter a title of at most 255 characters.';
    if ($policy['content'] === '') $errors[] = 'Policy content cannot be empty.';
    if (mb_strlen($policy['meta_title']) > 255) $errors[] = 'SEO title must be at most 255 characters.';
    if (!in_array($policy['status'], ['published', 'draft'], true)) $errors[] = 'Select a valid status.';

    if (!$errors) {
        try {
            $stmt = $db->prepare("INSERT INTO pages (title, slug, content, layout_json, meta_title, meta_description, status, created_at, updated_at)
                VALUES (?, 'privacy-policy', ?, NULL, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), meta_title = VALUES(meta_title),
                    meta_description = VALUES(meta_description), status = VALUES(status), updated_at = NOW()");
            if (!$stmt) throw new RuntimeException('Could not prepare the save.');
            $stmt->bind_param('sssss', $policy['title'], $policy['content'], $policy['meta_title'], $policy['meta_description'], $policy['status']);
            if (!$stmt->execute()) throw new RuntimeException('Could not save the policy.');
            $stmt->close();
            header('Location: ' . ADMIN_URL . 'pages/privacy-policy.php?saved=1');
            exit;
        } catch (Throwable $e) {
            error_log('[privacy-policy admin] ' . $e->getMessage());
            $errors[] = 'Could not save the privacy policy. Please try again.';
        }
    }
}

$page_title = 'Privacy Policy | Admin';
$page_heading = 'Privacy Policy';
$page_subtitle = 'Edit the public privacy policy';
$active_admin = 'privacy_policy';

require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/admin_sidebar.php';
?>
<div class="admin-main">
  <?php require_once __DIR__ . '/../includes/admin_topbar.php'; ?>
  <div class="admin-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
      <div>
        <h4 class="mb-1">Privacy Policy</h4>
        <p class="text-muted mb-0">The public page is available at <code>/privacy-policy</code>. Edits are saved in Pages.</p>
      </div>
      <a class="btn btn-outline-primary" href="<?= h(rtrim((string)BASE_URL, '/') . '/privacy-policy') ?>" target="_blank" rel="noopener">View public page</a>
    </div>

    <?php if (isset($_GET['saved'])): ?>
      <div class="alert alert-success">Privacy policy saved successfully.</div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?>
      </ul></div>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label" for="policyTitle">Page title</label>
          <input class="form-control" id="policyTitle" name="title" maxlength="255" required value="<?= h($policy['title']) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="policyStatus">Status</label>
          <select class="form-select" id="policyStatus" name="status">
            <option value="published" <?= $policy['status'] === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= $policy['status'] === 'draft' ? 'selected' : '' ?>>Draft (public page hidden)</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label" for="policyContent">Policy content (HTML)</label>
          <textarea class="form-control" id="policyContent" name="content" rows="24" required><?= h($policy['content']) ?></textarea>
          <div class="form-text">Use HTML headings, paragraphs, lists, and links. Include a current “Last updated” date when editing.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="policyMetaTitle">SEO title</label>
          <input class="form-control" id="policyMetaTitle" name="meta_title" maxlength="255" value="<?= h($policy['meta_title']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="policyMetaDescription">SEO description</label>
          <input class="form-control" id="policyMetaDescription" name="meta_description" value="<?= h($policy['meta_description']) ?>">
        </div>
        <div class="col-12"><button class="btn btn-orange" type="submit"><i class="bi bi-save me-1"></i>Save privacy policy</button></div>
      </div>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
