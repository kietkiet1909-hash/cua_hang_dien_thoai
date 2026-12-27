// Dùng chung cho các test HTTP: trình duyệt tối giản, truy vấn database test, dữ liệu mẫu.
// Chạy: node --test "tests/Http/*.test.mjs" (Node 22 trở lên), sau khi đã mở máy chủ ở tests/apache.conf.
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { after } from 'node:test';

export const ROOT = path.resolve(import.meta.dirname, '../..');
export const PASSWORD = 'Mat-khau-test-1';
const PASSWORD_HASH = '$2y$12$6YWxrQGGYUPRdXV0PB8YeeeiF6IonPieOwohho8LOS04kYet47i.6';
const PORTS = { auth: 8111, shop: 8112, admin: 8113, concurrency: 8114 };
const BASE = '/phonestore';

let port = 0;
let database = '';
const sessions = new Set();

// --- Database: gọi mysql.exe của XAMPP, thông tin kết nối lấy từ biến môi trường rồi tới .env ---
const env = { DB_HOST: '127.0.0.1', DB_PORT: '3306', DB_USERNAME: 'root', DB_PASSWORD: '' };
if (fs.existsSync(`${ROOT}/.env`)) {
    for (const line of fs.readFileSync(`${ROOT}/.env`, 'utf8').split(/\r?\n/)) {
        const match = line.match(/^(DB_\w+)\s*=\s*"?(.*?)"?\s*$/);
        if (match && match[1] in env) {
            env[match[1]] = match[2];
        }
    }
}
Object.keys(env).forEach((key) => { env[key] = process.env[key] ?? env[key]; });

function mysql(input, db = database) {
    return execFileSync(
        `${process.env.XAMPP ?? 'C:/xampp'}/mysql/bin/mysql.exe`,
        [`-h${env.DB_HOST}`, `-P${env.DB_PORT}`, `-u${env.DB_USERNAME}`, '--default-character-set=utf8mb4', '--batch', ...(db ? [db] : [])],
        { input, encoding: 'utf8', env: { ...process.env, MYSQL_PWD: env.DB_PASSWORD }, maxBuffer: 1 << 26 },
    );
}

const quote = (value) => {
    if (value === null || typeof value === 'number') {
        return String(value);
    }
    return `'${String(value).replace(/[\\']/g, (c) => `\\${c}`)}'`;
};

/** Dấu ? được thay bằng giá trị đã escape. Trả về các dòng của câu SELECT cuối; mọi giá trị là chuỗi hoặc null. */
export function rows(sql, ...params) {
    let i = 0;
    const text = mysql(sql.replace(/\?/g, () => quote(params[i++])));
    const [head, ...lines] = text.split(/\r?\n/).filter((line) => line !== '');
    const columns = head?.split('\t') ?? [];
    const decode = (v) => (v === 'NULL' ? null : v.replace(/\\([ntr\\0])/g, (_, c) => ({ n: '\n', t: '\t', r: '\r', '\\': '\\', 0: '\0' })[c]));
    return lines.map((line) => Object.fromEntries(line.split('\t').map((v, k) => [columns[k], decode(v)])));
}

export const row = (sql, ...params) => rows(sql, ...params)[0];
export const value = (sql, ...params) => Object.values(row(sql, ...params) ?? { x: null })[0];
export const run = (sql, ...params) => { rows(sql, ...params); };

/** Tạo database test từ các file SQL được bàn giao và chọn cổng máy chủ tương ứng. */
export async function start(suite) {
    port = PORTS[suite];
    database = `phonestore_test_${suite}`;
    mysql(`DROP DATABASE IF EXISTS ${database}; CREATE DATABASE ${database} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`, null);
    mysql(fs.readFileSync(`${ROOT}/database/schema.sql`));
    mysql(fs.readFileSync(`${ROOT}/database/seeds/catalog.sql`));
    after(() => {
        for (const id of sessions) {
            fs.rmSync(`${ROOT}/storage/sessions/sess_${id}`, { force: true });
        }
        for (const image of rows("SELECT path FROM product_images WHERE path LIKE 'uploads/products/%'")) {
            fs.rmSync(`${ROOT}/public/${image.path}`, { force: true });
        }
        mysql(`DROP DATABASE ${database}`, null);
        agent.destroy();
    });
    const page = await new Browser().get('/login').catch(() => null);
    assert.equal(page?.status, 200, 'Chưa có máy chủ test. Mở cửa sổ khác và chạy: C:\\xampp\\apache\\bin\\httpd.exe -f C:/xampp/htdocs/phonestore/tests/apache.conf');
}

export const unlimited = () => run('DELETE FROM rate_limits');

export function makeUser(role = 'customer', extra = {}) {
    const user = { name: 'Người Dùng Thử', email: `${randomBytes(6).toString('hex')}@example.test`, role, password_hash: PASSWORD_HASH, ...extra };
    const keys = Object.keys(user);
    const id = value(`INSERT INTO users (${keys}) VALUES (${keys.map(() => '?')}); SELECT LAST_INSERT_ID() AS id`, ...Object.values(user));
    return { ...user, id: Number(id) };
}

/** Sản phẩm thử, mỗi [tồn, giá] là một phiên bản khác màu. */
export function makeProduct(variants, extra = {}) {
    const slug = `may-thu-${randomBytes(4).toString('hex')}`;
    const product = {
        brand_id: 1, name: `Máy ${slug}`, slug, status: 'active', released_at: '2025-01-15', screen_inches: 6.1, screen_type: 'OLED', chip: 'Chip thử',
        ram_gb: 8, battery_mah: 4000, rear_camera: '50 MP', front_camera: '12 MP', os: 'Android', weight_g: 180, ...extra,
    };
    const keys = Object.keys(product);
    const values = variants.map(([stock, price], i) => `(@p, ${i + 1}, 128, ${quote(`${slug.toUpperCase()}-${i}`)}, ${price}, ${stock})`);
    const ids = rows(`INSERT INTO products (${keys}) VALUES (${keys.map(() => '?')}); SET @p = LAST_INSERT_ID();
        INSERT INTO product_translations (product_id, locale, description) VALUES (@p, 'vi', 'Mô tả thử');
        INSERT INTO product_variants (product_id, color_id, storage_gb, sku, price, stock) VALUES ${values};
        INSERT INTO stock_movements (variant_id, delta, stock_after, reason) SELECT id, stock, stock, 'initial' FROM product_variants WHERE product_id = @p AND stock > 0;
        SELECT product_id, id FROM product_variants WHERE product_id = @p ORDER BY id`, ...Object.values(product));
    return { id: Number(ids[0].product_id), slug, name: product.name, variants: ids.map((v) => Number(v.id)) };
}

export const stockOf = (...ids) => ids.map((id) => Number(value('SELECT stock FROM product_variants WHERE id = ?', id)));

/** Bất biến của hệ thống: tồn kho = tổng biến động, tổng tiền đơn = tổng các dòng. */
export function checkLedger() {
    assert.deepEqual(rows(`SELECT v.id, v.stock, COALESCE(SUM(m.delta), 0) AS ledger FROM product_variants v
        LEFT JOIN stock_movements m ON m.variant_id = v.id GROUP BY v.id, v.stock HAVING v.stock <> ledger`), [], 'tồn kho lệch sổ');
    assert.deepEqual(rows(`SELECT o.code FROM orders o JOIN order_items i ON i.order_id = o.id
        GROUP BY o.id, o.code, o.total HAVING o.total <> SUM(i.unit_price * i.quantity)`), [], 'tổng tiền lệch');
}

/** Escape giống hệt hàm e() của ứng dụng. */
export const esc = (text) => text.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);

// Mỗi request một kết nối: dùng lại kết nối mà Apache vừa đóng vì rảnh sẽ gây ECONNRESET giả.
const agent = new http.Agent({ keepAlive: false });

class Page {
    constructor(status, headers, body) {
        Object.assign(this, { status, headers, body });
    }

    get location() {
        const url = this.headers.location ?? '';
        return url.startsWith(`${BASE}/`) ? url.slice(BASE.length) : url;
    }

    get json() {
        return JSON.parse(this.body);
    }

    has(text) {
        return this.body.includes(esc(text));
    }

    input(name) {
        return this.body.match(new RegExp(`name="${name}" value="([^"]*)"`))?.[1] ?? '';
    }
}

/** Mỗi đối tượng là một trình duyệt riêng với cookie riêng; form tự kèm mã CSRF. */
export class Browser {
    cookies = new Map();

    async request(method, url, body = null, headers = {}) {
        let payload = null;
        const sent = { ...headers };
        if (body instanceof FormData) {
            const encoded = new Response(body);
            sent['Content-Type'] = encoded.headers.get('content-type');
            payload = Buffer.from(await encoded.arrayBuffer());
        } else if (body !== null && typeof body === 'object') {
            sent['Content-Type'] = 'application/x-www-form-urlencoded';
            payload = Buffer.from(new URLSearchParams(Object.entries(body).flatMap(([k, v]) => (Array.isArray(v) ? v.map((x) => [`${k}[]`, x]) : [[k, v]]))).toString());
        } else if (body !== null) {
            payload = Buffer.from(body);
        }
        if (this.cookies.size) {
            sent.Cookie = [...this.cookies].map(([k, v]) => `${k}=${v}`).join('; ');
        }
        if (payload) {
            sent['Content-Length'] = payload.length;
        }
        const page = await new Promise((resolve, reject) => {
            const request = http.request({ host: '127.0.0.1', port, method, path: BASE + url, agent, timeout: 30_000, headers: { Host: `localhost:${port}`, ...sent } }, (response) => {
                const chunks = [];
                response.on('data', (chunk) => chunks.push(chunk));
                response.on('end', () => resolve(new Page(response.statusCode, response.headers, Buffer.concat(chunks).toString())));
            });
            request.on('timeout', () => request.destroy(new Error(`quá giờ: ${method} ${url}`)));
            request.on('error', reject);
            request.end(payload);
        });
        for (const cookie of page.headers['set-cookie'] ?? []) {
            const [, name, content] = cookie.match(/^([^=]+)=([^;]*)/);
            this.cookies.set(name, content);
        }
        if (this.session) {
            sessions.add(this.session);
        }
        return page;
    }

    get session() {
        return this.cookies.get('phonestore_session') ?? '';
    }

    set session(id) {
        this.cookies.set('phonestore_session', id);
    }

    get(url, headers) {
        return this.request('GET', url, null, headers);
    }

    /** Mã CSRF không đổi trong một phiên; đăng nhập hoặc đăng xuất tạo phiên mới nên phải lấy lại. */
    async token() {
        if (this.csrf?.session !== this.session || !this.session) {
            const token = (await this.get('/cart')).input('_csrf');
            this.csrf = { session: this.session, token };
        }
        return this.csrf.token;
    }

    async post(url, data = {}, headers = {}) {
        const _csrf = await this.token();
        if (data instanceof FormData) {
            data.append('_csrf', _csrf);
            return this.request('POST', url, data, headers);
        }
        return this.request('POST', url, { _csrf, ...data }, headers);
    }

    json(url, data = {}) {
        return this.post(url, data, { Accept: 'application/json' });
    }

    put(url, data = {}) {
        return this.post(url, { _method: 'PUT', ...data });
    }

    delete(url) {
        return this.post(url, { _method: 'DELETE' });
    }

    /** Mở trang mà phản hồi chuyển tới, nơi thông báo được hiển thị. */
    follow(page) {
        assert.equal(page.status, 303, `cần chuyển trang, nhận ${page.status}`);
        return this.get(page.location);
    }

    async login(user, password = PASSWORD) {
        const page = await this.post('/login', { email: user.email, password });
        assert.equal(page.status, 303);
        assert.notEqual(page.location, '/login', `không đăng nhập được ${user.email}`);
        assert.equal((await this.get('/account')).status, 200);
        return this;
    }

    static as(user) {
        unlimited();
        return new Browser().login(user);
    }
}

export const RECIPIENT = { recipient_name: 'Người Nhận', recipient_phone: '0912345678', recipient_address: 'Số 1 đường Thử, Hà Nội', note: '' };

/** Đặt hàng qua giao diện như khách thật. Trả về phản hồi của bước đặt hàng. */
export async function order(browser, items, extra = {}) {
    for (const [variant_id, quantity] of Object.entries(items)) {
        assert.equal((await browser.json('/cart/add', { variant_id, quantity })).status, 200);
    }
    const page = await browser.get('/checkout');
    assert.equal(page.status, 200, 'trang đặt hàng');
    return browser.request('POST', '/checkout', {
        _csrf: page.input('_csrf'), checkout_key: page.input('checkout_key'), expected_total: page.input('expected_total'), ...RECIPIENT, ...extra,
    });
}

export const codeOf = (page) => page.location.match(/^\/account\/orders\/(PS[A-Z0-9]+)$/)?.[1];

export async function moveOrder(staff, code, ...steps) {
    for (const to of steps) {
        const from = value('SELECT status FROM orders WHERE code = ?', code);
        const page = await staff.post(`/admin/orders/${code}/status`, { from, to, status_note: to === 'cancelled' ? 'lý do' : '' });
        assert.equal(page.status, 303);
        assert.equal(value('SELECT status FROM orders WHERE code = ?', code), to);
    }
}

/** Toàn bộ route và mức quyền tối thiểu: public, guest (chỉ khi chưa đăng nhập), customer, staff, admin. */
export const ROUTES = `
GET / public|POST /locale public|GET /sitemap.xml public|GET /robots.txt public|GET /products public|GET /products/{slug} public
POST /products/{slug}/reviews customer|GET /compare public|POST /compare/add public|POST /compare/remove public|POST /compare/clear public
GET /cart public|POST /cart/add public|POST /cart/update public|POST /cart/remove public|GET /checkout customer|POST /checkout customer
GET /login guest|POST /login guest|GET /register guest|POST /register guest|GET /forgot-password guest|POST /forgot-password guest
GET /reset-password guest|POST /reset-password guest|POST /logout customer|GET /account customer|PUT /account/profile customer
PUT /account/password customer|GET /account/orders customer|GET /account/orders/{code} customer|POST /account/orders/{code}/cancel customer
GET /admin staff|GET /admin/reports admin|GET /admin/audit admin|GET /admin/orders staff|GET /admin/orders/{code} staff
POST /admin/orders/{code}/status staff|GET /admin/stock staff|GET /admin/stock/{id} staff|POST /admin/stock/{id} staff
GET /admin/products admin|GET /admin/products/create admin|POST /admin/products admin|GET /admin/products/{id}/edit admin
PUT /admin/products/{id} admin|DELETE /admin/products/{id} admin|POST /admin/products/{id}/variants admin|PUT /admin/variants/{id} admin
DELETE /admin/variants/{id} admin|POST /admin/products/{id}/images admin|PUT /admin/images/{id} admin|DELETE /admin/images/{id} admin
GET /admin/brands admin|POST /admin/brands admin|PUT /admin/brands/{id} admin|DELETE /admin/brands/{id} admin
GET /admin/colors admin|POST /admin/colors admin|PUT /admin/colors/{id} admin|DELETE /admin/colors/{id} admin
GET /admin/reviews admin|PUT /admin/reviews/{id} admin|GET /admin/users admin|GET /admin/users/create admin|POST /admin/users admin
GET /admin/users/{id}/edit admin|PUT /admin/users/{id} admin|GET /api/suggest public
`.trim().split(/[|\n]/).map((line) => {
    const [method, pattern, access] = line.split(' ');
    return { method, access, url: pattern.replace('{id}', '1').replace('{slug}', 'iphone-13').replace('{code}', 'PS000000AAAAAA') };
});
