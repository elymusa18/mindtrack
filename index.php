<?php
require_once 'config.php';
// CSRF token генериране
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindTrack – Дневник на настроението</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <link rel="manifest" href="manifest.json">
    <style>
        /* ============================================================
           INDEX PAGE — цялостен дизайн
           ============================================================ */
        :root {
            --blue: #2563eb;
            --purple: #7c3aed;
            --grad: linear-gradient(135deg, #2563eb, #7c3aed);
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --surf: rgba(255,255,255,0.96);
            --card: #f8fafc;
            --r-lg: 28px;
            --r-md: 18px;
        }

        /* ── DARK MODE ── */
        .dark {
            --text: #f1f5f9;
            --muted: #94a3b8;
            --border: #1e293b;
            --surf: rgba(15,23,42,0.97);
            --card: #1e293b;
        }
        .dark body,
        .dark .page-wrapper { background: #0b1120 !important; }
        .dark .main-header  { background: rgba(11,17,32,0.95); border-color: #1e293b; }
        .dark .hero-section,
        .dark .features-section,
        .dark .demo-section,
        .dark .steps-section-white,
        .dark .cta-bottom    { background: var(--surf) !important; box-shadow: 0 20px 60px rgba(0,0,0,.45) !important; }
        .dark .feat-card     { background: #162032; border-color: #1e293b; }
        .dark .feat-card:hover { border-color: #3b82f6; }
        .dark .demo-card     { background: #162032; border-color: #1e293b; }
        .dark .demo-note     { background: #0b1120; border-color: #1e293b; color: #cbd5e1; }
        .dark .hero-badge    { background: #162032; border-color: #2563eb; color: #93c5fd; }
        .dark .hero-pill     { background: #162032; border-color: #1e293b; color: #cbd5e1; }
        .dark .step-card-w   { background: #162032; border-color: #1e293b; }
        .dark .step-card-w h3,.dark .step-card-w p { color: #e2e8f0; }
        .dark .cta-bottom-card { background: #162032; border-color: #1e293b; }
        .dark .cta-bottom-card h3 { color: #f1f5f9; }
        .dark .cta-bottom-card p  { color: #94a3b8; }
        .dark .img-badge     { background: #1e293b !important; color: #e2e8f0 !important; }
        .dark .section-lbl   { background: #1e3a5f; color: #93c5fd; }
        .dark .section-ttl   { color: #f1f5f9; }
        .dark .section-sub   { color: #94a3b8; }
        .dark .steps-section { background: linear-gradient(135deg,#0f2057,#2e1e6e) !important; }
        .dark .main-footer   { color: #334155; }
        .dark .hero-trust-item { color: #64748b; }

        /* ── DARK TOGGLE ── */
        .dark-toggle {
            width: 38px; height: 38px;
            border-radius: 50%;
            border: 1.5px solid var(--border);
            background: none;
            cursor: pointer;
            font-size: 1.1rem;
            display: flex; align-items: center; justify-content: center;
            transition: background .2s, border-color .2s, transform .15s;
            flex-shrink: 0;
        }
        .dark-toggle:hover { background: rgba(37,99,235,.08); border-color: var(--blue); transform: rotate(15deg); }

        /* ── PAGE WRAPPER ── */
        .page-wrapper { max-width: 1140px; }

        /* ── HERO ── */
        .hero-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 480px;
            border-radius: var(--r-lg);
            overflow: hidden;
            box-shadow: 0 24px 64px rgba(15,23,42,.16);
            position: relative;
        }

        /* Лява колона — текст */
        .hero-left {
            background: var(--surf);
            padding: 52px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            z-index: 1;
        }
        .hero-left::before {
            content:'';
            position:absolute; inset:0;
            background: radial-gradient(ellipse at 0% 100%, rgba(37,99,235,.07), transparent 60%),
                        radial-gradient(ellipse at 100% 0%, rgba(124,58,237,.06), transparent 60%);
            pointer-events: none;
        }

        /* Дясна колона — снимка */
        .hero-right {
            position: relative;
            overflow: hidden;
        }
        .hero-right img {
            width: 100%; height: 100%;
            object-fit: cover;
            object-position: center 60%;
            display: block;
        }
        /* тъмен overlay върху снимката за по-добър контраст на badge-овете */
        .hero-right::after {
            content:'';
            position:absolute; inset:0;
            background: linear-gradient(to right, rgba(255,255,255,.22) 0%, transparent 40%),
                        linear-gradient(to top, rgba(15,23,42,.35) 0%, transparent 50%);
        }

        .hero-badge {
            display:inline-flex; align-items:center; gap:6px;
            background:#eff6ff; color:var(--blue);
            border:1px solid #bfdbfe;
            border-radius:999px; padding:5px 16px;
            font-size:.78rem; font-weight:700;
            letter-spacing:.04em; text-transform:uppercase;
            margin-bottom:20px;
        }
        .hero-title {
            font-size:2.5rem; font-weight:800; line-height:1.16;
            color:var(--text); margin-bottom:14px; letter-spacing:-.02em;
        }
        .hero-title span {
            background: var(--grad);
            -webkit-background-clip:text; -webkit-text-fill-color:transparent;
            background-clip:text;
        }
        .hero-desc {
            color:var(--muted); font-size:1rem; line-height:1.7;
            margin-bottom:24px; max-width:380px;
        }
        .hero-pills {
            display:flex; flex-wrap:wrap; gap:7px;
            margin-bottom:28px;
        }
        .hero-pill {
            background:var(--card); border:1px solid var(--border);
            border-radius:999px; padding:5px 13px;
            font-size:.82rem; color:var(--text); font-weight:500;
        }
        .hero-actions {
            display:flex; gap:11px; flex-wrap:wrap;
            margin-bottom:24px;
        }
        .hero-trust {
            display:flex; flex-wrap:wrap; gap:14px;
        }
        .hero-trust-item {
            display:flex; align-items:center; gap:7px;
            font-size:.8rem; color:var(--muted); font-weight:500;
        }
        .hero-trust-item .dot {
            width:7px; height:7px; border-radius:50%;
            background:var(--grad); flex-shrink:0;
        }

        /* Badge-ове върху снимката */
        .img-badge {
            position:absolute; z-index:2;
            background:#fff;
            border-radius:14px; padding:10px 16px;
            box-shadow:0 8px 24px rgba(15,23,42,.22);
            font-size:.82rem; font-weight:600;
            display:flex; align-items:center; gap:8px;
            white-space:nowrap;
        }
        .img-badge-bottom { bottom:22px; left:20px; color:#0f172a; }
        .img-badge-top    { top:22px; right:20px; color:var(--blue); font-size:.78rem; }

        /* ── КНОПКИ ── */
        .primary-btn {
            display:inline-flex; align-items:center; gap:6px;
            background: var(--grad);
            color:#fff; border:none; cursor:pointer;
            padding:11px 26px; border-radius:999px;
            font-family:inherit; font-size:.95rem; font-weight:600;
            text-decoration:none;
            box-shadow:0 4px 16px rgba(37,99,235,.35);
            transition:transform .15s, box-shadow .15s, opacity .15s;
        }
        .primary-btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(37,99,235,.4); opacity:.95; text-decoration:none; }

        .secondary-btn {
            display:inline-flex; align-items:center; gap:6px;
            background:transparent; color:var(--blue);
            border:2px solid var(--blue);
            padding:9px 22px; border-radius:999px;
            font-family:inherit; font-size:.95rem; font-weight:600;
            text-decoration:none;
            transition:background .15s, color .15s;
        }
        .secondary-btn:hover { background:var(--blue); color:#fff; text-decoration:none; }

        /* ── SECTION SHARED ── */
        .section-lbl {
            display:inline-block;
            background:#eff6ff; color:var(--blue);
            border-radius:999px; padding:4px 14px;
            font-size:.72rem; font-weight:700;
            letter-spacing:.1em; text-transform:uppercase;
            margin-bottom:10px;
        }
        .section-ttl {
            font-size:1.8rem; font-weight:800;
            color:var(--text); margin-bottom:6px; letter-spacing:-.01em;
        }
        .section-sub {
            color:var(--muted); font-size:.95rem;
            line-height:1.65; max-width:560px; margin-bottom:28px;
        }
        .s-center { text-align:center; display:flex; flex-direction:column; align-items:center; }
        .s-center .section-sub { max-width:600px; }

        /* ── FEATURES ── */
        .features-section {
            background:var(--surf);
            border-radius:var(--r-lg);
            padding:48px 44px;
            box-shadow:0 20px 56px rgba(15,23,42,.10);
        }
        .feat-grid {
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:16px;
        }
        .feat-card {
            background:var(--card);
            border:1.5px solid var(--border);
            border-radius:var(--r-md);
            padding:22px 20px;
            transition:transform .2s, box-shadow .2s, border-color .2s;
            cursor:default;
        }
        .feat-card:hover {
            transform:translateY(-3px);
            box-shadow:0 12px 28px rgba(37,99,235,.11);
            border-color:#bfdbfe;
        }
        .feat-ico {
            width:44px; height:44px; border-radius:12px;
            display:flex; align-items:center; justify-content:center;
            font-size:1.35rem; margin-bottom:12px;
        }
        .ico-b { background:#dbeafe; }
        .ico-p { background:#ede9fe; }
        .ico-g { background:#dcfce7; }
        .ico-a { background:#fef3c7; }
        .ico-r { background:#fee2e2; }
        .feat-card h3 {
            font-size:.97rem; font-weight:700;
            color:var(--text); margin-bottom:5px;
        }
        .feat-card p {
            font-size:.85rem; color:var(--muted); line-height:1.6;
        }

        /* ── DEMO SECTION ── */
        .demo-section {
            background:var(--surf);
            border-radius:var(--r-lg);
            padding:48px 44px;
            box-shadow:0 20px 56px rgba(15,23,42,.10);
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:48px; align-items:center;
        }
        .demo-points {
            list-style:none; display:flex; flex-direction:column; gap:12px;
            margin-top:16px;
        }
        .demo-points li {
            display:flex; align-items:flex-start; gap:10px;
            font-size:.9rem; color:var(--text); line-height:1.5;
        }
        .demo-points .num {
            flex-shrink:0; width:24px; height:24px; border-radius:50%;
            background:var(--grad); color:#fff;
            font-size:.75rem; font-weight:700;
            display:flex; align-items:center; justify-content:center;
            margin-top:1px;
        }
        .demo-card {
            background:#fff;
            border-radius:var(--r-md);
            border:1px solid var(--border);
            box-shadow:0 16px 40px rgba(15,23,42,.14);
            padding:22px;
            position:relative;
        }
        .demo-card-hdr {
            display:flex; justify-content:space-between; align-items:center;
            margin-bottom:12px;
        }
        .demo-card-lbl {
            font-size:.75rem; font-weight:700; color:var(--muted);
            text-transform:uppercase; letter-spacing:.07em;
        }
        .badge-happy {
            background:#dcfce7; color:#16a34a;
            border-radius:999px; padding:3px 12px;
            font-size:.78rem; font-weight:700;
        }
        .demo-note {
            background:#f8fafc; border:1px solid var(--border);
            border-radius:12px; padding:11px 13px;
            font-size:.88rem; color:#374151; line-height:1.55;
            margin-bottom:14px;
        }
        .demo-result {
            display:flex; align-items:center; gap:12px;
            padding:13px; border-radius:14px;
            background:linear-gradient(135deg,#ede9fe,#dbeafe);
            margin-bottom:12px;
        }
        .demo-result-emoji { font-size:2rem; line-height:1; }
        .demo-result-text strong { display:block; font-size:.95rem; color:var(--text); }
        .demo-result-text span   { font-size:.8rem; color:var(--muted); }
        .bar-track { height:7px; border-radius:999px; background:#e2e8f0; overflow:hidden; }
        .bar-fill  { height:100%; border-radius:999px; background:var(--grad); width:78%; }
        .bar-labels {
            display:flex; justify-content:space-between;
            font-size:.72rem; color:var(--muted); margin-top:5px;
        }

        /* ── STEPS — тъмен фон ── */
        .steps-section {
            background:linear-gradient(135deg,#1e3a8a 0%,#4f46e5 100%);
            border-radius:var(--r-lg);
            padding:48px 44px;
            box-shadow:0 20px 56px rgba(15,23,42,.22);
        }
        .steps-section .section-lbl { background:rgba(255,255,255,.15); color:#fff; }
        .steps-section .section-ttl { color:#fff; }
        .steps-section .section-sub { color:rgba(255,255,255,.72); }

        .steps-grid {
            display:grid; grid-template-columns:repeat(3,1fr); gap:18px;
            position:relative;
        }
        .steps-grid::before {
            content:''; position:absolute;
            top:28px; left:calc(16.66% + 12px); right:calc(16.66% + 12px);
            height:2px; background:rgba(255,255,255,.18);
        }
        .step-card {
            background:rgba(255,255,255,.1);
            border:1px solid rgba(255,255,255,.14);
            border-radius:var(--r-md);
            padding:24px 20px; text-align:center;
            position:relative; z-index:1;
            transition:background .2s, transform .2s;
        }
        .step-card:hover { background:rgba(255,255,255,.17); transform:translateY(-3px); }
        .step-num {
            width:46px; height:46px; border-radius:50%;
            background:#fff; color:var(--blue);
            font-weight:700; font-size:1.05rem;
            display:flex; align-items:center; justify-content:center;
            margin:0 auto 10px;
            box-shadow:0 4px 12px rgba(0,0,0,.14);
        }
        .step-ico { font-size:1.6rem; margin-bottom:8px; }
        .step-card h3 { font-size:.97rem; font-weight:700; color:#fff; margin-bottom:6px; }
        .step-card p  { font-size:.84rem; color:rgba(255,255,255,.72); line-height:1.5; }

        /* ── CTA BOTTOM ── */
        .cta-bottom {
            background:var(--surf);
            border-radius:var(--r-lg);
            padding:48px 44px;
            box-shadow:0 20px 56px rgba(15,23,42,.10);
        }
        .cta-grid {
            display:grid; grid-template-columns:1fr 1fr; gap:18px;
            margin-top:28px;
        }
        .cta-bottom-card {
            background:var(--card); border:1.5px solid var(--border);
            border-radius:var(--r-md); padding:28px 24px;
            transition:border-color .2s, box-shadow .2s, transform .2s;
        }
        .cta-bottom-card:hover {
            border-color:var(--blue);
            box-shadow:0 8px 24px rgba(37,99,235,.10);
            transform:translateY(-2px);
        }
        .cta-ico {
            width:46px; height:46px; border-radius:13px;
            background:var(--grad);
            display:flex; align-items:center; justify-content:center;
            font-size:1.3rem; margin-bottom:12px;
        }
        .cta-bottom-card h3 { font-size:1.02rem; font-weight:700; color:var(--text); margin-bottom:5px; }
        .cta-bottom-card p  { font-size:.88rem; color:var(--muted); margin-bottom:16px; line-height:1.55; }

        /* ── FORM SECTION ── (за логнати) ── */
        .form-section {
            background:var(--surf); border-radius:var(--r-lg);
            padding:48px 44px;
            box-shadow:0 20px 56px rgba(15,23,42,.10);
        }
        .form-inner {
            display:grid; grid-template-columns:1fr 1.6fr;
            gap:36px; align-items:start; margin-top:28px;
        }
        .form-info {
            background:linear-gradient(160deg,#eff6ff,#f5f3ff);
            border-radius:var(--r-md); padding:22px;
            border:1px solid #e0e7ff;
        }
        .dark .form-info { background:linear-gradient(160deg,#162032,#1e1040); border-color:#1e293b; }
        .form-info h3 { font-size:1rem; font-weight:700; color:var(--text); margin-bottom:9px; }
        .form-info p  { font-size:.87rem; color:var(--muted); line-height:1.6; margin-bottom:14px; }
        .form-tips { list-style:none; display:flex; flex-direction:column; gap:9px; }
        .form-tips li { display:flex; align-items:flex-start; gap:7px; font-size:.84rem; color:var(--text); }
        .tip-ico { font-size:.95rem; flex-shrink:0; margin-top:1px; }
        .form-fields { display:flex; flex-direction:column; gap:14px; }
        .form-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .field-group { display:flex; flex-direction:column; gap:5px; }
        .field-group label { font-size:.84rem; font-weight:600; color:var(--text); }
        .field-group input,
        .field-group select,
        .field-group textarea {
            border-radius:12px; border:1.5px solid var(--border);
            padding:10px 13px; font-family:inherit; font-size:.93rem;
            background:var(--card); color:var(--text);
            transition:border-color .15s, box-shadow .15s;
        }
        .field-group input:focus,
        .field-group select:focus,
        .field-group textarea:focus {
            outline:none; border-color:var(--blue);
            box-shadow:0 0 0 3px rgba(37,99,235,.12);
            background:#fff;
        }
        .dark .field-group input:focus,
        .dark .field-group select:focus,
        .dark .field-group textarea:focus { background:#0b1120; }
        .field-group textarea { resize:vertical; min-height:105px; }
        .submit-row {
            display:flex; align-items:center; justify-content:space-between;
            flex-wrap:wrap; gap:10px;
        }
        .submit-hint { font-size:.8rem; color:#9ca3af; }

        /* ── FOOTER ── */
        .main-footer {
            text-align:center; font-size:.83rem; color:var(--muted);
            padding:20px 0 4px;
        }

        /* ── RESPONSIVE ── */
        @media (max-width:980px) {
            .hero-section,
            .demo-section,
            .form-inner,
            .cta-grid { grid-template-columns:1fr; }
            .hero-right { display:none; }
            .hero-left { padding:32px 24px; }
            .feat-grid { grid-template-columns:1fr 1fr; }
            .steps-grid { grid-template-columns:1fr; }
            .steps-grid::before { display:none; }
            .features-section,
            .demo-section,
            .steps-section,
            .cta-bottom,
            .form-section { padding:32px 22px; }
            .form-row-2 { grid-template-columns:1fr; }
        }
        @media (max-width:620px) {
            .feat-grid { grid-template-columns:1fr; }
            .hero-title { font-size:2rem; }
        }

        /* ── LOGGED-IN CTA SECTION ── */
        .logged-cta-section {
            background: var(--surf);
            border-radius: var(--r-lg);
            padding: 52px 48px;
            box-shadow: 0 20px 56px rgba(15,23,42,0.12);
            position: relative;
            overflow: hidden;
        }
        .logged-cta-section::before {
            content: '';
            position: absolute; inset: 0;
            background:
                radial-gradient(ellipse at 0% 100%, rgba(37,99,235,0.06), transparent 55%),
                radial-gradient(ellipse at 100% 0%, rgba(124,58,237,0.06), transparent 55%);
            pointer-events: none;
        }
        .logged-cta-inner {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 48px;
            align-items: center;
            position: relative; z-index: 1;
        }
        .logged-cta-text .section-ttl span {
            background: var(--grad);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .logged-cta-text .section-sub { margin-bottom: 24px; }
        .logged-cta-actions {
            display: flex; gap: 12px; flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .logged-cta-links {
            display: flex; flex-direction: column; gap: 8px;
        }
        .logged-cta-links a {
            font-size: .88rem; font-weight: 500;
            color: var(--muted);
            text-decoration: none;
            display: flex; align-items: center; gap: 6px;
            transition: color .15s;
        }
        .logged-cta-links a:hover { color: var(--blue); }

        /* Дясна колона — мини карти */
        .logged-cta-visual {
            display: flex; flex-direction: column; gap: 12px;
        }
        .lcv-card {
            background: var(--card);
            border: 1.5px solid var(--border);
            border-radius: var(--r-md);
            padding: 16px 18px;
            display: flex; align-items: flex-start; gap: 14px;
            transition: border-color .2s, transform .2s;
        }
        .lcv-card:hover { border-color: #bfdbfe; transform: translateX(3px); }
        .lcv-icon {
            font-size: 1.5rem; flex-shrink: 0;
            width: 44px; height: 44px;
            border-radius: 12px; background: #eff6ff;
            display: flex; align-items: center; justify-content: center;
        }
        .lcv-card h3 { font-size: .92rem; font-weight: 700; color: var(--text); margin-bottom: 3px; }
        .lcv-card p  { font-size: .82rem; color: var(--muted); line-height: 1.5; }

        /* Dark mode */
        .dark .logged-cta-section { background: rgba(15,23,42,0.97); box-shadow: 0 20px 56px rgba(0,0,0,.45); }
        .dark .lcv-card { background: #1e293b; border-color: #334155; }
        .dark .lcv-card:hover { border-color: #3b82f6; }
        .dark .lcv-icon { background: #1e3a5f; }
        .dark .lcv-card h3 { color: #f1f5f9; }
        .dark .logged-cta-links a { color: #64748b; }
        .dark .logged-cta-links a:hover { color: #60a5fa; }

        @media (max-width: 860px) {
            .logged-cta-inner { grid-template-columns: 1fr; gap: 28px; }
            .logged-cta-section { padding: 32px 22px; }
        }

    </style>
</head>
<body>
<?php include 'emoji_layer.php'; ?>
<div class="page-wrapper" id="root">

    <!-- HEADER -->
    <header class="main-header">
        <div class="logo">
            <img src="images/favicon.png" alt="MindTrack" style="width:28px;height:28px;border-radius:8px;">
            <span class="logo-text">MindTrack</span>
        </div>
        <nav class="main-nav">
            <a href="index.php" class="active">Начало</a>
            <a href="view_entries.php">История</a>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="dashboard.php">Табло</a>
                <a href="add_entry.php">✍️ Нов запис</a>
                <a href="habits.php">🎯 Навици</a>
                <span class="nav-user">Здравей, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="logout.php">Изход</a>
            <?php else: ?>
                <a href="login.php">Вход</a>
                <a href="register.php">Регистрация</a>
            <?php endif; ?>
            <button class="dark-toggle" id="darkToggle" title="Смени тема">🌙</button>
        </nav>
    </header>

    <main class="main-content">

        <!-- ══════════ 1. HERO ══════════ -->
        <section class="hero-section">
            <!-- Лява — текст -->
            <div class="hero-left">
                <span class="hero-badge">🧠 Ментално здраве · Дневник</span>
                <h1 class="hero-title">
                    Твоят личен<br>
                    <span>дневник на настроението</span>
                </h1>
                <p class="hero-desc">
                    Записвай как се чувстваш всеки ден. MindTrack анализира текста ти
                    с лексикален алгоритъм и те помага да разбереш емоционалните си модели.
                </p>
                <div class="hero-pills">
                    <span class="hero-pill">✍️ Дневни записи</span>
                    <span class="hero-pill">🧠 Семантичен анализ</span>
                    <span class="hero-pill">📊 Графики</span>
                    <span class="hero-pill">🎯 Навици</span>
                    <span class="hero-pill">📱 PWA офлайн</span>
                </div>
                <div class="hero-actions">
                    <?php if (empty($_SESSION['user_id'])): ?>
                        <a href="register.php" class="primary-btn">Започни безплатно →</a>
                        <a href="login.php" class="secondary-btn">Вход</a>
                    <?php else: ?>
                        <a href="#form-section" class="primary-btn">Нов запис →</a>
                        <a href="view_entries.php" class="secondary-btn">Историята ми</a>
                    <?php endif; ?>
                </div>
                <div class="hero-trust">
                    <span class="hero-trust-item"><span class="dot"></span>Данните са само твои</span>
                    <span class="hero-trust-item"><span class="dot"></span>Без реклами</span>
                    <span class="hero-trust-item"><span class="dot"></span>Безплатно</span>
                </div>
            </div>

            <!-- Дясна — снимка -->
            <div class="hero-right">
                <img src="images/hero.jpg" alt="MindTrack дневник">
                <div class="img-badge img-badge-bottom">😊 Анализирано: <strong>Щастлив</strong></div>
                <div class="img-badge img-badge-top">🔄 Офлайн sync</div>
            </div>
        </section>

        <!-- ══════════ 2. FEATURES ══════════ -->
        <section class="features-section">
            <div class="s-center">
                <span class="section-lbl">Функции</span>
                <h2 class="section-ttl">Всичко, от което се нуждаеш</h2>
                <p class="section-sub">
                    Дневник, анализ на настроението, проследяване на навици и красиви графики — в едно приложение.
                </p>
            </div>
            <div class="feat-grid">
                <div class="feat-card">
                    <div class="feat-ico ico-b">📓</div>
                    <h3>Дневник на емоциите</h3>
                    <p>Дата, настроение и бележка — за всеки ден. Лесно за писане, лесно за търсене.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-ico ico-p">🧠</div>
                    <h3>Семантичен анализ</h3>
                    <p>Алгоритъмът изчислява Sentiment Score и определя категория на настроението автоматично.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-ico ico-g">📊</div>
                    <h3>Графики & тенденции</h3>
                    <p>Линейни и кръгови графики показват как се развива благосъстоянието ти с времето.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-ico ico-g">🎯</div>
                    <h3>Проследяване на навици</h3>
                    <p>Добавяй навици, отбелязвай ги ежедневно и виж как корелират с настроението ти.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-ico ico-b">💡</div>
                    <h3>Персонализирани съвети</h3>
                    <p>Всяка категория настроение идва с конкретен, насочващ съвет специално за теб.</p>
                </div>
                <div class="feat-card">
                    <div class="feat-ico ico-a">📱</div>
                    <h3>PWA — работи офлайн</h3>
                    <p>Инсталирай на телефона и записвай дори без интернет. Данните се синхронизират автоматично.</p>
                </div>
            </div>
        </section>

        <!-- ══════════ 3. DEMO ══════════ -->
        <section class="demo-section">
            <div class="demo-text">
                <span class="section-lbl">Как работи анализът</span>
                <h2 class="section-ttl">От бележка до прогноза за секунди</h2>
                <p class="section-sub">
                    Текстът се токенизира, сравнява се с речник от думи с тегла и се изчислява Sentiment Score — без изкуствен интелект, само лексикален алгоритъм.
                </p>
                <ul class="demo-points">
                    <li><span class="num">1</span>Текстът се разбива на думи и се пречиства от пунктуация.</li>
                    <li><span class="num">2</span>Всяка дума се сравнява с речник на позитивни/негативни тегла, вкл. усилватели.</li>
                    <li><span class="num">3</span>Изчислява се Sentiment Score от −100 до +100.</li>
                    <li><span class="num">4</span>Категория (щастлив/неутрален/тъжен/стресиран) + персонален съвет.</li>
                </ul>
            </div>
            <div class="demo-mockup">
                <div class="demo-card">
                    <div class="demo-card-hdr">
                        <span class="demo-card-lbl">Пример за запис</span>
                        <span class="badge-happy">😊 Щастлив</span>
                    </div>
                    <div class="demo-note">
                        „Днес приключих важен проект и се разходих с приятели. Чувствам се спокоен и щастлив."
                    </div>
                    <div class="demo-result">
                        <div class="demo-result-emoji">😊</div>
                        <div class="demo-result-text">
                            <strong>Sentiment Score: +78</strong>
                            <span>Увереност 92% · Запази тази енергия!</span>
                        </div>
                    </div>
                    <div style="margin-top:14px;">
                        <div class="bar-track"><div class="bar-fill"></div></div>
                        <div class="bar-labels"><span>−100 Стресиран</span><span>+100 Щастлив</span></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════ 4. STEPS — тъмен ══════════ -->
        <section class="steps-section">
            <div class="s-center">
                <span class="section-lbl">Как се започва</span>
                <h2 class="section-ttl">Три стъпки до по-добро себепознание</h2>
                <p class="section-sub">Без сложна настройка — готов за под минута.</p>
            </div>
            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-num">1</div>
                    <div class="step-ico">🔐</div>
                    <h3>Регистрираш се</h3>
                    <p>Акаунт с имейл и парола. Записите са криптирани и само твои.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">2</div>
                    <div class="step-ico">✍️</div>
                    <h3>Записваш деня</h3>
                    <p>Избираш настроение, пишеш бележка. Анализът се прави автоматично.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">3</div>
                    <div class="step-ico">📈</div>
                    <h3>Следиш тенденциите</h3>
                    <p>Графики и корелации с навиците ти — виж какво влияе на настроението.</p>
                </div>
            </div>
        </section>

        <!-- ══════════ 5. ФОРМА / CTA ══════════ -->
        <?php if (empty($_SESSION['user_id'])): ?>
        <section class="cta-bottom" id="form-section">
            <div class="s-center">
                <span class="section-lbl">Започни сега</span>
                <h2 class="section-ttl">Присъедини се към MindTrack</h2>
                <p class="section-sub">Безплатно, без инсталация, без реклами.</p>
            </div>
            <div class="cta-grid">
                <div class="cta-bottom-card">
                    <div class="cta-ico">🚀</div>
                    <h3>Нов в MindTrack?</h3>
                    <p>Регистрирай се и започни своя дневник на настроението.</p>
                    <a href="register.php" class="primary-btn">Регистрация →</a>
                </div>
                <div class="cta-bottom-card">
                    <div class="cta-ico">👋</div>
                    <h3>Вече имаш профил?</h3>
                    <p>Влез и продължи да записваш. Историята те чака.</p>
                    <a href="login.php" class="secondary-btn">Вход →</a>
                </div>
            </div>
        </section>

        <?php else: ?>
        <section class="logged-cta-section" id="form-section">
            <div class="logged-cta-inner">
                <!-- Лява — текст и действия -->
                <div class="logged-cta-text">
                    <span class="section-lbl">Добре дошъл обратно 👋</span>
                    <h2 class="section-ttl">Готов ли си за<br><span>записа на деня?</span></h2>
                    <p class="section-sub">Отдели 2 минути за себе си. Малките записки изграждат голяма картина за твоето благосъстояние.</p>
                    <div class="logged-cta-actions">
                        <a href="add_entry.php" class="primary-btn">✍️ Нов запис →</a>
                        <a href="view_entries.php" class="secondary-btn">📖 Историята ми</a>
                    </div>
                    <div class="logged-cta-links">
                        <a href="habits.php">🎯 Отбележи навиците си за днес</a>
                        <a href="dashboard.php">📊 Виж таблото си</a>
                    </div>
                </div>
                <!-- Дясна — мини статистика / насърчение -->
                <div class="logged-cta-visual">
                    <div class="lcv-card">
                        <div class="lcv-icon">🧠</div>
                        <h3>Семантичен анализ</h3>
                        <p>Всяка бележка се анализира автоматично — получаваш Sentiment Score и персонален съвет.</p>
                    </div>
                    <div class="lcv-card">
                        <div class="lcv-icon">📈</div>
                        <h3>Проследявай тенденциите</h3>
                        <p>Виж как се развива настроението ти с времето в табло с графики.</p>
                    </div>
                    <div class="lcv-card">
                        <div class="lcv-icon">🎯</div>
                        <h3>Навици & настроение</h3>
                        <p>Открий кои навици корелират с по-доброто ти настроение.</p>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </main>

    <footer class="main-footer">
        MindTrack &copy; 2026 — малки записки, голяма грижа към себе си 💙
    </footer>
</div>

<script src="script.js"></script>
<script>
    // Дата по подразбиране
    const di = document.getElementById('entryDate');
    if (di) di.value = new Date().toISOString().slice(0,10);

    // Dark mode
    const btn  = document.getElementById('darkToggle');
    const root = document.getElementById('root');

    function applyDark(on) {
        document.documentElement.classList.toggle('dark', on);
        root.classList.toggle('dark', on);
        if (btn) btn.textContent = on ? '☀️' : '🌙';
        localStorage.setItem('mt-dark', on ? '1' : '0');
    }

    const saved = localStorage.getItem('mt-dark');
    const sys   = window.matchMedia('(prefers-color-scheme: dark)').matches;
    applyDark(saved === '1' || (saved === null && sys));

    if (btn) btn.addEventListener('click', () =>
        applyDark(!document.documentElement.classList.contains('dark'))
    );
</script>
</body>
</html>