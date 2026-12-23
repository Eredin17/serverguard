document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);

    // นาฬิกา
    const tick = () => {
        if ($('clock')) $('clock').textContent = new Date().toLocaleString('th-TH', { dateStyle: 'medium', timeStyle: 'medium' });
    };
    tick();
    setInterval(tick, 1000);

    // ปฏิทินเลือกวันที่ (แสดง วัน/เดือน/ปี พ.ศ.) แทนช่องวันที่ของเบราว์เซอร์
    const calInputs = document.querySelectorAll('input[type="date"]');
    if (calInputs.length) {
        const monthNames = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        const weekdays = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
        const pad = (n) => String(n).padStart(2, '0');
        const toIso = (y, m, d) => y + '-' + pad(m) + '-' + pad(d);
        const toShow = (y, m, d) => pad(d) + '/' + pad(m) + '/' + (y + 543);

        const style = document.createElement('style');
        style.textContent = `
        .dp-wrap{position:relative;min-width:170px}
        .dp-wrap input{width:100%;padding-right:38px;cursor:pointer}
        .dp-icon{position:absolute;right:12px;top:50%;transform:translateY(-50%);pointer-events:none}
        .dp-pop{position:fixed;z-index:9999;width:292px;padding:12px;border-radius:14px;color:#fff;font-family:inherit;
            background:linear-gradient(160deg,#ffffff1c,#ffffff05 28%,transparent 29%),linear-gradient(145deg,#2a0b11,#0d0407 70%);
            border:1px solid #ff3d4f99;box-shadow:0 0 40px #ff1f3566,0 20px 50px #000c}
        .dp-pop[hidden]{display:none}
        .dp-head{display:flex;gap:6px;align-items:center;margin-bottom:10px}
        .dp-head select{flex:1;min-width:0;background:#0b0406;color:#fff;border:1px solid #ff3d4f66;border-radius:8px;padding:6px 4px;font:inherit}
        .dp-head button,.dp-foot button{background:linear-gradient(180deg,#3a0f16,#1a0509);color:#fff;border:1px solid #ff3d4f77;border-radius:8px;padding:6px 11px;cursor:pointer;font:inherit}
        .dp-head button:hover,.dp-foot button:hover{filter:brightness(1.3)}
        .dp-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:3px;text-align:center}
        .dp-wd{font-size:12px;color:#ff8a93;padding:4px 0}
        .dp-day{background:transparent;border:1px solid transparent;color:#f0e1e3;border-radius:8px;padding:7px 0;cursor:pointer;font:inherit}
        .dp-day:hover{background:#ff1f3533;border-color:#ff3d4f88}
        .dp-day.today{border-color:#ff8a93}
        .dp-day.sel{background:linear-gradient(180deg,#ff5a67,#c0101f);border-color:#ff8a93;box-shadow:0 0 14px #ff1f35aa;color:#fff}
        .dp-foot{display:flex;justify-content:space-between;margin-top:10px}
        @media print{.dp-pop{display:none!important}}`;
        document.head.append(style);

        const pop = document.createElement('div');
        pop.className = 'dp-pop';
        pop.hidden = true;
        document.body.append(pop);
        let current = null;

        const place = () => {
            if (!current) return;
            const r = current.text.getBoundingClientRect();
            const h = pop.offsetHeight, w = pop.offsetWidth;
            let top = r.bottom + 6;
            if (top + h > window.innerHeight - 8 && r.top - h - 6 > 8) top = r.top - h - 6;
            pop.style.top = top + 'px';
            pop.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
        };
        const close = () => { pop.hidden = true; current = null; };
        const choose = (y, m, d) => {
            current.hidden.value = toIso(y, m, d);
            current.text.value = toShow(y, m, d);
            current.hidden.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        };
        const render = () => {
            const { y, m } = current.view;
            const first = new Date(y, m - 1, 1).getDay();
            const total = new Date(y, m, 0).getDate();
            const now = new Date();
            const today = toIso(now.getFullYear(), now.getMonth() + 1, now.getDate());
            const picked = current.hidden.value;
            const yFrom = Math.min(now.getFullYear() - 10, y), yTo = Math.max(now.getFullYear() + 15, y);
            let yearOpts = '';
            for (let i = yTo; i >= yFrom; i--) yearOpts += `<option value="${i}"${i === y ? ' selected' : ''}>${i + 543}</option>`;
            const monthOpts = monthNames.map((n, i) => `<option value="${i + 1}"${i + 1 === m ? ' selected' : ''}>${n}</option>`).join('');
            let days = '';
            for (let i = 0; i < first; i++) days += '<span></span>';
            for (let d = 1; d <= total; d++) {
                const v = toIso(y, m, d);
                days += `<button type="button" class="dp-day${v === picked ? ' sel' : ''}${v === today ? ' today' : ''}" data-d="${d}">${d}</button>`;
            }
            pop.innerHTML = `<div class="dp-head"><button type="button" data-nav="-1">‹</button><select data-m>${monthOpts}</select><select data-y>${yearOpts}</select><button type="button" data-nav="1">›</button></div>`
                + `<div class="dp-grid">${weekdays.map((w) => `<span class="dp-wd">${w}</span>`).join('')}${days}</div>`
                + '<div class="dp-foot"><button type="button" data-clear>ล้าง</button><button type="button" data-today>วันนี้</button></div>';
            place();
        };
        const openFor = (entry) => {
            current = entry;
            const [y, m] = entry.hidden.value ? entry.hidden.value.split('-').map(Number) : [new Date().getFullYear(), new Date().getMonth() + 1];
            current.view = { y, m };
            pop.hidden = false;
            render();
        };

        pop.addEventListener('click', (e) => {
            const t = e.target.closest('button');
            if (!t || !current) return;
            if (t.dataset.nav) {
                const v = current.view;
                v.m += Number(t.dataset.nav);
                if (v.m < 1) { v.m = 12; v.y--; } else if (v.m > 12) { v.m = 1; v.y++; }
                render();
            } else if (t.dataset.d) {
                choose(current.view.y, current.view.m, Number(t.dataset.d));
            } else if (t.hasAttribute('data-clear')) {
                current.hidden.value = '';
                current.text.value = '';
                current.hidden.dispatchEvent(new Event('change', { bubbles: true }));
                close();
            } else if (t.hasAttribute('data-today')) {
                const n = new Date();
                choose(n.getFullYear(), n.getMonth() + 1, n.getDate());
            }
        });
        pop.addEventListener('change', (e) => {
            if (!current) return;
            if (e.target.matches('[data-m]')) current.view.m = Number(e.target.value);
            if (e.target.matches('[data-y]')) current.view.y = Number(e.target.value);
            render();
        });
        document.addEventListener('mousedown', (e) => {
            if (!pop.hidden && !pop.contains(e.target) && !(current && current.text === e.target)) close();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
        window.addEventListener('scroll', place, true);
        window.addEventListener('resize', place);

        calInputs.forEach((hidden) => {
            const [y, m, d] = (hidden.value || '').split('-').map(Number);
            const wrap = document.createElement('div');
            wrap.className = 'dp-wrap';
            const text = document.createElement('input');
            text.type = 'text';
            text.readOnly = true;
            text.autocomplete = 'off';
            text.placeholder = 'วว/ดด/ปปปป';
            if (hidden.id) { text.id = hidden.id; hidden.removeAttribute('id'); }
            if (hidden.getAttribute('style')) text.setAttribute('style', hidden.getAttribute('style'));
            if (y) text.value = toShow(y, m, d);
            const icon = document.createElement('span');
            icon.className = 'dp-icon';
            icon.textContent = '📅';
            hidden.type = 'hidden';
            hidden.after(wrap);
            wrap.append(text, icon);
            const entry = { hidden, text };
            text.addEventListener('click', () => openFor(entry));
            text.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openFor(entry); } });
        });
    }

    // ปุ่มบันทึกเซนเซอร์ (มีเฉพาะหน้าเซนเซอร์)
    const button = $('save-sensor-btn');
    if (!button) return;

    const show = (type, text) => {
        $('save-status').className = 'alert ' + type;
        $('save-status').textContent = text;
    };

    button.addEventListener('click', async () => {
        const temperature = $('edit-temperature').value;
        const humidity = $('edit-humidity').value;
        const smoke = $('edit-smoke').value;

        if (temperature === '' || humidity === '') {
            show('warning', 'กรุณากรอกอุณหภูมิและความชื้นให้ครบ');
            return;
        }

        button.disabled = true;
        show('warning', 'กำลังบันทึกข้อมูล...');

        try {
            const response = await fetch(window.SERVERGUARD_API, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ mode: 'manual', temperature, humidity, smoke })
            });
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch {
                throw new Error('เซิร์ฟเวอร์ตอบกลับผิดพลาด: ' + text.replace(/<[^>]*>/g, '').slice(0, 200));
            }
            if (!data.ok) throw new Error(data.message);

            // ผิดปกติไปหน้าแจ้งเตือน ปกติโหลดหน้าใหม่ให้ข้อมูลอัปเดต
            if (data.alerts > 0) {
                window.location.href = 'alerts.php';
            } else {
                window.location.reload();
            }
        } catch (error) {
            show('danger', 'บันทึกไม่สำเร็จ: ' + error.message);
            button.disabled = false;
        }
    });
});