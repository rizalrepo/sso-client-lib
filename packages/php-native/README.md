# `rizalrepo/sso-client` (PHP native)

PHP OAuth2 client without a framework. It can be used from CodeIgniter, Flight, Slim, or plain PHP. The package has no CodeIgniter or Flight adapter; use each framework's own routes, session, and authentication flow around this client. Its Laravel ServiceProvider stays inactive outside Laravel.

Requires PHP 8.1+, Composer, `ext-json`, and `allow_url_fopen` enabled for HTTPS requests.

```bash
composer require rizalrepo/sso-client:^3.0
```

```php
use Rizalrepo\SsoClient\SSOClient;

$sso = new SSOClient([
    'serverUrl' => getenv('SSO_URL'),
    'clientId' => getenv('SSO_CLIENT_ID'),
    'clientSecret' => getenv('SSO_CLIENT_SECRET'),
    'callbackUrl' => getenv('SSO_CALLBACK_URL'),
    'scope' => getenv('SSO_SCOPE') ?: 'read-user',
]);
```

The callback URL must exactly match the redirect URI registered for the OAuth client. Keep the client secret in server configuration and never send it to a view or browser script. Use `scope => 'read-user write-user'` only when the app needs the user-management API methods.

## User data after login

After `exchangeCodeForToken` + `getUser`, store in `$_SESSION`:

| Key | Source | Use for |
|-----|--------|---------|
| `username` | `$user['username']` | Display NIP / username |
| `name` | `$user['name']` | Display full name |
| `avatar` | `$user['avatar_url']` | Profile photo |
| `countAccess` | `count($user['oauth_client_users'])` | Show Portal if > 1 |

**Avatar fallback:**

```php
$avatar = $user['avatar_url'] ?? $sso->ssoUrl('assets/images/dashboard/profile.png');
```

## SSO links (profile, password, portal, logout)

Redirect browser to SSO — profile and password are edited on SSO, not in your app:

| Action | PHP |
|--------|-----|
| Edit profile | `header('Location: ' . $sso->ssoUrl('profile'));` |
| Edit password | `header('Location: ' . $sso->ssoUrl('edit-password'));` |
| Portal | `header('Location: ' . $sso->ssoUrl('portal'));` |
| Global logout | Clear `$_SESSION`, then redirect to `$sso->ssoUrl('sso/logout')` |

## Plain PHP example (HTML view)

```php
<?php
session_start();
require 'vendor/autoload.php';

use Rizalrepo\SsoClient\SSOClient;

$sso = new SSOClient([/* serverUrl, clientId, clientSecret, callbackUrl */]);

// --- callback.php (after OAuth redirect) ---
if (isset($_GET['code'])) {
    $expectedState = $_SESSION['oauth_state'] ?? '';
    unset($_SESSION['oauth_state']);
    if ($expectedState === '' || !isset($_GET['state']) || !is_string($_GET['state']) || !hash_equals($expectedState, $_GET['state'])) {
        exit('Invalid state');
    }
    $token = $sso->exchangeCodeForToken($_GET['code']);
    $user = $sso->getUser($token['access_token']);

    $_SESSION['user'] = [
        'username' => $user['username'],
        'name' => $user['name'],
        'avatar' => $user['avatar_url'] ?? $sso->ssoUrl('assets/images/dashboard/profile.png'),
        'countAccess' => count($user['oauth_client_users'] ?? []),
    ];
    $_SESSION['access_token'] = $token['access_token'];
    session_regenerate_id(true);
    header('Location: /dashboard.php');
    exit;
}

// --- dashboard.php ---
$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: /login.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<body>
    <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="avatar" width="48">
    <p><?= htmlspecialchars($user['username']) ?> — <?= htmlspecialchars($user['name']) ?></p>

    <?php if ($user['countAccess'] > 1): ?>
        <a href="<?= $sso->ssoUrl('portal') ?>">Portal</a>
    <?php endif; ?>

    <a href="<?= $sso->ssoUrl('profile') ?>">Edit Profile</a>
    <a href="<?= $sso->ssoUrl('edit-password') ?>">Edit Password</a>
    <a href="/logout.php">Logout</a>
</body>
</html>

<?php
// --- logout.php ---
session_start();
require 'vendor/autoload.php';
$sso = new \Rizalrepo\SsoClient\SSOClient([/* serverUrl, clientId, clientSecret, callbackUrl */]);
$_SESSION = [];
session_destroy();
header('Location: ' . $sso->ssoUrl('sso/logout'));
exit;
```

Start the flow from a login route before the callback:

```php
session_start();
require 'vendor/autoload.php';
$sso = new \Rizalrepo\SsoClient\SSOClient([/* serverUrl, clientId, clientSecret, callbackUrl */]);
$state = $sso->generateState();
$_SESSION['oauth_state'] = $state;
header('Location: ' . $sso->getAuthorizeUrl($state));
exit;
```

## CodeIgniter and Flight

Install the same Composer package and create login and callback routes in the framework. In the login action, create a state value, save it with the framework session, and redirect to `getAuthorizeUrl($state)`. In the callback action, validate and remove the saved state, exchange the code, call `getUser()`, and establish the framework's local login session. Set `SSO_CALLBACK_URL` to the public callback route and register that exact URL in UNISM SSO.

The framework session should use secure, HTTP-only cookies. Store the access token server-side. The example above shows the plain PHP flow; CodeIgniter and Flight should use their session APIs instead of `$_SESSION` directly.

## Refresh avatar after SSO profile edit

When user returns from SSO profile page, call `getUser($_SESSION['access_token'])` again and update `$_SESSION['user']['avatar']`.

User-management API: `$sso->api($method, $path, $token, $json)`.

See [root README](../../README.md) · [INTEGRATION.md](../../docs/INTEGRATION.md)
