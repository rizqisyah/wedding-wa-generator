=== Wedding WA Generator ===
Contributors: weddinggenerator
Tags: wedding, whatsapp, invitation, undangan, pernikahan
Requires at least: 5.8
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generator pesan WhatsApp undangan pernikahan dengan link unik bertokenisasi per tamu.

== Description ==

**Wedding WA Generator** adalah plugin WordPress untuk membantu pengantin atau wedding organizer membuat dan mengirimkan pesan WhatsApp undangan pernikahan yang dipersonalisasi untuk setiap tamu.

**Fitur Utama:**

* Manajemen banyak pasangan pengantin dalam satu WordPress
* Daftar tamu per undangan dengan token unik 12 karakter otomatis
* URL undangan personal: `https://website-undangan.com/gancar-zizi/?to=a1b2c3d4e5f6`
* Generator pesan WhatsApp dengan variabel [nama], [nama-pengantin], [link-undangan]
* Template preset: Formal, Muslim, Nasrani, Hindu
* Copy pesan atau link per tamu dengan satu klik
* REST API endpoint untuk validasi token dari frontend undangan eksternal
* Proteksi: hanya Administrator WordPress yang dapat mengakses plugin

**Cara Penggunaan:**

1. Aktifkan plugin
2. Masuk ke menu **Undangan WA** di sidebar admin WordPress
3. Buat undangan baru: isi nama pasangan, URL undangan, dan template pesan
4. Tambahkan daftar nama tamu (satu baris = satu nama)
5. Token unik otomatis dibuat untuk setiap tamu
6. Generate pesan WhatsApp → copy dan kirim

**REST API untuk Validasi Token:**

Frontend undangan dapat memvalidasi token tamu melalui:

`GET /wp-json/wwg/v1/verify?token=TOKEN&slug=SLUG`

Response:
```json
{
  "valid": true,
  "guest_name": "Bapak Ahmad",
  "couple_name": "Gancar & Zizi",
  "invitation_url": "https://qinvi.my.id/gancar-zizi/"
}
```

== Installation ==

1. Upload folder `wedding-wa-generator` ke direktori `/wp-content/plugins/`
2. Aktifkan plugin melalui menu **Plugin** di WordPress Admin
3. Menu **Undangan WA** akan muncul di sidebar admin
4. Hanya pengguna dengan role **Administrator** yang dapat mengakses menu ini

== Changelog ==

= 1.0.0 =
* Rilis pertama
* Fitur: manajemen undangan, daftar tamu, token 12 karakter
* Fitur: generator pesan WA dengan template preset
* Fitur: REST API endpoint verifikasi token
