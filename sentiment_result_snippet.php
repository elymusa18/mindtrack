<?php
// =====================================================
// Добави този блок в началото на <main> в view_entries.php
// СЛЕД: require_once 'config.php';
// =====================================================

// Показваме резултата от последния анализ (ако има)
if (!empty($_SESSION['sentiment_result'])):
    $sr = $_SESSION['sentiment_result'];
    unset($_SESSION['sentiment_result']); // изчистваме след показване

    // Цвят по настроение
    $colors = [
        'happy'    => ['bg' => '#d1fae5', 'border' => '#34d399', 'text' => '#065f46'],
        'neutral'  => ['bg' => '#ede9fe', 'border' => '#a78bfa', 'text' => '#4c1d95'],
        'sad'      => ['bg' => '#dbeafe', 'border' => '#60a5fa', 'text' => '#1e3a8a'],
        'stressed' => ['bg' => '#fee2e2', 'border' => '#f87171', 'text' => '#7f1d1d'],
    ];
    $c = $colors[$sr['label']] ?? $colors['neutral'];

    $labelsBg = [
        'happy'    => 'Щастлив',
        'neutral'  => 'Неутрален',
        'sad'      => 'Тъжен',
        'stressed' => 'Стресиран',
    ];
    $labelBg = $labelsBg[$sr['label']] ?? 'Неутрален';
?>
<div class="sentiment-result-card" style="
    background: <?= $c['bg'] ?>;
    border-left: 4px solid <?= $c['border'] ?>;
    color: <?= $c['text'] ?>;
    border-radius: 14px;
    padding: 16px 20px;
    margin-bottom: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
">
    <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
        <span style="font-size:2rem;"><?= $sr['emoji'] ?></span>
        <div>
            <strong style="font-size:1.05rem;">
                Анализ на бележката: <?= $labelBg ?> 
            </strong>
            <div style="font-size:0.85rem; margin-top:2px; opacity:0.8;">
                Sentiment Score: <strong><?= $sr['normalized_score'] ?>/100</strong>
                &nbsp;|&nbsp; Увереност: <strong><?= $sr['confidence'] ?>%</strong>
                &nbsp;|&nbsp; Открити думи: <strong><?= count($sr['matched_words']) ?></strong>
            </div>
        </div>
    </div>

    <p style="font-size:0.95rem; margin:6px 0 10px;">
        💬 <?= htmlspecialchars($sr['advice']) ?>
    </p>

    <?php if (!empty($sr['matched_words'])): ?>
    <div style="font-size:0.82rem; opacity:0.75;">
        <strong>Ключови думи:</strong>
        <?php foreach ($sr['matched_words'] as $w): ?>
            <span style="
                display:inline-block;
                background: <?= $c['border'] ?>;
                color: #fff;
                border-radius: 999px;
                padding: 2px 10px;
                margin: 2px;
                font-size:0.8rem;
            ">
                <?= htmlspecialchars($w['word']) ?>
                (<?= $w['weight'] > 0 ? '+' : '' ?><?= $w['weight'] ?>)
            </span>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
