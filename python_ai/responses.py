"""
Template-based reply generation (local, no external API). Used directly when
no LLM provider is configured, and also as the guaranteed fallback if an LLM
call fails or times out, so the chat never breaks.
"""
import random

CRISIS_REPLY = (
    "I'm really glad you told me this, and I want you to be safe right now. "
    "What you're feeling matters, and you don't have to go through it alone. "
    "If you're in India, you can reach the Tele-MANAS helpline anytime, day or night, "
    "at 14416 or 1800-891-4416 to talk to someone right away. "
    "If you ever feel like you might act on these thoughts, please contact emergency "
    "services or go to the nearest hospital immediately. "
    "MindPulse can also connect you to a licensed counsellor through Professional Support "
    "whenever you're ready — would you like me to show you that?"
)

TOPIC_OPENERS = {
    "academic_stress": [
        "It sounds like academics have been weighing on you a lot lately.",
        "Exam and study pressure can feel relentless — that makes sense.",
    ],
    "anxiety": [
        "That sounds like a lot of anxious energy to be carrying around.",
        "Anxiety like that can be exhausting, even when nothing 'bad' has happened yet.",
    ],
    "sleep": [
        "Not sleeping well can make everything else feel so much harder.",
        "Sleep trouble has a way of affecting your whole day — I hear you.",
    ],
    "loneliness": [
        "Feeling alone like that is genuinely hard, even when people are around.",
        "Thank you for sharing that — loneliness can be a heavy thing to sit with.",
    ],
    "relationships": [
        "Relationship stuff can stir up a lot of emotions at once.",
        "That sounds like a difficult situation with someone close to you.",
    ],
    "low_mood": [
        "I'm sorry you're feeling this low. That's a real and valid thing to feel.",
        "It takes something to put that into words — thank you for telling me.",
    ],
    "general": [
        "Thanks for sharing that with me.",
        "I hear you.",
    ],
}

SENTIMENT_FOLLOWUPS = {
    "distressed": [
        "Would it help to try a short grounding exercise together, or would you rather just talk for a bit?",
        "You don't have to carry this alone — I can point you to resources or a professional if that would help.",
    ],
    "negative": [
        "Do you want to tell me a bit more about what's been going on?",
        "Is there a particular moment today that made this feel worse?",
    ],
    "neutral": [
        "How has today been for you overall?",
        "Is there something specific on your mind right now?",
    ],
    "positive": [
        "That's good to hear — what's been going well?",
        "I'm glad things feel a bit lighter. Want to talk about what's helping?",
    ],
}


def generate_reply(topic: str, sentiment_label: str, is_crisis: bool) -> str:
    if is_crisis:
        return CRISIS_REPLY

    opener = random.choice(TOPIC_OPENERS.get(topic, TOPIC_OPENERS["general"]))
    followup = random.choice(SENTIMENT_FOLLOWUPS.get(sentiment_label, SENTIMENT_FOLLOWUPS["neutral"]))
    return f"{opener} {followup}"
