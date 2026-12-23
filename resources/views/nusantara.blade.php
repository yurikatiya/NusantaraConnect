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
            --brand: #111111;
            --brand-dark: #000000;
            --danger: #e74c3c;
            --shadow: 0 12px 35px rgba(20, 32, 48, .08);
        }

        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--text); font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif; }
        button, input, textarea { font: inherit; }
        button { cursor: pointer; }
        .app { display: grid; grid-template-columns: minmax(0, 760px) 340px; width: 100%; max-width: 1100px; min-height: 100vh; margin: auto; }
        .left, .right { position: sticky; top: 0; height: 100vh; padding: 28px 18px; }
        .left { position: fixed; z-index: 40; left: 50%; bottom: 22px; top: auto; height: auto; display: flex; flex-direction: row; align-items: center; gap: 8px; width: max-content; padding: 8px; transform: translateX(-50%); border: 1px solid rgba(0,0,0,.08); border-radius: 999px; background: rgba(255,255,255,.92); box-shadow: 0 14px 45px rgba(0,0,0,.18); backdrop-filter: blur(18px); }
        .right { border-left: 1px solid var(--line); overflow-y: auto; }
        .brand { display: none; }
        .brand-mark { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 12px; color: white; background: linear-gradient(135deg, #111111, #444444); box-shadow: 0 8px 20px rgba(0,0,0,.18); }
        .nav { display: flex; gap: 5px; }
        .nav-btn { display: grid; place-items: center; width: 48px; height: 48px; border: 0; border-radius: 50%; padding: 0; background: transparent; color: #344054; font-weight: 650; text-align: center; }
        .nav-btn span:last-child { display: none; }
        .nav-btn:hover, .nav-btn.active { background: #ededed; color: var(--brand-dark); }
        .nav-icon { width: 22px; text-align: center; font-size: 21px; }
        .nav-icon svg { width: 22px; height: 22px; display: block; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .post-btn { display: grid; place-items: center; width: 48px; height: 48px; border: 0; border-radius: 50%; padding: 0; margin: 0; color: white; background: var(--brand); font-size: 22px; font-weight: 750; box-shadow: 0 8px 20px rgba(0,0,0,.18); }
        .post-btn span { display: none; }
        .post-btn:hover { background: var(--brand-dark); }
        .account { display: none; }
        .avatar { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; background: #dfe5e9; }
        .account-name { font-size: 14px; font-weight: 750; }
        .account-user { color: var(--muted); font-size: 12px; }
        .main { min-width: 0; background: var(--surface); border-right: 1px solid var(--line); }
        .topbar { position: sticky; z-index: 10; top: 0; display: flex; align-items: center; justify-content: space-between; padding: 17px 22px; background: rgba(255,255,255,.88); backdrop-filter: blur(15px); border-bottom: 1px solid var(--line); }
        .topbar h1 { margin: 0; font-size: 20px; }
        .tabs { display: flex; border-bottom: 1px solid var(--line); }
        .tab { flex: 1; border: 0; background: transparent; padding: 15px; color: var(--muted); font-weight: 700; }
        .tab.active { color: var(--text); box-shadow: inset 0 -3px var(--brand); }
        .profile-card { border-bottom: 0; }
        .profile-tabs { display: flex; margin: 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .profile-tabs .tab { padding: 14px 10px; }
        .composer { display: flex; gap: 12px; padding: 18px 22px; border-bottom: 8px solid var(--bg); }
        .composer-body { flex: 1; }
        .composer textarea { width: 100%; min-height: 64px; resize: none; border: 0; outline: 0; padding: 8px 0; font-size: 18px; }
        .composer-actions { display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--line); }
        .tool-row { display: flex; gap: 8px; }
        .tool-btn { border: 0; background: #ededed; color: var(--brand-dark); border-radius: 10px; padding: 8px 10px; }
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
        .action.reposted { color: var(--brand); }
        .action.liked .action-icon,
        .comment-action-button.liked .action-icon { fill: currentColor; }
        .action-icon { width: 21px; height: 21px; display: block; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .action-icon.filled { fill: currentColor; stroke: currentColor; }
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
        .trend-button { width: 100%; border: 0; background: transparent; padding: 11px 0; text-align: left; }
        .trend-button:hover { color: var(--brand); }
        .trend-button div { font-weight: 750; }
        .suggestion { display: flex; align-items: center; gap: 9px; padding: 10px 0; }
        .suggestion .info { flex: 1; min-width: 0; }
        .suggestion strong, .suggestion span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .suggestion span { color: var(--muted); font-size: 12px; }
        .follow-btn { border: 1px solid var(--brand); border-radius: 999px; padding: 7px 12px; color: var(--brand-dark); background: white; font-weight: 700; }
        .modal-backdrop { position: fixed; z-index: 50; inset: 0; display: none; place-items: center; padding: 20px; background: rgba(10,20,30,.48); backdrop-filter: blur(4px); }
        .modal-backdrop.open { display: grid; }
        .modal { width: min(430px, 100%); max-height: calc(100vh - 40px); overflow-y: auto; padding: 26px; border-radius: 22px; background: white; box-shadow: 0 30px 80px rgba(0,0,0,.25); }
        .modal h2 { margin: 0 0 7px; }
        .modal p { color: var(--muted); margin-top: 0; }
        .field { display: grid; gap: 6px; margin-top: 13px; }
        .field label { font-size: 13px; font-weight: 700; }
        .field input, .field textarea { width: 100%; border: 1px solid var(--line); border-radius: 12px; padding: 12px; outline: 0; }
        .field input:focus, .field textarea:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(0,0,0,.10); }
        .modal-actions { display: flex; gap: 10px; margin-top: 18px; }
        .profile-avatar-row { display: flex; align-items: center; gap: 14px; margin: 16px 0; }
        .profile-avatar-preview { width: 76px; height: 76px; border-radius: 50%; object-fit: cover; background: #ededed; }
        .profile-avatar-row label { display: inline-flex; align-items: center; border: 1px solid var(--line); border-radius: 999px; padding: 9px 14px; cursor: pointer; font-weight: 700; }
        .profile-avatar-row input { display: none; }
        .profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .profile-modal-title { padding-bottom: 14px; border-bottom: 1px solid var(--line); }
        .profile-modal-title h2 { margin: 0 0 7px; }
        .profile-modal-title p { margin: 0; }
        .profile-save-top { width: 100%; margin-top: 14px; }
        .ghost { border: 1px solid var(--line); border-radius: 999px; padding: 10px 16px; background: white; }
        .drawer { position: fixed; z-index: 60; right: 0; top: 0; bottom: 0; width: min(440px, 100%); padding: 24px; background: white; box-shadow: -20px 0 60px rgba(0,0,0,.16); transform: translateX(100%); transition: transform .25s; overflow-y: auto; }
        .drawer.open { transform: translateX(0); }
        .drawer-head { display: flex; align-items: center; justify-content: space-between; }
        .close { border: 0; background: #edf1f3; width: 36px; height: 36px; border-radius: 50%; }
        .comment { display: grid; grid-template-columns: 38px 1fr; gap: 9px; padding: 14px 0; border-bottom: 1px solid var(--line); }
        .comment-text { background: #f5f7f8; padding: 10px 12px; border-radius: 14px; }
        .comment-form { display: flex; gap: 8px; margin-top: 18px; }
        .comment-form input { flex: 1; border: 1px solid var(--line); border-radius: 999px; padding: 11px 14px; outline: 0; }
        .comment-row { display: grid; grid-template-columns: 38px 1fr; gap: 9px; padding: 14px 0; border-bottom: 1px solid var(--line); }
        .comment-row.reply { margin-left: 42px; border-left: 2px solid var(--line); padding-left: 12px; }
        .comment-meta { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
        .comment-actions { display: flex; gap: 16px; margin-top: 8px; }
        .comment-action-button { border: 0; background: transparent; color: var(--muted); padding: 0; display: inline-flex; align-items: center; gap: 5px; }
        .comment-action-button.liked { color: var(--danger); }
        .toast { position: fixed; z-index: 80; left: 50%; bottom: 25px; transform: translate(-50%, 30px); opacity: 0; padding: 12px 18px; border-radius: 999px; color: white; background: #17202a; transition: .25s; }
        .toast.show { opacity: 1; transform: translate(-50%, 0); }
        .empty { padding: 50px 20px; text-align: center; color: var(--muted); }
        .search-page-head { padding: 22px; border-bottom: 1px solid var(--line); }
        .search-page-head h2 { margin: 0 0 14px; }
        .search-page-input { width: 100%; border: 1px solid var(--line); border-radius: 999px; padding: 13px 16px; outline: 0; }
        .search-page-input:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(0,0,0,.10); }
        @media (max-width: 980px) {
            .app { grid-template-columns: minmax(0, 620px); width: 100%; max-width: 620px; }
            .right { display: none; }
        }
        @media (max-width: 700px) {
            .app { display: block; width: 100%; max-width: none; }
            .left { bottom: 12px; max-width: calc(100% - 24px); }
            .nav { gap: 2px; }
            .nav-btn, .post-btn { width: 46px; height: 46px; }
            .main { border: 0; padding-bottom: 92px; }
            .composer, .post { padding-left: 15px; padding-right: 15px; }
        }
    </style>
</head>
<body>
<div class="app">
    <aside class="left">
        <div class="brand"><span class="brand-mark">N</span><span>Nusantara</span></div>
        <nav class="nav">
            <button class="nav-btn active" data-view="home" aria-label="Beranda" title="Beranda">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V21h13V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
                </span>
                <span>Beranda</span>
            </button>
            <button class="nav-btn" data-view="search" aria-label="Telusuri" title="Telusuri">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg>
                </span>
                <span>Telusuri</span>
            </button>
            <button class="post-btn" id="focusComposer" aria-label="Buat Post" title="Buat Post">
                <svg viewBox="0 0 24 24" aria-hidden="true" style="width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round"><path d="M12 5v14M5 12h14"/></svg>
                <span>Buat Post</span>
            </button>
            <button class="nav-btn" data-view="notifications" aria-label="Notifikasi" title="Notifikasi">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>
                </span>
                <span>Notifikasi</span>
            </button>
            <button class="nav-btn" data-view="profile" aria-label="Profil" title="Profil">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                </span>
                <span>Profil</span>
            </button>
        </nav>
        <div class="account" id="accountBox">
            <img class="avatar" src="https://i.pravatar.cc/80?img=12" alt="">
            <div><div class="account-name">Tamu</div><div class="account-user">Masuk untuk mulai</div></div>
        </div>
    </aside>

    <main class="main">
        <header class="topbar"><h1 id="pageTitle">Beranda</h1><button class="ghost" id="authButton">Masuk</button></header>
        <div class="tabs" id="genericTabs"><button class="tab active" id="forYouTab">Untuk Anda</button><button class="tab" id="followingTab">Mengikuti</button></div>
        <section id="feed"><div class="empty">Memuat cerita Nusantara...</div></section>
    </main>

    <aside class="right">
        <div class="search"><span>⌕</span><input id="searchInput" placeholder="Cari pengguna atau post" autocomplete="off"></div>
        <section class="panel">
            <h3>Trending Nusantara</h3>
            <div id="trendingContainer"><div class="empty">Memuat trending...</div></div>
        </section>
        <section class="panel">
            <h3>Orang yang mungkin kamu suka</h3>
            <div id="suggestions"><div class="empty">Memuat...</div></div>
        </section>
    </aside>
</div>

<div class="modal-backdrop" id="createPostModal">
    <div class="modal">
        <h2>Buat Post</h2>
        <p>Bagikan cerita atau momen terbaru.</p>
        <div class="composer" id="composer">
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
        </div>
        <div class="modal-actions"><button class="ghost" type="button" id="closeCreatePost">Batal</button></div>
    </div>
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

<div class="modal-backdrop" id="profileModal">
        <div class="modal">
            <div class="profile-modal-title">
                <h2>Edit Profil</h2>
                <p>Perbarui identitas dan keamanan akunmu.</p>
            </div>
            <button class="primary profile-save-top" type="submit" form="profileForm">Simpan Perubahan</button>
            <form id="profileForm">
                <div class="profile-avatar-row">
                    <img class="profile-avatar-preview" id="profileAvatarPreview" src="" alt="Foto profil">
                    <label for="profileAvatarInput">Ganti Foto Profil</label>
                    <input id="profileAvatarInput" name="avatar" type="file" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="profile-grid">
                    <div class="field"><label>Nama tampilan</label><input name="display_name" id="profileDisplayName" maxlength="60" required></div>
                    <div class="field"><label>Username</label><input name="username" id="profileUsername" pattern="[a-z0-9_]{3,30}" maxlength="30" required></div>
                </div>
                <div class="field"><label>Email</label><input name="email" id="profileEmail" type="email" required></div>
                <div class="field"><label>Bio</label><textarea name="bio" id="profileBio" maxlength="160" rows="3"></textarea></div>
                <div class="profile-grid">
                    <div class="field"><label>Password baru</label><input name="password" id="profilePassword" type="password" minlength="8" maxlength="72" placeholder="Kosongkan jika tidak ganti"></div>
                    <div class="field"><label>Password saat ini</label><input name="current_password" id="profileCurrentPassword" type="password" placeholder="Wajib saat ganti password"></div>
                </div>
                <div class="modal-actions">
                    <button class="ghost" type="button" id="closeProfileModal">Batal</button>
                </div>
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
    const state = { token: localStorage.getItem('nc_token'), user: null, posts: [], activePost: null, replyToCommentId: null, replyToUsername: null, authMode: 'login', location: null, searchPage: false, profileData: null, profileTab: 'posts' };
    const $ = (selector) => document.querySelector(selector);
    const feed = $('#feed');
    const toast = $('#toast');
    let searchTimer;

    async function repostPost(postId) {
        if (!state.token) return openAuth('login');
        try {
            const data = await api(`/posts/${postId}/repost`, { method: 'POST' });
            const button = document.querySelector(`.repost-action[data-id="${postId}"]`);
            button?.classList.toggle('reposted', data.reposted);
            notify(data.message);
        } catch (error) {
            notify(error.message);
        }
    }

    function profileHeader() {
        const user = state.profileData.user;
        return `
            <div class="post profile-card" style="grid-template-columns:80px 1fr">
                <img class="avatar" style="width:80px;height:80px" src="${escapeHtml(avatarFor(user.display_name, user.avatar_url))}" alt="">
                <div>
                    <h2>${escapeHtml(user.display_name)}</h2>
                    <div class="post-user">@${escapeHtml(user.username)}</div>
                    <p>${escapeHtml(user.bio || '')}</p>
                    <small>${user.stats.followers_count} pengikut · ${user.stats.following_count} mengikuti</small>
                    ${state.user?.username === user.username ? '<br><button class="primary" data-edit-profile style="margin-top:12px">Edit Profil</button>' : ''}
                </div>
            </div>`;
    }

    function profileTabsMarkup(tab = 'posts') {
        return `
            <div class="tabs profile-tabs">
                <button class="tab ${tab === 'posts' ? 'active' : ''}" data-profile-tab="posts">Postingan</button>
                <button class="tab ${tab === 'replies' ? 'active' : ''}" data-profile-tab="replies">Balasan</button>
                <button class="tab ${tab === 'reposts' ? 'active' : ''}" data-profile-tab="reposts">Postingan Ulang</button>
            </div>`;
    }

    function renderProfileTab(tab = 'posts') {
        state.profileTab = tab;
        const data = state.profileData;
        const header = profileHeader();
        const tabs = profileTabsMarkup(tab);

        if (tab === 'replies') {
            feed.innerHTML = header + tabs + (data.replies.length
                ? data.replies.map(reply => `
                    <div class="post" style="grid-template-columns:48px 1fr">
                        <img class="avatar" src="${escapeHtml(avatarFor(reply.comment.author?.display_name, reply.comment.author?.avatar_url))}" alt="">
                        <div>
                            <div class="post-user">Membalas @${escapeHtml(reply.post.author?.username)}</div>
                            <div class="post-text">${escapeHtml(reply.comment.text)}</div>
                            <div class="latest-comments">${escapeHtml(reply.post.text)}</div>
                        </div>
                    </div>`).join('')
                : '<div class="empty">Belum ada balasan.</div>');
        } else {
            const posts = tab === 'reposts' ? data.reposts : data.posts;
            renderPosts(posts);
            feed.insertAdjacentHTML('afterbegin', header + tabs);
        }

        document.querySelectorAll('[data-profile-tab]').forEach(button => {
            button.classList.toggle('active', button.dataset.profileTab === tab);
        });
    }

    async function loadProfilePage() {
        if (!state.token) return openAuth('login');
        try {
            const data = await api(`/users/${state.user.username}`);
            state.profileData = data;
            state.searchPage = false;
            $('#pageTitle').textContent = 'Profil';
            $('#genericTabs').style.display = 'none';
            renderProfileTab('posts');
        } catch (error) {
            notify(error.message);
        }
    }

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

    function avatarFor(name = 'Pengguna', url = '') {
        if (url) return url;
        const initials = name
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map(part => part.charAt(0).toUpperCase())
            .join('')
            .toUpperCase() || 'N';
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160"><rect width="160" height="160" rx="80" fill="#111"/><text x="80" y="94" text-anchor="middle" font-family="Arial,sans-serif" font-size="54" font-weight="700" fill="#fff">${escapeHtml(initials)}</text></svg>`;

        return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
    }

    function timeAgo(value) {
        if (!value) return '';
        const seconds = Math.floor((Date.now() - new Date(value).getTime()) / 1000);
        if (seconds < 60) return 'baru';
        if (seconds < 3600) return `${Math.floor(seconds / 60)}m`;
        if (seconds < 86400) return `${Math.floor(seconds / 3600)}j`;
        return `${Math.floor(seconds / 86400)}h`;
    }

    function actionIcon(name) {
        const icons = {
            comment: '<svg class="action-icon" viewBox="0 0 24 24"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3 1.7-5.1A7 7 0 0 1 3 12V8a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/></svg>',
            like: '<svg class="action-icon" viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>',
            repost: '<svg class="action-icon" viewBox="0 0 24 24"><path d="M17 1l4 4-4 4"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><path d="M7 23l-4-4 4-4"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>',
            share: '<svg class="action-icon" viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/></svg>',
        };

        return icons[name] || '';
    }

    function renderPosts(posts) {
        state.posts = posts;
        if (!posts.length) {
            feed.innerHTML = '<div class="empty">Belum ada unggahan. Jadilah yang pertama!</div>';
            return;
        }
        feed.innerHTML = posts.map(post => `
            <article class="post" data-id="${post.id}">
                <img class="avatar" src="${escapeHtml(avatarFor(post.author?.display_name, post.author?.avatar_url))}" alt="">
                <div>
                    <div class="post-head"><span class="post-name">${escapeHtml(post.author?.display_name || 'Pengguna')}</span><span class="post-user">@${escapeHtml(post.author?.username || 'user')}</span><span class="post-time">· ${timeAgo(post.created_at)}</span></div>
                    <div class="post-text">${escapeHtml(post.text)}</div>
                    ${post.media?.length ? `<img class="post-media" src="${escapeHtml(post.media[0])}" alt="Media unggahan">` : ''}
                    ${post.location?.coordinates ? `<div class="location">⌖ ${post.location.name || `${post.location.coordinates[1].toFixed(3)}, ${post.location.coordinates[0].toFixed(3)}`}</div>` : ''}
                    ${post.latest_comments?.length ? `<div class="latest-comments">${post.latest_comments.slice(-3).map(c => `<div class="latest-comment"><strong>@${escapeHtml(c.author?.username || 'user')}</strong>${escapeHtml(c.text)}</div>`).join('')}</div>` : ''}
                    <div class="post-actions">
                        <button class="action like-action" data-id="${post.id}" aria-label="Like">${actionIcon('like')}<span>${post.counters?.likes || 0}</span></button>
                        <button class="action comment-action" data-id="${post.id}" aria-label="Komentar">${actionIcon('comment')}<span>${post.counters?.comments || 0}</span></button>
                        <button class="action repost-action" data-id="${post.id}" aria-label="Posting ulang">${actionIcon('repost')}<span>${post.counters?.shares || 0}</span></button>
                        <button class="action share-action" data-id="${post.id}" aria-label="Bagikan">${actionIcon('share')}<span>${post.counters?.shares || 0}</span></button>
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
                <div class="suggestion"><img class="avatar" src="${escapeHtml(avatarFor(user.display_name, user.avatar_url))}" alt=""><div class="info"><strong>${escapeHtml(user.display_name)}</strong><span>@${escapeHtml(user.username)}</span></div><button class="follow-btn" data-user="${escapeHtml(user.username)}">Ikuti</button></div>`).join('');
        } catch {
            $('#suggestions').innerHTML = '<div class="empty">Tidak ada saran.</div>';
        }
    }

    async function loadTrending() {
        try {
            const data = await api('/aggregations/trending');
            $('#trendingContainer').innerHTML = data.data.length
                ? data.data.map(item => `
                    <button class="trend-button" data-trending-tag="${escapeHtml(item.hashtag)}">
                        <small>Trending 24 jam</small>
                        <div>#${escapeHtml(item.hashtag)}</div>
                        <small>${item.post_count} post</small>
                    </button>`).join('')
                : '<div class="empty">Belum ada trending.</div>';
        } catch {
            $('#trendingContainer').innerHTML = '<div class="empty">Trending belum tersedia.</div>';
        }
    }

    async function loadHashtag(tag) {
        try {
            const data = await api(`/posts/hashtag/${encodeURIComponent(tag)}?limit=20`);
            state.searchPage = false;
            $('#pageTitle').textContent = `#${tag}`;
            renderPosts(data.data || []);
        } catch (error) {
            notify(error.message);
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
            $('#accountBox').innerHTML = `<img class="avatar" src="${escapeHtml(avatarFor(state.user.display_name, state.user.avatar_url))}" alt=""><div><div class="account-name">${escapeHtml(state.user.display_name)}</div><div class="account-user">@${escapeHtml(state.user.username)}</div></div>`;
            $('#composerAvatar').src = avatarFor(state.user.display_name, state.user.avatar_url);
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
            $('#createPostModal').classList.remove('open');
            notify('Post berhasil dipublikasikan!');
            loadPosts('/posts');
        } catch (error) {
            notify(error.message);
        }
    }

    function openCreatePost() {
        if (!state.token) return openAuth('login');
        $('#createPostModal').classList.add('open');
        setTimeout(() => $('#postText').focus(), 50);
    }

    async function realtimeSearch(query) {
        const q = query.trim();
        if (q.length < 2) {
            if (state.searchPage) {
                $('#pageSearchResults').innerHTML = '<div class="empty">Ketik untuk mencari pengguna dan postingan.</div>';
            } else {
                loadPosts('/posts');
            }
            return;
        }

        try {
            const data = await api(`/search/realtime?q=${encodeURIComponent(q)}`);
            const userResults = data.users.map(user => `
                    <div class="post" style="grid-template-columns:48px 1fr">
                        <img class="avatar" src="${escapeHtml(avatarFor(user.display_name, user.avatar_url))}" alt="">
                        <div><strong>${escapeHtml(user.display_name)}</strong><div class="post-user">@${escapeHtml(user.username)}</div><button class="follow-btn" data-user="${escapeHtml(user.username)}">Ikuti</button></div>
                    </div>`).join('');
            const postResults = data.posts.map(post => `
                    <article class="post" data-id="${post.id}">
                        <img class="avatar" src="${escapeHtml(avatarFor(post.author?.display_name, post.author?.avatar_url))}" alt="">
                        <div><div class="post-head"><span class="post-name">${escapeHtml(post.author?.display_name)}</span><span class="post-user">@${escapeHtml(post.author?.username)}</span></div><div class="post-text">${escapeHtml(post.text)}</div></div>
                    </article>`).join('');
            const results = userResults + postResults || '<div class="empty">Tidak ada hasil pencarian.</div>';
            if (state.searchPage) {
                $('#pageSearchResults').innerHTML = results;
            } else {
                feed.innerHTML = results;
            }
        } catch (error) {
            notify(error.message);
        }
    }

    async function openComments(postId) {
        state.activePost = postId;
        state.replyToCommentId = null;
        state.replyToUsername = null;
        $('#commentDrawer').classList.add('open');
        $('#commentList').innerHTML = '<div class="empty">Memuat komentar...</div>';
        $('#commentInput').placeholder = 'Tulis komentar...';
        try {
            const data = await api(`/posts/${postId}/comments`);
            $('#commentList').innerHTML = data.data.length ? data.data.map(comment => renderComment(comment)).join('') : '<div class="empty">Belum ada komentar.</div>';
        } catch (error) {
            $('#commentList').innerHTML = `<div class="empty">${escapeHtml(error.message)}</div>`;
        }
    }

    function renderComment(comment, isReply = false) {
        const replies = (comment.replies || []).map(reply => renderComment(reply, true)).join('');
        return `
            <div class="comment-row ${isReply ? 'reply' : ''}" data-comment-id="${comment.id}">
                <img class="avatar" src="${escapeHtml(avatarFor(comment.author?.display_name || comment.author?.username, comment.author?.avatar_url))}" alt="">
                <div>
                    <div class="comment-meta"><strong>@${escapeHtml(comment.author?.username || 'user')}</strong><span class="post-time">${timeAgo(comment.created_at)}</span></div>
                    <div class="comment-text">${escapeHtml(comment.text)}</div>
                    <div class="comment-actions">
                        <button class="comment-action-button comment-like" data-comment-id="${comment.id}" aria-label="Like komentar">${actionIcon('like')}<span>${comment.counters?.likes || 0}</span></button>
                        <button class="comment-action-button comment-reply" data-comment-id="${comment.id}" data-username="${escapeHtml(comment.author?.username || 'user')}">Balas</button>
                    </div>
                    ${replies}
                </div>
            </div>`;
    }

    async function toggleCommentLike(commentId, button) {
        if (!state.token) return openAuth('login');
        try {
            const data = await api(`/comments/${commentId}/like`, { method: 'POST' });
            button.classList.toggle('liked', data.liked);
            const count = button.querySelector('span');
            if (count) count.textContent = Math.max(0, Number(count.textContent) + (data.liked ? 1 : -1));
        } catch (error) {
            notify(error.message);
        }
    }

    async function sendComment(event) {
        event.preventDefault();
        if (!state.token) return openAuth('login');
        try {
            await api(`/posts/${state.activePost}/comments`, {
                method: 'POST',
                body: JSON.stringify({
                    text: $('#commentInput').value,
                    parent_comment_id: state.replyToCommentId,
                }),
            });
            $('#commentInput').value = '';
            state.replyToCommentId = null;
            state.replyToUsername = null;
            $('#commentInput').placeholder = 'Tulis komentar...';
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
        try {
            const data = await api(`/posts/${postId}/like`, { method: 'POST' });
            button?.classList.toggle('liked', data.liked);
            const count = button?.querySelector('span');
            if (count) count.textContent = Math.max(0, Number(count.textContent) + (data.liked ? 1 : -1));
        } catch (error) {
            notify(error.message);
        }
    }

    async function sharePost(postId) {
        try {
            const data = await api(`/posts/${postId}/share`, { method: 'POST' });
            const url = new URL(`/?post=${postId}`, window.location.origin).href;
            const button = document.querySelector(`.share-action[data-id="${postId}"]`);
            const count = button?.querySelector('span');
            if (count) count.textContent = Number(count.textContent) + 1;
            if (navigator.share) {
                await navigator.share({ title: 'NusantaraConnect', text: 'Lihat postingan ini', url });
            } else if (navigator.clipboard) {
                await navigator.clipboard.writeText(url);
                notify('Link postingan disalin.');
            }
        } catch (error) {
            if (error.name !== 'AbortError') notify(error.message);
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

    function openEditProfile() {
        if (!state.user) return openAuth('login');
        $('#profileDisplayName').value = state.user.display_name || '';
        $('#profileUsername').value = state.user.username || '';
        $('#profileEmail').value = state.user.email || '';
        $('#profileBio').value = state.user.bio || '';
        $('#profilePassword').value = '';
        $('#profileCurrentPassword').value = '';
        $('#profileAvatarPreview').src = avatarFor(state.user.display_name, state.user.avatar_url);
        $('#profileModal').classList.add('open');
    }

    async function saveProfile(event) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        if (!form.get('password')) {
            form.delete('password');
            form.delete('current_password');
        }

        try {
            const data = await api('/profile', { method: 'POST', body: form });
            state.user = data.user;
            updateAuthUI();
            $('#profileModal').classList.remove('open');
            notify(data.message);
            document.querySelector('[data-view="profile"]').click();
        } catch (error) {
            notify(error.message);
        }
    }

    $('#authForm').addEventListener('submit', authenticate);
    $('#profileForm').addEventListener('submit', saveProfile);
    $('#closeProfileModal').addEventListener('click', () => $('#profileModal').classList.remove('open'));
    $('#profileAvatarInput').addEventListener('change', event => {
        const file = event.target.files?.[0];
        if (file) $('#profileAvatarPreview').src = URL.createObjectURL(file);
    });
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
    $('#focusComposer').addEventListener('click', openCreatePost);
    $('#closeCreatePost').addEventListener('click', () => $('#createPostModal').classList.remove('open'));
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
        const editProfileButton = event.target.closest('[data-edit-profile]');
        const repostButton = event.target.closest('.repost-action');
        const profileTabButton = event.target.closest('[data-profile-tab]');
        const shareButton = event.target.closest('.share-action');
        if (comment) openComments(comment.dataset.id);
        if (like) toggleLike(like.dataset.id);
        if (followButton) follow(followButton.dataset.user);
        if (editProfileButton) openEditProfile();
        if (repostButton) repostPost(repostButton.dataset.id);
        if (profileTabButton) renderProfileTab(profileTabButton.dataset.profileTab);
        if (shareButton) sharePost(shareButton.dataset.id);
    });
    $('#commentList').addEventListener('click', event => {
        const likeButton = event.target.closest('.comment-like');
        const replyButton = event.target.closest('.comment-reply');
        if (likeButton) toggleCommentLike(likeButton.dataset.commentId, likeButton);
        if (replyButton) {
            state.replyToCommentId = replyButton.dataset.commentId;
            state.replyToUsername = replyButton.dataset.username;
            $('#commentInput').placeholder = `Balas @${state.replyToUsername}...`;
            $('#commentInput').focus();
        }
    });
    $('#suggestions').addEventListener('click', event => {
        const button = event.target.closest('.follow-btn');
        if (button) follow(button.dataset.user);
    });
    $('#searchInput').addEventListener('input', event => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => realtimeSearch(event.target.value), 250);
    });
    $('#trendingContainer').addEventListener('click', event => {
        const button = event.target.closest('[data-trending-tag]');
        if (button) loadHashtag(button.dataset.trendingTag);
    });
    document.querySelectorAll('.nav-btn').forEach(button => button.addEventListener('click', () => {
        document.querySelectorAll('.nav-btn').forEach(item => item.classList.remove('active'));
        button.classList.add('active');
        const view = button.dataset.view;
        if (view === 'home') {
            state.searchPage = false;
            $('#pageTitle').textContent = 'Beranda';
            $('#genericTabs').style.display = 'flex';
            $('#forYouTab').classList.add('active');
            $('#followingTab').classList.remove('active');
            loadPosts('/posts');
        }
        if (view === 'search') {
            state.searchPage = true;
            $('#pageTitle').textContent = 'Pencarian';
            $('#genericTabs').style.display = 'none';
            $('#forYouTab').classList.remove('active');
            $('#followingTab').classList.remove('active');
            feed.innerHTML = `
                <div class="search-page-head">
                    <h2>Cari NusantaraConnect</h2>
                    <input class="search-page-input" id="pageSearchInput" placeholder="Cari pengguna atau postingan..." autocomplete="off">
                </div>
                <div id="pageSearchResults"><div class="empty">Ketik untuk mencari pengguna dan postingan.</div></div>`;
            const pageSearchInput = $('#pageSearchInput');
            pageSearchInput.addEventListener('input', event => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => realtimeSearch(event.target.value), 250);
            });
            setTimeout(() => pageSearchInput.focus(), 50);
        }
        if (view === 'notifications') {
            state.searchPage = false;
            $('#pageTitle').textContent = 'Notifikasi';
            $('#genericTabs').style.display = 'none';
            if (!state.token) return openAuth('login');
            api('/notifications').then(data => {
                feed.innerHTML = data.data.map(n => `<div class="post" style="grid-template-columns:48px 1fr"><img class="avatar" src="${escapeHtml(avatarFor(n.actor?.display_name, n.actor?.avatar_url))}" alt=""><div><strong>${escapeHtml(n.actor?.display_name || 'Pengguna')}</strong> melakukan <b>${escapeHtml(n.type)}</b><div class="post-time">${timeAgo(n.created_at)}</div></div></div>`).join('') || '<div class="empty">Belum ada notifikasi.</div>';
            }).catch(error => notify(error.message));
        }
        if (view === 'profile') {
            loadProfilePage();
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
        loadPosts('/posts');
        loadSuggestions();
        loadTrending();
    });
})();
</script>
</body>
</html>
