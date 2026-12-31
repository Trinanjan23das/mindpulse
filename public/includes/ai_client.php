<?php
require_once __DIR__ . '/env.php';
require_once __DIR__ . '/local_nlp.php';

/**
 * Calls the Python AI microservice's /analyze endpoint (the "real" AI/NLP
 * layer — process 2.2 Analyse Sentiment, matching the system architecture:
 * User -> Web Interface -> PHP -> Python AI -> Response).
 *
 * If the Python service isn't reachable (e.g. on a free PHP-only host with
 * no separate Python process running), this transparently falls back to
 * includes/local_nlp.php — a PHP port of the same lexicon/logic — so the
 * AI Chat still gives real sentiment/topic-based replies and still catches
 * crisis language, rather than a generic "service down" message.
 */
function mindpulse_analyze_message(string $message): array
{
    $base = env('AI_SERVICE_URL', '');
    if ($base === '') {
        // No Python service configured at all (typical on PHP-only free hosting) —
        // skip the network round-trip and go straight to the local PHP fallback.
        return mindpulse_local_analyze($message);
    }
    $url = rtrim($base, '/') . '/analyze';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['message' => $message, 'use_llm' => false]),
        CURLOPT_TIMEOUT => 6,
        CURLOPT_CONNECTTIMEOUT => 2,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        if ($error) {
            error_log("MindPulse AI service unreachable, using local PHP NLP fallback: $error (HTTP $httpCode)");
        }
        return mindpulse_local_analyze($message);
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : mindpulse_local_analyze($message);
}
