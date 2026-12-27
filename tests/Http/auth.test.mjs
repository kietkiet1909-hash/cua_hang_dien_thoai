// Đăng ký, đăng nhập, phiên, CSRF, quên mật khẩu, giới hạn số lần, hồ sơ, ngôn ngữ, header bảo mật.
import assert from 'node:assert/strict';
import { createHash, randomBytes } from 'node:crypto';
import fs from 'node:fs';
import { test } from 'node:test';
import { Browser, makeProduct, makeUser, PASSWORD, ROOT, ROUTES, row, rows, run, start, unlimited, value } from './client.mjs';

await start('auth');
const user = (id) => row('SELECT * FROM users WHERE id = ?', id);
const guest = () => new Browser();

/** Lấy rồi xóa các email ứng dụng vừa ghi cho một địa chỉ. Email được gửi sau khi trả lời xong nên phải đợi. */
async function mails(email, expected) {
    const found = [];
    for (let i = 0; i < 40 && found.length < Math.max(1, expected); i++) {
        await new Promise((resolve) => { setTimeout(resolve, expected ? 50 : 15); });
        for (const name of fs.readdirSync(`${ROOT}/storage/mail`).filter((n) => n.endsWith('.eml'))) {
            const file = `${ROOT}/storage/mail/${name}`;
            const text = fs.readFileSync(file, 'utf8');
            if (text.includes(`To: <${email}>`)) {
                fs.rmSync(file);
                found.push(Buffer.from(text.split('\r\n\r\n')[1], 'base64').toString());
            }
        }
    }
    return found;
}

test('Đăng ký: báo lỗi, không hiện lại mật khẩu, không nhận vai trò từ form', async () => {
    const b = guest();
    const bad = await b.post('/register', { name: '', email: 'sai', password: 'ngan', password_confirmation: 'khac' }, { Referer: 'http://localhost:8111/phonestore/register' });
    const form = await b.follow(bad);
    assert.ok(form.body.includes('value="sai"') && form.body.includes('aria-invalid="true"') && !form.body.includes('ngan"'));
    const email = `Moi.${randomBytes(4).toString('hex')}@Example.TEST`;
    const data = { name: 'Khách <b>Mới</b>', email, password: 'mat-khau-moi', password_confirmation: 'mat-khau-moi', role: 'admin', status: 'active' };
    const home = await b.follow(await b.post('/register', data));
    assert.ok(home.has('Đã tạo tài khoản') && !home.body.includes('<b>Mới</b>'));
    const saved = row('SELECT * FROM users WHERE email = ?', email.toLowerCase());
    assert.deepEqual([saved.role, saved.name], ['customer', 'Khách <b>Mới</b>']);
    assert.match(saved.password_hash, /^\$2y\$12\$/);
    assert.ok((await b.get('/account')).has(email.toLowerCase()));
    const again = await guest().json('/register', data);
    assert.deepEqual([again.status, Object.keys(again.json.errors)], [422, ['email']]);
});

test('Đăng nhập sai: cùng một thông báo cho mọi lý do', async () => {
    const answers = [];
    for (const [email, password] of [[makeUser().email, 'sai'], ['khong-co@example.test', PASSWORD], [makeUser('customer', { status: 'locked' }).email, PASSWORD]]) {
        const page = await guest().json('/login', { email, password });
        answers.push(`${page.status} ${page.body}`);
    }
    assert.match(answers[0], /^422 /);
    assert.equal(new Set(answers).size, 1);
});

test('Phiên: đổi ID khi đăng nhập, không nhận ID tự đặt, cookie cũ chết sau khi đăng xuất', async () => {
    const b = guest();
    const cookie = (await b.get('/login')).headers['set-cookie'].join(' ');
    assert.match(cookie, /phonestore_session=[^;]+; path=\/phonestore\/; HttpOnly; SameSite=Lax/i);
    const before = b.session;
    await b.login(makeUser());
    const during = b.session;
    assert.notEqual(before, during);
    const replay = async (id) => {
        const other = guest();
        other.session = id;
        return (await other.get('/account')).location;
    };
    assert.equal(await replay(before), '/login', 'ID trước khi đăng nhập');
    const fixed = guest();
    fixed.session = 'ke-tan-cong-chon-san-id-nay';
    await fixed.get('/');
    assert.notEqual(fixed.session, 'ke-tan-cong-chon-san-id-nay');
    assert.equal((await b.get('/logout')).status, 405);
    await b.post('/logout');
    assert.equal((await b.get('/account')).location, '/login');
    assert.equal(await replay(during), '/login', 'cookie cũ sau khi đăng xuất');
});

test('Phiên hết hạn khi không hoạt động', async () => {
    const b = await Browser.as(makeUser());
    const file = `${ROOT}/storage/sessions/sess_${b.session}`;
    fs.writeFileSync(file, fs.readFileSync(file, 'utf8').replace(/_active_at\|i:(\d+)/, (_, at) => `_active_at|i:${at - 7201}`));
    assert.equal((await b.get('/account')).location, '/login');
});

test('Sau đăng nhập quay lại đúng trang nội bộ, không chuyển ra ngoài', async () => {
    const account = makeUser();
    const form = { email: account.email, password: PASSWORD };
    let b = guest();
    assert.equal((await b.get('/account/orders?page=2')).location, '/login');
    assert.equal((await b.post('/login', form)).location, '/account/orders?page=2');
    b = guest();
    await b.get('//evil.test/');
    await b.post('/checkout', {}, { Referer: 'https://evil.test/phish' });
    assert.equal((await b.post('/login', { ...form, intended: 'https://evil.test' })).location, '/');
    assert.equal((await b.post('/login', form)).location, '/', 'đã đăng nhập thì không vào lại /login');
    assert.equal((await guest().post('/login', { email: makeUser('staff').email, password: PASSWORD })).location, '/admin');
    unlimited();
});

test('Giỏ của khách vãng lai được gộp vào tài khoản, không vượt tồn', async () => {
    const account = makeUser();
    const [a, c] = makeProduct([[3, 1_000_000], [5, 1_000_000]]).variants;
    run('INSERT INTO cart_items (user_id, variant_id, quantity) VALUES (?, ?, 2)', account.id, a);
    const b = guest();
    await b.post('/cart/add', { variant_id: a, quantity: 2 });
    await b.post('/cart/add', { variant_id: c, quantity: 1 });
    await b.login(account);
    assert.deepEqual(rows('SELECT variant_id AS v, quantity AS n FROM cart_items WHERE user_id = ? ORDER BY variant_id', account.id), [{ v: `${a}`, n: '3' }, { v: `${c}`, n: '1' }]);
});

test('CSRF: mọi route thay đổi dữ liệu từ chối khi thiếu hoặc sai mã', async () => {
    const code = ['web', 'api'].map((f) => fs.readFileSync(`${ROOT}/routes/${f}.php`, 'utf8')).join('');
    assert.equal(ROUTES.length, code.match(/\$r->(get|post|put|delete)\(/g).length, 'bảng ROUTES trong client.mjs phải đủ route');
    const admin = await Browser.as(makeUser('admin'));
    const foreign = await guest().token();
    for (const { method, url } of ROUTES.filter((r) => r.method !== 'GET')) {
        for (const extra of [{}, { _csrf: foreign }, { _csrf: ['x'] }]) {
            assert.equal((await admin.request('POST', url, { _method: method, ...extra })).status, 400, `${method} ${url}`);
        }
    }
    assert.equal((await admin.request('DELETE', '/admin/products/1')).status, 400, 'phương thức DELETE thật');
    assert.equal((await admin.request('POST', '/admin/products', '{"product_name":"x"}', { 'Content-Type': 'application/json' })).status, 400, 'thân JSON');
    assert.equal(value('SELECT COUNT(*) FROM products WHERE id = 1'), '1');
});

test('Khóa tài khoản, đổi vai trò, đổi mật khẩu có hiệu lực ngay với phiên đang mở', async () => {
    const admin = await Browser.as(makeUser('admin'));
    const staff = makeUser('staff');
    const b = await Browser.as(staff);
    assert.equal((await b.get('/admin/orders')).status, 200);
    const form = { name: staff.name, phone: '', role: 'customer', status: 'active' };
    assert.equal((await admin.put(`/admin/users/${staff.id}`, form)).status, 303);
    assert.equal((await b.get('/admin/orders')).location, '/login', 'hạ quyền');
    await b.login(staff);
    assert.equal((await b.get('/admin/orders')).status, 403);
    await admin.put(`/admin/users/${staff.id}`, { ...form, status: 'locked' });
    assert.equal((await b.get('/account')).location, '/login', 'khóa');

    const account = makeUser();
    const [here, there] = [await Browser.as(account), await Browser.as(account)];
    const change = (current_password, password) => here.json('/account/password', { _method: 'PUT', current_password, password, password_confirmation: password });
    assert.deepEqual(Object.keys((await change('sai', 'mat-khau-khac')).json.errors), ['current_password']);
    assert.equal((await change(PASSWORD, 'mat-khau-khac')).status, 303);
    assert.deepEqual([(await here.get('/account')).status, (await there.get('/account')).location], [200, '/login']);
    await guest().login(account, 'mat-khau-khac');
});

test('Quên mật khẩu: không lộ email, mã dùng một lần, có hạn, đăng xuất mọi phiên', async () => {
    unlimited();
    const account = makeUser('customer', { locale: 'en' });
    const open = await Browser.as(account);
    const ask = async (email) => {
        const b = guest();
        const page = await b.follow(await b.post('/forgot-password', { email }));
        return page.body.replace(/[0-9a-f]{64}/g, '');
    };
    assert.equal(await ask('khong-co@example.test'), await ask(account.email), 'trang trả lời phải giống nhau');
    const [mail] = await mails(account.email, 1);
    assert.deepEqual(await mails('khong-co@example.test', 0), []);
    const token = mail.match(/href="http:\/\/localhost:8111\/phonestore\/reset-password\?token=([0-9a-f]{64})"/)?.[1];
    assert.ok(token && mail.includes('password'), 'email theo ngôn ngữ của tài khoản, có liên kết theo APP_URL');
    assert.equal(value('SELECT token_hash FROM password_resets WHERE user_id = ?', account.id), createHash('sha256').update(token).digest('hex'));

    const b = guest();
    const reset = async (key, password) => (await b.post('/reset-password', { token: key, password, password_confirmation: password })).location;
    const expire = (seconds) => run('UPDATE password_resets SET expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE user_id = ?', seconds, account.id);
    assert.equal(await reset('0'.repeat(64), 'mat-khau-lay-lai'), '/forgot-password', 'mã sai');
    expire(-1);
    assert.equal(await reset(token, 'mat-khau-lay-lai'), '/forgot-password', 'mã hết hạn');
    expire(60);
    assert.equal((await b.get(`/reset-password?token=${token}`)).input('token'), token);
    assert.equal(await reset(token, 'mat-khau-lay-lai'), '/login');
    assert.equal(await reset(token, 'mat-khau-lan-hai'), '/forgot-password', 'dùng lại mã');
    assert.equal((await open.get('/account')).location, '/login', 'phiên cũ');
    await guest().login(account, 'mat-khau-lay-lai');
});

test('Giới hạn số lần: đăng nhập, đăng ký, quên mật khẩu', async () => {
    unlimited();
    const { email } = makeUser();
    const b = guest();
    const tries = async (n, url, data) => {
        const out = [];
        for (let i = 0; i < n; i++) {
            out.push((await b.json(url, data)).status);
        }
        return out;
    };
    assert.deepEqual(await tries(6, '/login', { email, password: 'sai' }), [422, 422, 422, 422, 422, 429]);
    assert.deepEqual(await tries(1, '/login', { email, password: PASSWORD }), [429], 'mật khẩu đúng cũng phải đợi');
    assert.ok((await b.follow(await b.post('/login', { email, password: 'x' }))).has('Bạn đã thử quá nhiều lần'));
    assert.deepEqual(await tries(1, '/login', { email: makeUser().email, password: 'sai' }), [422], 'tài khoản khác');
    assert.deepEqual(await tries(4, '/forgot-password', { email }), [303, 303, 303, 429]);
    assert.equal((await tries(11, '/register', { name: '' })).indexOf(429), 10);
    await mails(email, 1);
    unlimited();
});

test('Hồ sơ: chỉ sửa được tên, số điện thoại, địa chỉ của chính mình', async () => {
    const [account, victim] = [makeUser(), makeUser()];
    const b = await Browser.as(account);
    await b.put('/account/profile', { name: 'Tên Mới', phone: '+84 912 345 678', address: 'Số 1 đường Thử', role: 'admin', email: 'x@example.test', id: victim.id, status: 'locked' });
    const u = user(account.id);
    assert.deepEqual([u.name, u.phone, u.address, u.role, u.email, u.status], ['Tên Mới', '0912345678', 'Số 1 đường Thử', 'customer', account.email, 'active']);
    assert.equal(user(victim.id).name, victim.name);
});

test('Ngôn ngữ: đổi được 5 thứ tiếng, nhớ theo tài khoản, bỏ qua mã lạ', async () => {
    const account = makeUser();
    const b = await Browser.as(account);
    for (const [locale, title] of Object.entries({ en: 'Cart', ja: 'カート', 'zh-CN': '购物车', ru: 'Корзина', vi: 'Giỏ hàng' })) {
        await b.post('/locale', { locale });
        const page = await b.get('/cart');
        assert.ok(page.body.includes(`<html lang="${locale}">`) && page.body.toLowerCase().includes(title.toLowerCase()), locale);
        assert.equal(user(account.id).locale, locale);
    }
    await b.post('/locale', { locale: '../../etc' });
    assert.ok((await b.get('/cart')).body.includes('<html lang="vi">'));
    run("UPDATE users SET locale = 'ja' WHERE id = ?", account.id);
    const other = await guest().login(account);
    assert.ok((await other.get('/cart')).body.includes('<html lang="ja">'));
});

test('Header bảo mật có trên trang thường, trang lỗi và JSON', async () => {
    for (const url of ['/', '/khong-co', '/api/suggest?q=iphone', '/login']) {
        const { headers } = await guest().get(url);
        assert.match(headers['content-security-policy'], /script-src 'self'/);
        assert.doesNotMatch(headers['content-security-policy'], /unsafe/);
        assert.deepEqual(['x-content-type-options', 'x-frame-options', 'referrer-policy', 'cache-control', 'x-powered-by'].map((h) => headers[h]), ['nosniff', 'DENY', 'same-origin', 'no-store', undefined], url);
    }
});
