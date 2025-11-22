<?php
session_start();
require 'api/db.php';

// If not logged in, redirect to main site
if (!isset($_SESSION['admin_id'])) {
    header('Location: /chu nw/index.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - City of Gold</title>
    <link rel="stylesheet" href="site.css">
</head>
<body>
    <nav style="padding:1rem;background:var(--cream);border-bottom:1px solid rgba(0,0,0,0.05);">
        <div style="max-width:1200px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;">
            <div style="font-weight:800;color:var(--gold)">Admin Dashboard</div>
            <div>
                <button id="logoutBtn" class="btn">Logout</button>
            </div>
        </div>
    </nav>

    <main style="max-width:1200px;margin:2rem auto;">
        <section style="display:flex;gap:2rem;align-items:flex-start;">
            <div style="flex:1;min-width:360px;">
                <h2>Programs</h2>
                <form id="addProgram" style="display:flex;flex-direction:column;gap:0.6rem;max-width:420px;">
                    <input id="p_name" placeholder="Program name" required />
                    <input id="p_icon" placeholder="Icon (emoji)" />
                    <input id="p_location" placeholder="Location" />
                    <div style="display:flex;gap:0.6rem;">
                        <button type="submit" class="btn btn-primary">Add Program</button>
                        <button id="reloadPrograms" type="button" class="btn">Refresh</button>
                    </div>
                </form>
                <div id="programsList" style="margin-top:1rem;"></div>
            </div>

            <div style="flex:1;min-width:360px;">
                <h2>Registrations</h2>
                <div id="regsList"></div>
            </div>

            <div style="flex:1;min-width:360px;">
                <h2>Messages</h2>
                <div id="msgsList"></div>
            </div>
        </section>

        <section style="max-width:1100px;margin:2rem auto;padding:1rem;border-top:1px solid #eee;">
            <h2>Admin Users</h2>
            <p style="color:var(--gray)">Create new admin accounts or manage existing ones.</p>
            <form id="createAdminForm" style="display:flex;gap:0.6rem;align-items:center;max-width:500px;margin-bottom:1rem;">
                <input id="newAdminUsername" placeholder="Username" required style="padding:0.6rem 0.8rem;border-radius:6px;border:1px solid var(--gray);" />
                <input id="newAdminPassword" type="password" placeholder="Password" required style="padding:0.6rem 0.8rem;border-radius:6px;border:1px solid var(--gray);" />
                <button type="submit" class="btn btn-primary">Create</button>
            </form>
            <div id="adminsList" style="margin-top:0.6rem;max-width:700px;"></div>

            <hr style="margin:1.6rem 0;" />

            <h2>Gallery Images</h2>
            <p style="color:var(--gray)">Upload/replace the three gallery images shown on the homepage.</p>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-top:1rem;">
                <div style="text-align:center;">
                    <img id="adminGallery1" src="images/gallery1.jpg" style="width:100%;height:180px;object-fit:cover;border-radius:8px;border:1px solid #ddd;" />
                    <input type="file" id="file1" accept="image/*" style="margin-top:0.6rem;" />
                    <button data-slot="1" class="uploadImg btn" style="margin-top:0.4rem;">Upload</button>
                </div>
                <div style="text-align:center;">
                    <img id="adminGallery2" src="images/gallery2.jpg" style="width:100%;height:180px;object-fit:cover;border-radius:8px;border:1px solid #ddd;" />
                    <input type="file" id="file2" accept="image/*" style="margin-top:0.6rem;" />
                    <button data-slot="2" class="uploadImg btn" style="margin-top:0.4rem;">Upload</button>
                </div>
                <div style="text-align:center;">
                    <img id="adminGallery3" src="images/gallery3.jpg" style="width:100%;height:180px;object-fit:cover;border-radius:8px;border:1px solid #ddd;" />
                    <input type="file" id="file3" accept="image/*" style="margin-top:0.6rem;" />
                    <button data-slot="3" class="uploadImg btn" style="margin-top:0.4rem;">Upload</button>
                </div>
            </div>
        </section>
    </main>

    <script>
    async function apiFetch(url, opts = {}){
        opts.credentials = 'same-origin';
        opts.headers = opts.headers || {};
        if (opts.body && typeof opts.body === 'object' && !(opts.body instanceof FormData)) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(opts.body);
        }
        const res = await fetch(url, opts);
        const text = await res.text();
        try { return { ok: res.ok, code: res.status, json: JSON.parse(text) }; } catch(e) { return { ok: res.ok, code: res.status, text }; }
    }

    async function loadPrograms(){
        const out = document.getElementById('programsList');
        out.innerHTML = 'Loading...';
        const r = await apiFetch('api/programs.php', { method: 'GET' });
        if (!r.ok) { out.innerHTML = '<div style="color:var(--red);">Failed to load programs</div>'; return; }
        const programs = r.json || [];
        if (!programs.length) { out.innerHTML = '<div style="color:var(--gray);">No programs yet.</div>'; return; }
        out.innerHTML = programs.map(p => `
            <div style="border:1px solid rgba(0,0,0,0.06);padding:0.8rem;margin-bottom:0.6rem;display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-weight:700">${p.name}</div>
                    <div style="color:var(--gray);font-size:0.95rem">${p.location || ''}</div>
                </div>
                <div style="display:flex;gap:0.5rem;">
                    <button data-id="${p.id}" class="editBtn btn">Edit</button>
                    <button data-id="${p.id}" class="delBtn btn">Delete</button>
                </div>
            </div>
        `).join('');

        document.querySelectorAll('.delBtn').forEach(b => b.onclick = async ()=>{
            if (!confirm('Delete this program?')) return;
            const id = b.getAttribute('data-id');
            const res = await apiFetch('api/programs.php', { method: 'DELETE', body: { id } });
            if (res.ok) loadPrograms(); else alert('Delete failed');
        });
        document.querySelectorAll('.editBtn').forEach(b => b.onclick = async ()=>{
            const id = b.getAttribute('data-id');
            const newName = prompt('New name'); if (!newName) return;
            const newIcon = prompt('New icon (emoji)') || '';
            const newLoc = prompt('New location') || '';
            const res = await apiFetch('api/programs.php', { method: 'PUT', body: { id, name: newName, icon: newIcon, location: newLoc } });
            if (res.ok) loadPrograms(); else alert('Update failed');
        });
    }

    async function loadRegs(){
        const out = document.getElementById('regsList'); out.innerHTML='Loading...';
        const r = await apiFetch('api/registrations.php', { method: 'GET' });
        if (!r.ok) { out.innerHTML = '<div style="color:var(--red);">Failed to load registrations</div>'; return; }
        const regs = r.json || [];
        out.innerHTML = regs.map(rg => `
            <div style="border-bottom:1px solid #eee;padding:0.6rem;">
                <div><strong>${rg.name}</strong> — ${rg.email}</div>
                <div style="color:var(--gray);font-size:0.95rem">${rg.location || ''} • ${rg.attendees || 1}</div>
            </div>
        `).join('');
    }

    async function loadMsgs(){
        const out = document.getElementById('msgsList'); out.innerHTML='Loading...';
        const r = await apiFetch('api/messages.php', { method: 'GET' });
        if (!r.ok) { out.innerHTML = '<div style="color:var(--red);">Failed to load messages</div>'; return; }
        const msgs = r.json || [];
        out.innerHTML = msgs.map(m => `
            <div style="border-bottom:1px solid #eee;padding:0.6rem;">
                <div><strong>${m.name}</strong> — ${m.email}</div>
                <div style="color:var(--gray);font-size:0.95rem">${m.content || m.message}</div>
            </div>
        `).join('');
    }

    document.getElementById('addProgram').addEventListener('submit', async function(e){
        e.preventDefault();
        const name = document.getElementById('p_name').value.trim();
        const icon = document.getElementById('p_icon').value.trim() || '';
        const location = document.getElementById('p_location').value.trim() || '';
        if (!name) return alert('Name required');
        const res = await apiFetch('api/programs.php', { method: 'POST', body: { name, icon, location } });
        if (res.ok) { loadPrograms(); this.reset(); } else { alert('Add failed'); }
    });

    document.getElementById('logoutBtn').addEventListener('click', async ()=>{
        await apiFetch('api/auth.php', { method: 'DELETE' });
        window.location.href = '/chu nw/index.html';
    });

    document.getElementById('reloadPrograms').addEventListener('click', loadPrograms);

    // initial load
    loadPrograms(); loadRegs(); loadMsgs();
    // Gallery upload handlers
    // ===== Admin users management =====
    async function loadAdmins(){
        const out = document.getElementById('adminsList');
        out.innerHTML = 'Loading...';
        try {
            // get current admin id to disable delete for self
            let currentAdminId = null;
            try { const s = await apiFetch('api/auth.php', { method: 'GET' }); if (s.ok) currentAdminId = s.json && s.json.admin_id ? s.json.admin_id : null; } catch(e) { currentAdminId = null; }
            const r = await apiFetch('api/admins.php', { method: 'GET' });
            if (!r.ok) { out.innerHTML = '<div style="color:var(--red);">Failed to load admins</div>'; return; }
            const data = r.json || r.json;
            // If API returned {count: N} (not logged in bootstrap case)
            if (!Array.isArray(data)) {
                out.innerHTML = `<div style="color:var(--gray);">Admins count: ${data.count ?? 0}</div>`;
                return;
            }
            if (!data.length) { out.innerHTML = '<div style="color:var(--gray);">No admins yet.</div>'; return; }
            out.innerHTML = data.map(a => {
                const disableDelete = (currentAdminId && parseInt(currentAdminId) === parseInt(a.id));
                return `
                <div style="display:flex;justify-content:space-between;align-items:center;padding:0.6rem;border:1px solid rgba(0,0,0,0.06);margin-bottom:0.4rem;border-radius:6px;">
                    <div><strong>${a.username}</strong> <span style="color:var(--gray);font-size:0.95rem;margin-left:0.6rem;">(id: ${a.id})</span></div>
                    <div style="display:flex;gap:0.5rem;align-items:center;">
                        <button data-id="${a.id}" class="editAdminBtn btn">Edit</button>
                        <button data-id="${a.id}" class="delAdminBtn btn" ${disableDelete? 'disabled title="Cannot delete active admin"' : ''}>Delete</button>
                    </div>
                </div>
            `}).join('');
            document.querySelectorAll('.editAdminBtn').forEach(b => b.onclick = async ()=>{
                const id = b.getAttribute('data-id');
                const newUser = prompt('New username (leave blank to keep)');
                const newPass = prompt('New password (leave blank to keep)');
                if ((newUser === null || newUser.trim()==='') && (newPass === null || newPass==='')) return;
                const payload = { id: parseInt(id) };
                if (newUser && newUser.trim()!=='') payload.username = newUser.trim();
                if (newPass && newPass!=='') payload.password = newPass;
                const res = await apiFetch('api/admins.php', { method: 'PUT', body: payload });
                if (res.ok) { loadAdmins(); alert('Admin updated'); } else { alert('Update failed: ' + (res.json && res.json.error ? res.json.error : res.error || 'Server')); }
            });
            document.querySelectorAll('.delAdminBtn').forEach(b => b.onclick = async ()=>{
                const id = b.getAttribute('data-id');
                if (!confirm('Delete this admin?')) return;
                const res = await apiFetch('api/admins.php', { method: 'DELETE', body: { id } });
                if (res.ok) loadAdmins(); else alert('Delete failed');
            });
        } catch (e) {
            out.innerHTML = '<div style="color:var(--red);">Server error</div>';
        }
    }

    document.getElementById('createAdminForm').addEventListener('submit', async function(e){
        e.preventDefault();
        const user = document.getElementById('newAdminUsername').value.trim();
        const pass = document.getElementById('newAdminPassword').value;
        if (!user || !pass) return alert('Username and password required');
        const res = await apiFetch('api/admins.php', { method: 'POST', body: { username: user, password: pass } });
        if (res.ok) { document.getElementById('createAdminForm').reset(); loadAdmins(); alert('Admin created/updated'); }
        else { alert('Create failed: ' + (res.json && res.json.error ? res.json.error : (res.error || 'Server'))); }
    });

    // Load admins on initial load
    loadAdmins();

    async function uploadImage(slot, file){
        const fd = new FormData();
        fd.append('slot', slot);
        fd.append('image', file);
        const res = await fetch('api/upload_image.php', { method: 'POST', credentials: 'same-origin', body: fd });
        const data = await res.json();
        return data;
    }

    document.querySelectorAll('.uploadImg').forEach(btn => {
        btn.addEventListener('click', async function(){
            const slot = this.getAttribute('data-slot');
            const input = document.getElementById('file' + slot);
            if (!input.files || !input.files[0]) return alert('Choose a file first');
            this.disabled = true;
            const r = await uploadImage(slot, input.files[0]);
            this.disabled = false;
            if (r && r.success) {
                document.getElementById('adminGallery' + slot).src = r.path + '?v=' + Date.now();
                alert('Uploaded');
            } else {
                alert('Upload failed: ' + (r && r.error ? r.error : 'Unknown'));
            }
        });
    });

    // Client-side preview when choosing files
    ['1','2','3'].forEach(n => {
        const inp = document.getElementById('file' + n);
        const img = document.getElementById('adminGallery' + n);
        if (inp && img) {
            inp.addEventListener('change', function(){
                const f = this.files && this.files[0];
                if (!f) return;
                const url = URL.createObjectURL(f);
                img.src = url;
            });
        }
    });
    </script>
</body>
</html>
