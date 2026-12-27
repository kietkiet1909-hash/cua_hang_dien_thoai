// Dùng chung cho mọi trang. Tất cả form vẫn chạy được khi tắt JavaScript.
'use strict';

document.documentElement.classList.add('js');

const AppConfig = JSON.parse(document.getElementById('app-config').textContent);

function toast(message, isError = false) {
    const box = document.createElement('div');
    box.className = isError ? 'toast toast-error' : 'toast';
    box.textContent = message;
    document.getElementById('toasts').append(box);
    setTimeout(() => box.remove(), isError ? 7000 : 4000);
}

/** Gửi form bằng fetch tới chính endpoint của form; ném Error kèm thông báo đã dịch nếu thất bại. */
async function postForm(action, formData) {
    let response;
    let body;
    try {
        response = await fetch(action, {
            method: 'POST',
            body: formData,
            headers: { Accept: 'application/json', 'X-CSRF-Token': AppConfig.csrf },
        });
        body = await response.json();
    } catch {
        throw new Error(AppConfig.t.network_error);
    }
    if (!response.ok) {
        throw new Error(Object.values(body.errors)[0] || body.message);
    }
    return body;
}

function confirmDialog(message) {
    const dialog = document.getElementById('confirm-dialog');
    dialog.querySelector('#confirm-text').textContent = message;
    dialog.returnValue = '';
    dialog.showModal();
    return new Promise((resolve) => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
    });
}
document.querySelector('[data-dialog-ok]').addEventListener('click', () => document.getElementById('confirm-dialog').close('ok'));
document.querySelector('[data-dialog-cancel]').addEventListener('click', () => document.getElementById('confirm-dialog').close(''));

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (event.defaultPrevented) {
        return;
    }
    if (form.dataset.confirm && !form.dataset.confirmed) {
        event.preventDefault();
        if (await confirmDialog(form.dataset.confirm)) {
            form.dataset.confirmed = '1';
            form.requestSubmit(event.submitter);
        }
        return;
    }
    // Khóa nút sau khi trình duyệt đã lấy dữ liệu form, để không gửi hai lần.
    if (form.method === 'post') {
        const buttons = [...form.querySelectorAll('button'), ...document.querySelectorAll(`button[form="${form.id}"]`)];
        setTimeout(() => buttons.forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }));
    }
});

// Khi bấm Back, trình duyệt có thể khôi phục trang với nút vẫn đang khóa.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        window.location.reload();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-autosubmit]')) {
        event.target.form.requestSubmit();
    }
});

// Kiểm tra hai ô mật khẩu giống nhau trước khi gửi; server vẫn kiểm tra lại.
document.querySelectorAll('[data-same]').forEach((input) => {
    const other = document.getElementById(input.dataset.same);
    const check = () => input.setCustomValidity(input.value && input.value !== other.value ? AppConfig.t.password_mismatch : '');
    input.addEventListener('input', check);
    other.addEventListener('input', check);
});

// Đóng menu tài khoản khi bấm ra ngoài hoặc nhấn Escape.
document.querySelectorAll('[data-menu]').forEach((menu) => {
    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            menu.open = false;
        }
    });
    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
});
