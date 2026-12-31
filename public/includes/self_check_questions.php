<?php
/**
 * Large, age-segmented self-check question bank (process 2.3 Evaluate Self-Check).
 *
 * Different ages face different everyday pressures — a 9 year old's world is
 * school and friendships, a 22 year old's is jobs and independence, a 70
 * year old's is health and loneliness. Instead of one fixed list, each age
 * group has its own large pool of questions, and every time someone takes
 * the check we randomly serve a fresh subset from that pool — so repeat
 * check-ins feel varied rather than mechanically identical, while still
 * being scored on the same 0–3 "how often" scale.
 *
 * This remains an original, general wellbeing self-awareness tool — not a
 * clinical instrument and not a diagnosis.
 */

const SELF_CHECK_AGE_GROUPS = [
    'child'       => 'Child (6–11 years)',
    'teen'        => 'Teen (12–17 years)',
    'young_adult' => 'Young Adult (18–25 years)',
    'adult'       => 'Adult (26–45 years)',
    'midlife'     => 'Midlife (46–60 years)',
    'senior'      => 'Senior (60+ years)',
];

const SELF_CHECK_SCALE_OPTIONS = [
    0 => 'Not at all',
    1 => 'Several days',
    2 => 'More than half the days',
    3 => 'Nearly every day',
];

// How many questions to randomly serve per check-in.
const SELF_CHECK_QUESTIONS_PER_CHECK = 10;

function self_check_question_bank(): array
{
    return [
        'child' => [
            'c01' => "Worried about going to school",
            'c02' => "Found it hard to make or keep friends",
            'c03' => "Felt left out or teased by other children",
            'c04' => "Had trouble sleeping because of worries",
            'c05' => "Felt scared of things like the dark, exams, or being alone",
            'c06' => "Cried more easily than usual",
            'c07' => "Felt upset when parents or family argued",
            'c08' => "Found it hard to pay attention in class",
            'c09' => "Felt nervous before tests or exams",
            'c10' => "Felt sad without really knowing why",
            'c11' => "Felt angry or had tantrums more than usual",
            'c12' => "Worried that nobody likes them",
            'c13' => "Had tummy aches or headaches when worried",
            'c14' => "Felt nervous about speaking up in class",
            'c15' => "Missed family a lot when away from home",
            'c16' => "Felt scared about starting something new (new class, new school)",
            'c17' => "Argued with parents about screen time or homework",
            'c18' => "Felt different from other children",
            'c19' => "Had bad dreams or trouble falling asleep",
            'c20' => "Worried about a family member being unwell",
            'c21' => "Felt shy or nervous meeting new people",
            'c22' => "Felt disappointed in themselves after mistakes",
            'c23' => "Felt bored or restless most days",
            'c24' => "Worried about moving house or changing schools",
        ],
        'teen' => [
            't01' => "Felt stressed about exams or academic results",
            't02' => "Compared themselves to friends on social media",
            't03' => "Felt pressure to fit in with a friend group",
            't04' => "Felt judged about appearance or body image",
            't05' => "Had arguments with parents about freedom or rules",
            't06' => "Felt overwhelmed by homework or coaching classes",
            't07' => "Lost sleep scrolling on the phone",
            't08' => "Felt anxious about board exams or competitive exams",
            't09' => "Felt confused about what career or stream to choose",
            't10' => "Felt hurt by teasing or bullying (in person or online)",
            't11' => "Felt stressed about a crush or relationship",
            't12' => "Felt like they're not good enough compared to classmates",
            't13' => "Felt pressure to meet parents' expectations",
            't14' => "Felt exhausted from studies and extracurriculars together",
            't15' => "Felt nervous about public speaking or presentations",
            't16' => "Felt disconnected from family while being busy with friends",
            't17' => "Felt anxious about their future after school",
            't18' => "Felt addicted to or unable to put down their phone",
            't19' => "Felt low after seeing others' achievements online",
            't20' => "Felt unmotivated to study or attend classes",
            't21' => "Felt alone even when surrounded by people",
            't22' => "Worried about disappointing their parents",
            't23' => "Felt mood swings that were hard to control",
            't24' => "Felt hopeless about things getting better",
        ],
        'young_adult' => [
            'y01' => "Felt anxious about finding or keeping a job",
            'y02' => "Felt behind in life compared to friends or peers",
            'y03' => "Felt stressed about interviews or competitive exams",
            'y04' => "Worried about financial independence or paying bills",
            'y05' => "Felt lonely living away from family",
            'y06' => "Felt like an impostor at work, college, or internships",
            'y07' => "Felt pressure from family about marriage or settling down",
            'y08' => "Felt burned out from job hunting or studying",
            'y09' => "Felt directionless about career or life goals",
            'y10' => "Had conflicts with roommates, flatmates, or hostel mates",
            'y11' => "Felt anxious in new social situations",
            'y12' => "Felt overwhelmed by student loans or debt",
            'y13' => "Felt exhausted from balancing work/study and personal life",
            'y14' => "Felt discouraged after a job or college rejection",
            'y15' => "Felt disconnected from old friends as life changed",
            'y16' => "Worried about choosing the right career path",
            'y17' => "Felt tired of dating or relationship uncertainty",
            'y18' => "Felt stressed about higher studies or moving abroad",
            'y19' => "Felt like they were constantly being compared to others",
            'y20' => "Felt unsure about who they are or want to become",
            'y21' => "Felt stretched thin managing a long commute or city life",
            'y22' => "Felt nervous before performance reviews or appraisals",
            'y23' => "Felt guilty about not calling family enough",
            'y24' => "Felt overwhelmed by too many life choices at once",
        ],
        'adult' => [
            'a01' => "Felt stressed trying to balance work and family",
            'a02' => "Felt exhausted by workplace demands or office politics",
            'a03' => "Worried about finances, EMIs, or household expenses",
            'a04' => "Felt stressed about parenting or children's wellbeing",
            'a05' => "Had tension or communication issues with a partner",
            'a06' => "Felt stuck or stagnant in their career",
            'a07' => "Felt burned out with little time for themselves",
            'a08' => "Worried about aging parents' health or care",
            'a09' => "Felt guilty about not spending enough time with family",
            'a10' => "Felt anxious about job security or layoffs",
            'a11' => "Felt physically run down or noticed new health concerns",
            'a12' => "Felt unappreciated at work despite effort",
            'a13' => "Found it hard to switch off from work at home",
            'a14' => "Felt isolated despite a busy daily schedule",
            'a15' => "Worried about providing a good future for their children",
            'a16' => "Felt overwhelmed managing the household alone",
            'a17' => "Felt disconnected from their spouse or partner",
            'a18' => "Felt frustrated about lack of personal or hobby time",
            'a19' => "Felt doubts about mid-career direction or choices",
            'a20' => "Had trouble sleeping due to responsibilities or worry",
            'a21' => "Felt torn between caring for parents and for children",
            'a22' => "Felt irritable with family due to accumulated stress",
            'a23' => "Felt anxious managing a team or growing responsibilities",
            'a24' => "Felt like there isn't enough time in the day for everything",
        ],
        'midlife' => [
            'm01' => "Worried about health concerns becoming more frequent",
            'm02' => "Felt uncertain about relevance or standing at work",
            'm03' => "Felt the strain of caring for elderly parents",
            'm04' => "Felt a sense of loss as children became more independent",
            'm05' => "Worried about retirement savings or financial planning",
            'm06' => "Felt disconnected from a spouse after years together",
            'm07' => "Felt overlooked at work because of age",
            'm08' => "Worried about job security approaching senior years",
            'm09' => "Noticed physical fitness or energy declining",
            'm10' => "Felt distant from younger colleagues or children",
            'm11' => "Reflected with regret on past life or career choices",
            'm12' => "Felt unprepared or anxious about retirement",
            'm13' => "Felt lonelier as children left home",
            'm14' => "Felt stressed managing an ongoing health condition",
            'm15' => "Felt squeezed financially supporting both parents and children",
            'm16' => "Felt less motivated or engaged at work",
            'm17' => "Worried about memory lapses or slower thinking",
            'm18' => "Found it hard adjusting to changes in their body",
            'm19' => "Felt their marriage or key relationship needed re-evaluating",
            'm20' => "Worried their savings won't last through retirement",
            'm21' => "Felt left behind by new technology or workplace changes",
            'm22' => "Feared becoming irrelevant at work or in the family",
            'm23' => "Felt grief watching a parent's health decline",
            'm24' => "Struggled to find a new sense of purpose",
        ],
        'senior' => [
            's01' => "Felt lonely or isolated during the day",
            's02' => "Grieved the loss of a spouse, sibling, or close friend",
            's03' => "Worried about a health condition or chronic illness",
            's04' => "Felt dependent on others for everyday tasks",
            's05' => "Noticed memory lapses that worried them",
            's06' => "Felt disconnected from family members",
            's07' => "Found it hard adjusting to life after retirement",
            's08' => "Worried about becoming a burden to family",
            's09' => "Felt anxious about financial security",
            's10' => "Felt frustrated using phones, apps, or modern technology",
            's11' => "Missed the sense of purpose from their working years",
            's12' => "Felt afraid of hospital visits or medical procedures",
            's13' => "Grieved the loss of independence (driving, mobility)",
            's14' => "Felt forgotten or unheard by younger family members",
            's15' => "Thought about end-of-life matters with worry",
            's16' => "Felt bored with little to fill the day",
            's17' => "Felt physical pain that affected their mood",
            's18' => "Had trouble sleeping because of health worries",
            's19' => "Wondered who would care for them if needed",
            's20' => "Missed being part of an active community",
            's21' => "Felt afraid of falling or getting injured",
            's22' => "Had very little social interaction in a week",
            's23' => "Felt nostalgic or sad thinking about the past",
            's24' => "Worried about a spouse's or partner's health",
        ],
    ];
}

function self_check_pick_questions(string $ageGroup, int $count = SELF_CHECK_QUESTIONS_PER_CHECK): array
{
    $bank = self_check_question_bank();
    $pool = $bank[$ageGroup] ?? [];
    if (!$pool) {
        return [];
    }
    $keys = array_keys($pool);
    shuffle($keys);
    $chosenKeys = array_slice($keys, 0, min($count, count($keys)));
    $chosen = [];
    foreach ($chosenKeys as $k) {
        $chosen[$k] = $pool[$k];
    }
    return $chosen;
}

/**
 * Banding is based on the AVERAGE score per question (0-3), so it stays
 * meaningful however many questions were actually asked.
 */
function self_check_band_for_average(float $avg): string
{
    if ($avg <= 0.8) return 'low';
    if ($avg <= 1.6) return 'mild';
    if ($avg <= 2.3) return 'moderate';
    return 'high';
}
