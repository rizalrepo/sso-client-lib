# UNISM SSO Client SDK

**v3.0.0** · [Changelog](md/CHANGELOG.md) · [Integration guide](docs/INTEGRATION.md)

| Runtime | Package | Install |
|---------|---------|---------|
| JavaScript / TypeScript (server-side) | `@rizalrepo/sso-client` | `npm install @rizalrepo/sso-client` |
| PHP (native, Laravel, CodeIgniter, Flight) | `rizalrepo/sso-client` | `composer require rizalrepo/sso-client:^3.0` |
| Other languages | Live OpenAPI | `{SSO_URL}/developer/openapi.yaml` |

```env
SSO_URL=https://sirisa.unism.ac.id
SSO_CLIENT_ID=your-uuid
SSO_CLIENT_SECRET=your-secret
SSO_CALLBACK_URL=https://your-app.example.com/sso/callback
SSO_SCOPE=read-user
```

```typescript
import { SSOClient } from "@rizalrepo/sso-client";

const sso = new SSOClient({ serverUrl, clientId, clientSecret, callbackUrl });
const token = await sso.exchangeCodeForToken(code);
const user = await sso.getUser(token.access_token);
```

The JavaScript package runs on a server. Do not put `clientSecret` or access tokens in browser code. Browser imports are blocked.

Laravel: satu perintah `composer require` mendaftarkan config dan routes di bawah `/sso`. Callback default: `/sso/callback`. Publish opsional: `php artisan vendor:publish --tag=sso-config`.

Laravel setup opsional: `php artisan sso:install` (publish config + stub controller).

## UI integration (avatar, username, edit profile/password)

| Runtime | Guide |
|---------|-------|
| Laravel (Blade) | [packages/php-laravel/README.md](packages/php-laravel/README.md) |
| PHP native, CodeIgniter, Flight, Slim | [packages/php-native/README.md](packages/php-native/README.md) |
| JavaScript server (Express, Next.js API routes) | [packages/javascript/README.md](packages/javascript/README.md) |
