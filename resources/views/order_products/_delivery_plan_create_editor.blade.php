{{-- Calcula as entregas pela quantidade de cada lote. --}}
@php
    $initialDeliveryPlan = old('delivery_plan', []);
    $deliveryRhythm = old('delivery_rhythm', 'interval');
    $deliveryInterval = old('delivery_interval', 1);
    $deliveryWeekday = old('delivery_weekday', 1);
@endphp

<div class="card bg-light border mt-2 mb-3" data-delivery-plan-editor
    data-initial-plan="{{ base64_encode(json_encode($initialDeliveryPlan)) }}"
    data-is-cif="{{ strtolower($order->withdraw) === 'entregar' ? '1' : '0' }}"
    data-schedule-url="{{ route('order_products.truck_availability') }}">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div class="mr-3">
                <h6 class="mb-1">Fracionamento e carga por entrega @includeIf('partials.change_marker')</h6>
                <small class="text-muted">O sistema calcula quantas entregas são necessárias. A última fica com a sobra. Não há entrega no sábado nem no domingo, e a quantidade de cada entrega pode ser ajustada.</small>
            </div>
            <div class="form-group mb-0 mt-2 mt-sm-0 delivery-count-field">
                <label for="delivery_count_summary" class="mb-1">Entregas</label>
                <input type="text" id="delivery_count_summary" class="form-control form-control-sm" readonly value="">
            </div>
        </div>

        <div class="row align-items-end mb-3">
            <div class="col-lg-4 col-md-6">
                <div class="form-group mb-md-0">
                    <label for="delivery_rhythm">Ritmo das entregas</label>
                    <select id="delivery_rhythm" name="delivery_rhythm" class="form-control @error('delivery_rhythm') is-invalid @enderror">
                        <option value="interval" @selected($deliveryRhythm === 'interval')>Intervalo de dias</option>
                        <option value="weekday" @selected($deliveryRhythm === 'weekday')>Dia da semana</option>
                    </select>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 {{ $deliveryRhythm === 'weekday' ? 'd-none' : '' }}" id="delivery_interval_wrap">
                <div class="form-group mb-md-0">
                    <label for="delivery_interval">A cada quantos dias</label>
                    <input type="number" id="delivery_interval" name="delivery_interval" min="1" max="365" step="1"
                        class="form-control @error('delivery_interval') is-invalid @enderror"
                        value="{{ $deliveryInterval }}">
                    <small class="form-text text-muted">Conta dias corridos. Se cair no sábado ou no domingo, vai para a segunda.</small>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 {{ $deliveryRhythm === 'weekday' ? '' : 'd-none' }}" id="delivery_weekday_wrap">
                <div class="form-group mb-md-0">
                    <label for="delivery_weekday">Entregar toda</label>
                    <select id="delivery_weekday" name="delivery_weekday" class="form-control @error('delivery_weekday') is-invalid @enderror">
                        <option value="1" @selected((int) $deliveryWeekday === 1)>Segunda-feira</option>
                        <option value="2" @selected((int) $deliveryWeekday === 2)>Terça-feira</option>
                        <option value="3" @selected((int) $deliveryWeekday === 3)>Quarta-feira</option>
                        <option value="4" @selected((int) $deliveryWeekday === 4)>Quinta-feira</option>
                        <option value="5" @selected((int) $deliveryWeekday === 5)>Sexta-feira</option>
                    </select>
                    <small class="form-text text-muted">A primeira data permanece. As seguintes seguem este dia.</small>
                </div>
            </div>
        </div>

        <div id="delivery_plan_empty" class="alert alert-secondary mb-0">
            Informe a quantidade e a quantidade por entrega para montar o planejamento.
        </div>
        <div id="delivery_plan_rows" class="d-none"></div>
    </div>
</div>

@push('css')
    <style>
        .delivery-count-field { min-width: 280px; }
        .delivery-schedule { white-space: normal; line-height: 1.35; }
        .delivery-load-card { border-left: 3px solid #007bff; }
        .delivery-calculated-value { font-weight: 600; background: #fff; }
        .delivery-date-calendar { position: relative; }
        .delivery-date-calendar .delivery-plan-date-picker {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
    </style>
@endpush

@push('js')
    <script>
        (function() {
            const editor = document.querySelector('[data-delivery-plan-editor]');
            const quant = document.querySelector('#quant');
            const perDeliveryField = document.querySelector('#quantity_per_delivery');
            const deliveryDate = document.querySelector('#delivery_date');
            const summary = document.querySelector('#delivery_count_summary');
            const rowsContainer = document.querySelector('#delivery_plan_rows');
            const emptyMessage = document.querySelector('#delivery_plan_empty');
            const initialPlan = JSON.parse(atob(editor.dataset.initialPlan || 'W10='));
            const isCif = editor.dataset.isCif === '1';
            const scheduleUrl = editor.dataset.scheduleUrl;
            const maxDeliveries = 100;
            const rhythmField = document.querySelector('#delivery_rhythm');
            const intervalField = document.querySelector('#delivery_interval');
            const weekdayField = document.querySelector('#delivery_weekday');
            const intervalWrap = document.querySelector('#delivery_interval_wrap');
            const weekdayWrap = document.querySelector('#delivery_weekday_wrap');

            function parseQuantity(value) {
                return Number(String(value || '').replace(/\D/g, '')) || 0;
            }

            function addDays(date, days) {
                const parts = String(date || '').split('-').map(Number);
                if (parts.length !== 3 || parts.some(Number.isNaN)) return date;
                const result = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
                result.setUTCDate(result.getUTCDate() + days);
                return result.toISOString().slice(0, 10);
            }

            function isNonDeliveryDay(date) {
                const parts = String(date || '').split('-').map(Number);
                if (parts.length !== 3 || parts.some(Number.isNaN)) return false;
                const day = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2])).getUTCDay();
                return day === 0 || day === 6;
            }

            function nextBusinessDay(date) {
                let current = date;
                while (isNonDeliveryDay(current)) {
                    current = addDays(current, 1);
                }
                return current;
            }

            function businessDayAfter(date) {
                return nextBusinessDay(addDays(date, 1));
            }

            function weekdayIso(date) {
                const parts = String(date || '').split('-').map(Number);
                if (parts.length !== 3 || parts.some(Number.isNaN)) return 0;
                const day = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2])).getUTCDay();
                return day === 0 ? 7 : day;
            }

            function currentRhythm() {
                return rhythmField && rhythmField.value === 'weekday' ? 'weekday' : 'interval';
            }

            function currentInterval() {
                const value = Number(intervalField && intervalField.value);
                return value >= 1 ? Math.min(365, Math.floor(value)) : 1;
            }

            function currentWeekday() {
                const value = Number(weekdayField && weekdayField.value);
                return value >= 1 && value <= 5 ? value : 1;
            }

            function nextDateAfter(previousDate) {
                if (currentRhythm() === 'weekday') {
                    let current = addDays(previousDate, 1);
                    const wanted = currentWeekday();
                    while (weekdayIso(current) !== wanted) {
                        current = addDays(current, 1);
                    }
                    return nextBusinessDay(current);
                }

                return nextBusinessDay(addDays(previousDate, currentInterval()));
            }

            function syncRhythmFields() {
                const weekdayMode = currentRhythm() === 'weekday';
                intervalWrap.classList.toggle('d-none', weekdayMode);
                weekdayWrap.classList.toggle('d-none', !weekdayMode);
            }

            function applyRhythmToFollowingDates() {
                const fields = Array.from(rowsContainer.querySelectorAll('.delivery-plan-date'));
                if (!fields.length) return;

                if (!fields[0].value || isNonDeliveryDay(fields[0].value)) {
                    fields[0].value = nextBusinessDay(deliveryDate.value);
                    fields[0].dataset.manualDate = '';
                    fields[0].dataset.acceptedDate = fields[0].value;
                }

                for (let index = 1; index < fields.length; index++) {
                    fields[index].value = nextDateAfter(fields[index - 1].value);
                    fields[index].dataset.acceptedDate = fields[index].value;
                    fields[index].dataset.manualDate = '';
                }

                syncDateControls();
                refreshSchedule();
            }

            function formatDate(date) {
                return /^\d{4}-\d{2}-\d{2}$/.test(date || '')
                    ? date.split('-').reverse().join('/')
                    : '';
            }

            function maskDate(value) {
                const digits = String(value || '').replace(/\D/g, '').slice(0, 8);
                if (digits.length <= 2) return digits;
                if (digits.length <= 4) return `${digits.slice(0, 2)}/${digits.slice(2)}`;
                return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
            }

            function parseDate(value) {
                const match = String(value || '').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
                if (!match) return '';

                const day = Number(match[1]);
                const month = Number(match[2]);
                const year = Number(match[3]);
                const date = new Date(Date.UTC(year, month - 1, day));
                if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
                    return '';
                }

                return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            }

            // Monta os lotes cheios e, se houver resto, uma última entrega menor.
            function deliveryLots(total, perDelivery) {
                if (total <= 0 || perDelivery <= 0) return [];
                if (perDelivery >= total) return [total];

                const fullCount = Math.floor(total / perDelivery);
                const remainder = total % perDelivery;
                const lots = Array(fullCount).fill(perDelivery);
                if (remainder > 0) lots.push(remainder);
                return lots;
            }

            function summaryText(lots) {
                if (!lots.length) return '';
                const label = lots.length === 1 ? 'entrega' : 'entregas';
                if (lots.every(lot => lot === lots[0])) {
                    return `${lots.length.toLocaleString('pt-BR')} ${label} de ${lots[0].toLocaleString('pt-BR')}`;
                }

                return `${lots.length.toLocaleString('pt-BR')} ${label}`;
            }

            function showMessage(message) {
                summary.value = '';
                rowsContainer.classList.add('d-none');
                rowsContainer.innerHTML = '';
                emptyMessage.textContent = message;
                emptyMessage.classList.remove('d-none');
            }

            // Divide a quantidade da entrega em paletes cheios e, se sobrar, mais um palete.
            function palletSplit(quantity, capacity) {
                const qty = Number(quantity) || 0;
                const cap = Number(capacity) || 0;
                if (qty <= 0) return { types: [], counts: [] };
                if (cap < 1 || cap >= qty) return { types: [qty], counts: [1] };

                const full = Math.floor(qty / cap);
                const remainder = qty % cap;
                if (remainder === 0) return { types: [cap], counts: [full] };
                return { types: [cap, remainder], counts: [full, 1] };
            }

            function palletSummary(types, counts) {
                const parts = [];
                types.forEach((type, index) => {
                    const capacity = Number(type) || 0;
                    const count = Number(counts[index]) || 0;
                    if (capacity > 0 && count > 0) {
                        parts.push(`${count.toLocaleString('pt-BR')} ${count === 1 ? 'palete' : 'paletes'} de ${capacity.toLocaleString('pt-BR')}`);
                    }
                });
                return parts.length ? `${parts.join(' e ')}.` : '';
            }

            function currentPlan() {
                return Array.from(rowsContainer.querySelectorAll('.delivery-load-card')).map(card => ({
                    date: card.querySelector('.delivery-plan-date')?.value || '',
                    manual: card.querySelector('.delivery-plan-date')?.dataset.manualDate === '1',
                    quantity: Number(card.dataset.quantity) || 0,
                    pallet_capacity: parseQuantity(card.querySelector('.delivery-pallet-capacity')?.value)
                }));
            }

            function resolveDate(index, savedDate, previousDate) {
                const fallbackDate = index === 0
                    ? nextBusinessDay(deliveryDate.value)
                    : nextDateAfter(previousDate);
                const saved = /^\d{4}-\d{2}-\d{2}$/.test(savedDate || '') ? savedDate : '';
                if (saved && !isNonDeliveryDay(saved)) return saved;
                return fallbackDate;
            }

            // Monta as entregas e o palete de cada uma.
            function render(lots, savedPlan = []) {
                let previousDate = '';
                let html = '';
                lots.forEach((lot, index) => {
                    const saved = savedPlan[index] || {};
                    const date = resolveDate(index, saved.date, previousDate);
                    previousDate = date;
                    const isRemainder = index === lots.length - 1 && lot !== lots[0];
                    const capacity = Number(saved.pallet_capacity) || 0;
                    const split = palletSplit(lot, capacity);
                    let palletFields = '';
                    split.types.forEach((type, slot) => {
                        palletFields += `<input type="hidden" name="delivery_plan[${index}][palete_tipo][${slot}]" value="${type}">`;
                        palletFields += `<input type="hidden" name="delivery_plan[${index}][palete_quant][${slot}]" value="${split.counts[slot]}">`;
                    });

                    html += `<div class="card delivery-load-card mb-3" data-quantity="${lot}">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-center py-2">
                            <strong>Entrega ${index + 1}${isRemainder ? ' (sobra)' : ''} @includeIf('partials.change_marker')</strong>
                            <span class="badge badge-light delivery-schedule">${isCif ? 'Consultando entregas...' : 'Retirada pelo cliente (FOB)'}</span>
                        </div>
                        <div class="card-body py-3">
                            <input type="hidden" name="delivery_plan[${index}][quantity]" value="${lot}">
                            ${palletFields}
                            <div class="row align-items-start">
                                <div class="col-lg-3 col-md-4 form-group mb-md-0">
                                    <label>Quantidade da entrega</label>
                                    <input type="text" class="form-control delivery-quantity-input" value="${lot.toLocaleString('pt-BR')}" inputmode="numeric">
                                </div>
                                <div class="col-lg-3 col-md-4 form-group mb-md-0">
                                    <label>Data prevista</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control delivery-plan-date-text" value="${formatDate(date)}"
                                            placeholder="dd/mm/aaaa" inputmode="numeric" maxlength="10" autocomplete="off" required>
                                        <div class="input-group-append delivery-date-calendar">
                                            <span class="input-group-text"><i class="fa fa-calendar-alt"></i></span>
                                            <input type="date" class="delivery-plan-date-picker" value="${date}"
                                                aria-label="Selecionar data no calendário">
                                        </div>
                                    </div>
                                    <input type="hidden" name="delivery_plan[${index}][date]" class="delivery-plan-date"
                                        value="${date}" data-accepted-date="${date}"${saved.manual ? ' data-manual-date="1"' : ''}>
                                </div>
                                <div class="col-lg-6 col-md-4 form-group mb-0">
                                    <label>Capacidade do palete</label>
                                    <input type="text" class="form-control delivery-pallet-capacity" name="delivery_plan[${index}][pallet_capacity]"
                                        value="${capacity > 0 ? capacity : ''}" inputmode="numeric" placeholder="Ex.: 261">
                                    <small class="form-text text-muted delivery-pallet-summary">${palletSummary(split.types, split.counts)}</small>
                                </div>
                            </div>
                        </div>
                    </div>`;
                });

                rowsContainer.innerHTML = html;
                rowsContainer.classList.remove('d-none');
                emptyMessage.classList.add('d-none');
                summary.value = summaryText(lots);
                bindDateControls();
                bindQuantityControls();
                bindCapacityControls();
                refreshSchedule();
            }

            function bindCapacityControls() {
                rowsContainer.querySelectorAll('.delivery-pallet-capacity').forEach(field => {
                    field.addEventListener('input', function() {
                        updatePalletFields(this.closest('.delivery-load-card'), parseQuantity(this.value));
                    });
                    field.addEventListener('blur', function() {
                        const capacity = parseQuantity(this.value);
                        this.value = capacity > 0 ? String(capacity) : '';
                        updatePalletFields(this.closest('.delivery-load-card'), capacity);
                    });
                });
            }

            function updatePalletFields(card, capacity) {
                const quantity = Number(card.dataset.quantity) || 0;
                const split = palletSplit(quantity, capacity);
                const named = card.querySelector('[name^="delivery_plan["]');
                const index = named?.name.match(/delivery_plan\[(\d+)\]/)?.[1] || '0';
                card.querySelectorAll('input[name*="[palete_tipo]"], input[name*="[palete_quant]"]').forEach(field => field.remove());
                let palletFields = '';
                split.types.forEach((type, slot) => {
                    palletFields += `<input type="hidden" name="delivery_plan[${index}][palete_tipo][${slot}]" value="${type}">`;
                    palletFields += `<input type="hidden" name="delivery_plan[${index}][palete_quant][${slot}]" value="${split.counts[slot]}">`;
                });
                card.querySelector('input[name*="[quantity]"]').insertAdjacentHTML('afterend', palletFields);
                card.querySelector('.delivery-pallet-summary').textContent = palletSummary(split.types, split.counts);
            }

            function bindDateControls() {
                rowsContainer.querySelectorAll('.delivery-plan-date-text').forEach(field => {
                    field.addEventListener('focus', function() {
                        this.select();
                    });
                    field.addEventListener('mouseup', function(event) {
                        event.preventDefault();
                        this.select();
                    });
                    field.addEventListener('input', function() {
                        this.value = maskDate(this.value);
                        const date = parseDate(this.value);
                        this.setCustomValidity(date ? '' : 'Informe uma data válida.');
                        if (!date) return;
                        const hidden = this.closest('.form-group').querySelector('.delivery-plan-date');
                        hidden.value = date;
                        recalculateDates({ currentTarget: hidden, manual: true });
                    });
                });

                rowsContainer.querySelectorAll('.delivery-plan-date-picker').forEach(field => {
                    field.addEventListener('change', function() {
                        const hidden = this.closest('.form-group').querySelector('.delivery-plan-date');
                        hidden.value = this.value;
                        recalculateDates({ currentTarget: hidden, manual: true });
                    });
                });
            }

            function syncDateControls() {
                rowsContainer.querySelectorAll('.delivery-load-card').forEach(card => {
                    const hidden = card.querySelector('.delivery-plan-date');
                    const text = card.querySelector('.delivery-plan-date-text');
                    const picker = card.querySelector('.delivery-plan-date-picker');
                    text.value = formatDate(hidden.value);
                    text.setCustomValidity('');
                    picker.value = hidden.value;
                    picker.removeAttribute('min');
                });
            }

            function recalculateDates(event) {
                const fields = Array.from(rowsContainer.querySelectorAll('.delivery-plan-date'));
                const changedIndex = fields.indexOf(event.currentTarget);
                if (changedIndex < 0) return;

                const fallbackDate = changedIndex === 0
                    ? nextBusinessDay(deliveryDate.value)
                    : nextDateAfter(fields[changedIndex - 1].value);
                const chosen = fields[changedIndex].value;

                if (event.manual && isNonDeliveryDay(chosen)) {
                    alert('Não é possível agendar entrega no sábado ou no domingo.');
                    fields[changedIndex].value = fields[changedIndex].dataset.acceptedDate || fallbackDate;
                } else if (!chosen || isNonDeliveryDay(chosen)) {
                    fields[changedIndex].value = fallbackDate;
                    fields[changedIndex].dataset.manualDate = '';
                } else {
                    fields[changedIndex].dataset.manualDate = '1';
                }

                fields[changedIndex].dataset.acceptedDate = fields[changedIndex].value;

                for (let index = changedIndex + 1; index < fields.length; index++) {
                    fields[index].value = nextDateAfter(fields[index - 1].value);
                    fields[index].dataset.acceptedDate = fields[index].value;
                    fields[index].dataset.manualDate = '';
                }

                syncDateControls();
                refreshSchedule();
            }

            function bindQuantityControls() {
                rowsContainer.querySelectorAll('.delivery-quantity-input').forEach((field, index) => {
                    field.addEventListener('focus', function() {
                        this.select();
                    });
                    field.addEventListener('blur', function() {
                        adjustFrom(index, parseQuantity(this.value));
                    });
                });
            }

            // Mantém as entregas anteriores e reparte o restante a partir da linha alterada.
            function adjustFrom(index, value) {
                const total = parseQuantity(quant.value);
                const perDelivery = parseQuantity(perDeliveryField.value);
                const saved = currentPlan();
                if (value === saved[index]?.quantity) return;
                const previousSum = saved.slice(0, index).reduce((sum, item) => sum + item.quantity, 0);
                const available = total - previousSum;

                if (value < 1 || value > available) {
                    alert(value > available
                        ? `A quantidade não pode passar de ${available.toLocaleString('pt-BR')}.`
                        : 'Informe uma quantidade válida.');
                    render(saved.map(item => item.quantity), saved);
                    return;
                }

                const tail = deliveryLots(available - value, perDelivery);
                const lots = saved.slice(0, index).map(item => item.quantity).concat([value], tail);
                if (lots.length > maxDeliveries) {
                    alert('A quantidade por entrega gera mais de 100 entregas. Aumente a quantidade por entrega.');
                    render(saved.map(item => item.quantity), saved);
                    return;
                }

                render(lots, saved);
            }

            function refreshSchedule() {
                if (!isCif) return;
                rowsContainer.querySelectorAll('.delivery-plan-date').forEach(field => {
                    const badge = field.closest('.delivery-load-card').querySelector('.delivery-schedule');
                    $.getJSON(scheduleUrl, { date: field.value })
                        .done(resp => {
                            const planned = Number(resp.planned) || 0;
                            const date = field.value.split('-').reverse().join('/');
                            badge.className = `badge delivery-schedule badge-${planned > 0 ? 'info' : 'light'}`;
                            badge.textContent = planned > 0
                                ? `${planned} ${planned === 1 ? 'entrega prevista' : 'entregas previstas'} em ${date}`
                                : `Nenhuma entrega prevista em ${date}`;
                        })
                        .fail(() => {
                            badge.className = 'badge badge-warning delivery-schedule';
                            badge.textContent = 'Entregas previstas não consultadas';
                        });
                });
            }

            function rebuild(savedPlan = currentPlan()) {
                const total = parseQuantity(quant.value);
                const perDelivery = parseQuantity(perDeliveryField.value);
                const lots = deliveryLots(total, perDelivery);

                if (!lots.length) {
                    showMessage('Informe a quantidade e a quantidade por entrega para montar o planejamento.');
                    return;
                }

                if (lots.length > maxDeliveries) {
                    showMessage('A quantidade por entrega gera mais de 100 entregas. Aumente a quantidade por entrega.');
                    return;
                }

                const aligned = savedPlan.length === lots.length ? savedPlan : [];
                render(lots, lots.map((_, index) => {
                    const row = { ...(aligned[index] || {}) };
                    if (savedPlan[index] && Object.prototype.hasOwnProperty.call(savedPlan[index], 'pallet_capacity')) {
                        row.pallet_capacity = savedPlan[index].pallet_capacity;
                    }
                    return row;
                }));
            }

            function setMinimumDate(date) {
                deliveryDate.value = date;
                const plan = currentPlan();
                const used = new Set();
                let previous = '';
                plan.forEach((item, index) => {
                    const fallback = index === 0 ? nextBusinessDay(date) : nextDateAfter(previous);
                    if (!item.manual || !item.date || isNonDeliveryDay(item.date) || used.has(item.date)) {
                        item.date = fallback;
                    }
                    while (used.has(item.date) || isNonDeliveryDay(item.date)) item.date = nextDateAfter(item.date);
                    used.add(item.date);
                    previous = item.date;
                });
                rebuild(plan);
            }

            quant.addEventListener('blur', function() {
                rebuild(currentPlan());
            });
            perDeliveryField.addEventListener('input', function() {
                rebuild(currentPlan());
            });

            if (rhythmField) {
                rhythmField.addEventListener('change', function() {
                    syncRhythmFields();
                    applyRhythmToFollowingDates();
                });
            }
            if (intervalField) {
                intervalField.addEventListener('change', applyRhythmToFollowingDates);
                intervalField.addEventListener('input', applyRhythmToFollowingDates);
            }
            if (weekdayField) {
                weekdayField.addEventListener('change', applyRhythmToFollowingDates);
            }

            window.deliveryPlanEditor = { rebuild, setMinimumDate };
            syncRhythmFields();
            rebuild(initialPlan.map(item => ({ ...item, manual: Boolean(item?.date) })));
        })();
    </script>
@endpush
