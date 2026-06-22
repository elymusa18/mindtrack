<?php
/**
 * MindTrack – Модул за семантичен анализ (Sentiment Analysis)
 * 
 * Алгоритъм: Лексикален анализ с тегловни коефициенти
 * Процес:
 *   1. Токенизация – разбиване на текста на думи
 *   2. Нормализация – малки букви, премахване на пунктуация
 *   3. Съпоставяне с речника (sentiment_lexicon таблица)
 *   4. Изчисляване на Sentiment Score с усилватели
 *   5. Класификация и прогноза
 */

class SentimentAnalyzer {

    private PDO $pdo;
    private array $lexicon = [];      // кеш на речника
    private array $intensifiers = []; // усилватели
    private array $diminishers = [];  // намалители

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->loadLexicon();
    }

    // ─────────────────────────────────────────────
    // 1. Зарежда речника от MySQL в масив (кеш)
    // ─────────────────────────────────────────────
    private function loadLexicon(): void {
        $stmt = $this->pdo->query(
            "SELECT word, weight, category FROM sentiment_lexicon"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $word = mb_strtolower(trim($row['word']), 'UTF-8');
            if ($row['category'] === 'intensifier') {
                $this->intensifiers[$word] = true;
            } elseif ($row['category'] === 'diminisher') {
                $this->diminishers[$word] = true;
            } else {
                $this->lexicon[$word] = (float)$row['weight'];
            }
        }
    }

    // ─────────────────────────────────────────────
    // 2. Токенизация и нормализация на текста
    // ─────────────────────────────────────────────
    private function tokenize(string $text): array {
        // Малки букви
        $text = mb_strtolower($text, 'UTF-8');
        // Премахваме пунктуация (запазваме кирилица, латиница, цифри)
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        // Разбиваме на думи
        $tokens = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        return $tokens;
    }

    // ─────────────────────────────────────────────
    // 3. Основен анализ
    // ─────────────────────────────────────────────
    public function analyze(string $text): array {
        if (empty(trim($text))) {
            return $this->buildResult(0, [], 0);
        }

        $tokens     = $this->tokenize($text);
        $totalScore = 0.0;
        $matchedWords = [];
        $multiplier = 1.0; // текущ множител (от усилватели)

        foreach ($tokens as $i => $token) {
            // Усилвател?
            if (isset($this->intensifiers[$token])) {
                $multiplier = 1.5;
                continue;
            }
            // Намалител?
            if (isset($this->diminishers[$token])) {
                $multiplier = 0.5;
                continue;
            }

            // Намираме думата в речника
            if (isset($this->lexicon[$token])) {
                $weight = $this->lexicon[$token] * $multiplier;
                $totalScore += $weight;
                $matchedWords[] = [
                    'word'   => $token,
                    'weight' => round($weight, 2),
                ];
            }

            // Нулираме множителя след всяка дума (не-модификатор)
            $multiplier = 1.0;
        }

        $wordCount = count($tokens);
        return $this->buildResult($totalScore, $matchedWords, $wordCount);
    }

    // ─────────────────────────────────────────────
    // 4. Изчисляване на резултат и класификация
    // ─────────────────────────────────────────────
    private function buildResult(float $score, array $matched, int $wordCount): array {
        // Нормализиран score: -100 до +100
        $normalizedScore = 0;
        if ($wordCount > 0 && count($matched) > 0) {
            // Средно тегло × 33.3 (за скала -100 до +100)
            $avgWeight       = $score / count($matched);
            $normalizedScore = round($avgWeight * 33.3);
            $normalizedScore = max(-100, min(100, $normalizedScore));
        }

        // Класификация
        $label      = $this->classify($normalizedScore);
        $confidence = $this->calcConfidence($matched, $wordCount);
        $advice     = $this->getAdvice($label, $normalizedScore);
        $emoji      = $this->getEmoji($label);

        return [
            'raw_score'        => round($score, 2),
            'normalized_score' => $normalizedScore,
            'label'            => $label,          // happy / neutral / sad / stressed
            'confidence'       => $confidence,     // 0-100 %
            'matched_words'    => $matched,         // думи от речника
            'word_count'       => $wordCount,
            'advice'           => $advice,
            'emoji'            => $emoji,
        ];
    }

    // ─────────────────────────────────────────────
    // 5. Класификация по score
    // ─────────────────────────────────────────────
    private function classify(int $score): string {
        if ($score >= 40)  return 'happy';
        if ($score >= 5)   return 'neutral';
        if ($score >= -30) return 'sad';
        return 'stressed';
    }

    // ─────────────────────────────────────────────
    // 6. Увереност (confidence) %
    // Базирана на % открити думи от общия брой
    // ─────────────────────────────────────────────
    private function calcConfidence(array $matched, int $wordCount): int {
        if ($wordCount === 0) return 0;
        $ratio = count($matched) / $wordCount;
        // Скалираме: ако 30%+ от думите са в речника → 90%+ увереност
        $confidence = min(95, round($ratio * 300));
        return max(10, $confidence);
    }

    // ─────────────────────────────────────────────
    // 7. Персонализиран съвет на български
    // ─────────────────────────────────────────────
    private function getAdvice(string $label, int $score): string {
        $advices = [
            'happy' => [
                'Чудесен ден! Запази тази енергия — прави нещо, което те зарежда.',
                'Позитивното настроение е заразно. Сподели го с някой близък! 😊',
                'Прекрасно е да се чувстваш така. Запиши какво те е направило щастлив днес.',
                'Отличен ден! Продължавай в същия дух.',
            ],
            'neutral' => [
                'Спокоен ден. Малка разходка навън може да те зареди допълнително.',
                'Неутралното настроение е добра основа. Опитай нещо ново днес!',
                'Балансиран ден — понякога спокойствието е точно това, което ни трябва.',
                'Ако искаш повече енергия, опитай 10 минути движение или свежа музика.',
            ],
            'sad' => [
                'Изглежда денят е бил труден. Не забравяй — утре е нов ден. 💙',
                'Позволи си да се почувстваш така — емоциите са важни. Говори с някой близък.',
                'Трудните дни ни правят по-силни. Опитай да направиш нещо малко хубаво за себе си.',
                'Дори малка стъпка напред е прогрес. Грижи се за себе си.',
            ],
            'stressed' => [
                'Усещам много стрес в текста ти. Опитай 5 дълбоки вдишвания прямо сега. 🌬️',
                'Стресът е сигнал — тялото ти иска почивка. Откъсни се за 15 минути.',
                'Когато всичко се струпа, раздели задачите на малки стъпки. Едно нещо в момент.',
                'Не забравяй: не трябва да правиш всичко сам. Поискай помощ ако ти трябва.',
            ],
        ];

        $list = $advices[$label] ?? $advices['neutral'];
        // Избираме съвет базиран на деня от месеца за "случайност"
        return $list[date('j') % count($list)];
    }

    // ─────────────────────────────────────────────
    // 8. Emoji по настроение
    // ─────────────────────────────────────────────
    private function getEmoji(string $label): string {
        return match($label) {
            'happy'    => '😊',
            'neutral'  => '😐',
            'sad'      => '😢',
            'stressed' => '😤',
            default    => '🤔',
        };
    }

    // ─────────────────────────────────────────────
    // 9. Запазва резултата в mood_entries
    // ─────────────────────────────────────────────
    public function saveResult(int $entryId, array $result): void {
        $stmt = $this->pdo->prepare("
            UPDATE mood_entries 
            SET sentiment_score      = :score,
                sentiment_label      = :label,
                sentiment_confidence = :confidence
            WHERE id = :id
        ");
        $stmt->execute([
            ':score'      => $result['normalized_score'],
            ':label'      => $result['label'],
            ':confidence' => $result['confidence'],
            ':id'         => $entryId,
        ]);
    }
}
