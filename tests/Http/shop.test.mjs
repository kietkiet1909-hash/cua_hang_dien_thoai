// Cửa hàng: xem, lọc, so sánh, giỏ hàng, đặt hàng, hủy đơn, đánh giá; kèm IDOR, XSS, SQL injection, sửa giá.
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { Browser, checkLedger, codeOf, esc, makeProduct, makeUser, moveOrder, order, RECIPIENT, row, rows, run, start, stockOf, unlimited, value } from './client.mjs';

await start('shop');
const guest = new Browser();
const staff = await Browser.as(makeUser('staff'));
const XSS = '"><script>alert(1)</script>\'';

test('Trang công khai mở được; địa chỉ sai trả về 404, phương thức sai trả về 405', async () => {
    for (const url of ['/', '/products', '/products/iphone-13', '/compare', '/cart', '/login', '/register', '/forgot-password', '/reset-password', '/sitemap.xml', '/robots.txt', '/products/']) {
        assert.equal((await guest.get(url)).status, 200, url);
    }
    for (const url of ['/khong-co', '/products/khong-co', '/products/iphone-13/reviews', '/products/a%00b', '/uploads/', '/assets/', '/index.php', '/%C0%AE%C0%AE/', '/admin/khong-co']) {
        assert.ok([404, 405, 400, 403].includes((await guest.get(url)).status), url);
    }
    assert.equal((await guest.get('/cart/add')).status, 405);
    assert.equal((await guest.get('/cart/add')).headers.allow, 'POST');
    const head = await guest.request('HEAD', '/products');
    assert.deepEqual([head.status, head.body], [200, '']);
});

test('File nội bộ không truy cập được từ web', async () => {
    for (const url of ['/.env', '/.env.example', '/.htaccess', '/.gitignore', '/README.md', '/app/Core/App.php', '/config/database.php', '/database/schema.sql', '/bin/seed.php', '/docs/01-phan-tich-va-thiet-ke.md', '/storage/logs/', '/storage/sessions/', '/tests/lib.php', '/tests/apache.conf', '/lang/vi/shop.php', '/resources/views/pages/home.php', '/routes/web.php', '/public/index.php', '/public/.htaccess', '/public/../.env', '/..%2f.env', '/assets/../../.env']) {
        const page = await guest.get(url);
        assert.ok([400, 403, 404].includes(page.status), `${url}: ${page.status}`);
        assert.doesNotMatch(page.body, /DB_PASSWORD|CREATE TABLE|<\?php/, url);
    }
});

test('Trang chi tiết: giá và tồn theo phiên bản, hàng ngừng bán biến mất', async () => {
    const p = makeProduct([[5, 1_111_000], [0, 2_222_000], [9, 3_333_000]]);
    const [a, b, c] = p.variants;
    const buyBox = async (v) => (await guest.get(`/products/${p.slug}${v ? `?v=${v}` : ''}`)).body.match(/id="buy-box"[\s\S]*?id="reviews"/)[0];
    assert.match(await buyBox(), /1\.111\.000/);
    assert.match(await buyBox(b), /2\.222\.000/);
    assert.ok((await buyBox(b)).includes('disabled') || !(await buyBox(b)).includes('name="quantity"'), 'phiên bản hết hàng không mua được');
    assert.match(await buyBox(c), /3\.333\.000/);
    assert.equal((await guest.get(`/products/${p.slug}?v=abc`)).status, 200);
    run("UPDATE product_variants SET status = 'hidden' WHERE id = ?", c);
    assert.doesNotMatch(await buyBox(c), /3\.333\.000/);
    run("UPDATE products SET status = 'hidden' WHERE id = ?", p.id);
    assert.equal((await guest.get(`/products/${p.slug}`)).status, 404);
});

test('Bộ lọc trên URL: kết hợp nhiều điều kiện, chịu được tham số hỏng', async () => {
    const names = async (query) => [...(await guest.get(`/products?${query}`)).body.matchAll(/<h3>[\s\S]*?<a[^>]*>([^<]+)<\/a>/g)].map((m) => m[1].trim());
    assert.deepEqual(await names('brand[]=apple&ram[]=8&storage[]=512&price_max=30000000&sort=price_asc'),
        rows("SELECT p.name FROM products p JOIN product_variants v ON v.product_id = p.id WHERE p.brand_id = (SELECT id FROM brands WHERE slug = 'apple') AND p.ram_gb = 8 AND v.storage_gb = 512 AND v.price <= 30000000 GROUP BY p.id, p.name ORDER BY MIN(v.price), p.id DESC").map((r) => r.name));
    assert.ok((await names('q=galaxy')).every((n) => n.includes('Galaxy')));
    for (const query of ['brand=apple', 'brand[][x]=1', 'brand[]=%27', 'ram[]=abc', 'price_min[]=1', 'price_min=-5&price_max=abc', 'price_max=99999999999999999999', 'page=-1', 'page=999999999', 'page[]=2', 'sort=id;DROP%20TABLE%20users', 'q[]=a', 'q=%FF%FE', `q=${'a'.repeat(3000)}`]) {
        assert.equal((await guest.get(`/products?${query}`)).status, 200, query);
    }
});

test('SQL injection: đầu vào chỉ là dữ liệu', async () => {
    const before = value('SELECT COUNT(*) FROM users');
    for (const q of ["' OR 1=1 -- ", "x') UNION SELECT password_hash FROM users -- ", '1; DROP TABLE users', "\\' OR sleep(3) -- "]) {
        const time = Date.now();
        const text = encodeURIComponent(q);
        assert.match((await guest.get(`/products?q=${text}`)).body, /id="results"/);
        assert.deepEqual((await guest.get(`/api/suggest?q=${text}`)).json.data.items, []);
        assert.equal((await guest.get(`/products?brand[]=${text}&storage[]=${text}&sort=${text}`)).status, 200);
        assert.equal((await guest.json('/login', { email: `a${q}@example.test`, password: q })).json.success, false);
        assert.ok([404, 409].includes((await guest.json('/cart/add', { variant_id: q, quantity: 1 })).status));
        assert.ok(Date.now() - time < 2900, 'không chạy sleep()');
    }
    assert.equal(value('SELECT COUNT(*) FROM users'), before);
    unlimited();
});

test('Gợi ý tìm kiếm trả JSON đúng, có giới hạn số lần', async () => {
    unlimited();
    const { json, headers } = await guest.get('/api/suggest?q=iphone%2016');
    assert.match(headers['content-type'], /application\/json/);
    assert.deepEqual([json.success, json.data.items.map((i) => i.name)], [true, ['iPhone 16 Pro Max', 'iPhone 16']]);
    assert.deepEqual([json.data.items[1].price, json.data.items[1].url], ['20.490.000\u00A0₫', '/phonestore/products/iphone-16']);
    const statuses = [];
    for (let i = 0; i < 120; i++) {
        statuses.push((await guest.get('/api/suggest?q=')).status);
    }
    assert.deepEqual([statuses[118], statuses[119]], [200, 429]);
    unlimited();
});

test('So sánh: tối đa 3 máy, thêm bớt, bỏ máy ngừng bán', async () => {
    const b = new Browser();
    const products = [1, 2, 3, 4].map((i) => makeProduct([[5, i * 1_000_000]]));
    const add = (p) => b.json('/compare/add', { product_id: p.id });
    assert.deepEqual([(await add(products[0])).json.data.count, (await add(products[0])).json.data.count], [1, 1], 'thêm trùng');
    await add(products[1]);
    await add(products[2]);
    const fourth = await add(products[3]);
    assert.equal(fourth.status, 409);
    assert.match(fourth.json.message, /tối đa 3 máy/);
    assert.equal((await b.json('/compare/add', { product_id: 999999 })).status, 409, 'đã đầy thì không cần tra cứu');
    let page = await b.get('/compare');
    assert.deepEqual(products.map((p) => page.has(p.name)), [true, true, true, false]);
    await b.post('/compare/remove', { product_id: products[1].id });
    run("UPDATE products SET status = 'hidden' WHERE id = ?", products[2].id);
    page = await b.get('/compare');
    assert.deepEqual(products.map((p) => page.has(p.name)), [true, false, false, false]);
    assert.equal((await b.json('/compare/add', { product_id: 999999 })).status, 404);
    await b.post('/compare/clear');
    assert.ok(!(await b.get('/compare')).has(products[0].name));
});

test('Giỏ hàng: không vượt tồn, số lượng sai bị từ chối, báo khi hàng thay đổi', async () => {
    const b = new Browser();
    const p = makeProduct([[3, 1_000_000], [0, 1_000_000], [2, 2_000_000]]);
    const [a, out, c] = p.variants;
    const add = async (variant_id, quantity) => (await b.json('/cart/add', { variant_id, quantity })).status;
    const results = [];
    for (const [variant, quantity] of [[a, 2], [a, 2], [out, 1], [a, 0], [a, -1], [a, '9223372036854775807'], [999999, 1], ['abc', 1]]) {
        results.push(await add(variant, quantity));
    }
    assert.deepEqual(results, [200, 409, 409, 422, 422, 409, 409, 409]);
    assert.equal((await b.get('/cart')).input('quantity') || '2', '2');
    assert.equal((await b.json('/cart/update', { variant_id: a, quantity: 0 })).status, 422);
    assert.equal((await b.json('/cart/update', { variant_id: a, quantity: -3 })).status, 422);
    await b.json('/cart/add', { variant_id: c, quantity: 1 });
    const update = (await b.json('/cart/update', { variant_id: a, quantity: 3 })).json.data;
    assert.deepEqual([update.count, update.total, update.ok, update.lines[a].total], [4, '5.000.000\u00A0₫', true, '3.000.000\u00A0₫']);
    run("INSERT INTO stock_movements (variant_id, delta, stock_after, reason) VALUES (?, -2, 1, 'adjust'); UPDATE product_variants SET stock = 1, price = 1500000 WHERE id = ?", a, a);
    const page = await b.get('/cart');
    assert.ok(page.has('4.500.000') || page.has('6.500.000'), 'giá luôn lấy từ máy chủ');
    assert.match(page.body, /data-checkout hidden/, 'không cho đặt khi vượt tồn');
    await b.post('/cart/remove', { variant_id: a });
    await b.post('/cart/remove', { variant_id: c });
    assert.ok(!(await b.get('/cart')).has(p.name));
});

test('Đặt hàng COD: bắt đăng nhập, kiểm tra thông tin, trừ kho, lưu thông tin nhận hàng lần đầu', async () => {
    const p = makeProduct([[4, 1_250_000]]);
    const [a] = p.variants;
    const account = makeUser();
    const b = new Browser();
    await b.json('/cart/add', { variant_id: a, quantity: 2 });
    assert.equal((await b.get('/checkout')).location, '/login');
    await b.login(account);
    const form = await b.get('/checkout');
    const send = (extra) => b.request('POST', '/checkout', { _csrf: form.input('_csrf'), checkout_key: form.input('checkout_key'), expected_total: form.input('expected_total'), ...RECIPIENT, ...extra }, { Accept: 'application/json' });
    assert.deepEqual(Object.keys((await send({ recipient_name: '', recipient_phone: '123', recipient_address: 'ngắn', note: 'x'.repeat(501) })).json.errors), ['recipient_name', 'recipient_phone', 'recipient_address', 'note']);
    assert.equal((await send({ checkout_key: 'sai' })).status, 409);
    for (const total of ['1', '0', '', '-2500000', '2499999']) {
        assert.equal((await send({ expected_total: total })).status, 409, `tổng tiền bị sửa thành ${total}`);
    }
    assert.deepEqual(stockOf(a), [4]);
    const code = codeOf(await send({ recipient_phone: '+84 912 345 678', note: XSS }));
    assert.ok(code);
    const saved = row('SELECT o.*, u.phone, u.address FROM orders o JOIN users u ON u.id = o.user_id WHERE o.code = ?', code);
    assert.deepEqual([saved.total, saved.status, saved.payment_method, saved.recipient_phone, saved.phone, saved.address], ['2500000', 'pending', 'cod', '0912345678', '0912345678', RECIPIENT.recipient_address]);
    assert.deepEqual(stockOf(a), [2]);
    const page = await b.get(`/account/orders/${code}`);
    assert.ok(page.has(p.name) && page.has('2.500.000') && page.has(XSS) && !page.body.includes('<script>alert'));
    assert.equal((await b.get('/checkout')).location, '/cart', 'giỏ đã trống');
    assert.equal(codeOf(await send({})), code, 'gửi lại biểu mẫu cũ trả về đơn cũ');
    assert.deepEqual(stockOf(a), [2]);
    checkLedger();
});

test('Khách hủy đơn khi "Chờ xác nhận"; sau khi xác nhận thì không', async () => {
    const [a] = makeProduct([[5, 1_000_000]]).variants;
    const b = await Browser.as(makeUser());
    const first = codeOf(await order(b, { [a]: 2 }));
    assert.match((await b.get(`/account/orders/${first}`)).body, /\/cancel"/);
    assert.ok((await b.follow(await b.post(`/account/orders/${first}/cancel`, { reason: 'Đổi ý' }))).has('Đã hủy đơn hàng'));
    assert.deepEqual([value('SELECT status FROM orders WHERE code = ?', first), ...stockOf(a)], ['cancelled', 5]);
    assert.equal((await b.json(`/account/orders/${first}/cancel`)).status, 409, 'hủy lần hai');

    const second = codeOf(await order(b, { [a]: 1 }));
    await moveOrder(staff, second, 'confirmed');
    assert.doesNotMatch((await b.get(`/account/orders/${second}`)).body, /\/cancel"/);
    assert.equal((await b.json(`/account/orders/${second}/cancel`)).status, 409);
    assert.deepEqual([value('SELECT status FROM orders WHERE code = ?', second), ...stockOf(a)], ['confirmed', 4]);
    checkLedger();
});

test('IDOR: không xem, không hủy được đơn của người khác', async () => {
    const [a] = makeProduct([[5, 1_000_000]]).variants;
    const [owner, other] = [await Browser.as(makeUser()), await Browser.as(makeUser())];
    const code = codeOf(await order(owner, { [a]: 1 }));
    const seen = await other.get(`/account/orders/${code}`);
    assert.deepEqual([seen.status, seen.has(RECIPIENT.recipient_address)], [404, false]);
    assert.equal((await other.post(`/account/orders/${code}/cancel`)).status, 404);
    assert.equal((await other.get(`/admin/orders/${code}`)).status, 403);
    assert.equal((await other.post(`/admin/orders/${code}/status`, { from: 'pending', to: 'cancelled', status_note: 'x' })).status, 403);
    assert.ok(!(await other.get('/account/orders')).has(code));
    assert.equal((await new Browser().get(`/account/orders/${code}`)).location, '/login');
    assert.equal(value('SELECT status FROM orders WHERE code = ?', code), 'pending');
    assert.equal((await owner.get(`/account/orders/${code}`)).status, 200);
});

test('Đánh giá: chỉ người đã nhận hàng, 1 đến 5 sao, sửa được, nội dung được escape', async () => {
    const p = makeProduct([[5, 1_000_000]]);
    const b = await Browser.as(makeUser('customer', { name: 'Ẩn <i>Danh</i>' }));
    const review = (rating, comment = '') => b.json(`/products/${p.slug}/reviews`, { rating, comment });
    const shown = () => guest.get(`/products/${p.slug}`);
    assert.equal((await review(5)).status, 403, 'chưa mua');
    const code = codeOf(await order(b, { [p.variants[0]]: 1 }));
    await moveOrder(staff, code, 'confirmed', 'shipping');
    assert.equal((await review(5)).status, 403, 'chưa hoàn thành');
    await moveOrder(staff, code, 'completed');
    for (const bad of [0, 6, -1, '', 'x', 4.5]) {
        assert.equal((await review(bad)).status, 422, `${bad} sao`);
    }
    unlimited();
    assert.equal((await review(5, 'x'.repeat(1001))).status, 422);
    assert.equal((await review(4, XSS)).status, 303);
    let page = await shown();
    assert.ok(page.body.includes(esc(XSS)) && !page.body.includes('<script>alert') && !page.body.includes('<i>Danh'));
    assert.equal((await review(2, 'Nghĩ lại')).status, 303);
    page = await shown();
    assert.ok(page.has('Nghĩ lại') && !page.body.includes('alert(1)'));
    assert.deepEqual(rows('SELECT rating FROM reviews WHERE product_id = ?', p.id), [{ rating: '2' }]);
    unlimited();
});

test('XSS phản xạ: từ khóa tìm kiếm và giá trị cũ trong form được escape', async () => {
    const page = await guest.get(`/products?q=${encodeURIComponent(XSS)}&sort=${encodeURIComponent(XSS)}&brand[]=${encodeURIComponent(XSS)}`);
    assert.ok(page.body.includes(esc(XSS)) && !page.body.includes('<script>alert'));
    const form = await guest.follow(await guest.post('/register', { name: XSS, email: XSS }, { Referer: 'http://localhost:8112/phonestore/register' }));
    assert.ok(form.body.includes(esc(XSS)) && !form.body.includes('<script>alert'));
    unlimited();
});

test('Sitemap và robots: đúng địa chỉ, chỉ có sản phẩm đang bán', async () => {
    const p = makeProduct([[1, 1_000_000]], { status: 'hidden' });
    const { body, headers } = await guest.get('/sitemap.xml');
    assert.match(headers['content-type'], /xml/);
    assert.match(body, /^<\?xml/);
    assert.ok(body.includes('<loc>http://localhost:8112/phonestore/products/iphone-13</loc>') && !body.includes(p.slug));
    const robots = (await guest.get('/robots.txt')).body;
    assert.ok(robots.includes('Disallow: /phonestore/admin') && robots.includes('Sitemap: http://localhost:8112/phonestore/sitemap.xml'));
});
