// Tooltip functions for admin actions
let adminTooltip;
function showAdminTooltip(target, text) {
    hideAdminTooltip();
    adminTooltip = document.createElement('div');
    adminTooltip.className = 'admin-tooltip';
    adminTooltip.textContent = text;
    document.body.appendChild(adminTooltip);
    const rect = target.getBoundingClientRect();
    adminTooltip.style.left = rect.left + window.scrollX + rect.width/2 - adminTooltip.offsetWidth/2 + 'px';
    adminTooltip.style.top = rect.top + window.scrollY - adminTooltip.offsetHeight - 8 + 'px';
}
function hideAdminTooltip() {
    if (adminTooltip) {
        adminTooltip.remove();
        adminTooltip = null;
    }
}
function attachAdminActionTooltips() {
    document.querySelectorAll('.admin-action-btn').forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            showAdminTooltip(btn, btn.getAttribute('title'));
        });
        btn.addEventListener('mouseleave', function() {
            hideAdminTooltip();
        });
    });
}
const origRenderProgramsAdminUI = window.renderProgramsAdminUI;
window.renderProgramsAdminUI = function() {
    origRenderProgramsAdminUI();
    attachAdminActionTooltips();
}
// Contact Form Submission Logic
const contactSuccess = document.getElementById('contactSuccess');
function showModal(modal) {
    modal.style.display = 'flex';
    void modal.offsetHeight;
    modal.classList.add('show');
}
function hideModal(modal) {
    modal.classList.remove('show');
    setTimeout(() => {
        modal.style.display = 'none';
    }, 400);
}
const registerModal = document.getElementById('registerModal');
const adminPanel = document.getElementById('adminPanel');
const registerForm = document.getElementById('registerForm');
const registerSuccess = document.getElementById('registerSuccess');
const openRegisterModalBtn = document.getElementById('openRegisterModal');
const closeRegisterModalBtn = document.getElementById('closeRegisterModal');
const closeAdminPanel = document.getElementById('closeAdminPanel');
const logoutAdmin = document.getElementById('logoutAdmin');
openRegisterModalBtn.addEventListener('click', () => {
    showModal(registerModal);
});
closeRegisterModalBtn.addEventListener('click', () => {
    hideModal(registerModal);
    if (registerSuccess) registerSuccess.style.display = 'none';
    if (registerForm) registerForm.reset();
});
registerForm.addEventListener('submit', (e) => {
    e.preventDefault();
    (async function() {
        const regData = {
            name: document.getElementById('regName').value.trim(),
            email: document.getElementById('regEmail').value.trim(),
            phone: document.getElementById('regPhone').value.trim(),
            location: document.getElementById('regLocation').value.trim(),
            attendees: document.getElementById('regAttendees').value.trim()
        };
        try {
            const res = await fetch('api/registrations.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(regData) });
            if (!res.ok) {
                const txt = await res.text();
                registerSuccess.style.display = 'block';
                registerSuccess.style.color = 'red';
                registerSuccess.textContent = txt || ('Server error: ' + res.status);
                return;
            }
            const data = await res.json();
            if (data && data.success) {
                registerSuccess.style.display = 'block';
                registerSuccess.style.color = 'green';
                registerSuccess.textContent = 'Registration successful!';
                if (typeof updateRegistrationCounts === 'function') updateRegistrationCounts();
            } else {
                registerSuccess.style.display = 'block';
                registerSuccess.style.color = 'red';
                registerSuccess.textContent = (data && data.error) ? data.error : 'Registration failed';
            }
        } catch (err) {
            registerSuccess.style.display = 'block';
            registerSuccess.style.color = 'red';
            registerSuccess.textContent = 'Network or server error. Please try again later.';
        } finally {
            setTimeout(() => {
                hideModal(registerModal);
                registerSuccess.style.display = 'none';
                registerForm.reset();
            }, 1500);
        }
    })();
});
function showAdminPanel() {
    setAdminLoggedIn(true);
    showModal(adminPanel);
    showAdminTab('programs');
}
closeAdminPanel.addEventListener('click', () => {
    hideModal(adminPanel);
});
logoutAdmin.addEventListener('click', () => {
    setAdminLoggedIn(false);
    hideModal(adminPanel);
});
function isAdminLoggedIn() {
    return sessionStorage.getItem('adminLoggedIn') === 'true';
}
function setAdminLoggedIn(val) {
    sessionStorage.setItem('adminLoggedIn', val ? 'true' : 'false');
}
if (isAdminLoggedIn()) {
    showModal(adminPanel);
}
document.querySelectorAll('.admin-tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        showAdminTab(btn.getAttribute('data-tab'));
    });
});
function showAdminTab(tab) {
    const tabContent = document.getElementById('adminTabContent');
    if (!tabContent) return;
    if (tab === 'programs') {
        tabContent.innerHTML = '<div id="programsAdminUI"></div>';
        window.renderProgramsAdminUI();
    } else if (tab === 'registrations') {
        tabContent.innerHTML = '<div id="registrationsAdminUI"></div>';
        window.renderRegistrationsAdminUI();
    } else if (tab === 'messages') {
        tabContent.innerHTML = '<div id="messagesAdminUI"></div>';
        window.renderMessagesAdminUI();
    } else {
        tabContent.innerHTML = '<p>Feature coming soon!</p>';
    }
}
// ...existing code...
// --- Admin Programs Logic ---
// Add to Calendar logic
document.addEventListener('DOMContentLoaded', function() {
    const addToCalendarBtn = document.getElementById('addToCalendarBtn');
    if (addToCalendarBtn) {
        addToCalendarBtn.addEventListener('click', function() {
            // Event details
            const title = 'Friends & Partners Impartation Conference 2025';
            const description = 'Join us for an extraordinary gathering of friends and partners for divine impartation, powerful worship, and transformative Word.';
            const location = 'Accra, Ghana';
            const startDate = '20251207T090000'; // 7th Dec 2025, 9:00 AM
            const endDate = '20251207T140000'; // 7th Dec 2025, 2:00 PM
            const icsContent = `BEGIN:VCALENDAR\nVERSION:2.0\nBEGIN:VEVENT\nSUMMARY:${title}\nDESCRIPTION:${description}\nLOCATION:${location}\nDTSTART:${startDate}\nDTEND:${endDate}\nEND:VEVENT\nEND:VCALENDAR`;
            const blob = new Blob([icsContent.replace(/\n/g, '\r\n')], { type: 'text/calendar' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'CityOfGoldConference2025.ics';
            document.body.appendChild(a);
            a.click();
            setTimeout(() => {
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            }, 100);
        });
    }
});
// Server-backed programs API helper
async function fetchProgramsFromServer() {
    try {
        const res = await fetch('api/programs.php', { method: 'GET' });
        if (!res.ok) return [];
        const data = await res.json();
        return Array.isArray(data) ? data : [];
    } catch (e) {
        console.error('Failed to fetch programs', e);
        return [];
    }
}

async function createProgramOnServer(payload) {
    const res = await fetch('api/programs.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
    return res;
}

async function deleteProgramOnServer(id) {
    const res = await fetch('api/programs.php', { method: 'DELETE', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
    return res;
}
function renderProgramsAdminUI() {
    const template = document.getElementById('programsAdminTemplate');
    if (!template) return;
    const clone = template.content.cloneNode(true);
    const adminTabContent = document.getElementById('adminTabContent');
    adminTabContent.innerHTML = '';
    adminTabContent.appendChild(clone);
    const form = document.getElementById('uploadProgramForm');
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const name = document.getElementById('programName').value.trim();
        const icon = document.getElementById('programIcon').value.trim();
        const location = document.getElementById('programLocation').value.trim();
        if (!name || !icon || !location) return;
        const submitBtn = form.querySelector('button[type=submit]');
        const origText = submitBtn ? submitBtn.textContent : null;
        try {
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Creating...'; }
            const res = await createProgramOnServer({ name, icon, location });
            if (res.ok) {
                form.reset();
                await renderProgramsAdminList();
            } else {
                const txt = await res.text().catch(() => 'Failed to create');
                alert('Failed to create program: ' + txt);
            }
        } catch (err) {
            alert('Failed to create program: ' + err.message);
        } finally {
            if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = origText; }
        }
    });
    renderProgramsAdminList();
}
async function renderProgramsAdminList() {
    const list = document.getElementById('adminProgramsList');
    if (!list) return;
    // fetch from server
    list.innerHTML = '<div style="color:var(--gray);text-align:center;">Loading programs...</div>';
    const programs = await fetchProgramsFromServer();
    if (!programs || programs.length === 0) {
        list.innerHTML = '<div style="color:var(--gray);text-align:center;">No programs uploaded yet.</div>';
        return;
    }
    list.innerHTML = programs.map((p) => `
        <div class="admin-panel-card" style="margin-bottom:1rem;padding:1rem 1.2rem;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-weight:700;color:var(--gold);font-size:1.1rem;">${p.icon || ''} ${p.name || ''}</div>
                <div style="margin:0.5rem 0;color:var(--dark);">${p.location || ''}</div>
                <div style="font-size:0.88em;color:var(--gray);">Registrations: ${p.registration_count ?? 0}</div>
            </div>
            <div>
                <button class="admin-action-btn" title="Delete Program" style="background:var(--red);color:#fff;border:none;border-radius:6px;padding:0.4rem 1rem;cursor:pointer;" data-id="${p.id}">Delete</button>
            </div>
        </div>
    `).join('');
    attachAdminActionTooltips();
    // wire delete handlers
    document.querySelectorAll('#adminProgramsList .admin-action-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = btn.getAttribute('data-id');
            if (!id) return;
            if (!confirm('Delete this program?')) return;
            // disable button while deleting
            btn.disabled = true;
            const original = btn.textContent;
            try {
                btn.textContent = 'Deleting...';
                const res = await deleteProgramOnServer(id);
                if (res.ok) {
                    await renderProgramsAdminList();
                    showAdminToast('Program deleted');
                } else {
                    const t = await res.text().catch(()=>null);
                    alert('Delete failed: ' + (t || res.status));
                }
            } catch (err) {
                alert('Delete failed: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.textContent = original;
            }
        });
    });
}
window.renderProgramsAdminUI = renderProgramsAdminUI;
// legacy wrapper (not used) kept for compatibility
function deleteProgram(idx) {
    // no-op; admin UI now uses server-side delete
}
// --- Frontend Programs Display ---
function renderProgramsFrontend() {
    const container = document.getElementById('dynamicEventsContainer');
    if (!container) return;
    container.innerHTML = '<div style="color:var(--gray);text-align:center;">Loading programs...</div>';
    (async function() {
        const programs = await fetchProgramsFromServer();
        if (!programs || programs.length === 0) {
            container.innerHTML = '<div style="color:var(--gray);text-align:center;">No upcoming programs yet.</div>';
            return;
        }
        container.innerHTML = programs.map(p => `
            <div class="event-card" style="margin-bottom:1.5rem;padding:1.2rem 1.5rem;background:var(--cream);border-radius:14px;box-shadow:0 2px 12px rgba(212,175,55,0.08);">
                <div style="font-weight:700;color:var(--gold);font-size:1.15rem;">${p.icon ? p.icon + ' ' : ''}${p.name || ''}</div>
                <div style="margin:0.5rem 0;color:var(--dark);">${p.location || ''}</div>
                <div style="font-size:0.98em;color:var(--gray);">Registrations: ${p.registration_count ?? 0}</div>
            </div>
        `).join('');
    })();
}
document.addEventListener('DOMContentLoaded', renderProgramsFrontend);
