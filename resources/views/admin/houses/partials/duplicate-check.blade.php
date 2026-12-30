<script>
(function () {
    const checkUrl = @json(route('admin.houses.check-number'));
    const excludeId = @json($excludeId ?? null);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const fields = ['house_no', 'phone', 'mobile_primary'];
    const timers = {};
    const seq = {};
    const state = {};

    function reportError(input, message, notify) {
        let box = input.parentElement.querySelector('.js-duplicate-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'js-duplicate-error';
            box.style.cssText = 'display:none;margin-top:5px;padding:6px 9px;border-radius:5px;background:#7f1d1d !important;color:#fecaca !important;border-left:3px solid #ef4444 !important;font-size:0.82rem;font-weight:500;line-height:1.35;';
            input.parentElement.appendChild(box);
        }
        box.textContent = message;
        box.style.display = message ? 'block' : 'none';
        input.classList.toggle('is-invalid', Boolean(message));
        input.setCustomValidity(message || '');
        if (message && notify) {
            if (typeof window.cmsNotify === 'function') window.cmsNotify(message, 'error');
            else window.alert(message);
        }
    }

    async function checkField(field, notify) {
        const input = document.getElementById(field);
        if (!input) return true;

        const value = (input.value || '').trim();
        const initial = input.getAttribute('data-initial-value') || '';
        if (!value || value.toLowerCase() === 'na' || (excludeId && value.toLowerCase() === initial.toLowerCase())) {
            state[field] = true;
            reportError(input, '', false);
            return true;
        }
        if (field !== 'house_no' && !/^[0-9]{11}$/.test(value)) {
            state[field] = true;
            reportError(input, '', false);
            return true;
        }

        const params = new URLSearchParams({ field: field, value: value });
        if (excludeId) {
            params.set('exclude_id', String(excludeId));
            params.set('initial', initial);
        }
        if (field === 'house_no') {
            const city = document.getElementById('city_id');
            const sector = document.getElementById('sector_id');
            if (city && city.value) params.set('city_id', city.value);
            if (sector && sector.value) params.set('sector_id', sector.value);
        }

        const mySeq = (seq[field] = (seq[field] || 0) + 1);
        try {
            const response = await fetch(checkUrl + '?' + params.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin'
            });
            if (!response.ok) return true;
            const data = await response.json();
            if (mySeq !== seq[field]) return state[field] !== false;
            const available = data.available !== false;
            state[field] = available;
            reportError(input, available ? '' : (data.message || 'This value is already in use.'), notify);
            return available;
        } catch (e) {
            return true;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        fields.forEach(function (field) {
            const input = document.getElementById(field);
            if (!input) return;
            input.setAttribute('data-initial-value', (input.value || '').trim());
            input.addEventListener('input', function () {
                clearTimeout(timers[field]);
                timers[field] = setTimeout(function () { checkField(field, false); }, 220);
            });
            input.addEventListener('blur', function () {
                clearTimeout(timers[field]);
                checkField(field, false);
            });
        });

        ['city_id', 'sector_id'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', function () {
                clearTimeout(timers.house_no);
                timers.house_no = setTimeout(function () { checkField('house_no', false); }, 120);
            });
        });

        const form = document.getElementById('houseForm');
        if (form) {
            form.addEventListener('submit', async function (e) {
                const results = await Promise.all(fields.map(function (f) {
                    return document.getElementById(f) ? checkField(f, false) : Promise.resolve(true);
                }));
                if (results.indexOf(false) !== -1) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    const firstField = fields.find(function (f) { return state[f] === false; });
                    const firstInput = document.getElementById(firstField);
                    const box = firstInput && firstInput.parentElement.querySelector('.js-duplicate-error');
                    const msg = (box && box.textContent) || 'This value is already saved for another house.';
                    if (typeof window.cmsNotify === 'function') window.cmsNotify(msg, 'error');
                    else window.alert(msg);
                    if (firstInput) firstInput.focus();
                    return false;
                }
            }, true);
        }
    });
})();
</script>
