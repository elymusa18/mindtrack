<?php
require_once 'config.php';
require_once 'csrf.php';

// ако вече е логнат – директно към началната
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Невалидна заявка. Опитай отново.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = "Моля, попълни имейл и парола.";
        } else {
            $stmt = $pdo->prepare("SELECT id, name, password_hash FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Грешен имейл или парола.';
            }
        }
    } // end csrf else
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход – MindTrack</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="images/favicon.png">
    <script src="darkmode.js"></script>
    <style>
        .auth-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: radial-gradient(circle at top, #c4e4ff, #eef2ff);
        }

        /* Лява колона — декоративна */
        .auth-left {
            background: linear-gradient(145deg, #1e1b4b 0%, #2563eb 50%, #7c3aed 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 48px;
            position: relative;
            overflow: hidden;
        }

        .auth-left::before {
            content: "";
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            top: -100px;
            right: -100px;
        }

        .auth-left::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            bottom: -80px;
            left: -80px;
        }

        .auth-left-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: #fff;
        }

        .auth-brand {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .auth-tagline {
            font-size: 1rem;
            opacity: 0.8;
            margin-bottom: 48px;
            line-height: 1.6;
        }

        .auth-features {
            display: flex;
            flex-direction: column;
            gap: 16px;
            text-align: left;
        }

        .auth-feature {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255,255,255,0.1);
            border-radius: 14px;
            padding: 12px 16px;
            backdrop-filter: blur(4px);
        }

        .auth-feature-icon { font-size: 1.4rem; flex-shrink: 0; }

        .auth-feature-text {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.9);
            line-height: 1.4;
        }

        .auth-feature-text strong {
            display: block;
            font-weight: 600;
            color: #fff;
        }

        /* Дясна колона — форма */
        .auth-right {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px 56px;
            background: rgba(255,255,255,0.97);
        }

        .auth-right-header {
            margin-bottom: 32px;
        }

        .auth-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 28px;
            text-decoration: none;
            transition: color 0.15s;
        }

        .auth-back:hover {
            color: #2563eb;
            text-decoration: none;
        }

        .auth-right-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }

        .auth-right-header p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .auth-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .auth-field label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
        }

        .auth-field input {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 12px 16px;
            font-family: inherit;
            font-size: 0.95rem;
            background: #f8fafc;
            transition: border-color 0.15s, box-shadow 0.15s;
            width: 100%;
            margin-top: 0;
        }

        .auth-field input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.10);
            background: #fff;
        }

        .auth-submit {
            margin-top: 8px;
        }

        .auth-submit .primary-btn {
            width: 100%;
            padding: 13px;
            font-size: 1rem;
            border-radius: 14px;
        }

        .auth-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.9rem;
            color: #6b7280;
        }

        .auth-footer a { color: #2563eb; font-weight: 600; }

        /* Dark mode */
        html.dark .auth-right {
            background: rgba(15,23,42,0.95);
        }

        html.dark .auth-right-header h1 { color: #e2e8f0; }
        html.dark .auth-right-header p  { color: #64748b; }
        html.dark .auth-back { color: #64748b; }
        html.dark .auth-field label { color: #cbd5e1; }
        html.dark .auth-field input {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        html.dark .auth-field input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
            background: #1e293b;
        }
        html.dark .auth-footer { color: #64748b; }

        html.dark .auth-page {
            background: radial-gradient(circle at top, #0f172a, #1e1b4b);
        }

        html.dark .auth-right {
            background: #0f172a !important;
            border-left: 1px solid rgba(99,102,241,0.15);
        }

        html.dark .auth-right-header h1 { color: #e2e8f0 !important; }
        html.dark .auth-right-header p  { color: #64748b !important; }
        html.dark .auth-back { color: #64748b !important; }
        html.dark .auth-footer { color: #64748b !important; }
        html.dark .auth-footer a { color: #818cf8 !important; }

        /* Dark mode toggle в ъгъла */
        .auth-dark-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 100;
        }

        @media (max-width: 768px) {
            .auth-page { grid-template-columns: 1fr; }
            .auth-left { display: none; }
            .auth-right { padding: 40px 28px; }
        }
    </style>
</head>
<body>
<?php include 'emoji_layer.php'; ?>

<div class="auth-dark-toggle">
    <button class="dark-toggle" id="darkToggleBtn" title="Превключи тема">
        <span id="darkToggleIcon">🌙</span>
    </button>
</div>

<div class="auth-page">
    <!-- Лява колона -->
    <div class="auth-left">
        <div class="auth-left-content">
            <div class="auth-brand">🧠 MindTrack</div>
            <p class="auth-tagline">Твоят личен дневник на настроението.<br>Записвай, анализирай, разбирай себе си.</p>

            <div class="auth-features">
                <div class="auth-feature">
                    <span class="auth-feature-icon">🧠</span>
                    <div class="auth-feature-text">
                        <strong>AI Семантичен анализ</strong>
                        Автоматично разчита емоциите в бележките ти
                    </div>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon">📊</span>
                    <div class="auth-feature-text">
                        <strong>Графики & статистики</strong>
                        Виж тренда на настроението си
                    </div>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon">🏃</span>
                    <div class="auth-feature-text">
                        <strong>Навици & корелация</strong>
                        Открий как навиците влияят на настроението
                    </div>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon">📱</span>
                    <div class="auth-feature-text">
                        <strong>Работи офлайн</strong>
                        Инсталируемо PWA приложение
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Дясна колона -->
    <div class="auth-right">
        <a href="index.php" class="auth-back">← Към началото</a>

        <div class="auth-right-header">
            <h1>Добре дошъл! 👋</h1>
            <p>Влез в своя дневник на настроението.</p>
        </div>

        <?php if ($error): ?>
            <div style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;color:#dc2626;border-radius:12px;padding:12px 16px;font-size:0.9rem;margin-bottom:16px;">
                ⚠️ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="auth-form">
            <?php echo csrf_field(); ?>
            <div class="auth-field">
                <label for="email">📧 Имейл адрес</label>
                <input type="email" name="email" id="email"
                       placeholder="твоят@имейл.com"
                       value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="auth-field">
                <label for="password">🔒 Парола</label>
                <input type="password" name="password" id="password"
                       placeholder="••••••••" required>
            </div>
            <div class="auth-submit">
                <button type="submit" class="primary-btn">Влез в акаунта →</button>
            </div>
        </form>

        <p class="auth-footer">
            Нямаш акаунт? <a href="register.php">Регистрирай се безплатно</a>
        </p>
    </div>
</div>

</body>
</html>
