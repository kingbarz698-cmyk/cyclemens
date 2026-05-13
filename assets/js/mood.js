/**
 * assets/js/mood.js
 * Mood & symptom interaction helpers for Cycle'J
 */

// ===== Auto-save on mood select (optional: uncomment to enable) =====
// document.addEventListener('DOMContentLoaded', () => {
//     document.querySelectorAll('#mood-buttons button').forEach(btn => {
//         btn.addEventListener('click', () => {
//             if (typeof saveMood === 'function') {
//                 setTimeout(saveMood, 300);
//             }
//         });
//     });
// });

// ===== Symptom chip keyboard accessibility =====
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-symptom]').forEach(btn => {
        btn.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                btn.click();
            }
        });
    });

    document.querySelectorAll('[data-mood]').forEach(btn => {
        btn.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                btn.click();
            }
        });
    });
});
