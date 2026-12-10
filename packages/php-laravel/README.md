# `rizalrepo/sso-client` (Laravel)

## Satu perintah

```bash
composer require rizalrepo/sso-client:^3.0
```

Setelah install, Laravel **otomatis** mendaftarkan:

- **Config** `sso.*` (via `mergeConfigFrom`)
- **Routes** SSO di bawah prefix `/sso` (`/sso/login`, `/sso/callback`, `/sso/connect`, dll.)

Tambahkan env di `.env`:

```env
SSO_URL=https://sirisa.unism.ac.id
SSO_CLIENT_ID=your-uuid
SSO_CLIENT_SECRET=your-secret
SSO_CALLBACK_URL=https://your-app.example.com/sso/callback
SSO_ROUTE_PREFIX=sso
SSO_SCOPE=read-user
```

Pastikan route `home` ada (redirect setelah login).

## Setup otomatis (opsional)

Kalau mau sekalian publish `config/sso.php` + stub controller (untuk override), jalankan:

```bash
php artisan sso:install
```

Gunakan `--force` jika ingin overwrite file yang sudah ada:

```bash
php artisan sso:install --force
```

## Kustomisasi (opsional)

Publish hanya jika perlu override config atau controller:

```bash
php artisan vendor:publish --tag=sso-config
```

| File | Fungsi |
|------|--------|
| `config/sso.php` | Override env defaults |
| `app/Http/Controllers/SSO/SSOController.php` | Extend package controller |

Nonaktifkan auto-routes jika pakai controller/routes sendiri:

```env
SSO_REGISTER_ROUTES=false
```

Model user custom:

```env
SSO_USER_MODEL=App\Models\CustomUser
```

## Routes (otomatis terdaftar)

| Method | URI | Name |
|--------|-----|------|
| GET | `/sso/login` | `sso.login` |
| GET | `/sso/callback` | `sso.callback` |
| GET | `/sso/connect` | `sso.connect` |
| GET | `/sso/logout` | `sso.logout` (auth) |
| GET | `/sso/portal` | `sso.portal` (auth) |
| GET | `/sso/profile` | `sso.profile` (auth) |
| GET | `/sso/edit-password` | `sso.edit-password` (auth) |

## Data available in views

After `connectUser()`, data comes from two places:

| Source | Keys | Use for |
|--------|------|---------|
| **Session** | `avatar` | Profile photo URL from SSO (`avatar_url` or default) |
| **Session** | `countAccess` | Number of SSO apps user can access (show Portal link if > 1) |
| **Auth user** | `username`, `name`, `phone`, `prodi` | Display name / NIP / etc. |
| **Named routes** | `sso.profile`, `sso.edit-password` | Redirect to SSO to edit profile or password |

```blade
{{-- Username & name from local user (synced from SSO) --}}
{{ Auth::user()->username }}
{{ Auth::user()->name }}

{{-- Profile photo from SSO session --}}
<img src="{{ session('avatar') }}" alt="{{ Auth::user()->name }}">
```

## Blade user menu (avatar, profile, password, logout)

```blade
<div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
    <img class="avatar-image" src="{{ session('avatar') }}" alt="{{ Auth::user()->name }}">

    @if(session()->has('sso_impersonator'))
        <a class="dropdown-item text-warning" href="{{ route('sso.leave-impersonate') }}">Kembali ke Superadmin</a>
    @endif

    @if(session('countAccess', 0) > 1)
        <a class="dropdown-item" href="{{ route('sso.portal') }}">Portal</a>
    @endif

    <a class="dropdown-item" href="{{ route('sso.profile') }}">Edit Profile</a>
    <a class="dropdown-item" href="{{ route('sso.edit-password') }}">Edit Password</a>

    <a class="dropdown-item" href="{{ route('sso.logout') }}"
       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
        Logout
    </a>

    <form id="logout-form" action="{{ route('sso.logout') }}" method="GET" class="d-none">
        @csrf
    </form>
</div>
```

### What each link does

| Link | Route | Behaviour |
|------|-------|-----------|
| **Kembali ke Superadmin** | `sso.leave-impersonate` | Tampil jika `session('sso_impersonator')` — logout lokal + `{SSO_URL}/impersonate/leave` |
| **Edit Profile** | `sso.profile` | Redirect to `{SSO_URL}/profile` — user edits name, photo, phone on SSO |
| **Edit Password** | `sso.edit-password` | Redirect to `{SSO_URL}/edit-password` |
| **Portal** | `sso.portal` | Redirect to `{SSO_URL}/portal` (switch app / role) |
| **Logout** | `sso.logout` | Local logout + redirect to SSO global logout |

After the user edits profile on SSO and returns to your app, refresh avatar/session if needed (re-login or middleware that calls `GET /api/user`).

The default route prefix is `/sso`, so the package does not claim the application's `/` route. Set `SSO_ROUTE_PREFIX` and `SSO_CALLBACK_URL` together if you need another path. The callback URL must exactly match the OAuth redirect URI registered in UNISM SSO.

The default authorization scope is `read-user`. Set `SSO_SCOPE="read-user write-user"` when using the user-management methods below. Avoid `access-user` unless the client needs its full legacy permissions.

## Users migration

```php
$table->string('username')->unique();
$table->string('email')->unique();
$table->string('password');
$table->string('phone')->unique();
$table->char('prodi', 5)->nullable();
$table->bigInteger('oauth_client_role_id');
```

## Sync users to SSO server

After local CRUD in `UserController`:

```php
use Rizalrepo\SsoClient\Http\Controllers\SSOController;

app(SSOController::class)->createUserOnServer([...]);
app(SSOController::class)->updateUserOnServer([...]);
app(SSOController::class)->deleteUserOnServer([...]);
```

New local users receive the email from SSO and a random password hash they cannot use to sign in directly. The app still needs its normal `email` and `password` columns plus the SSO-specific columns above.

See [INTEGRATION.md](../../docs/INTEGRATION.md) · [root README](../../README.md)
