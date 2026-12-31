"""
Core lightweight NLP: language hint detection, sentiment analysis, topic
classification and crisis detection. Pure-Python + VADER, no external API
calls — this is the "always on" path (process 2.2 Analyse Sentiment).
"""
import re
from vaderSentiment.vaderSentiment import SentimentIntensityAnalyzer
from lexicon import ROMANIZED_SENTIMENT, CRISIS_KEYWORDS, TOPIC_KEYWORDS

_vader = SentimentIntensityAnalyzer()

WORD_RE = re.compile(r"[a-zA-Z']+")

# Informal contractions without an apostrophe (very common in chat messages)
# trip up VADER's negation handling ("cant" isn't recognised as "can't"),
# so normalize the common ones before scoring.
_CONTRACTION_FIXES = {
    r"\bcant\b": "can't", r"\bdont\b": "don't", r"\bwont\b": "won't",
    r"\bdidnt\b": "didn't", r"\bdoesnt\b": "doesn't", r"\bisnt\b": "isn't",
    r"\bwasnt\b": "wasn't", r"\bwerent\b": "weren't", r"\bhavent\b": "haven't",
    r"\bhasnt\b": "hasn't", r"\bcouldnt\b": "couldn't", r"\bshouldnt\b": "shouldn't",
    r"\bwouldnt\b": "wouldn't", r"\bim\b": "i'm", r"\bive\b": "i've",
}


def _normalize(text: str) -> str:
    out = text
    for pattern, repl in _CONTRACTION_FIXES.items():
        out = re.sub(pattern, repl, out, flags=re.IGNORECASE)
    return out


def _tokenize(text: str):
    return [w.lower() for w in WORD_RE.findall(text)]


def detect_language(text: str) -> str:
    """Rough heuristic: if enough tokens match the Romanized Hindi/Bengali
    lexicon, call it Romanized Hindi/Bengali; otherwise English."""
    tokens = _tokenize(text)
    if not tokens:
        return "english"
    romanized_hits = sum(1 for t in tokens if t in ROMANIZED_SENTIMENT)
    ratio = romanized_hits / len(tokens)
    return "romanized_hindi_bengali" if ratio >= 0.15 else "english"


def detect_crisis(text: str) -> bool:
    # Phone keyboards type a curly apostrophe, so turn it into a plain one first.
    lowered = text.lower().replace("\u2019", "'").replace("\u2018", "'")
    return any(phrase in lowered for phrase in CRISIS_KEYWORDS)


def analyze_sentiment(text: str):
    """Blends VADER (English) with the Romanized lexicon so mixed-language
    messages ('aaj bahut udaas hoon, feeling so low') still score sensibly.
    Returns (label, score) where score is -1..1.
    """
    vader_score = _vader.polarity_scores(_normalize(text))["compound"]  # -1..1

    tokens = _tokenize(text)
    romanized_scores = [ROMANIZED_SENTIMENT[t] for t in tokens if t in ROMANIZED_SENTIMENT]
    romanized_score = sum(romanized_scores) / len(romanized_scores) if romanized_scores else None

    if romanized_score is None:
        score = vader_score
    elif abs(vader_score) < 0.05:
        score = romanized_score
    else:
        score = (vader_score + romanized_score) / 2

    score = max(-1.0, min(1.0, score))

    if score <= -0.5:
        label = "distressed"
    elif score < -0.1:
        label = "negative"
    elif score < 0.1:
        label = "neutral"
    else:
        label = "positive"

    return label, round(score, 3)


def classify_topic(text: str):
    """Simple keyword-overlap classifier. Returns (topic, confidence 0..1)."""
    lowered = text.lower()
    best_topic, best_hits = "general", 0
    for topic, keywords in TOPIC_KEYWORDS.items():
        hits = sum(1 for kw in keywords if kw in lowered)
        if hits > best_hits:
            best_topic, best_hits = topic, hits

    if best_hits == 0:
        return "general", 0.3

    confidence = min(0.95, 0.5 + 0.15 * best_hits)
    return best_topic, round(confidence, 2)
