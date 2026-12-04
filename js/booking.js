// ==========================================
// FITUR: Form Booking, Jadwal Terbooking & Kalender Interaktif
// LOKASI HTML: user_pages/booking-user.html & booking-result-user.html
// ==========================================
const FACILITY_META = {
    'outdoor-court': {
        name: 'Outdoor Multipurpose Court',
        hint: 'Active \u00B7 Outdoor Sports Area \u00B7 Admin BM approval required',
        subhead: 'Outdoor Multipurpose Court \u00B7 operating hours 08:00\u201320:00'
    },
    'auditorium-1': {
        name: 'Auditorium 1',
        hint: 'Active \u00B7 Main Building \u00B7 Level 2 \u00B7 Admin BM approval required',
        subhead: 'Auditorium 1 \u00B7 operating hours 08:00\u201320:00'
    },
    'auditorium-2': {
        name: 'Auditorium 2',
        hint: 'Active \u00B7 Main Building \u00B7 Level 3 \u00B7 Admin BM approval required',
        subhead: 'Auditorium 2 \u00B7 operating hours 08:00\u201320:00'
    }
};

// Jadwal yang sudah dibooking per fasilitas & tanggal
const BOOKED_SCHEDULES = {
    'outdoor-court': {
        '2026-10-21': [
            { start: '09:00', end: '10:00', id: 'PB-261019-008', title: 'Morning conditioning session', status: 'approved' }
        ],
        '2026-10-22': [
            { start: '17:00', end: '18:00', id: 'PB-261020-011', title: 'Friendly team practice', status: 'approved' }
        ],
        '2026-10-30': [
            { start: '10:00', end: '12:00', id: 'PB-261020-012', title: 'Interfaculty team practice', status: 'approved' },
            { start: '12:00', end: '15:00', id: 'PB-261020-016', title: 'Campus sports club session', status: 'approved' }
        ]
    },
    'auditorium-1': {
        '2026-10-24': [
            { start: '13:00', end: '16:00', id: 'PB-261021-014', title: 'Student leadership seminar', status: 'pending' }
        ],
        '2026-10-30': [
            { start: '09:00', end: '12:00', id: 'PB-261020-019', title: 'Faculty guest lecture', status: 'approved' }
        ]
    },
    'auditorium-2': {
        '2026-10-27': [
            { start: '09:00', end: '11:00', id: 'PB-261021-013', title: 'Design society assembly', status: 'pending' }
        ]
    }
};

function parseIsoDate(isoStr) {
    const parts = (isoStr || '2026-10-30').split('-').map(Number);
    return new Date(parts[0], parts[1] - 1, parts[2]);
}

function toIsoDate(dateObj) {
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const d = String(dateObj.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function formatDateDisplay(dateObj) {
    const full = new Intl.DateTimeFormat('en-GB', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    }).format(dateObj);

    const shortHeading = new Intl.DateTimeFormat('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    }).format(dateObj);

    const dayTrigger = new Intl.DateTimeFormat('en-GB', {
        weekday: 'long',
        day: 'numeric',
        month: 'long'
    }).format(dateObj);

    return { full, shortHeading, dayTrigger };
}

function initBookingForm() {
    const form = document.getElementById('booking-form');
    if (!form) return;

    const facilitySelect = document.getElementById('booking-facility');
    const facilityHint = document.getElementById('facility-meta-hint');
    const dateInput = document.getElementById('booking-date');
    const startSelect = document.getElementById('booking-start-time');
    const endSelect = document.getElementById('booking-end-time');
    const purposeInput = document.getElementById('booking-purpose');
    const validationAlert = document.getElementById('booking-validation-alert');
    const validationIcon = document.getElementById('validation-icon');
    const validationTitle = document.getElementById('validation-title');
    const validationText = document.getElementById('validation-text');
    const submitBtn = document.getElementById('booking-submit-btn');

    const availabilityHeading = document.getElementById('availability-heading');
    const availabilitySubheading = document.getElementById('availability-subheading');
    const activeDateLabel = document.getElementById('active-date-label');
    const prevDateBtn = document.getElementById('prev-date-btn');
    const nextDateBtn = document.getElementById('next-date-btn');
    const calendarToggleBtn = document.getElementById('calendar-toggle-btn');

    const calendarPanel = document.getElementById('availability-calendar-panel');
    const schedulePanel = document.getElementById('availability-schedule-panel');
    const calPrevMonthBtn = document.getElementById('cal-prev-month');
    const calNextMonthBtn = document.getElementById('cal-next-month');
    const calMonthLabel = document.getElementById('cal-month-label');
    const calDaysGrid = document.getElementById('cal-days-grid');

    const bookedCountPill = document.getElementById('booked-count-pill');
    const bookedSlotsList = document.getElementById('booked-slots-list');
    const openNoteEl = document.getElementById('availability-open-note');

    // Pre-select facility if passed via ?facility=...
    const params = new URLSearchParams(window.location.search);
    const requestedFacility = params.get('facility');
    if (requestedFacility && FACILITY_META[requestedFacility]) {
        facilitySelect.value = requestedFacility;
    }

    let currentViewMonth = parseIsoDate(dateInput.value);
    currentViewMonth = new Date(currentViewMonth.getFullYear(), currentViewMonth.getMonth(), 1);

    function parseHour(timeStr) {
        return parseInt(timeStr.split(':')[0], 10);
    }

    function getBookedForSelection() {
        const facBookings = BOOKED_SCHEDULES[facilitySelect.value] || {};
        return facBookings[dateInput.value] || [];
    }

    function setCalendarOpen(isOpen) {
        if (!calendarPanel || !schedulePanel || !calendarToggleBtn) return;
        calendarPanel.hidden = !isOpen;
        schedulePanel.hidden = isOpen;
        calendarToggleBtn.classList.toggle('is-open', isOpen);
        calendarToggleBtn.setAttribute('aria-expanded', String(isOpen));
        if (isOpen) {
            const selDate = parseIsoDate(dateInput.value);
            currentViewMonth = new Date(selDate.getFullYear(), selDate.getMonth(), 1);
            renderCalendarGrid();
        }
    }

    function renderCalendarGrid() {
        if (!calDaysGrid || !calMonthLabel) return;

        const year = currentViewMonth.getFullYear();
        const month = currentViewMonth.getMonth();
        calMonthLabel.textContent = new Intl.DateTimeFormat('en-GB', {
            month: 'long',
            year: 'numeric'
        }).format(currentViewMonth);

        const firstDayOfWeek = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const selectedIso = dateInput.value;
        const facBookings = BOOKED_SCHEDULES[facilitySelect.value] || {};

        calDaysGrid.innerHTML = '';

        for (let i = 0; i < firstDayOfWeek; i += 1) {
            const emptyCell = document.createElement('span');
            emptyCell.className = 'cal-day-empty';
            calDaysGrid.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day += 1) {
            const cellDate = new Date(year, month, day);
            const cellIso = toIsoDate(cellDate);
            const hasBookings = Array.isArray(facBookings[cellIso]) && facBookings[cellIso].length > 0;

            const dayBtn = document.createElement('button');
            dayBtn.type = 'button';
            dayBtn.className = 'cal-day';
            if (cellIso === selectedIso) dayBtn.classList.add('cal-day-selected');
            if (hasBookings) dayBtn.classList.add('cal-day-has-booking');
            dayBtn.textContent = String(day);

            dayBtn.addEventListener('click', () => {
                dateInput.value = cellIso;
                setCalendarOpen(false);
                refreshAll();
            });

            calDaysGrid.appendChild(dayBtn);
        }
    }

    function renderBookedSchedule() {
        if (!bookedSlotsList) return;
        const bookings = getBookedForSelection();

        if (bookedCountPill) {
            bookedCountPill.textContent =
                bookings.length === 0 ? 'All hours open' : `${bookings.length} booked`;
        }

        bookedSlotsList.innerHTML = '';

        if (bookings.length === 0) {
            const emptyBox = document.createElement('div');
            emptyBox.className = 'booked-empty-box';
            emptyBox.innerHTML = `
                <strong>No bookings scheduled on this date</strong>
                <p>Full operating hours (08:00&ndash;20:00 WIB) are open for your booking.</p>
            `;
            bookedSlotsList.appendChild(emptyBox);

            if (openNoteEl) {
                openNoteEl.textContent =
                    'Every time slot between 08:00 and 20:00 WIB is currently available on this date.';
            }
            return;
        }

        bookings.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'booked-slot-card';
            const isPending = item.status === 'pending';
            const badgeClass = isPending ? 'badge badge-pending' : 'badge badge-approved';
            const badgeLabel = isPending ? 'Pending hold' : 'Booked';

            row.innerHTML = `
                <div class="booked-slot-info">
                    <span class="booked-slot-time">Booked &middot; ${item.start} &ndash; ${item.end}</span>
                    <span class="booked-slot-meta">${item.title} &middot; ${item.id}</span>
                </div>
                <span class="${badgeClass}">${badgeLabel}</span>
            `;
            bookedSlotsList.appendChild(row);
        });

        if (openNoteEl) {
            openNoteEl.textContent =
                'All other operating hours (08:00\u201320:00 WIB) outside the booked schedules listed above are still open and available to book.';
        }
    }

    function syncHeaderAndMeta() {
        const meta = FACILITY_META[facilitySelect.value] || FACILITY_META['outdoor-court'];
        if (facilityHint) facilityHint.textContent = meta.hint;
        if (availabilitySubheading) availabilitySubheading.textContent = meta.subhead;

        const dateObj = parseIsoDate(dateInput.value);
        const labels = formatDateDisplay(dateObj);
        if (availabilityHeading) availabilityHeading.textContent = `Availability \u00B7 ${labels.shortHeading}`;
        if (activeDateLabel) activeDateLabel.textContent = labels.dayTrigger;
    }

    function validateBookingState() {
        const startHour = parseHour(startSelect.value);
        const endHour = parseHour(endSelect.value);
        const purposeText = purposeInput.value.trim();
        const bookings = getBookedForSelection();

        const conflictingItem = bookings.find((b) => {
            const bStart = parseHour(b.start);
            const bEnd = parseHour(b.end);
            return startHour < bEnd && endHour > bStart;
        });

        let isValid = true;
        let titleMsg = '';
        let bodyMsg = '';

        if (endHour <= startHour) {
            isValid = false;
            titleMsg = 'Invalid time range selected';
            bodyMsg = 'End time must be after start time within 08:00\u201320:00 operating hours.';
        } else if (conflictingItem) {
            isValid = false;
            titleMsg = `Time conflict \u00B7 overlaps ${conflictingItem.start}\u2013${conflictingItem.end}`;
            bodyMsg = `${conflictingItem.start}\u2013${conflictingItem.end} is already booked (${conflictingItem.id}). Please select an open time outside the booked list.`;
        } else if (purposeText.length === 0) {
            isValid = false;
            titleMsg = 'Purpose of booking is required';
            bodyMsg = 'Please enter how you plan to use the facility before submitting.';
        } else {
            const hours = endHour - startHour;
            const hourLabel = hours === 1 ? '1 hour' : `${hours} hours`;
            titleMsg = `All required fields complete \u00B7 ${hourLabel} selected`;
            bodyMsg = 'End time is after start time, within 08:00\u201320:00 operating hours, and the selected time is available.';
        }

        validationAlert.classList.toggle('alert-success', isValid);
        validationAlert.classList.toggle('alert-danger', !isValid);
        if (validationIcon) {
            validationIcon.src = isValid
                ? '../images/check-circle-green-icon.svg'
                : '../images/alert-circle-red-icon.svg';
        }
        if (validationTitle) validationTitle.textContent = titleMsg;
        if (validationText) validationText.textContent = bodyMsg;
        if (submitBtn) submitBtn.disabled = !isValid;

        return isValid;
    }

    function shiftDay(offsetDays) {
        const dateObj = parseIsoDate(dateInput.value);
        dateObj.setDate(dateObj.getDate() + offsetDays);
        dateInput.value = toIsoDate(dateObj);
        setCalendarOpen(false);
        refreshAll();
    }

    function refreshAll() {
        syncHeaderAndMeta();
        renderBookedSchedule();
        if (calendarPanel && !calendarPanel.hidden) {
            renderCalendarGrid();
        }
        validateBookingState();
    }

    if (calendarToggleBtn) {
        calendarToggleBtn.addEventListener('click', () => {
            const willOpen = calendarPanel ? calendarPanel.hidden : false;
            setCalendarOpen(willOpen);
        });
    }

    if (calPrevMonthBtn) {
        calPrevMonthBtn.addEventListener('click', () => {
            currentViewMonth = new Date(currentViewMonth.getFullYear(), currentViewMonth.getMonth() - 1, 1);
            renderCalendarGrid();
        });
    }

    if (calNextMonthBtn) {
        calNextMonthBtn.addEventListener('click', () => {
            currentViewMonth = new Date(currentViewMonth.getFullYear(), currentViewMonth.getMonth() + 1, 1);
            renderCalendarGrid();
        });
    }

    if (prevDateBtn) prevDateBtn.addEventListener('click', () => shiftDay(-1));
    if (nextDateBtn) nextDateBtn.addEventListener('click', () => shiftDay(1));

    facilitySelect.addEventListener('change', refreshAll);
    dateInput.addEventListener('change', () => {
        if (!dateInput.value) dateInput.value = '2026-10-30';
        setCalendarOpen(false);
        refreshAll();
    });
    startSelect.addEventListener('change', validateBookingState);
    endSelect.addEventListener('change', validateBookingState);
    purposeInput.addEventListener('input', validateBookingState);

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!validateBookingState()) return;

        const meta = FACILITY_META[facilitySelect.value] || FACILITY_META['outdoor-court'];
        const labels = formatDateDisplay(parseIsoDate(dateInput.value));
        const hours = parseHour(endSelect.value) - parseHour(startSelect.value);

        const payload = {
            facilitySlug: facilitySelect.value,
            facilityName: meta.name,
            dateFull: labels.full,
            timeRange: `${startSelect.value}\u2013${endSelect.value}`,
            durationLabel: hours === 1 ? '1 hour' : `${hours} hours`,
            purpose: purposeInput.value.trim()
        };

        try {
            sessionStorage.setItem('pcbsLastBooking', JSON.stringify(payload));
        } catch (e) {
            // Fallback to default values
        }

        window.location.href = 'booking-result-user.html';
    });

    refreshAll();
}

function initBookingResult() {
    const singleCard = document.getElementById('outcome-card-single');
    if (!singleCard) return;

    try {
        const raw = sessionStorage.getItem('pcbsLastBooking');
        if (!raw) return;
        const booking = JSON.parse(raw);

        const titleEl = document.getElementById('result-facility-name');
        const dateEl = document.getElementById('result-date-text');
        const timeEl = document.getElementById('result-time-text');
        const purposeEl = document.getElementById('result-purpose-text');

        if (titleEl && booking.facilityName) titleEl.textContent = booking.facilityName;
        if (dateEl && booking.dateFull) dateEl.textContent = booking.dateFull;
        if (timeEl && booking.timeRange) timeEl.textContent = `${booking.timeRange} \u00B7 ${booking.durationLabel}`;
        if (purposeEl && booking.purpose) purposeEl.textContent = booking.purpose;
    } catch (e) {
        // Keep static reference defaults
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingForm();
    initBookingResult();
});
