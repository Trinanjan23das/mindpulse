"""
MindPulse AI microservice (Python / NLP layer — process 2.2 Analyse Sentiment
and response generation, called by PHP as: User -> Web Interface -> PHP ->
Python AI / MySQL -> Response).

Run:
    pip install -r requirements.txt
    python app.py
Listens on http://127.0.0.1:5000 by default (matches AI_SERVICE_URL in .env.example).
"""
import os
import logging
from flask import Flask, request, jsonify
from dotenv import load_dotenv

from nlp import detect_language, analyze_sentiment, classify_topic, detect_crisis
from responses import generate_reply
from llm import generate_llm_reply

# Load the same project-level .env the PHP side uses, so LLM_PROVIDER/LLM_API_KEY
# etc. only need to be set in one place.
load_dotenv(os.path.join(os.path.dirname(__file__), "..", ".env"))

app = Flask(__name__)
logging.basicConfig(level=logging.INFO)
log = logging.getLogger("mindpulse-ai")


@app.get("/health")
def health():
    return jsonify({"status": "ok"})


@app.post("/analyze")
def analyze():
    data = request.get_json(silent=True) or {}
    message = (data.get("message") or "").strip()

    if not message:
        return jsonify({"error": "message is required"}), 400
    if len(message) > 4000:
        message = message[:4000]

    language = detect_language(message)
    sentiment_label, sentiment_score = analyze_sentiment(message)
    topic, confidence = classify_topic(message)
    is_crisis = detect_crisis(message)

    reply = None
    used_llm = False
    if not is_crisis and data.get("use_llm", True):
        # Crisis replies always use the fixed, carefully worded local template —
        # never left to an LLM's variability.
        try:
            if os.environ.get("LLM_PROVIDER") and os.environ.get("LLM_API_KEY"):
                reply = generate_llm_reply(message, topic, sentiment_label)
                used_llm = True
        except Exception as exc:  # noqa: BLE001 - any failure falls back silently
            log.warning("LLM generation failed, falling back to local template: %s", exc)
            reply = None

    if reply is None:
        reply = generate_reply(topic, sentiment_label, is_crisis)

    return jsonify({
        "language": language,
        "sentiment_label": sentiment_label,
        "sentiment_score": sentiment_score,
        "topic": topic,
        "confidence": confidence,
        "is_crisis": is_crisis,
        "used_llm": used_llm,
        "reply": reply,
    })


if __name__ == "__main__":
    port = int(os.environ.get("AI_SERVICE_PORT", 5000))
    app.run(host="127.0.0.1", port=port, debug=False)
