// Quản trị: ma trận quyền, sản phẩm, phiên bản, ảnh, đơn hàng, kho, hãng, màu, đánh giá, tài khoản, báo cáo, nhật ký.
import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import fs from 'node:fs';
import { test } from 'node:test';
import { crc32, deflateSync } from 'node:zlib';
import { Browser, checkLedger, codeOf, makeProduct, makeUser, moveOrder, order, PASSWORD, ROOT, ROUTES, row, rows, run, start, stockOf, value } from './client.mjs';

await start('admin');
const adminUser = makeUser('admin', { name: 'Quản Trị Thử' });
const admin = await Browser.as(adminUser);
const staff = await Browser.as(makeUser('staff'));
const customer = await Browser.as(makeUser());
const guest = new Browser();
const XSS = '<img src=x onerror=alert(1)>';

const FORM = {
    product_name: 'Điện thoại Thử', slug: '', brand_id: 2, status: 'active', released_at: '2025-05-20', screen_inches: '6.5', screen_type: 'AMOLED', chip: 'Chip X',
    ram_gb: 12, battery_mah: 5000, rear_camera: '50 MP', front_camera: '12 MP', os: 'Android 15', weight_g: 190, 'descriptions[vi]': 'Mô tả', 'descriptions[en]': 'English text',
};
const json = (url, data) => admin.json(url, data);
const errors = async (url, data) => {
    const page = await json(url, data);
    assert.equal(page.status, 422, `${url} ${JSON.stringify(data)}`);
    return Object.keys(page.json.errors);
};
async function create(extra = {}) {
    const page = await json('/admin/products', { ...FORM, product_name: `Máy ${randomBytes(4).toString('hex')}`, ...extra });
    assert.equal(page.status, 303, page.body);
    return Number(page.location.match(/^\/admin\/products\/(\d+)\/edit$/)[1]);
}

/** Ảnh PNG thật, một màu. */
function png(width, height) {
    const chunk = (type, data) => {
        const body = Buffer.concat([Buffer.from(type), data]);
        const out = Buffer.alloc(body.length + 8);
        out.writeUInt32BE(data.length, 0);
        body.copy(out, 4);
        out.writeUInt32BE(crc32(body), body.length + 4);
        return out;
    };
    const head = Buffer.alloc(13);
    head.writeUInt32BE(width, 0);
    head.writeUInt32BE(height, 4);
    head.set([8, 2, 0, 0, 0], 8);
    return Buffer.concat([Buffer.from('89504e470d0a1a0a', 'hex'), chunk('IHDR', head), chunk('IDAT', deflateSync(Buffer.alloc((width * 3 + 1) * height, 120))), chunk('IEND', Buffer.alloc(0))]);
}

test('Ma trận quyền: 69 route với khách vãng lai, khách hàng, nhân viên, quản trị', async () => {
    const level = { guest: 0, customer: 1, staff: 2, admin: 3 };
    for (const { method, url, access } of ROUTES.filter((r) => ['customer', 'staff', 'admin'].includes(r.access))) {
        for (const [role, browser] of Object.entries({ guest, customer, staff, admin })) {
            const allowed = level[role] >= level[access];
            if (allowed && method !== 'GET') {
                continue; // chạy thật trong các test nghiệp vụ
            }
            const page = method === 'GET' ? await browser.get(url) : await browser.post(url, { _method: method });
            if (allowed) {
                assert.ok([200, 404].includes(page.status) || (url === '/checkout' && page.location === '/cart'), `${role} ${method} ${url}: ${page.status}`);
            } else if (role === 'guest') {
                assert.deepEqual([page.status, page.location], [303, '/login'], `${role} ${method} ${url}`);
            } else {
                assert.equal(page.status, 403, `${role} ${method} ${url}`);
            }
        }
    }
    assert.equal((await guest.request('GET', '/admin', null, { Accept: 'application/json' })).status, 401);
    assert.ok(!(await customer.get('/')).body.includes('/admin"'), 'khách không thấy liên kết quản trị');
    const menu = (await staff.get('/admin')).body;
    assert.ok(menu.includes('/admin/orders"') && !menu.includes('/admin/users"') && !menu.includes('/admin/reports"'), 'menu nhân viên');
    assert.equal(value('SELECT COUNT(*) FROM products'), '17', 'không có gì bị thay đổi');
});

test('Sản phẩm: thêm, sửa, ngừng bán, xóa và hiển thị ngoài cửa hàng', async () => {
    const id = await create({ product_name: `Điện thoại Thử ${XSS}`, slug: '' });
    const { slug, brand_id: brand } = row('SELECT slug, brand_id FROM products WHERE id = ?', id);
    assert.deepEqual([slug, brand], ['dien-thoai-thu-img-src-x-onerror-alert-1', '2']);
    assert.equal((await guest.get(`/products/${slug}`)).status, 404, 'chưa có phiên bản');
    assert.equal((await json(`/admin/products/${id}/variants`, { color_id: 1, storage_gb: 256, price: 7_777_000, stock: 4, sku: '' })).status, 303);
    const shop = await guest.get(`/products/${slug}`);
    assert.ok(shop.status === 200 && shop.has('7.777.000') && shop.has(XSS) && !shop.body.includes(XSS));
    const variant = row('SELECT * FROM product_variants WHERE product_id = ?', id);
    assert.deepEqual([variant.stock, row('SELECT delta, reason, user_id FROM stock_movements WHERE variant_id = ?', variant.id)], ['4', { delta: '4', reason: 'initial', user_id: `${adminUser.id}` }]);
    assert.equal((await json(`/admin/products/${id}/variants`, { color_id: 1, storage_gb: 256, price: 1000, stock: 1, sku: 'KHAC' })).status, 409, 'trùng màu và dung lượng');
    assert.equal((await json(`/admin/products/${id}/variants`, { color_id: 2, storage_gb: 256, price: 1000, stock: 1, sku: variant.sku })).status, 409, 'trùng SKU');

    assert.equal((await admin.put(`/admin/products/${id}`, { ...FORM, product_name: 'Tên khác', slug: 'ten-khac', 'descriptions[en]': '' })).status, 303);
    assert.deepEqual(rows('SELECT locale, description FROM product_translations WHERE product_id = ?', id), [{ locale: 'vi', description: 'Mô tả' }]);
    assert.ok((await admin.get(`/admin/products/${id}/edit`)).body.includes('value="Tên khác"'));
    await admin.put(`/admin/variants/${variant.id}`, { price: 6_000_000, status: 'active' });
    assert.ok((await guest.get('/products/ten-khac')).has('6.000.000'));
    await admin.put(`/admin/products/${id}`, { ...FORM, slug: 'ten-khac', status: 'hidden' });
    assert.equal((await guest.get('/products/ten-khac')).status, 404);
    assert.equal((await admin.delete(`/admin/variants/${variant.id}`)).status, 303);
    assert.equal((await admin.delete(`/admin/products/${id}`)).status, 303);
    assert.equal(value('SELECT COUNT(*) FROM products WHERE id = ?', id), '0');
    checkLedger();
});

test('Sản phẩm: dữ liệu sai bị từ chối đúng ô', async () => {
    assert.deepEqual(await errors('/admin/products', {}), ['product_name', 'brand_id', 'status', 'released_at', 'screen_inches', 'screen_type', 'chip', 'ram_gb', 'battery_mah', 'rear_camera', 'front_camera', 'os', 'weight_g']);
    for (const [field, bad] of [['product_name', 'x'.repeat(151)], ['slug', 'Có Dấu'], ['slug', 'iphone-13'], ['brand_id', 999], ['status', 'xoa'], ['released_at', '2025-02-30'], ['screen_inches', '6,5'], ['ram_gb', 0], ['battery_mah', 1e9], ['weight_g', '1.5']]) {
        assert.deepEqual(await errors('/admin/products', { ...FORM, [field]: bad }), [field], `${field}=${bad}`);
    }
    assert.deepEqual(await errors('/admin/products', { ...FORM, 'descriptions[vi]': '' }), ['descriptions']);
    const id = await create();
    for (const [field, bad] of [['price', -1], ['price', ''], ['price', 1e12], ['stock', -1], ['stock', '1.5'], ['storage_gb', 1], ['color_id', 999], ['sku', 'có dấu']]) {
        assert.deepEqual(await errors(`/admin/products/${id}/variants`, { color_id: 1, storage_gb: 128, price: 1000, stock: 1, sku: 'S1', [field]: bad }), [field], `${field}=${bad}`);
    }
    const kept = await admin.follow(await admin.post('/admin/products', { ...FORM, ram_gb: '' }, { Referer: 'http://localhost:8113/phonestore/admin/products/create' }));
    assert.ok(kept.body.includes('value="Điện thoại Thử"') && kept.body.includes('English text') && kept.body.includes('aria-invalid="true"'), 'form giữ lại dữ liệu đã nhập');
});

test('Sản phẩm, phiên bản, hãng, màu đang được dùng thì không xóa được', async () => {
    const p = makeProduct([[5, 1_000_000]]);
    await order(customer, { [p.variants[0]]: 1 });
    for (const url of [`/admin/products/${p.id}`, `/admin/variants/${p.variants[0]}`, '/admin/brands/1', '/admin/colors/1']) {
        assert.equal((await json(url, { _method: 'DELETE' })).status, 409, url);
    }
    assert.equal(value('SELECT COUNT(*) FROM order_items WHERE product_id = ?', p.id), '1');
});

test('Tải ảnh: chỉ nhận ảnh thật, tên ngẫu nhiên, xóa sạch file', async () => {
    const id = await create();
    const upload = (content, name, type = 'image/png') => {
        const form = new FormData();
        if (content) {
            form.append('image', new Blob([content], { type }), name);
        }
        form.append('image_color_id', '1');
        return admin.post(`/admin/products/${id}/images`, form, { Accept: 'application/json' });
    };
    const cases = {
        'thiếu file': [null], 'PHP đổi đuôi': ['<?php echo 1;', 'a.png'], 'PHP giả GIF': ['GIF89a<?php echo 1;', 'a.gif', 'image/gif'], 'SVG có script': ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'a.svg', 'image/svg+xml'],
        'PNG cụt': [png(300, 300).subarray(0, 20), 'a.png'], 'quá nhỏ': [png(100, 300), 'a.png'], 'quá lớn': [Buffer.concat([png(300, 300), Buffer.alloc(5 * 1024 * 1024)]), 'a.png'], 'file rỗng': [Buffer.alloc(0), 'a.png'],
    };
    for (const [name, args] of Object.entries(cases)) {
        assert.equal((await upload(...args)).status, 422, name);
    }
    assert.equal(value('SELECT COUNT(*) FROM product_images WHERE product_id = ?', id), '0');

    assert.equal((await upload(png(300, 300), '../../shell.php')).status, 303);
    assert.equal((await upload(png(320, 320), 'b.php.png')).status, 303);
    const images = rows('SELECT id, path FROM product_images WHERE product_id = ? ORDER BY sort_order', id);
    images.forEach((image) => assert.match(image.path, /^uploads\/products\/[0-9a-f]{32}\.png$/));
    const file = await guest.get(`/${images[0].path}`);
    assert.deepEqual([file.status, file.headers['content-type'], file.headers['x-content-type-options']], [200, 'image/png', 'nosniff']);
    await admin.put(`/admin/images/${images[1].id}`);
    assert.equal(value('SELECT path FROM product_images WHERE product_id = ? ORDER BY sort_order, id LIMIT 1', id), images[1].path, 'ảnh đại diện mới');
    await admin.delete(`/admin/images/${images[0].id}`);
    assert.deepEqual(images.map((i) => fs.existsSync(`${ROOT}/public/${i.path}`)), [false, true]);
    await admin.delete(`/admin/products/${id}`);
    assert.ok(!fs.existsSync(`${ROOT}/public/${images[1].path}`), 'xóa sản phẩm thì xóa ảnh');
});

test('File thực thi đặt trong uploads không chạy được', async () => {
    const name = `uploads/products/${randomBytes(16).toString('hex')}`;
    for (const ext of ['php', 'phtml', 'php.png', 'html']) {
        const file = `${ROOT}/public/${name}.${ext}`;
        fs.writeFileSync(file, '<?php echo 6*7; ?><b>x</b>');
        try {
            const page = await guest.get(`/${name}.${ext}`);
            assert.ok(!page.body.includes('42'), `${ext} đã chạy`);
            assert.ok(ext === 'php.png' || page.status === 403, `${ext}: ${page.status}`);
        } finally {
            fs.rmSync(file);
        }
    }
});

test('Đơn hàng: nhân viên xử lý đủ các bước, không nhảy cóc, hủy cần lý do', async () => {
    const [a] = makeProduct([[5, 2_000_000]]).variants;
    const code = codeOf(await order(customer, { [a]: 2 }));
    const move = (from, to, status_note = '') => staff.json(`/admin/orders/${code}/status`, { from, to, status_note });
    assert.ok((await staff.get(`/admin/orders?q=${code}`)).has(code) && (await staff.get('/admin/orders?status=pending')).has(code));
    assert.deepEqual([(await move('pending', 'completed')).status, (await move('confirmed', 'shipping')).status, (await move('pending', 'cancelled')).status, (await move('pending', 'xoa')).status], [409, 409, 422, 422]);
    await moveOrder(staff, code, 'confirmed', 'shipping');
    assert.equal((await move('shipping', 'cancelled', 'Khách không nhận')).status, 303);
    assert.deepEqual([value('SELECT status FROM orders WHERE code = ?', code), ...stockOf(a)], ['cancelled', 5]);
    const page = await staff.get(`/admin/orders/${code}`);
    assert.ok(page.has('Khách không nhận') && !page.body.includes('name="to"'), 'đơn đã đóng thì hết nút');
    assert.equal((await staff.get('/admin/orders/PS000000AAAAAA')).status, 404);
    checkLedger();
});

test('Kho: nhân viên nhập và giảm hàng, không cho âm, bắt ghi lý do', async () => {
    const [a] = makeProduct([[5, 1_000_000]]).variants;
    const adjust = (delta, stock_note = 'Kiểm kê') => staff.json(`/admin/stock/${a}`, { delta, stock_note });
    assert.deepEqual([(await adjust(10)).status, (await adjust(-15)).status, (await adjust(-1)).status, (await adjust(0)).status, (await adjust(5, '')).status, (await adjust('1e3')).status, (await adjust(20000)).status], [303, 303, 409, 422, 422, 422, 422]);
    assert.deepEqual(stockOf(a), [0]);
    assert.ok((await staff.get('/admin/stock?level=out')).body.includes(`/admin/stock/${a}"`));
    assert.ok((await staff.get(`/admin/stock/${a}`)).has('Kiểm kê'));
    checkLedger();
});

test('Báo cáo: doanh thu, bán chạy và sắp hết hàng khớp với đơn hoàn thành', async () => {
    const p = makeProduct([[4, 12_345_000]]);
    const before = Number(value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed'"));
    const code = codeOf(await order(customer, { [p.variants[0]]: 2 }));
    await moveOrder(staff, code, 'confirmed', 'shipping', 'completed');
    const money = (n) => n.toLocaleString('vi-VN').replace(/,/g, '.');
    const page = await admin.get('/admin/reports');
    assert.ok(page.has(money(before + 24_690_000)), 'tổng doanh thu');
    assert.ok(page.has(p.name), 'bán chạy');
    assert.ok((await admin.get('/admin')).has(p.name), 'sắp hết hàng');
    for (const year of ['1999', 'abc', '99999', '-1']) {
        assert.equal((await admin.get(`/admin/reports?year=${year}`)).status, 200, year);
    }
});

test('Hãng và màu: thêm, sửa, trùng tên, xóa', async () => {
    const name = `Hãng ${randomBytes(3).toString('hex')}`;
    assert.equal((await json('/admin/brands', { brand_name: name })).status, 303);
    assert.deepEqual([await errors('/admin/brands', { brand_name: name }), await errors('/admin/brands', { brand_name: '' }), await errors('/admin/brands', { brand_name: '手机' })], [['brand_name'], ['brand_name'], ['brand_name']]);
    const brand = value('SELECT id FROM brands WHERE name = ?', name);
    await admin.put(`/admin/brands/${brand}`, { brand_name: `${name} mới` });
    assert.ok((await admin.get('/admin/brands')).has(`${name} mới`));
    await admin.delete(`/admin/brands/${brand}`);
    assert.equal(value('SELECT COUNT(*) FROM brands WHERE id = ?', brand), '0');

    assert.equal((await json('/admin/colors', { hex: '#ABCDEF', 'names[vi]': 'Màu thử', 'names[ja]': '試し' })).status, 303);
    assert.deepEqual([await errors('/admin/colors', { hex: 'red', 'names[vi]': 'x' }), await errors('/admin/colors', { hex: '#abcdef', 'names[en]': 'x' })], [['hex'], ['names']]);
    const color = value("SELECT id FROM colors WHERE hex = '#abcdef'");
    await admin.put(`/admin/colors/${color}`, { hex: '#abcdee', 'names[vi]': XSS });
    const page = await admin.get('/admin/colors');
    assert.ok(page.has(XSS) && !page.body.includes(XSS));
    assert.deepEqual(rows('SELECT locale FROM color_translations WHERE color_id = ?', color), [{ locale: 'vi' }]);
    await admin.delete(`/admin/colors/${color}`);
    assert.equal((await json(`/admin/colors/${color}`, { _method: 'DELETE' })).status, 404);
});

test('Ẩn đánh giá: biến mất ở cửa hàng, bật lại được', async () => {
    const p = makeProduct([[5, 1_000_000]]);
    run("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, 1, 'Nội dung xấu')", p.id, adminUser.id);
    const id = value('SELECT id FROM reviews WHERE product_id = ?', p.id);
    const visible = async () => (await guest.get(`/products/${p.slug}`)).has('Nội dung xấu');
    assert.equal(await visible(), true);
    await admin.put(`/admin/reviews/${id}`, { status: 'hidden' });
    assert.deepEqual([await visible(), (await admin.get('/admin/reviews?status=hidden')).has('Nội dung xấu')], [false, true]);
    await admin.put(`/admin/reviews/${id}`, { status: 'visible' });
    assert.equal(await visible(), true);
});

test('Tài khoản: tạo nhân viên, tìm kiếm, admin không tự khóa hoặc hạ quyền mình', async () => {
    const email = `nv-${randomBytes(4).toString('hex')}@example.test`;
    const form = { name: 'Nhân Viên', email, phone: '', role: 'staff', password: PASSWORD };
    assert.deepEqual([await errors('/admin/users', { ...form, password: 'ngan' }), await errors('/admin/users', { ...form, role: 'root' }), await errors('/admin/users', { ...form, email: adminUser.email })], [['password'], ['role'], ['email']]);
    assert.equal((await json('/admin/users', form)).status, 303);
    await new Browser().login({ email });
    const list = await admin.get(`/admin/users?q=${email}&role=staff&status=active`);
    assert.ok(list.has(email) && !list.has(adminUser.email));
    const self = { name: 'Tên mới', phone: '', role: 'admin', status: 'active' };
    assert.equal((await json(`/admin/users/${adminUser.id}`, { _method: 'PUT', ...self, role: 'customer' })).status, 409);
    assert.equal((await json(`/admin/users/${adminUser.id}`, { _method: 'PUT', ...self, status: 'locked' })).status, 409);
    assert.equal((await json(`/admin/users/${adminUser.id}`, { _method: 'PUT', ...self })).status, 303);
    assert.equal((await admin.get('/admin/users')).status, 200, 'phiên admin vẫn còn');
});

test('Nhật ký: đủ thao tác, có tên đã dịch, không chứa mật khẩu', async () => {
    const actions = rows('SELECT DISTINCT action FROM audit_logs').map((r) => r.action);
    for (const action of ['product.create', 'product.update', 'product.delete', 'variant.create', 'variant.update', 'variant.delete', 'image.create', 'image.delete', 'order.status', 'stock.adjust', 'brand.save', 'brand.delete', 'color.save', 'color.delete', 'review.hidden', 'review.visible', 'user.create', 'user.update']) {
        assert.ok(actions.includes(action), action);
    }
    assert.equal(value('SELECT COUNT(*) FROM audit_logs WHERE details LIKE ?', `%${PASSWORD}%`), '0');
    for (let page = 1; page <= 3; page++) {
        const { status, body } = await admin.get(`/admin/audit?page=${page}`);
        assert.ok(status === 200 && !/audit\.[a-z]+\.[a-z]/.test(body), 'khóa dịch thô');
    }
});

test('Danh sách quản trị chịu được tham số lạ', async () => {
    for (const url of ['orders', 'stock', 'products', 'reviews', 'users', 'audit', 'reports']) {
        for (const query of ['q=%27%22%3Cb%3E&page=0', 'page=99999999999999999999&sort=x&status=x&level=x&role=x&brand=x&rating=9', 'q[]=1&status[]=1&from=2025-13-45&to[]=1&year[]=2']) {
            const page = await admin.get(`/admin/${url}?${query}`);
            assert.ok(page.status === 200 && !page.body.includes('\'"<b>'), `${url}?${query}: ${page.status}`);
        }
    }
});
