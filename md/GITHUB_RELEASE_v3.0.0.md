# UNISM SSO Client SDK v3.0.0

## Breaking changes

- Laravel's default callback moved to `/sso/callback`. Update the OAuth redirect URI in UNISM SSO, or set `SSO_CALLBACK_URL` and `SSO_ROUTE_PREFIX` to match your existing route.
- PHP and JavaScript clients now request `read-user` by default. Set `SSO_SCOPE="read-user write-user"` if the app calls user-management endpoints.
- The JavaScript package is server-side only. Browser imports now throw an error.

## Updates

- Added configurable OAuth scope to the PHP and JavaScript clients.
- Added a configurable Laravel route prefix and removed the package's root `/` route.
- Laravel provisions first-login local accounts with the SSO email and a random password hash, then regenerates the session ID.
- Changed the default Laravel SSO URL to `https://sirisa.unism.ac.id`.
- Expanded PHP native setup guidance for CodeIgniter, Flight, Slim, and plain PHP.
- Completed the plain PHP login example and documented the `allow_url_fopen` requirement.
