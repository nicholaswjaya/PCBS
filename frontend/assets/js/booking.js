// ==========================================
// FITUR: Form Booking, Jadwal Terbooking & Kalender Interaktif
// LOKASI HTML: frontend/user/booking.php
//
// Data fasilitas & jadwal terisi dikirim PHP lewat window.PCBS_BOOKING
// (dibaca dari database). JS hanya memberi umpan balik instan; validasi
// final tetap dilakukan server di backend/actions/booking_create.php.
// ==========================================
const BOOKING_DATA = window.PCBS_BOOKING || { today: '', facilities: {}, schedule: {} };
const FACILITY_META = BOOKING_DATA.facilities;   // { [facility_id]: {name, hint} }
const BOOKED_SCHEDULES = BOOKING_DATA.schedule;  // { [facility_id]: { 'YYYY-MM-DD': [slot] } }
function parseIsoDate(isoStr) {
    const parts = (isoStr || BOOKING_DATA.today).split('-').map(Number);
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
                    <span class="booked-slot-meta">${item.id}</span>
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
        const meta = FACILITY_META[facilitySelect.value];
        if (!meta) return;
        if (facilityHint) facilityHint.textContent = meta.hint;
        if (availabilitySubheading) availabilitySubheading.textContent = `${meta.name} \u00B7 operating hours 08:00\u201320:00`;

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

        if (!dateInput.value || dateInput.value < BOOKING_DATA.today) {
            isValid = false;
            titleMsg = 'Booking date has passed';
            bodyMsg = 'Choose today or a later date.';
        } else if (dateInput.value === BOOKING_DATA.today && startHour <= new Date().getHours()) {
            isValid = false;
            titleMsg = 'Start time has passed';
            bodyMsg = 'Choose a later start time or another date.';
        } else if (endHour <= startHour) {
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
                ? '../assets/images/check-circle-green-icon.svg'
                : '../assets/images/alert-circle-red-icon.svg';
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
        if (!dateInput.value) dateInput.value = BOOKING_DATA.today;
        setCalendarOpen(false);
        refreshAll();
    });
    startSelect.addEventListener('change', validateBookingState);
    endSelect.addEventListener('change', validateBookingState);
    purposeInput.addEventListener('input', validateBookingState);

    form.addEventListener('submit', (event) => {
        // Form dikirim ke server (POST). Cegah hanya jika validasi instan gagal,
        // dan kunci tombol agar tidak terkirim dua kali.
        if (!validateBookingState()) {
            event.preventDefault();
            return;
        }
        if (submitBtn) submitBtn.disabled = true;
    });
    refreshAll();
}

document.addEventListener('DOMContentLoaded', () => {
    initBookingForm();
});
