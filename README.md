# NusantaraConnect

Backend media sosial berbasis Laravel 12 dan MongoDB. Proyek ini mengimplementasikan konsep gabungan X/Twitter dan Instagram dengan API REST, dokumen MongoDB, counter atomik, cursor pagination, dan indeks untuk query yang sering digunakan.

## Persyaratan

- PHP 8.2 atau lebih baru
- Ekstensi PHP `mongodb`
- Composer
- MongoDB Community Server 7.x atau lebih baru

Untuk Windows/XAMPP, pasang `php_mongodb.dll` yang cocok dengan arsitektur dan build PHP Anda, lalu aktifkan `extension=mongodb` di `php.ini`.

## Instalasi

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan mongo:indexes
php artisan serve
```

Pastikan MongoDB berjalan di `127.0.0.1:27017`. Jika memakai kredensial, ubah nilai `MONGODB_*` di `.env`.

## Konfigurasi MongoDB

```env
DB_CONNECTION=mongodb
MONGODB_HOST=127.0.0.1
MONGODB_PORT=27017
MONGODB_DATABASE=nusantara_connect
MONGODB_USERNAME=
MONGODB_PASSWORD=
MONGODB_AUTH_DATABASE=admin
MONGODB_REPLICASET=rs0
```

Tidak ada migration SQL. Struktur koleksi dibuat saat aplikasi menulis data. Jalankan `php artisan mongo:indexes` untuk membuat semua indeks.

## Desain Dokumen

### `users`

```json
{
  "_id": "ObjectId",
  "username": "string",
  "display_name": "string",
  "email": "string",
  "password": "bcrypt hash",
  "auth_token_hash": "sha256 hash",
  "auth_token_created_at": "UTCDateTime",
  "bio": "string",
  "avatar_url": "string",
  "stats": {
    "posts_count": 0,
    "followers_count": 0,
    "following_count": 0
  }
}
```

### `posts`

Author disimpan sebagai snapshot kecil untuk menghindari join saat membaca feed. `author_id` tetap disimpan untuk query timeline.

```json
{
  "_id": "ObjectId",
  "author_id": "ObjectId",
  "author": {
    "id": "string",
    "username": "string",
    "display_name": "string",
    "avatar_url": "string"
  },
  "text": "string",
  "media": ["url"],
  "hashtags": ["tag"],
  "location": {
    "type": "Point",
    "coordinates": [106.816, -6.200]
  },
  "latest_comments": [
    {
      "_id": "ObjectId",
      "author": { "username": "string" },
      "text": "string",
      "created_at": "UTCDateTime"
    }
  ],
  "counters": {
    "likes": 0,
    "comments": 0
  },
  "created_at": "UTCDateTime"
}
```

### Lima collection utama

- `users`: profil dan statistik akun
- `posts`: konten, lokasi GeoJSON, counter, dan 3 komentar terbaru
- `comments`: seluruh riwayat komentar
- `follows`: relasi follower/following
- `notifications`: riwayat notifikasi dengan tanggal kedaluwarsa

`latest_comments` menggunakan embedding karena halaman beranda membutuhkan komentar terbaru tanpa query tambahan. Semua riwayat tetap disimpan di `comments` untuk audit dan melihat komentar lama. `follows` dipisah agar dokumen `users` tidak membengkak pada akun dengan jutaan pengikut. `notifications` dipisah karena bersifat historis dan memiliki TTL. Counter pada `posts` dan `users` diubah dengan operasi atomik MongoDB.

`likes` tetap tersedia sebagai collection pendukung untuk memastikan satu user hanya menyukai satu post satu kali.

## Indeks

Perintah `php artisan mongo:indexes` membuat:

- `users`: username unik, email unik, token hash, text search
- `posts`: timeline author, timeline hashtag, timeline global, lokasi 2dsphere
- `follows`: pasangan follow unik dan daftar follower
- `likes`: pasangan like unik dan daftar like user
- `comments`: komentar per post
- `notifications`: notifikasi per penerima dan TTL 30 hari

## Data Simulasi

Script Node.js mengisi database dengan data dummy:

```powershell
npm run seed
```

Data yang dibuat:

- 20 pengguna
- 50 unggahan
- 150 komentar
- 100 relasi follow
- 100 notifikasi

Password simulasi untuk semua user adalah `password123`. Setiap post memiliki 3 komentar terbaru pada `latest_comments`, sedangkan seluruh 150 komentar tetap tersedia di collection `comments`.

## Query Manipulasi dan Aggregation

### ACID follow transaction

`POST /api/users/{username}/follow` menjalankan transaction MongoDB:

1. Tambah dokumen `follows`
2. Tambah `stats.following_count`
3. Tambah `stats.followers_count`
4. Buat notifikasi

Semua operasi memakai satu session dan commit bersama. Jika satu operasi gagal, transaction dibatalkan.

MongoDB lokal harus berjalan sebagai replica set. Konfigurasi `mongod.cfg` memakai `replSetName: rs0`, lalu replica set diinisialisasi dengan `replSetInitiate`.

### Komentar terbaru

Setiap komentar baru:

1. Disimpan ke collection `comments`
2. Dimasukkan ke `posts.latest_comments`
3. `latest_comments` dipotong menjadi 3 item terakhir
4. Counter comment bertambah atomik

### Penghapusan massal spam/judol

```powershell
php artisan mongo:purge-spam
```

Perintah mencari post yang mengandung hashtag `#spam` atau `#judol`, menghapus seluruh komentar post tersebut, lalu menghapus post-nya.

### Empat aggregation pipeline

- `GET /api/aggregations/trending` — 5 hashtag paling banyak dalam 24 jam terakhir
- `GET /api/aggregations/feed?username=user01` — 10 post terbaru dari akun yang di-follow
- `GET /api/aggregations/top-creators` — 5 kreator berdasarkan poin like + 2×comment + 3×share
- `GET /api/aggregations/search?q=nusantara` — 10 author dengan unggahan terbanyak yang cocok dengan pencarian

## Endpoint API

Semua endpoint berada di `/api`.

| Method | Endpoint | Auth | Fungsi |
|---|---|---:|---|
| GET | `/health` | Tidak | Health check |
| POST | `/auth/register` | Tidak | Registrasi |
| POST | `/auth/login` | Tidak | Login dan token |
| GET | `/me` | Ya | Profil login |
| POST | `/auth/logout` | Ya | Hapus token |
| GET | `/posts` | Tidak | Semua post, cursor pagination |
| GET | `/posts/hashtag/{tag}` | Tidak | Post berdasarkan hashtag |
| POST | `/posts` | Ya | Buat post |
| GET | `/posts/{id}` | Tidak | Detail post |
| DELETE | `/posts/{id}` | Ya | Hapus post milik sendiri |
| POST | `/posts/{id}/like` | Ya | Like post |
| DELETE | `/posts/{id}/like` | Ya | Hapus like |
| POST | `/posts/{id}/share` | Tidak | Tambah share counter |
| POST | `/posts/{id}/repost` | Ya | Toggle posting ulang / batal repost |
| GET | `/posts/{id}/comments` | Tidak | Daftar komentar |
| POST | `/posts/{id}/comments` | Ya | Tambah komentar |
| POST | `/comments/{id}/like` | Ya | Toggle like komentar |
| GET | `/feed` | Ya | Feed mengikuti + post sendiri |
| POST | `/users/{username}/follow` | Ya | Follow |
| DELETE | `/users/{username}/follow` | Ya | Unfollow |
| GET | `/users/{username}` | Tidak | Profil dan post terbaru |
| GET | `/search?q=` | Tidak | Cari user |
| GET | `/search/realtime?q=` | Tidak | Cari user dan post secara realtime |
| GET | `/aggregations/trending` | Tidak | 5 hashtag trending 24 jam |
| GET | `/notifications` | Ya | Daftar notifikasi |
| PATCH | `/notifications/{id}/read` | Ya | Tandai dibaca |

Gunakan header berikut untuk endpoint auth:

```http
Authorization: Bearer <token>
Accept: application/json
```

## Contoh Request

Registrasi:

```json
{
  "username": "yurika",
  "display_name": "Yurika",
  "email": "yurika@example.com",
  "password": "password123",
  "bio": "Mahasiswa Basis Data"
}
```

Buat post:

```json
{
  "text": "Belajar MongoDB #NusantaraConnect",
  "media": []
}
```

## Validasi

```powershell
php -l app\Support\MongoIds.php
php artisan route:list
```
