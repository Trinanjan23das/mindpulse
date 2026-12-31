<?php
/**
 * Pure-PHP port of python_ai/{lexicon,nlp,responses}.py.
 *
 * Why this exists: the "real" AI layer is the Python microservice (matches
 * the project's "Technology: Python / NLP" architecture and is what's used
 * whenever AI_SERVICE_URL is reachable, e.g. on localhost/XAMPP with
 * python_ai/app.py running). Most free PHP+MySQL hosts, however, can't also
 * run a persistent Python process — so this file gives the exact same
 * keyword lexicon, crisis detection, sentiment scoring and topic
 * classification, implemented in PHP, as an automatic fallback. This means
 * the deployed site stays fully functional with real (not fake/error-message)
 * AI responses even with no Python service hosted at all.
 *
 * Keep this in sync with python_ai/lexicon.py, nlp.py and responses.py if
 * those change.
 */

const LOCAL_ROMANIZED_SENTIMENT = [
    'udaas' => -0.6, 'dukhi' => -0.6, 'pareshan' => -0.6, 'pagal' => -0.3, 'akela' => -0.5,
    'akelapan' => -0.6, 'tanhai' => -0.6, 'dar' => -0.5, 'darr' => -0.5, 'ghabrahat' => -0.6,
    'chinta' => -0.5, 'tension' => -0.5, 'stress' => -0.5, 'thaka' => -0.4,
    'rona' => -0.5, 'roya' => -0.5, 'royi' => -0.5, 'nirasha' => -0.6, 'hopeless' => -0.8,
    'kharab' => -0.4, 'bura' => -0.4, 'bekar' => -0.4, 'mushkil' => -0.3, 'dukho' => -0.6,
    'kosto' => -0.6, 'bhoy' => -0.5, 'cinta' => -0.5, 'hotash' => -0.6,
    'klanto' => -0.4, 'ekla' => -0.5,
    'khush' => 0.6, 'khushi' => 0.6, 'accha' => 0.4, 'acha' => 0.4, 'badhiya' => 0.5,
    'shukriya' => 0.3, 'dhanyawad' => 0.3, 'mast' => 0.5, 'theek' => 0.3, 'thik' => 0.3,
    'valo' => 0.5, 'bhalo' => 0.5, 'anondo' => 0.6, 'khushii' => 0.6, 'shanti' => 0.4,
    'relax' => 0.4, 'aram' => 0.3,
];

const LOCAL_CRISIS_KEYWORDS = [
    'suicide', 'kill myself', 'end my life', 'want to die', 'ending it all',
    'self harm', 'self-harm', 'hurt myself', 'no reason to live', 'better off dead',
    'cant go on', "can't go on", 'give up on life',
    'khud ko khatam', 'marna chahta', 'marna chahti', 'jeena nahi chahta',
    'jeena nahi chahti', 'mar jaana chahta', 'mar jana chahta', 'atmahatya',
    'nijeke shesh', 'morte chai', 'ar bachte chai na',
    'suicidal', 'killing myself', 'harm myself', 'harming myself', 'hurting myself',
    'cut myself', 'cutting myself', 'end it all', 'ending my life', 'take my life',
    'taking my life', 'wish i was dead', 'wish i were dead', 'want to be dead', "don't want to live",
    'dont want to live', 'do not want to live', 'want to live anymore', 'want to be alive', 'better without me',
    'better off without me',
    'mujhe marna hai', 'mar jaana hai', 'mar jana hai', 'jeene ka mann nahi', 'jeene ka man nahi',
    'jeena nahi hai', 'jina nahi chahta', 'jina nahi chahti', 'more jete chai', 'morte ichche',
    'morte icche', 'bachte chai na', 'banchte chai na',
];

const LOCAL_TOPIC_KEYWORDS = [
    'academic_stress' => ['exam', 'exams', 'study', 'studies', 'assignment', 'assignments', 'marks',
        'grade', 'grades', 'semester', 'college', 'university', 'deadline', 'backlog', 'pariksha', 'padhai'],
    'anxiety' => ['anxious', 'anxiety', 'panic', 'nervous', 'overthinking', 'worried', 'worry',
        'chinta', 'ghabrahat', 'tension', 'cinta', 'bhoy'],
    'sleep' => ['sleep', 'insomnia', "cant sleep", "can't sleep", 'tired', 'neend', 'sona', 'klanto', 'thaka'],
    'loneliness' => ['lonely', 'alone', 'isolated', 'no friends', 'akela', 'tanhai', 'ekla'],
    'relationships' => ['friend', 'friends', 'relationship', 'breakup', 'girlfriend', 'boyfriend',
        'family', 'parents', 'fight', 'jhagda', 'jhogra'],
    'low_mood' => ['sad', 'depressed', 'down', 'hopeless', 'numb', 'udaas', 'dukhi', 'nirasha', 'hotash', 'kosto'],
];

// A compact English sentiment lexicon used in place of VADER (which has no
// PHP equivalent available). Small but covers common everyday words well
// enough for a demo-grade sentiment signal.
const LOCAL_ENGLISH_SENTIMENT = [
    'good' => 0.4, 'great' => 0.6, 'happy' => 0.6, 'glad' => 0.5, 'fine' => 0.3, 'okay' => 0.2,
    'better' => 0.4, 'relaxed' => 0.4, 'calm' => 0.3, 'excited' => 0.5, 'love' => 0.5, 'hopeful' => 0.4,
    'thanks' => 0.3, 'thank' => 0.3, 'grateful' => 0.5, 'proud' => 0.5, 'confident' => 0.4,
    'bad' => -0.4, 'sad' => -0.5, 'upset' => -0.5, 'angry' => -0.5, 'tired' => -0.3, 'exhausted' => -0.5,
    'stressed' => -0.5, 'stress' => -0.5, 'worried' => -0.5, 'worry' => -0.5, 'worrying' => -0.5,
    'anxious' => -0.5, 'scared' => -0.5, 'afraid' => -0.5, 'depressed' => -0.7, 'hopeless' => -0.8,
    'lonely' => -0.5, 'alone' => -0.4, 'hate' => -0.6, 'hurt' => -0.5, 'pain' => -0.5, 'panic' => -0.6,
    'overwhelmed' => -0.6, 'numb' => -0.5, 'down' => -0.4, 'low' => -0.3, 'terrible' => -0.6,
    'awful' => -0.6, 'horrible' => -0.6, 'difficult' => -0.3, 'hard' => -0.2, 'struggling' => -0.5,
    'crying' => -0.5, 'cry' => -0.4, 'nervous' => -0.4, 'fear' => -0.5, 'failure' => -0.5, 'fail' => -0.4,
];

const LOCAL_NEGATORS = ['not', "n't", 'never', 'no', 'cant', "can't", 'dont', "don't"];

function local_tokenize(string $text): array
{
    preg_match_all("/[a-zA-Z']+/", mb_strtolower($text), $m);
    return $m[0];
}

function local_detect_language(string $text): string
{
    $tokens = local_tokenize($text);
    if (!$tokens) {
        return 'english';
    }
    $hits = 0;
    foreach ($tokens as $t) {
        if (isset(LOCAL_ROMANIZED_SENTIMENT[$t])) {
            $hits++;
        }
    }
    return ($hits / count($tokens)) >= 0.15 ? 'romanized_hindi_bengali' : 'english';
}

function local_detect_crisis(string $text): bool
{
    // Phone keyboards type a curly apostrophe, so turn it into a plain one first.
    $lowered = str_replace(['’', '‘'], "'", mb_strtolower($text));
    foreach (LOCAL_CRISIS_KEYWORDS as $phrase) {
        if (str_contains($lowered, $phrase)) {
            return true;
        }
    }
    return false;
}

function local_analyze_sentiment(string $text): array
{
    $tokens = local_tokenize($text);

    // English lexicon score, with simple negation flip (same spirit as VADER's negation handling).
    $engScores = [];
    foreach ($tokens as $i => $t) {
        if (!isset(LOCAL_ENGLISH_SENTIMENT[$t])) {
            continue;
        }
        $weight = LOCAL_ENGLISH_SENTIMENT[$t];
        $prev = $tokens[$i - 1] ?? '';
        $prev2 = $tokens[$i - 2] ?? '';
        if (in_array($prev, LOCAL_NEGATORS, true) || in_array($prev2, LOCAL_NEGATORS, true)) {
            $weight *= -0.6; // negated, and softened rather than a full flip
        }
        $engScores[] = $weight;
    }
    $engScore = $engScores ? array_sum($engScores) / count($engScores) : 0.0;

    $romScores = [];
    foreach ($tokens as $t) {
        if (isset(LOCAL_ROMANIZED_SENTIMENT[$t])) {
            $romScores[] = LOCAL_ROMANIZED_SENTIMENT[$t];
        }
    }
    $romScore = $romScores ? array_sum($romScores) / count($romScores) : null;

    if ($romScore === null) {
        $score = $engScore;
    } elseif (abs($engScore) < 0.05) {
        $score = $romScore;
    } else {
        $score = ($engScore + $romScore) / 2;
    }
    $score = max(-1.0, min(1.0, $score));

    if ($score <= -0.5) {
        $label = 'distressed';
    } elseif ($score < -0.1) {
        $label = 'negative';
    } elseif ($score < 0.1) {
        $label = 'neutral';
    } else {
        $label = 'positive';
    }

    return [$label, round($score, 3)];
}

function local_classify_topic(string $text): array
{
    $lowered = mb_strtolower($text);
    $bestTopic = 'general';
    $bestHits = 0;
    foreach (LOCAL_TOPIC_KEYWORDS as $topic => $keywords) {
        $hits = 0;
        foreach ($keywords as $kw) {
            if (str_contains($lowered, $kw)) {
                $hits++;
            }
        }
        if ($hits > $bestHits) {
            $bestTopic = $topic;
            $bestHits = $hits;
        }
    }
    if ($bestHits === 0) {
        return ['general', 0.3];
    }
    return [$bestTopic, round(min(0.95, 0.5 + 0.15 * $bestHits), 2)];
}

const LOCAL_CRISIS_REPLY = "I'm really glad you told me this, and I want you to be safe right now. "
    . "What you're feeling matters, and you don't have to go through it alone. "
    . "If you're in India, you can reach the Tele-MANAS helpline anytime, day or night, "
    . "at 14416 or 1800-891-4416 to talk to someone right away. "
    . "If you ever feel like you might act on these thoughts, please contact emergency "
    . "services or go to the nearest hospital immediately. "
    . "MindPulse can also connect you to a licensed counsellor through Professional Support "
    . "whenever you're ready — would you like me to show you that?";

const LOCAL_TOPIC_OPENERS = [
    'academic_stress' => ['It sounds like academics have been weighing on you a lot lately.', 'Exam and study pressure can feel relentless — that makes sense.'],
    'anxiety' => ['That sounds like a lot of anxious energy to be carrying around.', "Anxiety like that can be exhausting, even when nothing 'bad' has happened yet."],
    'sleep' => ['Not sleeping well can make everything else feel so much harder.', 'Sleep trouble has a way of affecting your whole day — I hear you.'],
    'loneliness' => ['Feeling alone like that is genuinely hard, even when people are around.', 'Thank you for sharing that — loneliness can be a heavy thing to sit with.'],
    'relationships' => ['Relationship stuff can stir up a lot of emotions at once.', 'That sounds like a difficult situation with someone close to you.'],
    'low_mood' => ["I'm sorry you're feeling this low. That's a real and valid thing to feel.", 'It takes something to put that into words — thank you for telling me.'],
    'general' => ['Thanks for sharing that with me.', 'I hear you.'],
];

const LOCAL_SENTIMENT_FOLLOWUPS = [
    'distressed' => ['Would it help to try a short grounding exercise together, or would you rather just talk for a bit?', "You don't have to carry this alone — I can point you to resources or a professional if that would help."],
    'negative' => ['Do you want to tell me a bit more about what\'s been going on?', 'Is there a particular moment today that made this feel worse?'],
    'neutral' => ['How has today been for you overall?', 'Is there something specific on your mind right now?'],
    'positive' => ["That's good to hear — what's been going well?", "I'm glad things feel a bit lighter. Want to talk about what's helping?"],
];

function local_generate_reply(string $topic, string $sentimentLabel, bool $isCrisis): string
{
    if ($isCrisis) {
        return LOCAL_CRISIS_REPLY;
    }
    $openers = LOCAL_TOPIC_OPENERS[$topic] ?? LOCAL_TOPIC_OPENERS['general'];
    $followups = LOCAL_SENTIMENT_FOLLOWUPS[$sentimentLabel] ?? LOCAL_SENTIMENT_FOLLOWUPS['neutral'];
    return $openers[array_rand($openers)] . ' ' . $followups[array_rand($followups)];
}

/** Full local analysis, shaped exactly like the Python service's JSON response. */
function mindpulse_local_analyze(string $message): array
{
    $language = local_detect_language($message);
    [$sentimentLabel, $sentimentScore] = local_analyze_sentiment($message);
    [$topic, $confidence] = local_classify_topic($message);
    $isCrisis = local_detect_crisis($message);
    $reply = local_generate_reply($topic, $sentimentLabel, $isCrisis);

    return [
        'language' => $language,
        'sentiment_label' => $sentimentLabel,
        'sentiment_score' => $sentimentScore,
        'topic' => $topic,
        'confidence' => $confidence,
        'is_crisis' => $isCrisis,
        'used_llm' => false,
        'reply' => $reply,
        'engine' => 'local_php',
    ];
}
