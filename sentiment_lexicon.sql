-- =====================================================
-- MindTrack – Семантичен речник (Sentiment Lexicon)
-- =====================================================

-- 1. Добавяме sentiment_score колона към mood_entries
ALTER TABLE mood_entries 
ADD COLUMN IF sentiment_score DECIMAL(5,2) DEFAULT NULL,
ADD COLUMN IF sentiment_label VARCHAR(20) DEFAULT NULL,
ADD COLUMN IF sentiment_confidence INT DEFAULT NULL;S

-- 2. Създаваме таблицата с речника
CREATE TABLE  sentiment_lexicon (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    word        VARCHAR(100) NOT NULL UNIQUE,
    weight      DECIMAL(4,2) NOT NULL,  -- от -3.0 до +3.0
    category    VARCHAR(30)  NOT NULL,  -- positive / negative / neutral
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- ПОЗИТИВНИ ДУМИ (weight > 0)
-- =====================================================
INSERT IGNORE INTO sentiment_lexicon (word, weight, category) VALUES
-- Силно позитивни (+3)
('прекрасно', 3.0, 'positive'),
('великолепно', 3.0, 'positive'),
('невероятно', 3.0, 'positive'),
('щастливо', 3.0, 'positive'),
('изключително', 3.0, 'positive'),
('блестящо', 3.0, 'positive'),
('фантастично', 3.0, 'positive'),
('удивително', 3.0, 'positive'),
('перфектно', 3.0, 'positive'),
('прекрасен', 3.0, 'positive'),

-- Умерено позитивни (+2)
('щастлив', 2.0, 'positive'),
('щастлива', 2.0, 'positive'),
('радостен', 2.0, 'positive'),
('радостна', 2.0, 'positive'),
('доволен', 2.0, 'positive'),
('доволна', 2.0, 'positive'),
('спокоен', 2.0, 'positive'),
('спокойна', 2.0, 'positive'),
('мотивиран', 2.0, 'positive'),
('мотивирана', 2.0, 'positive'),
('вдъхновен', 2.0, 'positive'),
('вдъхновена', 2.0, 'positive'),
('благодарен', 2.0, 'positive'),
('благодарна', 2.0, 'positive'),
('горд', 2.0, 'positive'),
('горда', 2.0, 'positive'),
('успешен', 2.0, 'positive'),
('успешна', 2.0, 'positive'),
('енергичен', 2.0, 'positive'),
('енергична', 2.0, 'positive'),
('оптимистичен', 2.0, 'positive'),
('оптимистична', 2.0, 'positive'),
('уверен', 2.0, 'positive'),
('уверена', 2.0, 'positive'),
('позитивен', 2.0, 'positive'),
('позитивна', 2.0, 'positive'),
('весел', 2.0, 'positive'),
('весела', 2.0, 'positive'),

-- Леко позитивни (+1)
('добре', 1.0, 'positive'),
('добър', 1.0, 'positive'),
('добра', 1.0, 'positive'),
('приятно', 1.0, 'positive'),
('приятен', 1.0, 'positive'),
('харесвам', 1.0, 'positive'),
('обичам', 1.0, 'positive'),
('смях', 1.0, 'positive'),
('усмивка', 1.0, 'positive'),
('забавно', 1.0, 'positive'),
('интересно', 1.0, 'positive'),
('надявам', 1.0, 'positive'),
('надежда', 1.0, 'positive'),
('успях', 1.0, 'positive'),
('успяхме', 1.0, 'positive'),
('постигнах', 1.0, 'positive'),
('работи', 1.0, 'positive'),
('помогна', 1.0, 'positive'),
('помогнах', 1.0, 'positive'),
('приятели', 1.0, 'positive'),
('приятел', 1.0, 'positive'),
('семейство', 1.0, 'positive'),
('почивка', 1.0, 'positive'),
('релакс', 1.0, 'positive'),
('хубаво', 1.0, 'positive'),
('хубав', 1.0, 'positive'),
('слънце', 1.0, 'positive'),
('природа', 1.0, 'positive'),
('музика', 1.0, 'positive'),
('спорт', 1.0, 'positive'),
('спях', 1.0, 'positive'),
('изспах', 1.0, 'positive'),
('нахраних', 1.0, 'positive'),
('разходка', 1.0, 'positive'),
('срещнах', 1.0, 'positive'),
('получих', 1.0, 'positive'),
('завърших', 1.0, 'positive'),

-- =====================================================
-- НЕГАТИВНИ ДУМИ (weight < 0)
-- =====================================================

-- Силно негативни (-3)
('ужасно', -3.0, 'negative'),
('ужасен', -3.0, 'negative'),
('кошмар', -3.0, 'negative'),
('отчаян', -3.0, 'negative'),
('отчаяна', -3.0, 'negative'),
('безнадеждно', -3.0, 'negative'),
('катастрофа', -3.0, 'negative'),
('провал', -3.0, 'negative'),
('депресиран', -3.0, 'negative'),
('депресирана', -3.0, 'negative'),
('мразя', -3.0, 'negative'),
('ненавиждам', -3.0, 'negative'),
('съсипан', -3.0, 'negative'),
('съсипана', -3.0, 'negative'),

-- Умерено негативни (-2)
('тъжен', -2.0, 'negative'),
('тъжна', -2.0, 'negative'),
('стресиран', -2.0, 'negative'),
('стресирана', -2.0, 'negative'),
('тревожен', -2.0, 'negative'),
('тревожна', -2.0, 'negative'),
('притеснен', -2.0, 'negative'),
('притеснена', -2.0, 'negative'),
('нещастен', -2.0, 'negative'),
('нещастна', -2.0, 'negative'),
('разочарован', -2.0, 'negative'),
('разочарована', -2.0, 'negative'),
('ядосан', -2.0, 'negative'),
('ядосана', -2.0, 'negative'),
('наранен', -2.0, 'negative'),
('наранена', -2.0, 'negative'),
('самотен', -2.0, 'negative'),
('самотна', -2.0, 'negative'),
('изгубен', -2.0, 'negative'),
('изгубена', -2.0, 'negative'),
('страх', -2.0, 'negative'),
('боя', -2.0, 'negative'),
('плача', -2.0, 'negative'),
('плаках', -2.0, 'negative'),
('злобен', -2.0, 'negative'),
('злобна', -2.0, 'negative'),
('болен', -2.0, 'negative'),
('болна', -2.0, 'negative'),

-- Леко негативни (-1)
('уморен', -1.0, 'negative'),
('уморена', -1.0, 'negative'),
('изморен', -1.0, 'negative'),
('изморена', -1.0, 'negative'),
('скучно', -1.0, 'negative'),
('скучен', -1.0, 'negative'),
('скучна', -1.0, 'negative'),
('досадно', -1.0, 'negative'),
('неудобно', -1.0, 'negative'),
('трудно', -1.0, 'negative'),
('сложно', -1.0, 'negative'),
('проблем', -1.0, 'negative'),
('грешка', -1.0, 'negative'),
('забравих', -1.0, 'negative'),
('закъснях', -1.0, 'negative'),
('главоболие', -1.0, 'negative'),
('болки', -1.0, 'negative'),
('боли', -1.0, 'negative'),
('нямам', -1.0, 'negative'),
('липсва', -1.0, 'negative'),
('липсват', -1.0, 'negative'),
('не', -0.5, 'negative'),
('без', -0.5, 'negative'),
('никой', -1.0, 'negative'),
('никога', -1.0, 'negative'),
('сам', -1.0, 'negative'),
('сама', -1.0, 'negative'),
('лошо', -1.0, 'negative'),
('лош', -1.0, 'negative'),
('лоша', -1.0, 'negative'),
('зле', -1.0, 'negative'),
('тежко', -1.0, 'negative'),

-- =====================================================
-- УСИЛВАТЕЛИ (multiplier думи)
-- Те не носят собствен score, но усилват следващата дума
-- Обработват се отделно в PHP логиката
-- =====================================================
('много', 0, 'intensifier'),
('твърде', 0, 'intensifier'),
('изключително', 0, 'intensifier'),
('наистина', 0, 'intensifier'),
('абсолютно', 0, 'intensifier'),
('крайно', 0, 'intensifier'),
('доста', 0, 'intensifier'),
('малко', 0, 'diminisher'),
('донякъде', 0, 'diminisher'),
('леко', 0, 'diminisher'),
('частично', 0, 'diminisher');

-- Проверка колко думи са заредени
SELECT category, COUNT(*) as count FROM sentiment_lexicon GROUP BY category;
