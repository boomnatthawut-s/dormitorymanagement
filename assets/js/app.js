// data-confirm
document.addEventListener('submit', (e) => {
    const form = e.target;
    const btn = e.submitter;
    const msg = (btn && btn.dataset.confirm) || form.dataset.confirm;
    if (msg && !confirm(msg)) {
        e.preventDefault();
        return;
    }
    if (btn && !btn.dataset.noLock) {
        setTimeout(() => { btn.disabled = true; }, 0);
        if (btn.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = btn.name;
            hidden.value = btn.value;
            form.appendChild(hidden);
        }
    }
});

// preview รูปก่อนอัปโหลด
document.querySelectorAll('.dropzone').forEach((zone) => {
    const input = zone.querySelector('input[type=file]');
    const holder = zone.querySelector('[data-preview]');
    const text = zone.querySelector('[data-text]');
    if (!input) return;
    const show = () => {
        const file = input.files[0];
        if (!file) return;
        if (text) text.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        if (holder && file.type.startsWith('image/')) {
            const url = URL.createObjectURL(file);
            holder.innerHTML = '<img src="' + url + '" alt="ตัวอย่างรูปที่เลือก">';
        }
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('drag'); }));
    ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('drag')));
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            show();
        }
    });
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    const table = document.querySelector(input.dataset.tableSearch);
    if (!table) return;
    input.addEventListener('input', () => {
        const term = input.value.trim().toLowerCase();
        table.querySelectorAll('tbody tr[data-row]').forEach((tr) => {
            tr.hidden = term !== '' && !tr.textContent.toLowerCase().includes(term);
        });
    });
});

document.querySelectorAll('[data-table-filter]').forEach((select) => {
    const table = document.querySelector(select.dataset.tableFilter);
    if (!table) return;
    select.addEventListener('change', () => {
        table.querySelectorAll('tbody tr[data-row]').forEach((tr) => {
            tr.classList.toggle('d-none', select.value !== '' && tr.dataset.status !== select.value);
        });
    });
});

// คำนวณยอดบิลตอนกรอกมิเตอร์
const baht = (n) => '฿' + n.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
document.querySelectorAll('[data-bill-calc]').forEach((form) => {
    const f = (name) => form.querySelector('[name="' + name + '"]');
    const out = (key) => form.querySelector('[data-out="' + key + '"]');
    const calc = () => {
        const prev = parseFloat(f('prev_meter').value) || 0;
        const curr = parseFloat(f('electric_meter').value);
        const rate = parseFloat(f('electric_rate').value) || 0;
        const water = parseFloat(f('water_total').value) || 0;
        const rent = parseFloat(f('room_rent').value) || 0;
        const units = isNaN(curr) ? 0 : Math.max(curr - prev, 0);
        const elec = units * rate;
        out('units').textContent = units.toLocaleString('th-TH') + ' หน่วย';
        out('electric').textContent = baht(elec);
        out('water').textContent = baht(water);
        out('rent').textContent = baht(rent);
        out('total').textContent = baht(rent + elec + water);
        const warn = out('warn');
        if (warn) warn.hidden = isNaN(curr) || curr >= prev;
    };
    form.addEventListener('input', calc);
    calc();
});

if (location.hash) {
    const trigger = document.querySelector('[data-bs-toggle="tab"][data-bs-target="' + location.hash + '"]');
    if (trigger && window.bootstrap) bootstrap.Tab.getOrCreateInstance(trigger).show();
}
document.querySelectorAll('[data-bs-toggle="tab"]').forEach((t) => {
    t.addEventListener('shown.bs.tab', () => history.replaceState(null, '', t.dataset.bsTarget));
});
