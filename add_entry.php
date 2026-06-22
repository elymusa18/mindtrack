<?php
require_once 'config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userName = $_SESSION['user_name'] ?? 'Потребител';
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Нов запис – MindTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="manifest" href="manifest.json">
    <style>
        /* ============================================================
           ADD ENTRY PAGE
           ============================================================ */
        :root {
            --blue:   #2563eb;
            --purple: #7c3aed;
            --grad:   linear-gradient(135deg, #2563eb, #7c3aed);
            --text:   #0f172a;
            --muted:  #64748b;
            --border: #e2e8f0;
            --surf:   rgba(255,255,255,0.97);
            --card:   #f8fafc;
            --r-lg:   28px;
            --r-md:   18px;
        }

        /* ── Dark mode overrides ── */
        html.dark { color-scheme: dark; }
        html.dark body { background: #0b1120 !important; color: #f1f5f9; }
        html.dark .ae-split       { background: var(--surf); }
        html.dark .ae-left        { background: #162032; }
        html.dark .ae-right       { background: rgba(15,23,42,0.97); }
        html.dark .ae-right,
        html.dark .form-card      { --surf: rgba(15,23,42,0.97); }
        html.dark .mood-option    { background: #1e293b; border-color: #334155; }
        html.dark .mood-option:hover { border-color: #3b82f6; }
        html.dark .mood-option.selected { border-color: var(--blue); background: #1e3a5f; }
        html.dark .mood-option .mo-label { color: #cbd5e1; }
        html.dark .tip-item       { background: #1e293b; border-color: #334155; color: #94a3b8; }
        html.dark .tip-item strong { color: #e2e8f0; }
        html.dark .ae-field input,
        html.dark .ae-field select,
        html.dark .ae-field textarea {
            background: #0f172a; border-color: #334155; color: #f1f5f9;
        }
        html.dark .ae-field input:focus,
        html.dark .ae-field select:focus,
        html.dark .ae-field textarea:focus {
            background: #1e293b; border-color: #3b82f6;
        }
        html.dark .ae-field label  { color: #cbd5e1; }
        html.dark .char-count      { color: #475569; }
        html.dark .quote-block     { background: #1e293b; border-color: #334155; }
        html.dark .quote-block p   { color: #94a3b8; }
        html.dark .quote-block cite { color: #475569; }
        html.dark .section-lbl    { background: #1e3a5f; color: #93c5fd; }
        html.dark .section-ttl    { color: #f1f5f9; }
        html.dark .section-sub    { color: #94a3b8; }
        html.dark .ae-score-preview { background: #1e293b; border-color: #334155; }
        html.dark .ae-score-preview p { color: #94a3b8; }

        /* ── DARK TOGGLE ── */
        .dark-toggle {
            width: 38px; height: 38px; border-radius: 50%;
            border: 1.5px solid var(--border);
            background: none; cursor: pointer; font-size: 1.1rem;
            display: flex; align-items: center; justify-content: center;
            transition: background .2s, border-color .2s, transform .15s;
            flex-shrink: 0;
        }
        .dark-toggle:hover { background: rgba(37,99,235,.08); border-color: var(--blue); transform: rotate(15deg); }

        /* ── PAGE LAYOUT ── */
        .ae-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* 2-колонна карта */
        .ae-split {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            border-radius: var(--r-lg);
            overflow: hidden;
            box-shadow: 0 24px 64px rgba(15,23,42,0.18);
            min-height: 600px;
        }

        /* ── ЛЯВА КОЛОНА — визуална ── */
        .ae-left {
            background: linear-gradient(160deg, #1e3a8a 0%, #4f46e5 60%, #7c3aed 100%);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        /* декоративни кръгове */
        .ae-left::before,
        .ae-left::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            opacity: .12;
        }
        .ae-left::before {
            width: 380px; height: 380px;
            background: #fff;
            top: -120px; right: -100px;
        }
        .ae-left::after {
            width: 260px; height: 260px;
            background: #818cf8;
            bottom: -80px; left: -60px;
        }

        .ae-left-logo {
            display: flex; align-items: center; gap: 10px;
            font-size: 1.1rem; font-weight: 700; color: #fff;
            position: relative; z-index: 1;
        }
        .ae-left-logo img { width: 32px; height: 32px; border-radius: 8px; }

        .ae-left-main {
            position: relative; z-index: 1;
        }
        .ae-left-main h2 {
            font-size: 2rem; font-weight: 800;
            color: #fff; line-height: 1.2;
            margin-bottom: 14px;
        }
        .ae-left-main p {
            font-size: .95rem; color: rgba(255,255,255,.78);
            line-height: 1.65; margin-bottom: 28px;
        }

        /* Tips списък */
        .tips-list {
            list-style: none;
            display: flex; flex-direction: column; gap: 10px;
        }
        .tip-item {
            display: flex; align-items: flex-start; gap: 10px;
            background: rgba(255,255,255,.10);
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 12px;
            padding: 10px 14px;
            font-size: .875rem; color: rgba(255,255,255,.88);
            line-height: 1.45;
        }
        .tip-item strong { display: block; color: #fff; margin-bottom: 1px; }
        .tip-num {
            flex-shrink: 0;
            width: 22px; height: 22px; border-radius: 50%;
            background: rgba(255,255,255,.2);
            color: #fff; font-size: .75rem; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            margin-top: 1px;
        }

        /* Цитат */
        .quote-block {
            position: relative; z-index: 1;
            background: rgba(255,255,255,.10);
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 14px;
            padding: 16px 18px;
        }
        .quote-block::before {
            content: '"';
            position: absolute; top: 6px; left: 14px;
            font-size: 3rem; color: rgba(255,255,255,.2);
            line-height: 1; font-family: Georgia, serif;
        }
        .quote-block p {
            font-size: .88rem; color: rgba(255,255,255,.82);
            line-height: 1.6; margin-bottom: 8px;
            padding-top: 10px;
        }
        .quote-block cite {
            font-size: .78rem; color: rgba(255,255,255,.5);
            font-style: normal;
        }

        /* ── ДЯСНА КОЛОНА — форма ── */
        .ae-right {
            background: var(--surf);
            padding: 48px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .section-lbl {
            display: inline-block;
            background: #eff6ff; color: var(--blue);
            border-radius: 999px; padding: 4px 14px;
            font-size: .72rem; font-weight: 700;
            letter-spacing: .1em; text-transform: uppercase;
            margin-bottom: 10px;
        }
        .section-ttl {
            font-size: 1.7rem; font-weight: 800;
            color: var(--text); margin-bottom: 6px;
        }
        .section-sub {
            color: var(--muted); font-size: .93rem;
            line-height: 1.6; margin-bottom: 28px;
        }

        /* Mood picker */
        .mood-picker {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .mood-option {
            background: var(--card);
            border: 2px solid var(--border);
            border-radius: 14px;
            padding: 12px 8px;
            cursor: pointer;
            text-align: center;
            transition: border-color .15s, background .15s, transform .15s;
            user-select: none;
        }
        .mood-option:hover { border-color: var(--blue); transform: translateY(-2px); }
        .mood-option.selected {
            border-color: var(--blue);
            background: #eff6ff;
            box-shadow: 0 4px 14px rgba(37,99,235,.15);
        }
        html.dark .mood-option.selected { background: #1e3a5f; }
        .mo-emoji { font-size: 1.8rem; line-height: 1; margin-bottom: 4px; }
        .mo-label { font-size: .78rem; font-weight: 600; color: var(--text); }

        /* hidden select (за form submit) */
        #moodHidden { display: none; }

        /* Fields */
        .ae-fields { display: flex; flex-direction: column; gap: 16px; }

        .ae-field { display: flex; flex-direction: column; gap: 6px; }
        .ae-field label {
            font-size: .84rem; font-weight: 600; color: var(--text);
            display: flex; align-items: center; gap: 6px;
        }
        .ae-field input,
        .ae-field select,
        .ae-field textarea {
            border-radius: 12px;
            border: 1.5px solid var(--border);
            padding: 10px 14px;
            font-family: inherit; font-size: .95rem;
            background: var(--card); color: var(--text);
            transition: border-color .15s, box-shadow .15s;
            width: 100%;
        }
        .ae-field input:focus,
        .ae-field select:focus,
        .ae-field textarea:focus {
            outline: none; border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
            background: #fff;
        }
        .ae-field textarea { resize: vertical; min-height: 120px; }

        .ae-field-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 14px;
        }

        /* Char counter */
        .char-count {
            font-size: .75rem; color: var(--muted);
            text-align: right; margin-top: -10px;
        }
        .char-count.warn { color: #f59e0b; }
        .char-count.ok   { color: #16a34a; }

        /* Score preview */
        .ae-score-preview {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 12px 16px;
            display: flex; align-items: center; gap: 12px;
            opacity: 0;
            transition: opacity .3s;
        }
        .ae-score-preview.visible { opacity: 1; }
        .ae-score-preview-emoji { font-size: 1.8rem; }
        .ae-score-preview p { font-size: .85rem; color: var(--muted); line-height: 1.4; }
        .ae-score-preview strong { color: var(--text); }

        /* Submit row */
        .ae-submit-row {
            display: flex; align-items: center;
            justify-content: space-between;
            flex-wrap: wrap; gap: 10px;
            margin-top: 4px;
        }
        .ae-hint { font-size: .8rem; color: #9ca3af; }

        .primary-btn {
            display: inline-flex; align-items: center; gap: 6px;
            background: var(--grad);
            color: #fff; border: none; cursor: pointer;
            padding: 11px 28px; border-radius: 999px;
            font-family: inherit; font-size: .95rem; font-weight: 600;
            text-decoration: none;
            box-shadow: 0 4px 16px rgba(37,99,235,.35);
            transition: transform .15s, box-shadow .15s;
        }
        .primary-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(37,99,235,.4); text-decoration: none; }
        .primary-btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }

        .error { color: #dc2626; font-size: .88rem; margin-top: 4px; }

        /* ── FOOTER ── */
        .main-footer {
            text-align: center; font-size: .83rem; color: var(--muted);
            padding: 20px 0 4px;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 860px) {
            .ae-split { grid-template-columns: 1fr; }
            .ae-left  { padding: 32px 24px; min-height: auto; }
            .ae-left-main h2 { font-size: 1.5rem; }
            .ae-right { padding: 32px 22px; }
            .mood-picker { grid-template-columns: repeat(2, 1fr); }
            .ae-field-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include 'emoji_layer.php'; ?>
<div class="page-wrapper ae-page" id="root">

    <!-- HEADER -->
    <header class="main-header">
        <div class="logo">
            <img src="images/favicon.png" alt="MindTrack" style="width:28px;height:28px;border-radius:8px;">
            <span class="logo-text">MindTrack</span>
        </div>
        <nav class="main-nav">
            <a href="index.php">Начало</a>
            <a href="view_entries.php">История</a>
            <a href="dashboard.php">Табло</a>
            <a href="habits.php">🎯 Навици</a>
            <a href="add_entry.php" class="active">✍️ Нов запис</a>
            <span class="nav-user">Здравей, <?php echo htmlspecialchars($userName); ?></span>
            <a href="logout.php">Изход</a>
            <button class="dark-toggle" id="darkToggleBtn" title="Смени тема">
                <span id="darkToggleIcon">🌙</span>
            </button>
        </nav>
    </header>

    <main class="main-content">
        <div class="ae-split">

            <!-- ══ ЛЯВА КОЛОНА ══ -->
            <div class="ae-left">
                <div class="ae-left-logo">
                    <img src="images/favicon.png" alt="">
                    MindTrack
                </div>

                <div class="ae-left-main">
                    <h2>Как се чувстваш<br>днес?</h2>
                    <p>Отдели 2 минути за себе си. Малките записки изграждат голяма картина за твоето благосъстояние.</p>

                    <ul class="tips-list">
                        <li class="tip-item">
                            <span class="tip-num">1</span>
                            <div>
                                <strong>Избери настроение</strong>
                                Как се чувстваш в момента — без да мислиш прекалено.
                            </div>
                        </li>
                        <li class="tip-item">
                            <span class="tip-num">2</span>
                            <div>
                                <strong>Напиши бележка</strong>
                                Какво се случи? Какво те е зарадвало или натоварило?
                            </div>
                        </li>
                        <li class="tip-item">
                            <span class="tip-num">3</span>
                            <div>
                                <strong>Получи анализ</strong>
                                Системата ще изчисли Sentiment Score и ще ти даде съвет.
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="quote-block">
                    <p>Писането е начин да говориш без да бъдеш прекъсван.</p>
                    <cite>— Jules Renard</cite>
                </div>
            </div>

            <!-- ══ ДЯСНА КОЛОНА — ФОРМА ══ -->
            <div class="ae-right">
                <span class="section-lbl">✍️ Нов запис</span>
                <h2 class="section-ttl">Запиши деня си</h2>
                <p class="section-sub">Всеки запис се анализира автоматично — не нужна е никаква допълнителна стъпка.</p>

                <form id="moodForm" method="post" action="save_entry.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <!-- Mood picker (визуален) -->
                    <div class="mood-picker" id="moodPicker">
                        <div class="mood-option" data-value="happy" onclick="selectMood(this)">
                            <div class="mo-emoji">😊</div>
                            <div class="mo-label">Щастлив</div>
                        </div>
                        <div class="mood-option" data-value="neutral" onclick="selectMood(this)">
                            <div class="mo-emoji">😐</div>
                            <div class="mo-label">Неутрален</div>
                        </div>
                        <div class="mood-option" data-value="sad" onclick="selectMood(this)">
                            <div class="mo-emoji">😢</div>
                            <div class="mo-label">Тъжен</div>
                        </div>
                        <div class="mood-option" data-value="stressed" onclick="selectMood(this)">
                            <div class="mo-emoji">😣</div>
                            <div class="mo-label">Стресиран</div>
                        </div>
                    </div>
                    <!-- Hidden select за submit -->
                    <select name="mood" id="moodHidden" required>
                        <option value=""></option>
                        <option value="happy">happy</option>
                        <option value="neutral">neutral</option>
                        <option value="sad">sad</option>
                        <option value="stressed">stressed</option>
                    </select>

                    <div class="ae-fields">
                        <!-- Дата -->
                        <div class="ae-field">
                            <label for="entryDate">📅 Дата на записа</label>
                            <input type="date" name="entry_date" id="entryDate" required>
                        </div>

                        <!-- Бележка -->
                        <div class="ae-field">
                            <label for="note">✍️ Бележка за деня</label>
                            <textarea
                                name="note"
                                id="note"
                                placeholder="Опиши как се чувстваш, какво се е случило, какво те е зарадвало или натоварило... Дори 2-3 изречения правят разлика."
                                maxlength="2000"
                            ></textarea>
                            <div class="char-count" id="charCount">0 / 2000 символа</div>
                        </div>

                        <!-- Score preview (показва се при писане) -->
                        <div class="ae-score-preview" id="scorePreview">
                            <div class="ae-score-preview-emoji" id="previewEmoji">🤔</div>
                            <p id="previewText"><strong>Пиши повече</strong> — системата ще анализира текста автоматично при запазване.</p>
                        </div>

                        <!-- Error -->
                        <p id="errorMessage" class="error"></p>

                        <!-- Submit -->
                        <div class="ae-submit-row">
                            <span class="ae-hint">🧠 Анализът се прави автоматично след запазване</span>
                            <button type="submit" class="primary-btn" id="submitBtn" disabled>
                                Запази записа →
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer class="main-footer">
        MindTrack &copy; 2026 — малки записки, голяма грижа към себе си 💙
    </footer>
</div>

<script src="darkmode.js"></script>
<script>
    // ── Дата по подразбиране ──
    document.getElementById('entryDate').value = new Date().toISOString().slice(0,10);

    // ── Mood picker ──
    function selectMood(el) {
        document.querySelectorAll('.mood-option').forEach(o => o.classList.remove('selected'));
        el.classList.add('selected');
        document.getElementById('moodHidden').value = el.dataset.value;
        checkReady();
    }

    // ── Char counter + preview ──
    const noteEl      = document.getElementById('note');
    const charCount   = document.getElementById('charCount');
    const preview     = document.getElementById('scorePreview');
    const previewEmoji = document.getElementById('previewEmoji');
    const previewText  = document.getElementById('previewText');
    const submitBtn    = document.getElementById('submitBtn');

    const moodPreviews = {
        happy:    { emoji: '😊', hint: 'Чудесно настроение! Системата ще намери позитивните думи.' },
        neutral:  { emoji: '😐', hint: 'Неутрален ден. Запиши детайли за по-точен анализ.' },
        sad:      { emoji: '😢', hint: 'Тъжен ден. Писането помага да осмислиш емоциите.' },
        stressed: { emoji: '😣', hint: 'Стресиран ден. Опиши какво те тревожи — ще получиш съвет.' }
    };

    noteEl.addEventListener('input', function() {
        const len = this.value.length;
        charCount.textContent = len + ' / 2000 символа';
        charCount.className = 'char-count' + (len >= 10 ? ' ok' : len > 1800 ? ' warn' : '');

        // preview
        const mood = document.getElementById('moodHidden').value;
        if (len >= 10) {
            const mp = moodPreviews[mood] || { emoji: '🧠', hint: 'Анализът ще бъде готов след запазване.' };
            previewEmoji.textContent = mp.emoji;
            previewText.innerHTML = '<strong>Готово за анализ!</strong> ' + mp.hint;
            preview.classList.add('visible');
        } else if (len > 0) {
            previewEmoji.textContent = '✍️';
            previewText.innerHTML = '<strong>Пиши поне 10 символа</strong> за да се активира анализът.';
            preview.classList.add('visible');
        } else {
            preview.classList.remove('visible');
        }

        checkReady();
    });

    function checkReady() {
        const hasMood = document.getElementById('moodHidden').value !== '';
        const hasNote = noteEl.value.trim().length >= 10;
        submitBtn.disabled = !(hasMood && hasNote);
    }

    // ── Form validation ──
    document.getElementById('moodForm').addEventListener('submit', function(e) {
        const mood = document.getElementById('moodHidden').value;
        const note = noteEl.value.trim();
        const err  = document.getElementById('errorMessage');
        err.textContent = '';

        if (!mood) {
            e.preventDefault();
            err.textContent = 'Моля, избери настроение.';
            return;
        }
        if (note.length < 10) {
            e.preventDefault();
            err.textContent = 'Бележката трябва да е поне 10 символа.';
            return;
        }
    });
</script>
</body>
</html>
