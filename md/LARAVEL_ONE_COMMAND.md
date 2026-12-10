# Laravel — Satu Perintah Install

## Masalah

Sebelum v2.1.0, integrasi Laravel butuh 2 langkah:

```bash
composer require rizalrepo/sso-client:^2.0
php artisan vendor:publish --tag=sso-config
```

Plus manual copy routes ke `routes/web.php`.

## Solusi (v2.1.0+)

```bash
composer require rizalrepo/sso-client:^3.0
```

ServiceProvider otomatis:

1. **mergeConfigFrom** — config `sso.*` dari package
2. **loadRoutesFrom** — routes di bawah prefix `/sso`, termasuk `/sso/login` dan `/sso/callback`.

Tidak perlu `vendor:publish` untuk setup dasar.

## Setup otomatis (opsional)

Kalau ingin sekalian publish `config/sso.php` + stub controller (untuk override):

```bash
php artisan sso:install
```

Gunakan `--force` jika ingin overwrite file yang sudah ada:

```bash
php artisan sso:install --force
```

## Env wajib

```env
SSO_URL=https://sirisa.unism.ac.id
SSO_CLIENT_ID=your-uuid
SSO_CLIENT_SECRET=your-secret
SSO_CALLBACK_URL=https://your-app.example.com/sso/callback
SSO_ROUTE_PREFIX=sso
SSO_SCOPE=read-user
```

Perbarui Redirect URI OAuth client di UNISM SSO ke URL callback baru. Jika memakai URL lama, set `SSO_CALLBACK_URL` ke URL tersebut dan samakan route dengan `SSO_ROUTE_PREFIX`.

## Kapan perlu publish?

Hanya jika ingin override:

```bash
php artisan vendor:publish --tag=sso-config
```

| File | Alasan publish |
|------|----------------|
| `config/sso.php` | Override default config |
| `app/Http/Controllers/SSO/SSOController.php` | Custom logic (extends package) |

Set `SSO_REGISTER_ROUTES=false` jika pakai routes sendiri. Prefix default `/sso`; ubah dengan `SSO_ROUTE_PREFIX` dan daftarkan callback URL yang sama persis di OAuth client UNISM SSO.

## PHP native

Paket yang sama mendukung CodeIgniter, Flight, Slim, dan plain PHP. Gunakan class `Rizalrepo\SsoClient\SSOClient`; ServiceProvider Laravel tidak di-boot di framework lain. Hubungkan `state`, callback, token, dan login lokal ke session dan controller framework.
