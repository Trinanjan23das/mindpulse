<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

/** Resources browsing (D3 Resource DB), with category/type filters. */
$db = mindpulse_db();

$category = $_GET['category'] ?? '';
$type = $_GET['type'] ?? '';

$sql = 'SELECT title, category, concern_band, resource_type, summary, url FROM resources WHERE 1=1';
$params = [];
$types = '';
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
    $types .= 's';
}
if ($type !== '') {
    $sql .= ' AND resource_type = ?';
    $params[] = $type;
    $types .= 's';
}
$sql .= ' ORDER BY category, title';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$resources = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$categories = $db->query('SELECT DISTINCT category FROM resources ORDER BY category')->fetch_all(MYSQLI_ASSOC);
$types_list = $db->query('SELECT DISTINCT resource_type FROM resources ORDER BY resource_type')->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Resources — MindPulse';
$activeNav = 'resources';
require __DIR__ . '/includes/header.php';
?>
<h1 class="mp-page-title">Resources</h1>
<p class="mp-page-sub">Articles, exercises and tools for mental-health awareness.</p>

<form method="get" class="mp-card" style="margin-bottom:22px;display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;">
  <div class="mp-field" style="margin:0;min-width:180px;">
    <label for="category">Category</label>
    <select name="category" id="category" onchange="this.form.submit()">
      <option value="">All categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= htmlspecialchars($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>>
          <?= htmlspecialchars(ucfirst($c['category'])) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="mp-field" style="margin:0;min-width:180px;">
    <label for="type">Type</label>
    <select name="type" id="type" onchange="this.form.submit()">
      <option value="">All types</option>
      <?php foreach ($types_list as $t): ?>
        <option value="<?= htmlspecialchars($t['resource_type']) ?>" <?= $type === $t['resource_type'] ? 'selected' : '' ?>>
          <?= htmlspecialchars(ucfirst($t['resource_type'])) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php if ($category || $type): ?>
    <a href="resources.php" class="mp-btn secondary small">Clear filters</a>
  <?php endif; ?>
</form>

<?php if (!$resources): ?>
  <div class="mp-card"><p style="color:var(--mp-muted);">No resources match these filters.</p></div>
<?php else: ?>
  <div class="mp-grid cols-2">
    <?php foreach ($resources as $r): ?>
      <div class="mp-card">
        <div style="display:flex;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
          <span class="mp-badge" style="background:var(--mp-purple-light);color:var(--mp-purple-dark);"><?= htmlspecialchars(ucfirst($r['resource_type'])) ?></span>
          <span class="mp-badge" style="background:#F0F0F5;color:var(--mp-muted);"><?= htmlspecialchars(ucfirst($r['category'])) ?></span>
        </div>
        <h4 style="margin:0 0 8px;color:var(--mp-navy);"><?= htmlspecialchars($r['title']) ?></h4>
        <p style="color:var(--mp-muted);font-size:0.9rem;margin:0 0 8px;"><?= htmlspecialchars($r['summary']) ?></p>
        <?php if ($r['url']): ?>
          <a href="<?= htmlspecialchars($r['url']) ?>">Open resource →</a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
