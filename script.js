// ==========================
// 0) Регистрация на Service Worker (PWA)
// ==========================
if ("serviceWorker" in navigator) {
  window.addEventListener("load", () => {
    navigator.serviceWorker
      .register("/mindtrack/sw.js")
      .then(reg => console.log("[SW] Регистриран успешно. Scope:", reg.scope))
      .catch(err => console.error("[SW] Грешка при регистрация:", err));
  });
}

// =========================
// 1) Валидация на формата (index.php)
// =========================
const form = document.getElementById('moodForm');
const moodSelect = document.getElementById('mood');
const noteTextarea = document.getElementById('note');
const errorMessage = document.getElementById('errorMessage');

if (form && moodSelect && noteTextarea) {
    form.addEventListener('submit', function (e) {
        if (!errorMessage) return;

        errorMessage.textContent = '';

        const mood = moodSelect.value.trim();
        const note = noteTextarea.value.trim();

        // Регекс:
        // - поне 10 символа
        // - поне една буква (кирилица или латиница)
        const noteRegex = /^(?=.*[A-Za-zА-Яа-я]).{10,}$/;

        if (!mood) {
            e.preventDefault();
            errorMessage.textContent = 'Моля, избери настроение.';
            return;
        }

        if (!noteRegex.test(note)) {
            e.preventDefault();
            errorMessage.textContent =
                'Бележката трябва да е поне 10 символа и да съдържа поне една буква.';
            return;
        }
    });
}

// =========================
// 2) Търсене в бележките (view_entries.php)
// =========================
(function() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        const query = this.value.trim();
        const entries = document.querySelectorAll('.entry, .entry-card');

        if (!query) {
            entries.forEach(e => e.style.display = '');
            return;
        }

        let regex;
        try {
            regex = new RegExp(query, 'i');
        } catch (err) {
            return;
        }

        entries.forEach(li => {
            const text = li.innerText || li.textContent || '';
            li.style.display = regex.test(text) ? '' : 'none';
        });
    });
})();

// =========================
// 3) REGEX за формата за РЕГИСТРАЦИЯ (register.php)
// =========================
const registerForm = document.querySelector('form[action="register.php"]');
const regName = document.getElementById('regName');
const regEmail = document.getElementById('regEmail');
const regPassword = document.getElementById('regPassword');
const regPasswordConfirm = document.getElementById('regPasswordConfirm');
const registerError = document.getElementById('registerError');

if (registerForm && regName && regEmail && regPassword && regPasswordConfirm) {
    registerForm.addEventListener('submit', function (e) {
        if (registerError) registerError.textContent = '';

        const nameVal = regName.value.trim();
        const emailVal = regEmail.value.trim();
        const passVal = regPassword.value;
        const passConfVal = regPasswordConfirm.value;

        // Име: само букви (латиница/кирилица) и интервали, поне 2 символа
        const nameRegex = /^[A-Za-zА-Яа-я ]{2,}$/u;

        // Имейл: базова проверка
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        // Парола: поне 6 символа, поне една буква и поне една цифра
        const passwordRegex = /^(?=.*[A-Za-zА-Яа-я])(?=.*\d).{6,}$/;

        if (!nameRegex.test(nameVal)) {
            e.preventDefault();
            registerError.textContent = 'Името трябва да съдържа само букви и да е поне 2 символа.';
            return;
        }

        if (!emailRegex.test(emailVal)) {
            e.preventDefault();
            registerError.textContent = 'Моля, въведи валиден имейл.';
            return;
        }

        if (!passwordRegex.test(passVal)) {
            e.preventDefault();
            registerError.textContent =
                'Паролата трябва да е поне 6 символа и да съдържа букви и цифри.';
            return;
        }

        if (passVal !== passConfVal) {
            e.preventDefault();
            registerError.textContent = 'Паролите не съвпадат.';
            return;
        }
    });
}
