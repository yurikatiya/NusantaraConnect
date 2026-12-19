<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NusantaraConnect - Berbagi Cerita Nusantara</title>
    <style>
        :root {
            --bg: #f7f9fb;
            --surface: #fff;
            --text: #17202a;
            --muted: #667085;
            --line: #e7ebef;
            --brand: #14a37f;
            --brand-dark: #0a8062;
            --danger: #e74c3c;
            --shadow: 0 12px 35px rgba(20, 32, 48, .08);
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif; }
        button, input, textarea { font: inherit; }
        button { cursor: pointer; }
        .app { display: grid; grid-template-columns: 235px minmax(0, 620px) 310px; max-width: 1230px; min-height: 100vh; margin: auto; }
        .left, .right { position: sticky; top: 0; height: 100vh; padding: 28px 18px; }
        .left { display: flex; flex-direction: column; border-right: 1px solid var(--line); }
        .right { border-left: 1px solid var(--line); overflow-y: auto; }
        .brand { display: flex; align-items: center; gap: 10px; font-size: 22px; font-weight: 800; color: var(--brand); margin: 0 10px 28px; }
        .brand-mark { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 12px; color: white; background: linear-gradient(135deg, #14a37f, #2cc5a0); box-shadow: 0 8px 20px rgba(20,163,127,.25); }
        .nav { display: grid; gap: 8px; }
        .nav-btn { display: flex; align-items: center; gap: 14px; width: 100%; border: 0; border-radius: 14px; padding: 13px 15px; background: transparent; color: #344054; font-weight: 650; text-align: left; }
        .nav-btn:hover, .nav-btn.active { background: #e8f7f2; color: var(--brand-dark); }
        .nav-icon { width: 22px; text-align: center; font-size: 21px; }
        .post-btn { border: 0; border-radius: 14px; padding: 14px; margin-top: 18px; color: white; background: var(--brand); font-weight: 750; box-shadow: 0 10px 25px rgba(20,163,127,.25); }
        .post-btn:hover { background: var(--brand-dark); }
        .account { margin-top: auto; display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: 14px; background: #f2f5f7; }
        .avatar { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; background: #dfe5e9; }
        .account-name { font-size: 14px; font-weight: 750; }
        .account-user { color: var(--muted); font-size: 12px; }
        .main { min-width: 0; background: var(--surface); border-right: 1px solid var(--line); }
        .topbar { position: sticky; z-index: 10; top: 0; display: flex; align-items: center; justify-content: space-between; padding: 17px 22px; background: rgba(255,255,255,.88); backdrop-filter: blur(15px); border-bottom: 1px solid var(--line); }
        .topbar h1 { margin: 0; font-size: 20px; }
        .tabs { display: flex; border-bottom: 1px solid var(--line); }
        .tab { flex: 1; border: 0; background: transparent; padding: 15px; color: var(--muted); font-weight: 700; }
        .tab.active { color: var(--text); box-shadow: inset 0 -3px var(--brand); }
        .composer { display: flex; gap: 12px; padding: 18px 22px; border-bottom: 8px solid var(--bg); }
        .composer-body { flex: 1; }
        .composer textarea { width: 100%; min-height: 64px; resize: none; border: 0; outline: 0; padding: 8px 0; font-size: 18px; }
        .composer-actions { display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--line); }
        .tool-row { display: flex; gap: 8px; }
        .tool-btn { border: 0; background: #effaf7; color: var(--brand-dark); border-radius: 10px; padding: 8px 10px; }
        .primary { border: 0; border-radius: 999px; padding: 10px 18px; color: white; background: var(--brand); font-weight: 750; }
        .primary:disabled { opacity: .5; cursor: not-allowed; }
        .post { display: grid; grid-template-columns: 48px 1fr; gap: 12px; padding: 19px 22px; border-bottom: 1px solid var(--line); transition: background .2s; }
        .post:hover { background: #fbfcfd; }
        .post-head { display: flex; align-items: center; gap: 7px; }
        .post-name { font-weight: 780; }
        .post-user, .post-time { color: var(--muted); font-size: 14px; }
        .post-text { margin: 8px 0 12px; line-height: 1.55; white-space: pre-wrap; }
        .post-media { display: block; width: 100%; max-height: 420px; object-fit: cover; border-radius: 16px; border: 1px solid var(--line); }
        .location { display: inline-flex; align-items: center; gap: 5px; color: var(--brand-dark); font-size: 13px; margin-top: 8px; }
        .post-actions { display: grid; grid-template-columns: repeat(4, 1fr); margin-top: 14px; color: var(--muted); }
        .action { display: flex; align-items: center; gap: 7px; border: 0; background: transparent; color: inherit; padding: 8px 0; }
        .action:hover { color: var(--brand); }
        .action.liked { color: var(--danger); }
        .latest-comments { margin-top: 12px; padding: 10px 12px; border-radius: 12px; background: #f6f8f9; font-size: 13px; }
        .latest-comment { margin: 6px 0; }
        .latest-comment strong { margin-right: 5px; }
        .search { display: flex; align-items: center; gap: 9px; padding: 12px 14px; border-radius: 999px; background: #edf1f3; }
        .search input { width: 100%; border: 0; outline: 0; background: transparent; }
        .panel { margin-top: 18px; padding: 16px; border-radius: 18px; background: var(--surface); box-shadow: var(--shadow); }
        .panel h3 { margin: 0 0 14px; }
        .trend { padding: 11px 0; border-bottom: 1px solid var(--line); }
        .trend:last-child { border-bottom: 0; }
        .trend small { color: var(--muted); }
        .suggestion { display: flex; align-items: center; gap: 9px; padding: 10px 0; }
        .suggestion .info { flex: 1; min-width: 0; }
        .suggestion strong, .suggestion span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .suggestion span { color: var(--muted); font-size: 12px; }
        .follow-btn { border: 1px solid var(--brand); border-radius: 999px; padding: 7px 12px; color: var(--brand-dark); background: white; font-weight: 700; }
        .modal-backdrop { position: fixed; z-index: 50; inset: 0; display: none; place-items: center; padding: 20px; background: rgba(10,20,30,.48); backdrop-filter: blur(4px); }
        .modal-backdrop.open { display: grid; }
        .modal { width: min(430px, 100%); padding: 26px; border-radius: 22px; background: white; box-shadow: 0 30px 80px rgba(0,0,0,.25); }
        .modal h2 { margin: 0 0 7px; }
        .modal p { color: var(--muted); margin-top: 0; }
        .field { display: grid; gap: 6px; margin-top: 13px; }
        .field label { font-size: 13px; font-weight: 700; }
        .field input, .field textarea { width: 100%; border: 1px solid var(--line); border-radius: 12px; padding: 12px; outline: 0; }
        .field input:focus, .field textarea:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(20,163,127,.12); }
        .modal-actions { display: flex; gap: 10px; margin-top: 18px; }
        .ghost { border: 1px solid var(--line); border-radius: 999px; padding: 10px 16px; background: white; }
        .drawer { position: fixed; z-index: 60; right: 0; top: 0; bottom: 0; width: min(440px, 100%); padding: 24px; background: white; box-shadow: -20px 0 60px rgba(0,0,0,.16); transform: translateX(100%); transition: transform .25s; overflow-y: auto; }
        .drawer.open { transform: translateX(0); }
        .drawer-head { display: flex; align-items: center; justify-content: space-between; }
        .close { border: 0; background: #edf1f3; width: 36px; height: 36px; border-radius: 50%; }
        .comment { display: grid; grid-template-columns: 38px 1fr; gap: 9px; padding: 14px 0; border-bottom: 1px solid var(--line); }
        .comment-text { background: #f5f7f8; padding: 10px 12px; border-radius: 14px; }
        .comment-form { display: flex; gap: 8px; margin-top: 18px; }
        .comment-form input { flex: 1; border: 1px solid var(--line); border-radius: 999px; padding: 11px 14px; outline: 0; }
        .toast { position: fixed; z-index: 80; left: 50%; bottom: 25px; transform: translate(-50%, 30px); opacity: 0; padding: 12px 18px; border-radius: 999px; color: white; background: #17202a; transition: .25s; }
        .toast.show { opacity: 1; transform: translate(-50%, 0); }
        .empty { padding: 50px 20px; text-align: center; color: var(--muted); }
        @media (max-width: 980px) {
            .app { grid-template-columns: 90px minmax(0, 620px); }
            .right { display: none; }
            .left { align-items: center; }
            .brand span:last-child, .nav-btn span:last-child, .account div, .post-btn span { display: none; }
            .brand { margin-left: 0; margin-right: 0; }
            .nav-btn { justify-content: center; }
            .post-btn { width: 52px; height: 52px; padding: 0; border-radius: 50%; }
        }
        @media (max-width: 700px) {
            .app { display: block; }
            .left { position: fixed; z-index: 30; top: auto; bottom: 0; width: 100%; height: 68px; display: flex; flex-direction: row; justify-content: space-around; padding: 8px; border: 0; border-top: 1px solid var(--line); background: white; }
            .brand, .account, .post-btn { display: none; }
            .nav { display: flex; width: 100%; justify-content: space-around; }
            .nav-btn { width: auto; padding: 10px 14px; }
            .main { border: 0; padding-bottom: 68px; }
            .composer, .post { padding-left: 15px; padding-right: 15px; }
        }
    </style>
</head>
<body>
<div class="app">
    <aside class="left">
        <div class="brand"><span class="brand-mark">N</span><span>Nusantara</span></div>
        <nav class="nav">
            <button class="nav-btn active" data-view="home"><span class="nav-icon">⌂</span><span>Beranda</span></button>
            <button class="nav-btn" data-view="search"><span class="nav-icon">⌕</span><span>Telusuri</span></button>
            <button class="nav-btn" data-view="notifications"><span class="nav-icon">♢</span><span>Notifikasi</span></button>
            <button class="nav-btn" data-view="profile"><span class="nav-icon">◎</span><span>Profil</span></button>
        </nav>
        <button class="post-btn" id="focusComposer">＋ <span>Buat Post</span></button>
        <div class="account" id="accountBox">
            <img class="avatar" src="https://i.pravatar.cc/80?img=12" alt="">
            <div><div class="account-name">Tamu</div><div class="account-user">Masuk untuk mulai</div></div>
        </div>
    </aside>

    <main class="main">
        <header class="topbar"><h1 id="pageTitle">Beranda</h1><button class="ghost" id="authButton">Masuk</button></header>
        <div class="tabs"><button class="tab active" id="forYouTab">Untuk Anda</button><button class="tab" id="followingTab">Mengikuti</button></div>
        <section class="composer" id="composer">
            <img class="avatar" id="composerAvatar" src="https://i.pravatar.cc/80?img=12" alt="">
            <div class="composer-body">
                <textarea id="postText" maxlength="280" placeholder="Apa yang sedang terjadi?"></textarea>
                <div class="composer-actions">
                    <div class="tool-row">
                        <button class="tool-btn" id="locationButton" title="Tambahkan lokasi">⌖ Lokasi</button>
                        <button class="tool-btn" id="mediaButton" title="Tambahkan URL gambar">▧ Media</button>
                    </div>
                    <button class="primary" id="publishButton" disabled>Posting</button>
                </div>
                <input type="url" id="mediaUrl" placeholder="URL gambar..." style="display:none;width:100%;margin-top:10px;padding:9px;border:1px solid var(--line);border-radius:10px">
                <small id="locationStatus" style="display:none;color:var(--brand-dark)"></small>
            </div>
        </section>
        <section id="feed"><div class="empty">Memuat cerita Nusantara...</div></section>
    </main>

    <aside class="right">
        <div class="search"><span>⌕</span><input id="searchInput" placeholder="Cari pengguna"></div>
        <section class="panel">
            <h3>Trending Nusantara</h3>
            <div class="trend"><small>Trending di Indonesia</small><div>#NusantaraConnect</div><small>1.204 post</small></div>
            <div class="trend"><small>Teknologi</small><div>#MongoDB</div><small>832 post</small></div>
            <div class="trend"><small>Wisata</small><div>#ExploreIndonesia</div><small>520 post</small></div>
        </section>
        <section class="panel">
            <h3>Orang yang mungkin kamu suka</h3>
            <div id="suggestions"><div class="empty">Memuat...</div></div>
        </section>
    </aside>
</div>

<div class="modal-backdrop" id="authModal">
    <div class="modal">
        <h2 id="authTitle">Masuk ke NusantaraConnect</h2>
        <p id="authSubtitle">Bagikan cerita dan temukan komunitas baru.</p>
        <form id="authForm">
            <div class="field" id="displayNameField" style="display:none"><label>Nama tampilan</label><input name="display_name" maxlength="60"></div>
            <div class="field" id="usernameField" style="display:none"><label>Username</label><input name="username" pattern="[a-z0-9_]{3,30}" maxlength="30"></div>
            <div class="field"><label>Email</label><input name="email" type="email" required></div>
            <div class="field"><label>Password</label><input name="password" type="password" minlength="8" required></div>
            <div class="modal-actions"><button class="primary" type="submit" id="authSubmit">Masuk</button><button class="ghost" type="button" id="switchAuth">Buat akun</button></div>
        </form>
    </div>
</div>

<aside class="drawer" id="commentDrawer">
    <div class="drawer-head"><h2>Komentar</h2><button class="close" id="closeComments">×</button></div>
    <div id="commentList"></div>
    <form class="comment-form" id="commentForm"><input id="commentInput" placeholder="Tulis komentar..." required><button class="primary">Kirim</button></form>
</aside>
<div class="toast" id="toast"></div>

<script>
(() => {
    const state = { token: localStorage.getItem('nc_token'), user: null, posts: [], activePost: null, authMode: 'login', location: null };
    const $ = (selector) => document.querySelector(selector);
    const feed = $('#feed');
    const toast = $('#toast');

    function notify(message) {
        toast.textContent = message;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2300);
    }

    async function api(path, options = {}) {
        const headers = { Accept: 'application/json', ...(options.headers || {}) };
        if (options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
        if (state.token) headers.Authorization = `Bearer ${state.token}`;
        const response = await fetch(`/api${path}`, { ...options, headers });
        let data;
        try { data = await response.json(); } catch { data = {}; }
        if (!response.ok) throw new Error(data.message || 'Terjadi kesalahan.');
        return data;
    }

    function escapeHtml(value = '') {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }

    function timeAgo(value) {
        if (!value) return '';
        const seconds = Math.floor((Date.now() - new Date(value).getTime()) / 1000);
        if (seconds < 60) return 'baru';
        if (seconds < 3600) return `${Math.floor(seconds / 60)}m`;
        if (seconds < 86400) return `${Math.floor(seconds / 3600)}j`;
        return `${Math.floor(seconds / 86400)}h`;
    }

    function renderPosts(posts) {
        state.posts = posts;
        if (!posts.length) {
            feed.innerHTML = '<div class="empty">Belum ada unggahan. Jadilah yang pertama!</div>';
            return;
        }
        feed.innerHTML = posts.map(post => `
            <article class="post" data-id="${post.id}">
                <img class="avatar" src="${escapeHtml(post.author?.avatar_url || 'https://i.pravatar.cc/80')}" alt="">
                <div>
                    <div class="post-head"><span class="post-name">${escapeHtml(post.author?.display_name || 'Pengguna')}</span><span class="post-user">@${escapeHtml(post.author?.username || 'user')}</span><span class="post-time">· ${timeAgo(post.created_at)}</span></div>
                    <div class="post-text">${escapeHtml(post.text)}</div>
                    ${post.media?.length ? `<img class="post-media" src="${escapeHtml(post.media[0])}" alt="Media unggahan">` : ''}
                    ${post.location?.coordinates ? `<div class="location">⌖ ${post.location.name || `${post.location.coordinates[1].toFixed(3)}, ${post.location.coordinates[0].toFixed(3)}`}</div>` : ''}
                    ${post.latest_comments?.length ? `<div class="latest-comments">${post.latest_comments.slice(-3).map(c => `<div class="latest-comment"><strong>@${escapeHtml(c.author?.username || 'user')}</strong>${escapeHtml(c.text)}</div>`).join('')}</div>` : ''}
                    <div class="post-actions">
                        <button class="action comment-action" data-id="${post.id}">◯ <span>${post.counters?.comments || 0}</span></button>
                        <button class="action" data-id="${post.id}">↻ <span>0</span></button>
                        <button class="action like-action" data-id="${post.id}">♡ <span>${post.counters?.likes || 0}</span></button>
                        <button class="action">⇧ <span>Bagikan</span></button>
                    </div>
                </div>
            </article>`).join('');
    }

    async function loadPosts(endpoint = '/posts') {
        try {
            const data = await api(endpoint + '?limit=20');
            renderPosts(data.data || []);
        } catch (error) {
            feed.innerHTML = `<div class="empty">${escapeHtml(error.message)}</div>`;
        }
    }

    async function loadSuggestions() {
        try {
            const data = await api('/search?q=user');
            $('#suggestions').innerHTML = data.data.slice(0, 4).map(user => `
                <div class="suggestion"><img class="avatar" src="${escapeHtml(user.avatar_url || '')}" alt=""><div class="info"><strong>${escapeHtml(user.display_name)}</strong><span>@${escapeHtml(user.username)}</span></div><button class="follow-btn" data-user="${escapeHtml(user.username)}">Ikuti</button></div>`).join('');
        } catch {
            $('#suggestions').innerHTML = '<div class="empty">Tidak ada saran.</div>';
        }
    }

    function openAuth(mode = 'login') {
        state.authMode = mode;
        const register = mode === 'register';
        $('#authTitle').textContent = register ? 'Buat akun Nusantara' : 'Masuk ke NusantaraConnect';
        $('#authSubtitle').textContent = register ? 'Mulai berbagi cerita dengan komunitas.' : 'Bagikan cerita dan temukan komunitas baru.';
        $('#displayNameField').style.display = register ? 'grid' : 'none';
        $('#usernameField').style.display = register ? 'grid' : 'none';
        $('#authSubmit').textContent = register ? 'Daftar' : 'Masuk';
        $('#switchAuth').textContent = register ? 'Sudah punya akun?' : 'Buat akun';
        $('#authModal').classList.add('open');
    }

    async function authenticate(event) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const payload = Object.fromEntries(form.entries());
        try {
            const endpoint = state.authMode === 'register' ? '/auth/register' : '/auth/login';
            const data = await api(endpoint, { method: 'POST', body: JSON.stringify(payload) });
            state.token = data.token;
            state.user = data.user;
            localStorage.setItem('nc_token', state.token);
            $('#authModal').classList.remove('open');
            updateAuthUI();
            notify(state.authMode === 'register' ? 'Akun berhasil dibuat!' : 'Selamat datang kembali!');
            loadPosts('/feed');
        } catch (error) {
            notify(error.message);
        }
    }

    function updateAuthUI() {
        const logged = Boolean(state.token);
        $('#authButton').textContent = logged ? 'Keluar' : 'Masuk';
        if (state.user) {
            $('#accountBox').innerHTML = `<img class="avatar" src="${escapeHtml(state.user.avatar_url || '')}" alt=""><div><div class="account-name">${escapeHtml(state.user.display_name)}</div><div class="account-user">@${escapeHtml(state.user.username)}</div></div>`;
            $('#composerAvatar').src = state.user.avatar_url || 'https://i.pravatar.cc/80';
        }
    }

    async function restoreSession() {
        if (!state.token) return;
        try {
            const data = await api('/me');
            state.user = data.user;
            updateAuthUI();
        } catch {
            state.token = null;
            localStorage.removeItem('nc_token');
        }
    }

    async function publishPost() {
        if (!state.token) return openAuth('login');
        const payload = { text: $('#postText').value.trim() };
        const media = $('#mediaUrl').value.trim();
        if (media) payload.media = [media];
        if (state.location) payload.location = state.location;
        try {
            await api('/posts', { method: 'POST', body: JSON.stringify(payload) });
            $('#postText').value = '';
            $('#mediaUrl').value = '';
            $('#publishButton').disabled = true;
            state.location = null;
            $('#locationStatus').style.display = 'none';
            notify('Post berhasil dipublikasikan!');
            loadPosts('/feed');
        } catch (error) {
            notify(error.message);
        }
    }

    async function openComments(postId) {
        state.activePost = postId;
        $('#commentDrawer').classList.add('open');
        $('#commentList').innerHTML = '<div class="empty">Memuat komentar...</div>';
        try {
            const data = await api(`/posts/${postId}/comments`);
            $('#commentList').innerHTML = data.data.length ? data.data.map(comment => `
                <div class="comment"><img class="avatar" src="${escapeHtml(comment.author?.avatar_url || '')}" alt=""><div><strong>@${escapeHtml(comment.author?.username || 'user')}</strong><div class="comment-text">${escapeHtml(comment.text)}</div></div></div>`).join('') : '<div class="empty">Belum ada komentar.</div>';
        } catch (error) {
            $('#commentList').innerHTML = `<div class="empty">${escapeHtml(error.message)}</div>`;
        }
    }

    async function sendComment(event) {
        event.preventDefault();
        if (!state.token) return openAuth('login');
        try {
            await api(`/posts/${state.activePost}/comments`, { method: 'POST', body: JSON.stringify({ text: $('#commentInput').value }) });
            $('#commentInput').value = '';
            openComments(state.activePost);
            loadPosts();
            notify('Komentar berhasil ditambahkan!');
        } catch (error) {
            notify(error.message);
        }
    }

    async function toggleLike(postId) {
        if (!state.token) return openAuth('login');
        const button = document.querySelector(`.like-action[data-id="${postId}"]`);
        const liked = button.classList.toggle('liked');
        try {
            await api(`/posts/${postId}/like`, { method: liked ? 'POST' : 'DELETE' });
            loadPosts();
        } catch (error) {
            button.classList.toggle('liked');
            notify(error.message);
        }
    }

    async function follow(username) {
        if (!state.token) return openAuth('login');
        try {
            await api(`/users/${username}/follow`, { method: 'POST' });
            notify(`Sekarang mengikuti @${username}`);
        } catch (error) {
            notify(error.message);
        }
    }

    $('#authForm').addEventListener('submit', authenticate);
    $('#switchAuth').addEventListener('click', () => openAuth(state.authMode === 'login' ? 'register' : 'login'));
    $('#authButton').addEventListener('click', () => {
        if (state.token) {
            state.token = null;
            state.user = null;
            localStorage.removeItem('nc_token');
            updateAuthUI();
            notify('Berhasil keluar.');
        } else openAuth('login');
    });
    $('#postText').addEventListener('input', () => $('#publishButton').disabled = !$('#postText').value.trim());
    $('#publishButton').addEventListener('click', publishPost);
    $('#focusComposer').addEventListener('click', () => $('#postText').focus());
    $('#mediaButton').addEventListener('click', () => {
        const input = $('#mediaUrl');
        input.style.display = input.style.display === 'none' ? 'block' : 'none';
    });
    $('#locationButton').addEventListener('click', () => {
        if (!navigator.geolocation) return notify('Geolocation tidak didukung browser.');
        navigator.geolocation.getCurrentPosition(position => {
            state.location = { latitude: position.coords.latitude, longitude: position.coords.longitude };
            $('#locationStatus').textContent = `Lokasi ditambahkan: ${state.location.latitude.toFixed(4)}, ${state.location.longitude.toFixed(4)}`;
            $('#locationStatus').style.display = 'block';
        }, () => notify('Tidak dapat mengambil lokasi.'));
    });
    $('#closeComments').addEventListener('click', () => $('#commentDrawer').classList.remove('open'));
    $('#commentForm').addEventListener('submit', sendComment);
    feed.addEventListener('click', event => {
        const comment = event.target.closest('.comment-action');
        const like = event.target.closest('.like-action');
        const followButton = event.target.closest('.follow-btn');
        if (comment) openComments(comment.dataset.id);
        if (like) toggleLike(like.dataset.id);
        if (followButton) follow(followButton.dataset.user);
    });
    $('#suggestions').addEventListener('click', event => {
        const button = event.target.closest('.follow-btn');
        if (button) follow(button.dataset.user);
    });
    $('#searchInput').addEventListener('keydown', async event => {
        if (event.key !== 'Enter') return;
        const q = event.currentTarget.value.trim();
        if (q.length < 2) return;
        try {
            const data = await api(`/search?q=${encodeURIComponent(q)}`);
            renderPosts([]);
            feed.innerHTML = data.data.length ? data.data.map(user => `<div class="post" style="grid-template-columns:48px 1fr"><img class="avatar" src="${escapeHtml(user.avatar_url || '')}" alt=""><div><strong>${escapeHtml(user.display_name)}</strong><div class="post-user">@${escapeHtml(user.username)}</div><button class="follow-btn" data-user="${escapeHtml(user.username)}">Ikuti</button></div></div>`).join('') : '<div class="empty">Pengguna tidak ditemukan.</div>';
        } catch (error) {
            notify(error.message);
        }
    });
    document.querySelectorAll('.nav-btn').forEach(button => button.addEventListener('click', () => {
        document.querySelectorAll('.nav-btn').forEach(item => item.classList.remove('active'));
        button.classList.add('active');
        const view = button.dataset.view;
        if (view === 'home') loadPosts(state.token ? '/feed' : '/posts');
        if (view === 'search') $('#searchInput').focus();
        if (view === 'notifications') {
            if (!state.token) return openAuth('login');
            api('/notifications').then(data => {
                feed.innerHTML = data.data.map(n => `<div class="post" style="grid-template-columns:48px 1fr"><img class="avatar" src="${escapeHtml(n.actor?.avatar_url || '')}" alt=""><div><strong>${escapeHtml(n.actor?.display_name || 'Pengguna')}</strong> melakukan <b>${escapeHtml(n.type)}</b><div class="post-time">${timeAgo(n.created_at)}</div></div></div>`).join('') || '<div class="empty">Belum ada notifikasi.</div>';
            }).catch(error => notify(error.message));
        }
        if (view === 'profile') {
            if (!state.token) return openAuth('login');
            api(`/users/${state.user.username}`).then(data => {
                feed.innerHTML = `<div class="post" style="grid-template-columns:80px 1fr"><img class="avatar" style="width:80px;height:80px" src="${escapeHtml(data.user.avatar_url || '')}" alt=""><div><h2>${escapeHtml(data.user.display_name)}</h2><div class="post-user">@${escapeHtml(data.user.username)}</div><p>${escapeHtml(data.user.bio || '')}</p><small>${data.user.stats.followers_count} pengikut · ${data.user.stats.following_count} mengikuti</small></div></div>` + data.posts.map(post => `<div class="post" style="grid-template-columns:48px 1fr"><img class="avatar" src="${escapeHtml(post.author?.avatar_url || '')}" alt=""><div><div class="post-text">${escapeHtml(post.text)}</div></div></div>`).join('');
            }).catch(error => notify(error.message));
        }
    }));
    $('#forYouTab').addEventListener('click', () => {
        $('#forYouTab').classList.add('active');
        $('#followingTab').classList.remove('active');
        loadPosts('/posts');
    });
    $('#followingTab').addEventListener('click', () => {
        if (!state.token) return openAuth('login');
        $('#followingTab').classList.add('active');
        $('#forYouTab').classList.remove('active');
        loadPosts('/feed');
    });

    restoreSession().finally(() => {
        loadPosts(state.token ? '/feed' : '/posts');
        loadSuggestions();
    });
})();
</script>
</body>
</html>
