/**
 * assets/js/calendar.js
 * Calendar navigation & rendering helpers for Cycle'J
 */

// ===== Navigate Month (AJAX or full reload) =====
async function calendarNavigate(month, year) {
    try {
        window.location.href = `/cycle-j/calendar?month=${month}&year=${year}`;
    } catch (e) {
        console.error('Navigation error:', e);
    }
}

// ===== Highlight calendar days from calendarData =====
function renderCalendarHighlights(data) {
    if (!data) return;
    Object.entries(data).forEach(([date, info]) => {
        const btn = document.querySelector(`[data-date="${date}"]`);
        if (!btn) return;
        const colorMap = {
            period:    { bg: '#ffd9e1', text: '#98415e' },
            fertile:   { bg: '#e7deff', text: '#6350a8' },
            ovulation: { bg: '#ffdbca', text: '#82533a' },
        };
        const colors = colorMap[info.type];
        if (colors) {
            btn.style.backgroundColor = colors.bg;
            btn.style.color = colors.text;
        }
    });
}

// ===== On DOM ready =====
document.addEventListener('DOMContentLoaded', () => {
    if (window.CALENDAR_DATA) {
        renderCalendarHighlights(window.CALENDAR_DATA);
    }
});
