/* Turnos Online - front en JavaScript vanilla */
'use strict';

const state = { service: null, date: null, time: null };

const $ = (id) => document.getElementById(id);

async function api(path, options = {}) {
    const res = await fetch(path, {
        headers: { 'Content-Type': 'application/json' },
        ...options,
    });
    const body = await res.json();
    if (!body.ok) throw new Error(body.error || 'Error inesperado');
    return body.data;
}

/* --- Paso 1: servicios --- */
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
                <div>
                    <strong>${esc(s.name)}</strong>
                    <small>${esc(s.description || '')} · ${s.duration_minutes} min</small>
                </div>
                <span class="price">$ ${Number(s.price).toLocaleString('es-AR')}</span>`;
            el.onclick = () => {
                state.service = s;
                document.querySelectorAll('.service').forEach((x) => x.classList.remove('selected'));
                el.classList.add('selected');
                loadSlots();
            };
            if (i === 0) el.classList.add('selected');
            box.appendChild(el);
        });
    } catch (e) {
        box.textContent = 'No se pudieron cargar los servicios: ' + e.message;
    }
}

/* --- Paso 2: fecha y horarios --- */
function today() {
    return new Date().toLocaleDateString('en-CA'); // YYYY-MM-DD
}

async function loadSlots() {
    const box = $('slots');
    box.innerHTML = '';
    state.time = null;
    if (!state.service || !state.date) return;
    box.textContent = 'Cargando horarios...';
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
            };
            box.appendChild(b);
        });
    } catch (e) {
        box.textContent = e.message;
    }
}

/* --- Paso 3: reservar --- */
async function book(ev) {
    ev.preventDefault();
    const out = $('result');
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
                name: $('name').value,
                email: $('email').value,
                phone: $('phone').value,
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

/* --- Mis turnos: consulta y cancelación --- */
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
                <span>${b.booking_date} ${b.start_time.slice(0, 5)} hs · ${esc(b.service)}
                ${b.status === 'cancelled' ? '· <em>cancelado</em>' : ''}</span>`;
            if (b.status === 'confirmed') {
                const btn = document.createElement('button');
                btn.textContent = 'Cancelar';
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

function esc(s) {
    return String(s).replace(/[&<>"']/g, (c) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

/* --- init --- */
$('date').min = today();
$('date').value = today();
$('date').onchange = () => { state.date = $('date').value; loadSlots(); };
state.date = today();
$('booking-form').onsubmit = book;
$('my-bookings-btn').onclick = loadMyBookings;
loadServices().then(loadSlots);
