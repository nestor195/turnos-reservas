/* Turnos Online - front en JavaScript vanilla (Wizard + 2 solapas) */
'use strict';

const state = { service: null, date: null, time: null, step: 1 };

const $ = (id) => document.getElementById(id);

/* ==========================================================================
   API
   ========================================================================== */
async function api(path, options = {}) {
    const res = await fetch(path, {
        headers: { 'Content-Type': 'application/json' },
        ...options,
    });
    const body = await res.json();
    if (!body.ok) throw new Error(body.error || 'Error inesperado');
    return body.data;
}

/* ==========================================================================
   Pestañas (tabs)
   ========================================================================== */
function showTab(name) {
    const tabBook = $('tab-book');
    const tabMy = $('tab-my');
    const panelBook = $('panel-book');
    const panelMy = $('panel-my');
    if (name === 'book') {
        tabBook.classList.add('active');
        tabBook.setAttribute('aria-selected', 'true');
        tabMy.classList.remove('active');
        tabMy.setAttribute('aria-selected', 'false');
        panelBook.classList.add('active');
        panelMy.classList.remove('active');
    } else {
        tabMy.classList.add('active');
        tabMy.setAttribute('aria-selected', 'true');
        tabBook.classList.remove('active');
        tabBook.setAttribute('aria-selected', 'false');
        panelMy.classList.add('active');
        panelBook.classList.remove('active');
    }
}

$('tab-book').onclick = () => showTab('book');
$('tab-my').onclick = () => showTab('my');

/* ==========================================================================
   Wizard
   ========================================================================== */
const stepEls = ['wizard-step-1', 'wizard-step-2', 'wizard-step-3'];
const stepItems = document.querySelectorAll('.wizard-progress .step');

function goStep(n) {
    state.step = n;
    stepEls.forEach((s, i) => {
        $(s).classList.toggle('current', i === n - 1);
    });
    stepItems.forEach((item, i) => {
        const num = i + 1;
        item.classList.toggle('done', num < n);
        item.classList.toggle('active', num === n);
    });
    updateStepUI();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateStepUI() {
    $('wizard-next-1').disabled = !state.service;
    $('wizard-next-2').disabled = !state.date || !state.time;
}

/* ==========================================================================
   Paso 1: Servicios
   ========================================================================== */
async function loadServices() {
    const box = $('services');
    try {
        const services = await api('/api/services');
        box.innerHTML = '';
        if (services.length > 0) state.service = services[0];
        services.forEach((s, i) => {
            const el = document.createElement('div');
            el.className = 'service';
            el.innerHTML = `
                <div class="service-info">
                    <span class="service-name">${esc(s.name)}</span>
                    <span class="service-meta">${esc(s.description || '')} · ${s.duration_minutes} min</span>
                </div>
                <span class="price">$ ${Number(s.price).toLocaleString('es-AR')}</span>
                <span class="service-selected-check">✓</span>
            `;
            el.onclick = () => {
                state.service = s;
                document.querySelectorAll('.service').forEach((x) => x.classList.remove('selected'));
                el.classList.add('selected');
                updateStepUI();
                loadSlots();
                goStep(2);
            };
            if (i === 0) {
                el.classList.add('selected');
                loadSlots();
            }
            box.appendChild(el);
        });
    } catch (e) {
        box.textContent = 'No se pudieron cargar los servicios: ' + e.message;
    }
}

/* ==========================================================================
   Paso 2: Fecha y horarios
   ========================================================================== */
function today() {
    return new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD
}

async function loadSlots() {
    const box = $('wizard-slots');
    box.innerHTML = '';
    state.time = null;
    if (!state.service || !state.date) return;
    box.textContent = 'Cargando horarios…';
    try {
        const data = await api(`/api/availability?service_id=${state.service.id}&date=${state.date}`);
        box.innerHTML = '';
        if (data.slots.length === 0) {
            box.textContent = 'No hay horarios para ese día.';
            return;
        }
        data.slots.forEach((slot) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'slot' + (slot.available ? '' : ' taken');
            b.textContent = slot.time;
            b.disabled = !slot.available;
            b.onclick = () => {
                state.time = slot.time;
                document.querySelectorAll('.slot').forEach((x) => x.classList.remove('selected'));
                b.classList.add('selected');
                updateStepUI();
            };
            box.appendChild(b);
        });
    } catch (e) {
        box.textContent = e.message;
    }
}

/* ==========================================================================
   Paso 3: Reservar
   ========================================================================== */
async function book(ev) {
    ev.preventDefault();
    const out = $('wizard-result');
    if (!state.service || !state.date || !state.time) {
        out.innerHTML = '<div class="alert error">Elegí servicio, fecha y horario antes de reservar.</div>';
        return;
    }
    try {
        const data = await api('/api/bookings', {
            method: 'POST',
            body: JSON.stringify({
                service_id: state.service.id,
                date: state.date,
                time: state.time,
                name: $('wizard-name').value,
                email: $('wizard-email').value,
                phone: $('wizard-phone').value,
            }),
        });
        out.innerHTML = `
            <div class="alert ok">
                Turno reservado: <strong>${esc(data.service)}</strong>,
                ${data.date} a las ${data.time} hs.<br>
                Tu código de cancelación (guardalo):<br>
                <code>${data.cancel_token}</code>
            </div>`;
        loadSlots(); // refresca disponibilidad
    } catch (e) {
        out.innerHTML = `<div class="alert error">${esc(e.message)}</div>`;
    }
}

/* ==========================================================================
   Mis turnos (solapa 2)
   ========================================================================== */
async function loadMyBookings() {
    const box = $('my-bookings');
    const email = $('my-email').value.trim();
    box.innerHTML = '';
    if (!email) return;
    try {
        const bookings = await api('/api/my-bookings?email=' + encodeURIComponent(email));
        if (bookings.length === 0) {
            box.innerHTML = '<p class="hint">No hay próximos turnos para ese email.</p>';
            return;
        }
        bookings.forEach((b) => {
            const el = document.createElement('div');
            el.className = 'booking' + (b.status === 'cancelled' ? ' cancelled' : '');
            el.innerHTML = `
                <div class="booking-info">
                    <span>${b.booking_date} ${b.start_time.slice(0, 5)} hs · ${esc(b.service)}
                    ${b.status === 'cancelled' ? '· <em>cancelado</em>' : ''}</span>
                </div>
            `;
            if (b.status === 'confirmed') {
                const btn = document.createElement('button');
                btn.textContent = 'Cancelar';
                btn.className = 'btn btn-secondary';
                btn.style.padding = '0.35rem 0.8rem';
                btn.style.fontSize = '0.875rem';
                btn.onclick = async () => {
                    if (!confirm('¿Cancelar este turno?')) return;
                    try {
                        await api('/api/cancel', {
                            method: 'POST',
                            body: JSON.stringify({ token: b.cancel_token }),
                        });
                        loadMyBookings();
                        loadSlots();
                    } catch (e) {
                        alert(e.message);
                    }
                };
                el.appendChild(btn);
            }
            box.appendChild(el);
        });
    } catch (e) {
        box.innerHTML = `<div class="alert error">${esc(e.message)}</div>`;
    }
}

/* ==========================================================================
   Utilidades
   ========================================================================== */
function esc(s) {
    return String(s).replace(/[&<>"']/g, (c) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

/* ==========================================================================
   Inicialización
   ========================================================================== */
$('wizard-date').min = today();
$('wizard-date').value = today();
state.date = today();
$('wizard-date').onchange = () => {
    state.date = $('wizard-date').value;
    loadSlots();
    updateStepUI();
};

$('booking-form').onsubmit = book;
$('my-bookings-btn').onclick = loadMyBookings;

// Botones de navegación del wizard
$('wizard-next-1').onclick = () => goStep(2);
$('wizard-prev-2').onclick = () => goStep(1);
$('wizard-next-2').onclick = () => goStep(3);
$('wizard-prev-3').onclick = () => goStep(1);

// Ir a cualquier paso haciendo clic en el número de paso
stepItems.forEach((item, i) => {
    item.style.cursor = 'pointer';
    item.onclick = () => goStep(i + 1);
});

loadServices().then(() => {
    goStep(1);
    updateStepUI();
});
