<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = current_user_id();
$db = mindpulse_db();
$stmt = $db->prepare('SELECT sender, message, sentiment_label, created_at FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC, id ASC');
$stmt->bind_param('i', $userId);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'AI Chat — MindPulse';
$activeNav = 'chat';
require __DIR__ . '/includes/header.php';
?>
<h1 class="mp-page-title">AI Chat</h1>
<p class="mp-page-sub">Talk in English or Romanized Hindi/Bengali — MindPulse is listening.</p>

<div class="mp-card">
  <div class="mp-chat-window" id="chatWindow">
    <?php if (!$messages): ?>
      <div class="mp-msg assistant">Hi, I'm MindPulse. How are you feeling today? You can write in English, or in Romanized Hindi/Bengali — whatever feels natural.</div>
    <?php endif; ?>
    <?php foreach ($messages as $m): ?>
      <div class="mp-msg <?= $m['sender'] === 'user' ? 'user' : 'assistant' ?>">
        <?= nl2br(htmlspecialchars($m['message'])) ?>
        <span class="meta"><?= date('d M, H:i', strtotime($m['created_at'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <form id="chatForm" class="mp-chat-form">
    <?= csrf_field() ?>
    <textarea name="message" id="chatMessage" placeholder="Type your message..." required></textarea>
    <button type="submit" class="mp-btn" id="chatSendBtn">Send</button>
  </form>
  <div class="mp-field hint" style="margin-top:8px;">
    MindPulse is a support tool, not a replacement for professional care. If you're in crisis, call the Tele-MANAS helpline: <strong>14416</strong>.
  </div>
</div>

<script>
const chatWindow = document.getElementById('chatWindow');
const chatForm = document.getElementById('chatForm');
const chatMessage = document.getElementById('chatMessage');
const sendBtn = document.getElementById('chatSendBtn');

function addMessage(text, sender) {
  const div = document.createElement('div');
  div.className = 'mp-msg ' + sender;
  div.textContent = text;
  chatWindow.appendChild(div);
  chatWindow.scrollTop = chatWindow.scrollHeight;
}

chatForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const text = chatMessage.value.trim();
  if (!text) return;

  addMessage(text, 'user');
  chatMessage.value = '';
  sendBtn.disabled = true;

  const typing = document.createElement('div');
  typing.className = 'mp-msg assistant';
  typing.id = 'typingIndicator';
  typing.textContent = 'MindPulse is typing…';
  chatWindow.appendChild(typing);
  chatWindow.scrollTop = chatWindow.scrollHeight;

  try {
    const formData = new FormData(chatForm);
    formData.set('message', text);
    const resp = await fetch('chat_send.php', { method: 'POST', body: formData });
    const data = await resp.json();
    document.getElementById('typingIndicator')?.remove();

    if (data.error) {
      addMessage('Error: ' + data.error, 'assistant');
    } else {
      addMessage(data.reply, 'assistant');
    }
  } catch (err) {
    document.getElementById('typingIndicator')?.remove();
    addMessage("Sorry, something went wrong reaching MindPulse. Please try again.", 'assistant');
  } finally {
    sendBtn.disabled = false;
    chatMessage.focus();
  }
});

chatWindow.scrollTop = chatWindow.scrollHeight;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
