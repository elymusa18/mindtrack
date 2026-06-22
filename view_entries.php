<?php
require_once 'config.php';

// CSRF token генериране
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// ── Филтър по настроение ──────────────────────────
$filter = $_GET['mood'] ?? 'all';
$allowed = ['all', 'happy', 'neutral', 'sad', 'stressed'];
if (!in_array($filter, $allowed)) $filter = 'all';

// ── Pagination ────────────────────────────────────
$per_page    = 9;
$current_page = max(1, (int)($_GET['page'] ?? 1));
$offset       = ($current_page - 1) * $per_page;

// Брой записи за pagination
if ($filter === 'all') {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM mood_entries WHERE user_id = :uid");
    $countStmt->execute([':uid' => $user_id]);
} else {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM mood_entries WHERE user_id = :uid AND mood = :mood");
    $countStmt->execute([':uid' => $user_id, ':mood' => $filter]);
}
$total_entries = (int)$countStmt->fetchColumn();
$total_pages   = max(1, ceil($total_entries / $per_page));
$current_page  = min($current_page, $total_pages);

// Записите за текущата страница
if ($filter === 'all') {
    $stmt = $pdo->prepare("
        SELECT * FROM mood_entries 
        WHERE user_id = :uid 
        ORDER BY entry_date DESC, id DESC 
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':uid',    $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("
        SELECT * FROM mood_entries 
        WHERE user_id = :uid AND mood = :mood
        ORDER BY entry_date DESC, id DESC 
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':uid',    $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':mood',   $filter,  PDO::PARAM_STR);
    $stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
    $stmt->execute();
}
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Помощни функции ───────────────────────────────
$moodEmoji = ['happy' => '😊', 'neutral' => '😐', 'sad' => '😢', 'stressed' => '😤'];
$moodBg    = ['happy' => 'bg', 'neutral' => 'bg', 'sad' => 'bg', 'stressed' => 'bg'];
$moodLabel = ['happy' => 'Щастлив', 'neutral' => 'Неутрален', 'sad' => 'Тъжен', 'stressed' => 'Стресиран'];
$filterLabels = ['all' => 'Всички', 'happy' => '😊 Щастлив', 'neutral' => '😐 Неутрален', 'sad' => '😢 Тъжен', 'stressed' => '😤 Стресиран'];
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindTrack – История на настроенията</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="manifest" href="manifest.json">
    <style>
        /* ═══════════════════════════════════════
           VIEW ENTRIES — допълнителни стилове
           ═══════════════════════════════════════ */

        /* ── Hero ── */
        .history-hero {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 40px 44px;
            box-shadow: 0 20px 60px rgba(15,23,42,0.12);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .history-hero-text h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .history-hero-text h1 span {
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .history-hero-text p {
            color: #6b7280;
            font-size: 0.98rem;
        }

        .history-hero-stats {
            display: flex;
            gap: 20px;
            flex-shrink: 0;
        }

        .hero-stat {
            text-align: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 14px 20px;
            min-width: 80px;
        }

        .hero-stat-number {
            font-size: 1.6rem;
            font-weight: 700;
            color: #2563eb;
            line-height: 1;
        }

        .hero-stat-label {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-top: 4px;
        }

        /* ── Toolbar ── */
        .entries-toolbar {
            background: rgba(255,255,255,0.94);
            border-radius: 20px;
            padding: 20px 28px;
            box-shadow: 0 8px 24px rgba(15,23,42,0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .toolbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
        }

        .filter-pills {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .filter-pill {
            padding: 6px 16px;
            border-radius: 999px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #4b5563;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
        }

        .filter-pill:hover {
            border-color: #2563eb;
            color: #2563eb;
            text-decoration: none;
        }

        .filter-pill.active {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .filter-pill.active-happy    { background: #16a34a; border-color: #16a34a; }
        .filter-pill.active-neutral  { background: #6b7280; border-color: #6b7280; }
        .filter-pill.active-sad      { background: #2563eb; border-color: #2563eb; }
        .filter-pill.active-stressed { background: #dc2626; border-color: #dc2626; }

        /* Export бутони */
        .export-btns {
            display: flex;
            gap: 8px;
        }

        .export-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border-radius: 999px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #374151;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            text-decoration: none;
            transition: all 0.15s;
            white-space: nowrap;
        }

        .export-btn:hover {
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .export-btn-csv {
            border-color: #bbf7d0;
            color: #15803d;
            background: #f0fdf4;
        }

        .export-btn-csv:hover {
            background: #dcfce7;
            border-color: #86efac;
        }

        .export-btn-pdf {
            border-color: #fecaca;
            color: #dc2626;
            background: #fff5f5;
        }

        .export-btn-pdf:hover {
            background: #fee2e2;
            border-color: #fca5a5;
        }

        /* Print стилове за PDF */
        @media print {
            .main-header, .history-hero, .entries-toolbar,
            .entries-count, .pagination, .entry-actions,
            .main-footer, .emoji-decor, .modal-overlay {
                display: none !important;
            }

            body { background: white !important; }

            .page-wrapper { max-width: 100%; padding: 0; }

            .entries-section {
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }

            .entries-grid-new {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 12px !important;
            }

            .entry-card {
                border: 1px solid #e2e8f0 !important;
                box-shadow: none !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 24px;
                padding-bottom: 16px;
                border-bottom: 2px solid #e2e8f0;
            }
        }

        .print-header { display: none; }

        .toolbar-right {
            position: relative;
        }

        .search-wrap {
            position: relative;
        }

        .search-wrap input {
            padding: 8px 16px 8px 38px;
            border-radius: 999px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            font-family: inherit;
            font-size: 0.875rem;
            width: 220px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .search-wrap input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
            background: #fff;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 0.9rem;
        }

        /* ── Entries Grid ── */
        .entries-section {
            background: rgba(255,255,255,0.94);
            border-radius: 24px;
            padding: 32px 36px;
            box-shadow: 0 20px 60px rgba(15,23,42,0.10);
        }

        .entries-count {
            font-size: 0.875rem;
            color: #9ca3af;
            margin-bottom: 20px;
        }

        .entries-count strong {
            color: #374151;
        }

        .entries-grid-new {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        @media (max-width: 900px) {
            .entries-grid-new { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 600px) {
            .entries-grid-new { grid-template-columns: 1fr; }
            .history-hero { flex-direction: column; padding: 24px; }
            .history-hero-stats { width: 100%; justify-content: space-between; }
            .entries-toolbar { padding: 16px; }
        }

        .entry-card {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 18px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            transition: transform 0.18s, box-shadow 0.18s, border-color 0.18s;
            position: relative;
        }

        .entry-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(15,23,42,0.12);
            border-color: #bfdbfe;
        }

        .entry-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .entry-card-date {
            font-size: 0.82rem;
            color: #9ca3af;
            font-weight: 500;
        }

        .entry-card-mood {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .mood-happy    { background: #dcfce7; color: #15803d; }
        .mood-neutral  { background: #f3f4f6; color: #374151; }
        .mood-sad      { background: #dbeafe; color: #1d4ed8; }
        .mood-stressed { background: #fee2e2; color: #b91c1c; }

        .entry-card-note {
            font-size: 0.9rem;
            color: #374151;
            line-height: 1.55;
            flex: 1;
        }

        /* Sentiment bar */
        .entry-sentiment {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sentiment-bar-wrap {
            flex: 1;
            height: 4px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }

        .sentiment-bar-fill {
            height: 100%;
            border-radius: 999px;
            transition: width 0.5s ease;
        }

        .sentiment-score-text {
            font-size: 0.75rem;
            font-weight: 600;
            color: #6b7280;
            white-space: nowrap;
        }

        /* Action buttons */
        .entry-actions {
            display: flex;
            gap: 6px;
            justify-content: flex-end;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
        }

        .action-btn {
            padding: 5px 14px;
            border-radius: 999px;
            border: 1.5px solid #e2e8f0;
            background: transparent;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .action-btn-edit {
            color: #2563eb;
            border-color: #bfdbfe;
        }

        .action-btn-edit:hover {
            background: #eff6ff;
            text-decoration: none;
        }

        .action-btn-delete {
            color: #dc2626;
            border-color: #fecaca;
        }

        .action-btn-delete:hover {
            background: #fef2f2;
            text-decoration: none;
        }

        /* ── Empty state ── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }

        .empty-state-icon {
            font-size: 3.5rem;
            margin-bottom: 16px;
        }

        .empty-state h3 {
            font-size: 1.1rem;
            color: #374151;
            margin-bottom: 8px;
        }

        .empty-state p {
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        /* ── Pagination ── */
        .pagination {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 32px;
            flex-wrap: wrap;
        }

        .page-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #374151;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.15s;
        }

        .page-btn:hover {
            border-color: #2563eb;
            color: #2563eb;
            text-decoration: none;
        }

        .page-btn.active {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .page-btn.disabled {
            opacity: 0.4;
            cursor: default;
            pointer-events: none;
        }

        .page-info {
            font-size: 0.85rem;
            color: #9ca3af;
            padding: 0 8px;
        }

        /* ── Modal за изтриване ── */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15,23,42,0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.open {
            display: flex;
        }

        .modal-box {
            background: #fff;
            border-radius: 20px;
            padding: 32px 36px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 24px 60px rgba(15,23,42,0.25);
            text-align: center;
        }

        .modal-icon {
            font-size: 2.5rem;
            margin-bottom: 12px;
        }

        .modal-box h3 {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }

        .modal-box p {
            font-size: 0.9rem;
            color: #6b7280;
            margin-bottom: 24px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .modal-cancel {
            padding: 9px 22px;
            border-radius: 999px;
            border: 1.5px solid #e2e8f0;
            background: transparent;
            color: #374151;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s;
        }

        .modal-cancel:hover { background: #f8fafc; }

        .modal-confirm {
            padding: 9px 22px;
            border-radius: 999px;
            border: none;
            background: #dc2626;
            color: #fff;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s;
        }

        .modal-confirm:hover { background: #b91c1c; }

        /* ═══════════════════════════════════════
           DARK MODE — view_entries.php
           ═══════════════════════════════════════ */

        html.dark body { background: #0b1120 !important; }

        /* Hero */
        html.dark .history-hero {
            background: rgba(15,23,42,0.97);
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
        }
        html.dark .history-hero-text h1 { color: #f1f5f9; }
        html.dark .history-hero-text p  { color: #94a3b8; }
        html.dark .hero-stat {
            background: #1e293b;
            border-color: #334155;
        }
        html.dark .hero-stat-number { color: #60a5fa; }
        html.dark .hero-stat-label  { color: #64748b; }

        /* Toolbar */
        html.dark .entries-toolbar {
            background: rgba(15,23,42,0.97);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        }
        html.dark .filter-pill {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        html.dark .filter-pill:hover { border-color: #60a5fa; color: #60a5fa; }
        html.dark .filter-pill.active { background: #2563eb; border-color: #2563eb; color: #fff; }
        html.dark .export-btn {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        html.dark .export-btn:hover { border-color: #60a5fa; color: #60a5fa; }
        html.dark .search-wrap input {
            background: #1e293b;
            border-color: #334155;
            color: #f1f5f9;
        }
        html.dark .search-wrap input::placeholder { color: #475569; }
        html.dark .search-wrap input:focus {
            background: #0f172a;
            border-color: #3b82f6;
        }
        html.dark .search-icon { color: #475569; }

        /* Entries section */
        html.dark .entries-section {
            background: rgba(15,23,42,0.97);
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
        }
        html.dark .entries-count { color: #475569; }
        html.dark .entries-count strong { color: #94a3b8; }

        /* Entry cards */
        html.dark .entry-card {
            background: #1e293b;
            border-color: #334155;
        }
        html.dark .entry-card:hover {
            border-color: #3b82f6;
            box-shadow: 0 12px 28px rgba(0,0,0,0.35);
        }
        html.dark .entry-card-date  { color: #64748b; }
        html.dark .entry-card-note  { color: #cbd5e1; }

        /* Mood badges — леко потъмнени */
        html.dark .mood-happy    { background: #14532d; color: #86efac; }
        html.dark .mood-neutral  { background: #1e293b; color: #94a3b8; border: 1px solid #334155; }
        html.dark .mood-sad      { background: #1e3a5f; color: #93c5fd; }
        html.dark .mood-stressed { background: #450a0a; color: #fca5a5; }

        /* Sentiment bar */
        html.dark .sentiment-bar-wrap { background: #334155; }
        html.dark .sentiment-score-text { color: #94a3b8; }

        /* Action buttons */
        html.dark .entry-actions { border-top-color: #334155; }
        html.dark .action-btn { border-color: #334155; color: #94a3b8; }
        html.dark .action-btn-edit  { color: #60a5fa; border-color: #1e3a5f; }
        html.dark .action-btn-edit:hover  { background: #1e3a5f; }
        html.dark .action-btn-delete { color: #f87171; border-color: #450a0a; }
        html.dark .action-btn-delete:hover { background: #450a0a; }

        /* Empty state */
        html.dark .empty-state h3 { color: #94a3b8; }
        html.dark .empty-state    { color: #475569; }

        /* Pagination */
        html.dark .page-btn {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        html.dark .page-btn:hover { border-color: #3b82f6; color: #60a5fa; }
        html.dark .page-btn.active { background: #2563eb; border-color: #2563eb; color: #fff; }
        html.dark .page-info { color: #475569; }

        /* Delete Modal */
        html.dark .modal-box {
            background: #1e293b;
            box-shadow: 0 24px 60px rgba(0,0,0,0.6);
        }
        html.dark .modal-box h3 { color: #f1f5f9; }
        html.dark .modal-box p  { color: #94a3b8; }
        html.dark .modal-cancel {
            border-color: #334155;
            color: #94a3b8;
        }
        html.dark .modal-cancel:hover { background: #334155; }

        /* Habits nav link ако липсва */
    </style>
    <script src="darkmode.js"></script>
</head>
<body>
<?php include 'emoji_layer.php'; ?>

<!-- Modal за изтриване -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box">
        <div class="modal-icon">🗑️</div>
        <h3>Изтрий записа?</h3>
        <p>Това действие е необратимо. Записът ще бъде изтрит завинаги.</p>
        <div class="modal-actions">
            <button class="modal-cancel" onclick="closeDeleteModal()">Отказ</button>
            <form id="deleteForm" method="post" action="/mindtrack/delete_entry.php">
                <input type="hidden" name="id" id="deleteEntryId">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <button type="submit" class="modal-confirm">Изтрий</button>
            </form>
        </div>
    </div>
</div>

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
            <a href="habits.php">🎯 Навици</a>
            <a href="profile.php">👤 Профил</a>
            <span class="nav-user">Здравей, <?php echo htmlspecialchars($user_name); ?></span>
            <a href="logout.php">Изход</a>
            <!-- Dark Mode Toggle -->
            <button class="dark-toggle" id="darkToggleBtn" title="Превключи тема">
                <span id="darkToggleIcon">🌙</span>
            </button>
        </nav>
    </header>

    <main class="main-content">
        <?php include 'sentiment_result_snippet.php'; ?>

        <!-- ══ HERO ══ -->
        <section class="history-hero">
            <div class="history-hero-text">
                <h1>Твоята <span>история</span></h1>
                <p>Всички твои записи на едно място, <?php echo htmlspecialchars($user_name); ?>.</p>
            </div>
            <div class="history-hero-stats">
                <div class="hero-stat">
                    <div class="hero-stat-number"><?php echo $total_entries; ?></div>
                    <div class="hero-stat-label">Записа</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-number"><?php echo $total_pages; ?></div>
                    <div class="hero-stat-label">Страници</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-stat-number"><?php
                        // Streak — поредни дни с записи
                        $streakStmt = $pdo->prepare("SELECT DISTINCT entry_date FROM mood_entries WHERE user_id = :uid ORDER BY entry_date DESC");
                        $streakStmt->execute([':uid' => $user_id]);
                        $dates = $streakStmt->fetchAll(PDO::FETCH_COLUMN);
                        $streak = 0;
                        $today = new DateTime();
                        foreach ($dates as $i => $d) {
                            $expected = (clone $today)->modify("-{$i} days")->format('Y-m-d');
                            if ($d === $expected) $streak++;
                            else break;
                        }
                        echo $streak;
                    ?></div>
                    <div class="hero-stat-label">🔥 Streak</div>
                </div>
            </div>
        </section>

        <!-- ══ TOOLBAR ══ -->
        <div class="entries-toolbar">
            <div class="toolbar-left">
                <span class="filter-label">Филтър:</span>
                <div class="filter-pills">
                    <?php foreach ($filterLabels as $key => $label):
                        $activeClass = $filter === $key
                            ? ($key === 'all' ? 'active' : "active-{$key}")
                            : '';
                        $url = '?mood=' . $key . '&page=1';
                    ?>
                        <a href="<?php echo $url; ?>"
                           class="filter-pill <?php echo $activeClass; ?>">
                            <?php echo $label; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="toolbar-right">
                <div class="export-btns">
                    <a href="export.php?format=csv"
                       class="export-btn export-btn-csv">
                        📊 CSV
                    </a>
                    <button onclick="exportPDF()"
                            class="export-btn export-btn-pdf">
                        📄 PDF
                    </button>
                </div>
                <div class="search-wrap">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="searchInput" placeholder="Търси в бележките...">
                </div>
            </div>
        </div>

        <!-- Print Header (само при печат) -->
        <div class="print-header">
            <h1 style="font-size:1.5rem;color:#0f172a;margin-bottom:4px;">
                🧠 MindTrack — История на настроенията
            </h1>
            <p style="color:#6b7280;font-size:0.9rem;">
                <?php echo htmlspecialchars($user_name); ?> · Генерирано на <?php echo date('d.m.Y'); ?>
                · Общо записи: <?php echo $total_entries; ?>
            </p>
        </div>

        <!-- ══ ENTRIES ══ -->
        <section class="entries-section">
            <p class="entries-count">
                Показват се <strong><?php echo count($entries); ?></strong>
                от <strong><?php echo $total_entries; ?></strong> записа
                <?php if ($filter !== 'all'): ?>
                    · Филтър: <strong><?php echo $filterLabels[$filter]; ?></strong>
                <?php endif; ?>
            </p>

            <?php if (count($entries) === 0): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3>Няма записи</h3>
                    <p>
                        <?php echo $filter !== 'all'
                            ? 'Няма записи с това настроение. Опитай друг филтър.'
                            : 'Все още нямаш записи. Започни своя дневник!'; ?>
                    </p>
                    <a href="index.php" class="primary-btn">Добави първия си запис →</a>
                </div>

            <?php else: ?>
                <ul class="entries-grid-new" id="entriesGrid">
                    <?php foreach ($entries as $entry):
                        $mood    = htmlspecialchars($entry['mood']);
                        $emoji   = $moodEmoji[$entry['mood']] ?? '😐';
                        $label   = $moodLabel[$entry['mood']] ?? $entry['mood'];
                        $score   = $entry['sentiment_score'];
                        $conf    = $entry['sentiment_confidence'];

                        // Цвят на sentiment bar
                        $barColor = '#9ca3af';
                        $barWidth = 50;
                        if ($score !== null) {
                            $barWidth = min(100, max(0, (int)(($score + 100) / 2)));
                            if ($score >= 40)      $barColor = '#16a34a';
                            elseif ($score >= 5)   $barColor = '#7c3aed';
                            elseif ($score >= -30) $barColor = '#2563eb';
                            else                   $barColor = '#dc2626';
                        }
                    ?>
                        <li class="entry-card" data-note="<?php echo strtolower(htmlspecialchars($entry['note'])); ?>">
                            <div class="entry-card-header">
                                <span class="entry-card-date">
                                    📅 <?php echo htmlspecialchars($entry['entry_date']); ?>
                                </span>
                                <span class="entry-card-mood mood-<?php echo $mood; ?>">
                                    <?php echo $emoji . ' ' . $label; ?>
                                </span>
                            </div>

                            <p class="entry-card-note">
                                <?php echo nl2br(htmlspecialchars($entry['note'])); ?>
                            </p>

                            <?php if ($score !== null): ?>
                            <div class="entry-sentiment">
                                <div class="sentiment-bar-wrap">
                                    <div class="sentiment-bar-fill"
                                         style="width:<?php echo $barWidth; ?>%; background:<?php echo $barColor; ?>">
                                    </div>
                                </div>
                                <span class="sentiment-score-text">
                                    <?php echo $score > 0 ? '+' : ''; ?><?php echo $score; ?>
                                    <?php if ($conf): ?>(<?php echo $conf; ?>%)<?php endif; ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <div class="entry-actions">
                                <a href="edit_entry.php?id=<?php echo $entry['id']; ?>"
                                   class="action-btn action-btn-edit">✏️ Редактирай</a>
                                <button class="action-btn action-btn-delete"
                                        onclick="openDeleteModal(<?php echo $entry['id']; ?>)">
                                    🗑️ Изтрий
                                </button>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <!-- ══ PAGINATION ══ -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <!-- Предишна -->
                    <?php if ($current_page > 1): ?>
                        <a href="?mood=<?php echo $filter; ?>&page=<?php echo $current_page - 1; ?>"
                           class="page-btn">‹</a>
                    <?php else: ?>
                        <span class="page-btn disabled">‹</span>
                    <?php endif; ?>

                    <!-- Номера -->
                    <?php
                    $start = max(1, $current_page - 2);
                    $end   = min($total_pages, $current_page + 2);
                    if ($start > 1): ?>
                        <a href="?mood=<?php echo $filter; ?>&page=1" class="page-btn">1</a>
                        <?php if ($start > 2): ?><span class="page-info">…</span><?php endif; ?>
                    <?php endif;

                    for ($p = $start; $p <= $end; $p++): ?>
                        <a href="?mood=<?php echo $filter; ?>&page=<?php echo $p; ?>"
                           class="page-btn <?php echo $p === $current_page ? 'active' : ''; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor;

                    if ($end < $total_pages): ?>
                        <?php if ($end < $total_pages - 1): ?><span class="page-info">…</span><?php endif; ?>
                        <a href="?mood=<?php echo $filter; ?>&page=<?php echo $total_pages; ?>"
                           class="page-btn"><?php echo $total_pages; ?></a>
                    <?php endif; ?>

                    <!-- Следваща -->
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?mood=<?php echo $filter; ?>&page=<?php echo $current_page + 1; ?>"
                           class="page-btn">›</a>
                    <?php else: ?>
                        <span class="page-btn disabled">›</span>
                    <?php endif; ?>

                    <span class="page-info">
                        Страница <?php echo $current_page; ?> от <?php echo $total_pages; ?>
                    </span>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>

    <footer class="main-footer">
        MindTrack &copy; 2026
    </footer>
</div>

<script src="script.js"></script>
<script>
// ── PDF Export ───────────────────────────────────
function exportPDF() {
    // Показваме всички карти преди печат
    document.querySelectorAll('.entry-card').forEach(c => c.style.display = '');
    // Изчистваме търсенето
    const si = document.getElementById('searchInput');
    if (si) si.value = '';
    // Печатаме
    window.print();
}

// ── Търсене ──────────────────────────────────────
const searchInputEl = document.getElementById('searchInput');
const cards = document.querySelectorAll('.entry-card');

searchInputEl?.addEventListener('input', () => {
    const q = searchInputEl.value.toLowerCase().trim();
    cards.forEach(card => {
        const note = card.dataset.note || '';
        card.style.display = note.includes(q) ? '' : 'none';
    });
});

// ── Delete Modal ─────────────────────────────────
function openDeleteModal(id) {
    document.getElementById('deleteEntryId').value = id;
    document.getElementById('deleteModal').classList.add('open');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('open');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeDeleteModal();
});
</script>
</body>
</html>
