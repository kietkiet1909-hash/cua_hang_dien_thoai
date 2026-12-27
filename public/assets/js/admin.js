// Chú giải của biểu đồ doanh thu: rê chuột hoặc dùng phím Tab đều xem được cùng thông tin.
'use strict';

document.querySelectorAll('[data-chart]').forEach((chart) => {
    const tooltip = chart.querySelector('.tooltip');
    const show = (bar) => {
        const value = document.createElement('strong');
        value.textContent = bar.dataset.value;
        tooltip.replaceChildren(value, `${bar.dataset.label} · ${bar.dataset.detail}`);
        tooltip.hidden = false;
        const anchor = (bar.querySelector('.mark') || bar.querySelector('.hit')).getBoundingClientRect();
        const box = chart.getBoundingClientRect();
        const half = tooltip.offsetWidth / 2;
        const center = anchor.left + anchor.width / 2 - box.left;
        const top = Math.max(tooltip.offsetHeight, anchor.top - box.top - 8);
        tooltip.style.left = `${Math.min(Math.max(center, half), box.width - half) + chart.scrollLeft}px`;
        tooltip.style.top = `${top}px`;
    };
    const hide = () => { tooltip.hidden = true; };
    chart.querySelectorAll('.bar').forEach((bar) => {
        bar.addEventListener('pointerenter', () => show(bar));
        bar.addEventListener('pointerleave', hide);
        bar.addEventListener('focus', () => show(bar));
        bar.addEventListener('blur', hide);
    });
});
