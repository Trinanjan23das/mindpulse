<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

/**
 * 3.0 Track Progress — shows the progress_logs trend fed by both self-checks
 * and chat sessions (process 2.0's mood signal and process 2.3's score).
 */
$userId = current_user_id();
$db = mindpulse_db();

$stmt = $db->prepare('SELECT source, mood_score, note, logged_at FROM progress_logs WHERE user_id = ? ORDER BY logged_at ASC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Progress — MindPulse';
$activeNav = 'progress';
require __DIR__ . '/includes/header.php';
?>
<h1 class="mp-page-title">Your Progress</h1>
<p class="mp-page-sub">A simple view of how your mood signal has moved over time, from self-checks and chat sessions.</p>

<?php if (!$logs): ?>
  <div class="mp-card">
    <p style="color:var(--mp-muted);">No progress data yet. Try an <a href="self_check.php">self-check</a> or a few messages in <a href="chat.php">AI Chat</a> to start building your timeline.</p>
  </div>
<?php else: ?>
  <div class="mp-card" style="margin-bottom:24px;">
    <canvas id="progressChart" height="90"></canvas>
  </div>

  <div class="mp-card">
    <table class="mp-table">
      <thead><tr><th>Date</th><th>Source</th><th>Mood score</th><th>Note</th></tr></thead>
      <tbody>
        <?php foreach (array_reverse($logs) as $l): ?>
          <tr>
            <td><?= date('d M Y, H:i', strtotime($l['logged_at'])) ?></td>
            <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $l['source']))) ?></td>
            <td><?= (int) $l['mood_score'] ?></td>
            <td><?= htmlspecialchars($l['note'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <script>
    const labels = <?= json_encode(array_map(fn($l) => date('d M H:i', strtotime($l['logged_at'])), $logs)) ?>;
    const scores = <?= json_encode(array_map(fn($l) => (int) $l['mood_score'], $logs)) ?>;

    // Minimal, dependency-free line chart (no CDN needed, keeps the app fully offline-capable).
    const canvas = document.getElementById('progressChart');
    const ctx = canvas.getContext('2d');
    function draw() {
      const w = canvas.clientWidth, h = canvas.clientHeight;
      canvas.width = w; canvas.height = h;
      ctx.clearRect(0, 0, w, h);
      const pad = 30, min = -5, max = 5;
      const xStep = (w - pad * 2) / Math.max(1, labels.length - 1);
      const yFor = (v) => h - pad - ((v - min) / (max - min)) * (h - pad * 2);

      // zero line
      ctx.strokeStyle = '#E6E4F5'; ctx.beginPath();
      ctx.moveTo(pad, yFor(0)); ctx.lineTo(w - pad, yFor(0)); ctx.stroke();

      ctx.strokeStyle = '#6C5CE7'; ctx.lineWidth = 2; ctx.beginPath();
      scores.forEach((s, i) => {
        const x = pad + i * xStep, y = yFor(s);
        i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
      });
      ctx.stroke();

      ctx.fillStyle = '#6C5CE7';
      scores.forEach((s, i) => {
        const x = pad + i * xStep, y = yFor(s);
        ctx.beginPath(); ctx.arc(x, y, 3.5, 0, Math.PI * 2); ctx.fill();
      });
    }
    draw();
    window.addEventListener('resize', draw);
  </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
