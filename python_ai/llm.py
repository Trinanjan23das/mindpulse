"""
Optional LLM-backed reply generation. Only used if LLM_PROVIDER + LLM_API_KEY
are set in the environment; otherwise app.py never calls this module. Any
failure here must raise, so the caller can fall back to the local template
reply in responses.py — the chat should never break because an API call failed.
"""
import os
import requests

SYSTEM_PROMPT = (
    "You are MindPulse, a warm, supportive first-level mental health companion for "
    "college students. You are a friend, not a counsellor or doctor. Keep replies to "
    "2-4 short sentences, validate feelings without judgement, ask at most one gentle "
    "follow-up question, and never diagnose or prescribe. If the user seems in serious "
    "distress, gently encourage them to use MindPulse's Professional Support feature or "
    "a helpline. Match the user's language style (English, or Romanized Hindi/Bengali)."
)


def generate_llm_reply(message: str, topic: str, sentiment_label: str) -> str:
    provider = os.environ.get("LLM_PROVIDER", "").lower()
    api_key = os.environ.get("LLM_API_KEY", "")
    model = os.environ.get("LLM_MODEL", "")

    if not provider or not api_key:
        raise RuntimeError("LLM not configured")

    context = f"[detected topic: {topic}, sentiment: {sentiment_label}]\nUser: {message}"

    if provider == "openai":
        model = model or "gpt-4o-mini"
        resp = requests.post(
            "https://api.openai.com/v1/chat/completions",
            headers={"Authorization": f"Bearer {api_key}", "Content-Type": "application/json"},
            json={
                "model": model,
                "messages": [
                    {"role": "system", "content": SYSTEM_PROMPT},
                    {"role": "user", "content": context},
                ],
                "max_tokens": 200,
                "temperature": 0.7,
            },
            timeout=8,
        )
        resp.raise_for_status()
        return resp.json()["choices"][0]["message"]["content"].strip()

    if provider == "anthropic":
        model = model or "claude-haiku-4-5-20251001"
        resp = requests.post(
            "https://api.anthropic.com/v1/messages",
            headers={
                "x-api-key": api_key,
                "anthropic-version": "2023-06-01",
                "Content-Type": "application/json",
            },
            json={
                "model": model,
                "max_tokens": 200,
                "system": SYSTEM_PROMPT,
                "messages": [{"role": "user", "content": context}],
            },
            timeout=8,
        )
        resp.raise_for_status()
        return resp.json()["content"][0]["text"].strip()

    raise RuntimeError(f"Unknown LLM_PROVIDER: {provider}")
