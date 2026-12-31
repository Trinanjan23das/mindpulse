<?php
/**
 * AJAX endpoint for the AI Chat page (2.1 Start Conversation -> 2.2 Analyse Sentiment).
 * Stores both the user's message and MindPulse's reply in chat_messages, and
 * writes a progress_logs row so chat activity feeds into 3.0 Track Progress.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/ai_client.php';
require_once __DIR__ . '/includes/llm_client.php';

header('Content-Type: application/json');

if (!current_user_id()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}
if (!csrf_verify()) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid session token, please refresh the page.']);
    exit;
}

$message = trim($_POST['message'] ?? '');
if ($message === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Message cannot be empty.']);
    exit;
}
if (mb_strlen($message) > 2000) {
    $message = mb_substr($message, 0, 2000);
}

$userId = current_user_id();
$db = mindpulse_db();

// Cost / abuse guard: at most 15 messages per minute per user.
$stmt = $db->prepare('SELECT COUNT(*) FROM chat_messages WHERE user_id = ? AND sender = "user" AND created_at > (NOW() - INTERVAL 1 MINUTE)');
$stmt->bind_param('i', $userId);
$stmt->execute();
if ((int) $stmt->get_result()->fetch_row()[0] >= 15) {
    http_response_code(429);
    echo json_encode(['error' => 'You are sending messages too quickly. Please wait a moment.']);
    exit;
}

// 1. Store the user's message.
$stmt = $db->prepare('INSERT INTO chat_messages (user_id, sender, message) VALUES (?, "user", ?)');
$stmt->bind_param('is', $userId, $message);
$stmt->execute();

// 2. Call the Python AI service (process 2.2 Analyse Sentiment).
$result = mindpulse_analyze_message($message);

$language = $result['language'] ?? 'english';
$sentimentLabel = $result['sentiment_label'] ?? 'neutral';
$sentimentScore = $result['sentiment_score'] ?? 0.0;
$topic = $result['topic'] ?? 'general';
$confidence = $result['confidence'] ?? 0.0;
$reply = $result['reply'] ?? "I'm here, tell me more.";
$isCrisis = !empty($result['is_crisis']);

// 2b. LLM reply (ChatGPT / Gemini / Grok style). Crisis messages are NEVER sent to the LLM:
//     they keep the fixed, carefully worded local reply. If the LLM is off or fails, the
//     local reply from step 2 is used, so the chat never breaks.
if (!$isCrisis && mindpulse_llm_enabled()) {
    $stmt = $db->prepare('SELECT sender, message FROM (SELECT id, sender, message FROM chat_messages WHERE user_id = ? ORDER BY id DESC LIMIT 14) t ORDER BY id ASC');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $llmReply = mindpulse_llm_reply($history, $topic, $sentimentLabel);
    if ($llmReply !== null) {
        $reply = $llmReply;
    }
}

// 3. Update the user's own message row with the detected metadata.
$stmt = $db->prepare('UPDATE chat_messages SET language=?, sentiment_label=?, sentiment_score=?, topic=?, confidence=? WHERE id = LAST_INSERT_ID()');
$stmt->bind_param('ssdsd', $language, $sentimentLabel, $sentimentScore, $topic, $confidence);
$stmt->execute();

// 4. Store the assistant's reply.
$stmt = $db->prepare('INSERT INTO chat_messages (user_id, sender, message, topic, sentiment_label) VALUES (?, "assistant", ?, ?, ?)');
$stmt->bind_param('isss', $userId, $reply, $topic, $sentimentLabel);
$stmt->execute();

// 5. Log a lightweight progress point so Track Progress has chat-derived signal.
$moodScore = (int) round($sentimentScore * 5); // -5..5
$note = $isCrisis ? 'Crisis language detected in chat' : ('Chat about ' . str_replace('_', ' ', $topic));
$stmt = $db->prepare('INSERT INTO progress_logs (user_id, source, mood_score, note) VALUES (?, "chat_session", ?, ?)');
$stmt->bind_param('iis', $userId, $moodScore, $note);
$stmt->execute();

echo json_encode([
    'reply' => $reply,
    'sentiment_label' => $sentimentLabel,
    'topic' => $topic,
    'is_crisis' => $isCrisis,
]);
