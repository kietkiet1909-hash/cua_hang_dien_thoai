// Nhiều request thật sự chạy cùng lúc trên Apache: không bán vượt tồn, không tạo đơn trùng, không lệch sổ kho.
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { Browser, checkLedger, codeOf, makeProduct, makeUser, order, RECIPIENT, rows, start, stockOf, unlimited, value } from './client.mjs';

await start('concurrency');
const customers = [];
const people = Array.from({ length: 12 }, () => makeUser());
for (let i = 0; i < people.length; i += 4) {
    customers.push(...await Promise.all(people.slice(i, i + 4).map((u) => new Browser().login(u))));
    unlimited();
}
const staff = await Browser.as(makeUser('staff'));

/** Chuẩn bị sẵn biểu mẫu đặt hàng cho từng người, trả về hàm gửi. */
async function checkouts(browsers, items) {
    unlimited();
    const ready = [];
    for (const [i, browser] of browsers.entries()) {
        for (const [variant_id, quantity] of typeof items === 'function' ? items(i) : items) {
            assert.equal((await browser.json('/cart/add', { variant_id, quantity })).status, 200);
        }
        const page = await browser.get('/checkout');
        const data = { _csrf: page.input('_csrf'), checkout_key: page.input('checkout_key'), expected_total: page.input('expected_total'), ...RECIPIENT };
        ready.push(() => browser.request('POST', '/checkout', data, { Accept: 'application/json' }));
    }
    return ready;
}

test('12 khách cùng tranh 5 máy cuối: đúng 5 đơn, tồn về 0', async () => {
    const [a] = makeProduct([[5, 1_000_000]]).variants;
    const pages = await Promise.all((await checkouts(customers, [[a, 1]])).map((send) => send()));
    assert.deepEqual(pages.map((p) => p.status).sort(), [...Array(5).fill(303), ...Array(7).fill(409)]);
    assert.ok(pages.filter((p) => p.status === 409).every((p) => p.json.message.includes('hết hàng')));
    assert.deepEqual(stockOf(a), [0]);
    assert.equal(value('SELECT COUNT(*) FROM order_items WHERE variant_id = ?', a), '5');
    checkLedger();
    for (const b of customers) {
        await b.post('/cart/remove', { variant_id: a });
    }
});

test('Mua số lượng khác nhau cùng lúc: tổng bán ra không vượt tồn', async () => {
    const [a] = makeProduct([[10, 1_000_000]]).variants;
    await Promise.all((await checkouts(customers, (i) => [[a, i % 3 + 1]])).map((send) => send()));
    const sold = Number(value('SELECT SUM(quantity) FROM order_items WHERE variant_id = ?', a));
    assert.ok(sold <= 10 && sold >= 8, `đã bán ${sold}`);
    assert.deepEqual(stockOf(a), [10 - sold]);
    checkLedger();
    for (const b of customers) {
        await b.post('/cart/remove', { variant_id: a });
    }
});

test('Bấm "Đặt hàng" nhiều lần cùng lúc chỉ tạo một đơn', async () => {
    const [a] = makeProduct([[5, 1_000_000]]).variants;
    const [send] = await checkouts([customers[0]], [[a, 1]]);
    const pages = await Promise.all([send(), send(), send(), send()]);
    const codes = new Set(pages.map(codeOf));
    assert.ok(codes.size === 1 && !codes.has(undefined), `các mã đơn: ${[...codes]}`);
    assert.deepEqual(stockOf(a), [4]);

    // Hai thiết bị của cùng một tài khoản, cùng một giỏ hàng.
    const phone = await Browser.as(people[1]);
    const [first] = await checkouts([customers[1]], [[a, 1]]);
    const page = await phone.get('/checkout');
    const second = () => phone.request('POST', '/checkout', { _csrf: page.input('_csrf'), checkout_key: page.input('checkout_key'), expected_total: page.input('expected_total'), ...RECIPIENT }, { Accept: 'application/json' });
    const both = await Promise.all([first(), second()]);
    assert.deepEqual(both.map((p) => p.status).sort(), [303, 409], 'giỏ chỉ được đặt một lần');
    assert.deepEqual(stockOf(a), [3]);
    checkLedger();
});

test('Giỏ có hai máy theo thứ tự ngược nhau: không khóa vòng, mọi đơn đều thành công', async () => {
    const [a, b] = makeProduct([[50, 1_000_000], [50, 1_000_000]]).variants;
    const pages = await Promise.all((await checkouts(customers, (i) => (i % 2 ? [[a, 1], [b, 1]] : [[b, 1], [a, 1]]))).map((send) => send()));
    assert.deepEqual(pages.map((p) => p.status), Array(12).fill(303));
    assert.deepEqual(stockOf(a, b), [38, 38]);
    checkLedger();
});

test('Khách hủy đúng lúc nhân viên xác nhận: chỉ một bên thành công, kho khớp', async () => {
    const [a] = makeProduct([[20, 1_000_000]]).variants;
    const winners = [];
    for (let round = 0; round < 6; round++) {
        unlimited();
        const b = customers[round];
        const code = codeOf(await order(b, { [a]: 1 }));
        const [mine, theirs] = [await b.token(), await staff.token()];
        const json = { Accept: 'application/json' };
        const pages = await Promise.all([
            b.request('POST', `/account/orders/${code}/cancel`, { _csrf: mine, reason: '' }, json),
            staff.request('POST', `/admin/orders/${code}/status`, { _csrf: theirs, from: 'pending', to: 'confirmed', status_note: '' }, json),
        ]);
        assert.deepEqual(pages.map((p) => p.status).sort(), [303, 409]);
        const status = value('SELECT status FROM orders WHERE code = ?', code);
        assert.equal(status, pages[0].status === 303 ? 'cancelled' : 'confirmed');
        winners.push(status);
    }
    assert.deepEqual(stockOf(a), [20 - winners.filter((s) => s === 'confirmed').length]);
    checkLedger();
});

test('Nhập kho trong lúc khách đang đặt: không ghi đè số lượng', async () => {
    const [a] = makeProduct([[12, 1_000_000]]).variants;
    const buys = await checkouts(customers, [[a, 1]]);
    const _csrf = await staff.token();
    const restock = Array.from({ length: 4 }, () => () => staff.request('POST', `/admin/stock/${a}`, { _csrf, delta: 5, stock_note: 'Nhập hàng' }, { Accept: 'application/json' }));
    const pages = await Promise.all([...buys, ...restock].map((send) => send()));
    assert.deepEqual(pages.map((p) => p.status), Array(16).fill(303));
    assert.deepEqual(stockOf(a), [20]);
    assert.equal(rows('SELECT id FROM stock_movements WHERE variant_id = ?', a).length, 17);
    checkLedger();
});
