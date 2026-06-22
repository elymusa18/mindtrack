<?php
require_once 'config.php';
require_once 'sentiment.php';
require_once 'csrf.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = (int)$_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';
$id        = (int)($_GET['id'] ?? 0);
$errors    = [];
$success   = false;

if ($id <= 0) {
    header('Location: view_entries.php');
    exit;
}

// Зареждаме записа — само ако е на логнатия потребител
$stmt = $pdo->prepare(
    "SELECT * FROM mood_entries WHERE id = :id AND user_id = :uid"
);
$stmt->execute([':id' => $id, ':uid' => $user_id]);
$entry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entry) {
    header('Location: view_entries.php');
    exit;
}

// ── Запазване на промените ────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF проверка
    if (!csrf_verify()) {
        header('Location: view_entries.php');
        exit;
    }
    $new_date = $_POST['entry_date'] ?? '';
    $new_mood = $_POST['mood'] ?? '';
    $new_note = trim($_POST['note'] ?? '');

    if (empty($new_date)) $errors[] = 'Моля, избери дата.';
    if (empty($new_mood)) $errors[] = 'Моля, избери настроение.';
    if (empty($new_note)) $errors[] = 'Моля, напиши бележка.';

    if (empty($errors)) {
        // Нов семантичен анализ
        $analyzer = new SentimentAnalyzer($pdo);
        $result   = $analyzer->analyze($new_note);

        $upd = $pdo->prepare("
            UPDATE mood_entries
            SET entry_date           = :date,
                mood                 = :mood,
                note                 = :note,
                sentiment_score      = :score,
                sentiment_label      = :label,
                sentiment_confidence = :conf
            WHERE id = :id AND user_id = :uid
        ");
        $upd->execute([
            ':date'  => $new_date,
            ':mood'  => $new_mood,
            ':note'  => $new_note,
            ':score' => $result['normalized_score'],
            ':label' => $result['label'],
            ':conf'  => $result['confidence'],
            ':id'    => $id,
            ':uid'   => $user_id,
        ]);

        $_SESSION['sentiment_result'] = $result;
        header('Location: view_entries.php');
        exit;
    }

    // Ако има грешки — запазваме въведеното
    $entry['entry_date'] = $new_date;
    $entry['mood']       = $new_mood;
    $entry['note']       = $new_note;
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindTrack – Редактирай запис</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <script src="darkmode.js"></script>
    <style>
        .edit-card {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 44px;
            box-shadow: 0 20px 60px rgba(15,23,42,0.12);
            max-width: 680px;
            margin: 0 auto;
        }

        .edit-header {
            margin-bottom: 32px;
        }

        .edit-badge {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            border-radius: 999px;
            padding: 3px 12px;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .edit-header h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .edit-header p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .edit-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .edit-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field-group label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
        }

        .field-group input,
        .field-group select,
        .field-group textarea {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 10px 14px;
            font-family: inherit;
            font-size: 0.95rem;
            background: #f8fafc;
            transition: border-color 0.15s, box-shadow 0.15s;
            width: 100%;
        }

        .field-group input:focus,
        .field-group select:focus,
        .field-group textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
            background: #fff;
        }

        .field-group textarea {
            min-height: 140px;
            resize: vertical;
        }

        .edit-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            padding-top: 8px;
        }

        .cancel-btn {
            padding: 10px 24px;
            border-radius: 999px;
            border: 1.5px solid #e2e8f0;
            background: transparent;
            color: #374151;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .cancel-btn:hover {
            background: #f8fafc;
            text-decoration: none;
        }

        .sentiment-info {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.875rem;
            color: #0369a1;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        @media (max-width: 600px) {
            .edit-card { padding: 24px; }
            .edit-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include 'emoji_layer.php'; ?>
<div class="page-wrapper">
    <header class="main-header">
        <div class="logo">
            <img src="images/favicon.png" alt="MindTrack" style="width:28px;height:28px;border-radius:8px;">
            <span class="logo-text">MindTrack</span>
        </div>
        <nav class="main-nav">
            <a href="index.php">Начало</a>
            <a href="view_entries.php" class="active">История</a>
            <a href="dashboard.php">Табло</a>
            <span class="nav-user">Здравей, <?php echo htmlspecialchars($user_name); ?></span>
            <a href="profile.php">👤 Профил</a>
            <a href="logout.php">Изход</a>
            <button class="dark-toggle" id="darkToggleBtn" title="Превключи тема"><span id="darkToggleIcon">🌙</span></button>
        </nav>
    </header>

    <main class="main-content">
        <div class="edit-card">
            <div class="edit-header">
                <span class="edit-badge">✏️ Редактиране</span>
                <h1>Редактирай запис</h1>
                <p>Промени датата, настроението или бележката. Анализът ще се обнови автоматично.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="error-list" style="margin-bottom:20px;">
                    <?php foreach ($errors as $e): ?>
                        <div>⚠️ <?php echo htmlspecialchars($e); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" class="edit-form">
                <?php echo csrf_field(); ?>
                <div class="edit-row">
                    <div class="field-group">
                        <label for="entry_date">📅 Дата</label>
                        <input type="date" name="entry_date" id="entry_date"
                               value="<?php echo htmlspecialchars($entry['entry_date']); ?>" required>
                    </div>
                    <div class="field-group">
                        <label for="mood">😊 Настроение</label>
                        <select name="mood" id="mood" required>
                            <option value="">-- избери --</option>
                            <?php
                            $moods = ['happy' => '😊 Щастлив', 'neutral' => '😐 Неутрален',
                                      'sad' => '😢 Тъжен', 'stressed' => '😤 Стресиран'];
                            foreach ($moods as $val => $lab):
                                $sel = $entry['mood'] === $val ? 'selected' : '';
                            ?>
                                <option value="<?php echo $val; ?>" <?php echo $sel; ?>>
                                    <?php echo $lab; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="field-group">
                    <label for="note">✍️ Бележка</label>
                    <textarea name="note" id="note" required><?php
                        echo htmlspecialchars($entry['note']);
                    ?></textarea>
                </div>

                <div class="sentiment-info">
                    🧠 След запазване системата ще анализира отново бележката и ще обнови Sentiment Score.
                </div>

                <div class="edit-actions">
                    <a href="view_entries.php" class="cancel-btn">Отказ</a>
                    <button type="submit" class="primary-btn">Запази промените →</button>
                </div>
            </form>
        </div>
    </main>

    <footer class="main-footer">MindTrack &copy; 2026</footer>
</div>
<script src="script.js"></script>
</body>
</html>
