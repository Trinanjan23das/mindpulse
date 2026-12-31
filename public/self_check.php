<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/self_check_questions.php';
require_login();

/**
 * A short, non-clinical self-awareness questionnaire (process 2.3 Evaluate
 * Self-Check), now age-segmented: the person first picks an age group, then
 * answers a freshly-randomized subset of questions drawn from that age
 * group's larger question bank (see includes/self_check_questions.php).
 * This is an original, general wellbeing check for self-awareness purposes
 * only — it is NOT a diagnostic instrument and does not claim to be any
 * specific clinical scale.
 */

$errors = [];
$result = null;
$step = 'pick_age'; // pick_age -> questions -> result
$ageGroup = '';
$questions = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'start') {
    // Step 1 -> 2: age group chosen, generate a fresh random subset of questions.
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $ageGroup = $_POST['age_group'] ?? '';
        if (!array_key_exists($ageGroup, SELF_CHECK_AGE_GROUPS)) {
            $errors[] = 'Please choose an age group.';
        } else {
            $questions = self_check_pick_questions($ageGroup);
            $step = 'questions';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit') {
    // Step 2 -> 3: score the answers.
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $ageGroup = $_POST['age_group'] ?? '';
        $qkeys = array_filter(explode(',', $_POST['qkeys'] ?? ''));
        $bank = self_check_question_bank();
        $pool = $bank[$ageGroup] ?? null;

        if (!$pool || !$qkeys) {
            $errors[] = 'Something went wrong with your check-in. Please start again.';
            $step = 'pick_age';
        } else {
            $answers = [];
            $total = 0;
            foreach ($qkeys as $key) {
                if (!isset($pool[$key])) {
                    $errors[] = 'Something went wrong with your check-in. Please start again.';
                    $step = 'pick_age';
                    break;
                }
                $val = $_POST[$key] ?? null;
                if ($val === null || !in_array((int) $val, [0, 1, 2, 3], true)) {
                    $errors[] = 'Please answer every question.';
                    $step = 'questions';
                    $questions = array_intersect_key($pool, array_flip($qkeys));
                    break;
                }
                $answers[$key] = (int) $val;
                $total += (int) $val;
            }

            if (!$errors) {
                $count = count($answers);
                $avg = $count > 0 ? $total / $count : 0;
                $band = self_check_band_for_average($avg);
                $userId = current_user_id();
                $db = mindpulse_db();

                $json = json_encode(['age_group' => $ageGroup, 'answers' => $answers, 'questions' => $pool]);
                $stmt = $db->prepare('INSERT INTO self_checks (user_id, age_group, answers_json, total_score, concern_band) VALUES (?, ?, ?, ?, ?)');
                $stmt->bind_param('issis', $userId, $ageGroup, $json, $total, $band);
                $stmt->execute();
                $selfCheckId = $db->insert_id;

                // Feed into 3.0 Track Progress. Map average 0-3 (worse=higher) to a -5..5 mood score (higher=better).
                $moodScore = (int) round(5 - ($avg / 3) * 10);
                $note = 'Self-check (' . SELF_CHECK_AGE_GROUPS[$ageGroup] . '): ' . ucfirst($band) . ' concern';
                $stmt = $db->prepare('INSERT INTO progress_logs (user_id, source, source_id, mood_score, note) VALUES (?, "self_check", ?, ?, ?)');
                $stmt->bind_param('iiis', $userId, $selfCheckId, $moodScore, $note);
                $stmt->execute();

                // 2.4 Recommend Resources: pull resources matching this concern band (plus general "all" ones).
                $stmt = $db->prepare("SELECT title, category, resource_type, summary, url FROM resources WHERE concern_band = ? OR concern_band = 'all' ORDER BY FIELD(concern_band, ?, 'all') LIMIT 4");
                $stmt->bind_param('ss', $band, $band);
                $stmt->execute();
                $recommended = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                $result = ['band' => $band, 'total' => $total, 'count' => $count, 'avg' => $avg, 'recommended' => $recommended, 'age_group' => $ageGroup];
                $step = 'result';
            }
        }
    }
}

$pageTitle = 'Self Check — MindPulse';
$activeNav = 'selfcheck';
require __DIR__ . '/includes/header.php';
?>

<?php if ($step === 'result' && $result): ?>
  <h1 class="mp-page-title">Your self-check result</h1>
  <p class="mp-page-sub">Based on <?= htmlspecialchars(SELF_CHECK_AGE_GROUPS[$result['age_group']]) ?> questions. This is a self-awareness snapshot, not a diagnosis.</p>

  <div class="mp-card" style="margin-bottom:22px;">
    <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
      <span class="mp-badge <?= htmlspecialchars($result['band']) ?>" style="font-size:0.95rem;padding:6px 16px;">
        <?= ucfirst($result['band']) ?> concern
      </span>
      <span style="color:var(--mp-muted);">Score: <?= $result['total'] ?> / <?= $result['count'] * 3 ?> (<?= $result['count'] ?> questions)</span>
    </div>
    <?php if ($result['band'] === 'high'): ?>
      <div class="mp-alert error" style="margin-top:16px;">
        Your answers suggest you've been having a hard time lately. Please consider reaching out to a professional —
        <a href="support.php">book a session</a> or call the Tele-MANAS helpline at <strong>14416</strong>.
      </div>
    <?php endif; ?>
  </div>

  <h3 style="color:var(--mp-navy);">Recommended for you</h3>
  <div class="mp-grid cols-2" style="margin-bottom:24px;">
    <?php foreach ($result['recommended'] as $r): ?>
      <div class="mp-card">
        <div class="mp-badge <?= htmlspecialchars($r['resource_type']) ?>" style="background:var(--mp-purple-light);color:var(--mp-purple-dark);"><?= htmlspecialchars(ucfirst($r['resource_type'])) ?></div>
        <h4 style="margin:10px 0 6px;color:var(--mp-navy);"><?= htmlspecialchars($r['title']) ?></h4>
        <p style="color:var(--mp-muted);font-size:0.9rem;margin:0;"><?= htmlspecialchars($r['summary']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <a href="self_check.php" class="mp-btn secondary">Take another check</a>
  <a href="resources.php" class="mp-btn">Browse all resources</a>

<?php elseif ($step === 'questions' && $questions): ?>
  <h1 class="mp-page-title">Self Check — <?= htmlspecialchars(SELF_CHECK_AGE_GROUPS[$ageGroup]) ?></h1>
  <p class="mp-page-sub">Over the last 2 weeks, how often have you been bothered by each of the following?</p>

  <?php foreach ($errors as $e): ?>
    <div class="mp-alert error"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post" class="mp-card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="submit">
    <input type="hidden" name="age_group" value="<?= htmlspecialchars($ageGroup) ?>">
    <input type="hidden" name="qkeys" value="<?= htmlspecialchars(implode(',', array_keys($questions))) ?>">
    <?php foreach ($questions as $key => $label): ?>
      <div class="mp-field">
        <label><?= htmlspecialchars($label) ?></label>
        <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;">
          <?php foreach (SELF_CHECK_SCALE_OPTIONS as $val => $optLabel): ?>
            <label style="font-weight:400;display:flex;align-items:center;gap:6px;font-size:0.88rem;">
              <input type="radio" name="<?= $key ?>" value="<?= $val ?>" required>
              <?= htmlspecialchars($optLabel) ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <button type="submit" class="mp-btn">See my result</button>
  </form>

<?php else: ?>
  <h1 class="mp-page-title">Self Check</h1>
  <p class="mp-page-sub">Everyone's pressures look different at different ages. Pick the age group that fits (yours, or the person you're checking in for) to get relevant questions.</p>

  <?php foreach ($errors as $e): ?>
    <div class="mp-alert error"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <form method="post" class="mp-card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="start">
    <div class="mp-grid cols-2" style="margin-bottom:20px;">
      <?php $i = 0; $accents = ['accent-purple','accent-teal','accent-amber','accent-coral','accent-blue','accent-pink']; ?>
      <?php foreach (SELF_CHECK_AGE_GROUPS as $key => $label): $accent = $accents[$i % count($accents)]; $i++; ?>
        <label class="mp-age-option <?= $accent ?>">
          <input type="radio" name="age_group" value="<?= $key ?>" required>
          <span><?= htmlspecialchars($label) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="mp-btn">Start my check-in</button>
  </form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
