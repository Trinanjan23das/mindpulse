"""
Keyword/lexicon data used for:
  - detecting Romanized Hindi/Bengali input (Key Feature: "English and Romanized
    Hindi/Bengali input support")
  - topic classification (2.2 Analyse Sentiment -> topic)
  - crisis/self-harm keyword detection (safety layer ahead of 2.4 Recommend Resources)

This is intentionally a simple, transparent lexicon rather than a black-box model,
which keeps the AI/NLP layer explainable for a student project while still giving
real signal. It is combined with VADER (for English) in nlp.py.
"""

# Romanized Hindi / Bengali words -> sentiment weight (-1..+1).
# Not exhaustive; covers common everyday expressions students use when texting.
ROMANIZED_SENTIMENT = {
    # negative / distress
    "udaas": -0.6, "dukhi": -0.6, "pareshan": -0.6, "pagal": -0.3, "akela": -0.5,
    "akelapan": -0.6, "tanhai": -0.6, "dar": -0.5, "darr": -0.5, "ghabrahat": -0.6,
    "chinta": -0.5, "tension": -0.5, "stress": -0.5, "thaka": -0.4, "thak gaya": -0.5,
    "rona": -0.5, "roya": -0.5, "royi": -0.5, "nirasha": -0.6, "hopeless": -0.8,
    "kharab": -0.4, "bura": -0.4, "bekar": -0.4, "mushkil": -0.3, "dukho": -0.6,
    "kosto": -0.6, "mon kharap": -0.6, "bhoy": -0.5, "cinta": -0.5, "hotash": -0.6,
    "klanto": -0.4, "ekla": -0.5, "akela mehsoos": -0.6,
    # positive
    "khush": 0.6, "khushi": 0.6, "accha": 0.4, "acha": 0.4, "badhiya": 0.5,
    "shukriya": 0.3, "dhanyawad": 0.3, "mast": 0.5, "theek": 0.3, "thik": 0.3,
    "valo": 0.5, "bhalo": 0.5, "anondo": 0.6, "khushii": 0.6, "shanti": 0.4,
    "relax": 0.4, "aram": 0.3,
}

# Crisis / self-harm indicator phrases (English + Romanized Hindi/Bengali).
# Matching ANY of these routes the reply to the safety-first response path
# regardless of topic/sentiment classification.
CRISIS_KEYWORDS = [
    "suicide", "kill myself", "end my life", "want to die", "ending it all",
    "self harm", "self-harm", "hurt myself", "no reason to live", "better off dead",
    "cant go on", "can't go on", "give up on life",
    # romanized hindi/bengali
    "khud ko khatam", "marna chahta", "marna chahti", "jeena nahi chahta",
    "jeena nahi chahti", "mar jaana chahta", "mar jana chahta", "atmahatya",
    "nijeke shesh", "morte chai", "ar bachte chai na",
    "suicidal", "killing myself", "harm myself", "harming myself", "hurting myself",
    "cut myself", "cutting myself", "end it all", "ending my life", "take my life",
    "taking my life", "wish i was dead", "wish i were dead", "want to be dead", "don't want to live",
    "dont want to live", "do not want to live", "want to live anymore", "want to be alive", "better without me",
    "better off without me",
    "mujhe marna hai", "mar jaana hai", "mar jana hai", "jeene ka mann nahi", "jeene ka man nahi",
    "jeena nahi hai", "jina nahi chahta", "jina nahi chahti", "more jete chai", "morte ichche",
    "morte icche", "bachte chai na", "banchte chai na",
]

TOPIC_KEYWORDS = {
    "academic_stress": [
        "exam", "exams", "study", "studies", "assignment", "assignments", "marks",
        "grade", "grades", "semester", "college", "university", "deadline",
        "backlog", "pariksha", "padhai", "porashuna",
    ],
    "anxiety": [
        "anxious", "anxiety", "panic", "nervous", "overthinking", "worried",
        "worry", "chinta", "ghabrahat", "tension", "cinta", "bhoy",
    ],
    "sleep": [
        "sleep", "insomnia", "cant sleep", "can't sleep", "tired", "neend",
        "sona", "ghoom", "ghum", "klanto", "thaka",
    ],
    "loneliness": [
        "lonely", "alone", "isolated", "no friends", "akela", "tanhai",
        "ekla", "nijeke eka",
    ],
    "relationships": [
        "friend", "friends", "relationship", "breakup", "girlfriend", "boyfriend",
        "family", "parents", "fight", "jhagda", "jhogra",
    ],
    "low_mood": [
        "sad", "depressed", "down", "hopeless", "numb", "udaas", "dukhi",
        "nirasha", "mon kharap", "hotash", "kosto",
    ],
}
