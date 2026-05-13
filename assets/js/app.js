/**
 * assets/js/app.js — Cycle'J (fixed)
 */

const APP_URL = '/cycle-j';

// ===== CSRF Helper =====
function getCSRF() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

/**
 * apiPost — kirim POST dengan FormData agar PHP bisa baca $_POST
 */
async function apiPost(url, data = {}) {
    let fd;
    if (data instanceof FormData) {
        fd = data;
        if (!fd.has('csrf_token')) fd.append('csrf_token', getCSRF());
    } else {
        fd = new FormData();
        fd.append('csrf_token', getCSRF());
        for (const [k, v] of Object.entries(data)) {
            if (Array.isArray(v)) {
                v.forEach(item => fd.append(k + '[]', item));
            } else {
                fd.append(k, v ?? '');
            }
        }
    }

    const res = await fetch(APP_URL + url, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': getCSRF(),
        },
        body: fd,
    });

    if (!res.ok) {
        let errMsg = 'HTTP ' + res.status;
        try { const j = await res.clone().json(); errMsg = j.message || errMsg; } catch(_) {}
        throw new Error(errMsg);
    }
    return res.json();
}

// ===== Alert helpers — pakai SweetAlert2 jika tersedia, fallback ke toast =====

function showSuccess(msg, onConfirm) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: msg,
            confirmButtonColor: '#98415e',
            timer: 2500,
            timerProgressBar: true,
            showConfirmButton: false,
        }).then(() => { if (onConfirm) onConfirm(); });
    } else {
        showToast('success', msg);
        if (onConfirm) setTimeout(onConfirm, 2600);
    }
}

function showError(msg) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Oops!',
            text: msg,
            confirmButtonColor: '#98415e',
        });
    } else {
        showToast('error', msg);
    }
}

function showInfo(msg) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'info',
            title: 'Info',
            text: msg,
            confirmButtonColor: '#98415e',
        });
    } else {
        showToast('info', msg);
    }
}

function showConfirm(msg, title) {
    if (typeof Swal !== 'undefined') {
        return Swal.fire({
            icon: 'warning',
            title: title || 'Konfirmasi',
            text: msg,
            showCancelButton: true,
            confirmButtonColor: '#ba1a1a',
            cancelButtonColor: '#867276',
            confirmButtonText: 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
        }).then(r => r.isConfirmed);
    }
    return Promise.resolve(confirm(msg));
}

// ===== Toast fallback (jika SweetAlert2 belum dimuat) =====
function showToast(type, msg) {
    const colors = {
        success: { bg:'#d4f4e2', text:'#1a5c3a', icon:'check_circle' },
        error:   { bg:'#ffdad6', text:'#93000a', icon:'error' },
        warning: { bg:'#ffeed0', text:'#7a4b00', icon:'warning' },
        info:    { bg:'#dbeeff', text:'#004e8c', icon:'info' },
    };
    const c = colors[type] || colors.info;
    const el = document.createElement('div');
    el.style.cssText = [
        'position:fixed','top:1rem','left:50%','transform:translateX(-50%)',
        'z-index:9999','display:flex','align-items:center','gap:.5rem',
        `background:${c.bg}`,`color:${c.text}`,
        'padding:.75rem 1.25rem','border-radius:1rem',
        'font-size:.9rem','font-weight:600',
        'box-shadow:0 8px 24px rgba(0,0,0,.14)',
        'max-width:90vw','white-space:nowrap',
    ].join(';');
    el.innerHTML = `<span class="material-symbols-outlined" style="font-size:18px">${c.icon}</span>${msg}`;
    document.body.appendChild(el);
    setTimeout(() => {
        el.style.transition = 'opacity .3s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 320);
    }, 3000);
}

// ===== Date formatter =====
const BULAN       = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const BULAN_SHORT = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

function formatDateID(dateStr, short=false) {
    if (!dateStr) return '–';
    const d = new Date(dateStr + 'T00:00:00');
    return `${d.getDate()} ${(short?BULAN_SHORT:BULAN)[d.getMonth()+1]} ${d.getFullYear()}`;
}

// ===== Loading button =====
function setButtonLoading(btn, loading, orig) {
    if (loading) {
        btn.disabled = true;
        btn._orig = btn.innerHTML;
        btn.innerHTML = '<span class="material-symbols-outlined" style="font-size:18px;animation:spin 1s linear infinite;display:inline-block">autorenew</span> Memproses...';
    } else {
        btn.disabled = false;
        btn.innerHTML = orig || btn._orig || 'Simpan';
    }
}

// Spin keyframe
document.head.insertAdjacentHTML('beforeend','<style>@keyframes spin{to{transform:rotate(360deg)}}</style>');
