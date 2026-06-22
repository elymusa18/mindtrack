<?php
require_once 'config.php';
require_once 'csrf.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$name   = '';
$email  = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Невалидна заявка. Опитай отново.';
    } else {
        $name             = trim($_POST['name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (!preg_match('/^[A-Za-zА-Яа-я ]{2,}$/u', $name)) {
            $errors[] = "Името трябва да съдържа само букви и да е поне 2 символа.";
        }

        if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/u', $email)) {
            $errors[] = "Имейлът е в грешен формат.";
        }

        if (!preg_match('/^(?=.*[A-Za-zА-Яа-я])(?=.*\d).{6,}$/u', $password)) {
            $errors[] = "Паролата трябва да е поне 6 символа и да съдържа букви и цифри.";
        }

        if ($password !== $password_confirm) {
            $errors[] = "Паролите не съвпадат.";
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "Този имейл вече е регистриран.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password_hash)
                     VALUES (:name, :email, :password_hash)"
                );
                $stmt->execute([
                    ':name'          => $name,
                    ':email'         => $email,
                    ':password_hash' => $hash,
                ]);
                $_SESSION['user_id']   = $pdo->lastInsertId();
                $_SESSION['user_name'] = $name;
                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация – MindTrack</title>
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
        .auth-left {
            background: linear-gradient(145deg, #065f46 0%, #0d9488 50%, #0891b2 100%);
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
            width: 400px; height: 400px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            top: -100px; right: -100px;
        }
        .auth-left::after {
            content: "";
            position: absolute;
            width: 300px; height: 300px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            bottom: -80px; left: -80px;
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
            opacity: 0.85;
            margin-bottom: 40px;
            line-height: 1.6;
        }
        .auth-steps {
            display: flex;
            flex-direction: column;
            gap: 14px;
            text-align: left;
        }
        .auth-step {
            display: flex;
            align-items: center;
            gap: 14px;
            background: rgba(255,255,255,0.1);
            border-radius: 14px;
            padding: 12px 16px;
        }
        .auth-step-num {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: rgba(255,255,255,0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .auth-step-text {
            font-size: 0.88rem;
            color: rgba(255,255,255,0.9);
            line-height: 1.4;
        }
        .auth-step-text strong {
            display: block;
            color: #fff;
            font-weight: 600;
        }
        .auth-right {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 48px 56px;
            background: rgba(255,255,255,0.97);
            overflow-y: auto;
        }
        .auth-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 24px;
            text-decoration: none;
            transition: color 0.15s;
        }
        .auth-back:hover { color: #2563eb; text-decoration: none; }
        .auth-right-header { margin-bottom: 28px; }
        .auth-right-header h1 {
            font-size: 1.7rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .auth-right-header p { color: #6b7280; font-size: 0.95rem; }
        .auth-form { display: flex; flex-direction: column; gap: 16px; }
        .auth-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .auth-field { display: flex; flex-direction: column; gap: 5px; }
        .auth-field label { font-size: 0.875rem; font-weight: 600; color: #374151; }
        .auth-field input {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 11px 14px;
            font-family: inherit;
            font-size: 0.95rem;
            background: #f8fafc;
            transition: border-color 0.15s, box-shadow 0.15s;
            width: 100%;
            margin-top: 0;
        }
        .auth-field input:focus {
            outline: none;
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(13,148,136,0.10);
            background: #fff;
        }
        .auth-submit { margin-top: 6px; }
        .auth-submit .primary-btn {
            width: 100%;
            padding: 13px;
            font-size: 1rem;
            border-radius: 14px;
            background: linear-gradient(135deg, #0d9488, #0891b2);
        }
        .auth-footer {
            margin-top: 18px;
            text-align: center;
            font-size: 0.9rem;
            color: #6b7280;
        }
        .auth-footer a { color: #0d9488; font-weight: 600; }
        .auth-dark-toggle { position: fixed; top: 20px; right: 20px; z-index: 100; }

        /* Dark mode */
        html.dark .auth-right { background: rgba(15,23,42,0.95); }
        html.dark .auth-right-header h1 { color: #e2e8f0; }
        html.dark .auth-right-header p { color: #64748b; }
        html.dark .auth-back { color: #64748b; }
        html.dark .auth-field label { color: #cbd5e1; }
        html.dark .auth-field input {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }
        html.dark .auth-field input:focus {
            border-color: #0d9488;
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
        html.dark .auth-footer a { color: #14b8a6 !important; }

        @media (max-width: 768px) {
            .auth-page { grid-template-columns: 1fr; }
            .auth-left { display: none; }
            .auth-right { padding: 40px 24px; }
            .auth-row { grid-template-columns: 1fr; }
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
            <p class="auth-tagline">Започни да следиш настроението си.<br>Безплатно. За под минута.</p>
            <div class="auth-steps">
                <div class="auth-step">
                    <div class="auth-step-num">1</div>
                    <div class="auth-step-text">
                        <strong>Регистрирай се</strong>
                        Само имейл и парола — готово
                    </div>
                </div>
                <div class="auth-step">
                    <div class="auth-step-num">2</div>
                    <div class="auth-step-text">
                        <strong>Записвай настроението си</strong>
                        Кратка бележка всеки ден
                    </div>
                </div>
                <div class="auth-step">
                    <div class="auth-step-num">3</div>
                    <div class="auth-step-text">
                        <strong>Виж анализа</strong>
                        AI разчита емоциите ти автоматично
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Дясна колона -->
    <div class="auth-right">
        <a href="index.php" class="auth-back">← Към началото</a>

        <div class="auth-right-header">
            <h1>Създай акаунт 🚀</h1>
            <p>Безплатно завинаги. Без кредитна карта.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div style="background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;color:#dc2626;border-radius:12px;padding:12px 16px;font-size:0.88rem;margin-bottom:16px;">
                <?php foreach ($errors as $err): ?>
                    <div>⚠️ <?php echo htmlspecialchars($err); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="register.php" class="auth-form">
            <?php echo csrf_field(); ?>
            <div class="auth-field">
                <label for="regName">👤 Твоето име</label>
                <input type="text" name="name" id="regName"
                       placeholder="Иван Иванов"
                       value="<?php echo htmlspecialchars($name); ?>" required>
            </div>
            <div class="auth-field">
                <label for="regEmail">📧 Имейл адрес</label>
                <input type="email" name="email" id="regEmail"
                       placeholder="твоят@имейл.com"
                       value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="auth-row">
                <div class="auth-field">
                    <label for="regPassword">🔒 Парола</label>
                    <input type="password" name="password" id="regPassword"
                           placeholder="мин. 6 символа" required>
                </div>
                <div class="auth-field">
                    <label for="regPasswordConfirm">🔒 Повтори</label>
                    <input type="password" name="password_confirm" id="regPasswordConfirm"
                           placeholder="••••••••" required>
                </div>
            </div>
            <div class="auth-submit">
                <button type="submit" class="primary-btn">Регистрирай се безплатно →</button>
            </div>
            <p id="registerError" class="error"></p>
        </form>

        <p class="auth-footer">
            Вече имаш акаунт? <a href="login.php">Влез тук</a>
        </p>
    </div>
</div>

<script src="script.js"></script>o

</body>
</html>
