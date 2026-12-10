# `@rizalrepo/sso-client`

Server-side OAuth2 client for UNISM SSO (Node.js, Bun, Deno, Express, and Next.js API routes).

This package contains a client secret and must not run in a browser. Browser bundlers resolve it to an entry that throws an error. Keep the access token in a server-side session and let browser code call your backend.

```bash
npm install @rizalrepo/sso-client
```

## User data after login

After `exchangeCodeForToken` + `getUser`, use these fields in your UI:

| Field | Source | Use for |
|-------|--------|---------|
| `user.username` | `GET /api/user` | Display NIP / username |
| `user.name` | `GET /api/user` | Display full name |
| `user.avatar_url` | `GET /api/user` | Profile photo (pre-signed S3 URL from SSO) |
| `user.oauth_client_users.length` | `GET /api/user` | Show Portal link if > 1 |

**Avatar fallback** when `avatar_url` is empty:

```typescript
const avatar = user.avatar_url ?? sso.ssoUrl("assets/images/dashboard/profile.png");
```

## SSO links (profile, password, portal, logout)

Redirect the browser to SSO — do not build edit forms locally:

| Action | URL |
|--------|-----|
| Edit profile (name, photo, phone) | `sso.ssoUrl("profile")` |
| Edit password | `sso.ssoUrl("edit-password")` |
| Multi-app portal | `sso.ssoUrl("portal")` |
| Global logout | `sso.ssoUrl("sso/logout")` |

## Express example (session + HTML)

```typescript
import express from "express";
import session from "express-session";
import { SSOClient } from "@rizalrepo/sso-client";

const app = express();
const sso = new SSOClient({
  serverUrl: process.env.SSO_URL!,
  clientId: process.env.SSO_CLIENT_ID!,
  clientSecret: process.env.SSO_CLIENT_SECRET!,
  callbackUrl: process.env.SSO_CALLBACK_URL!,
  scope: process.env.SSO_SCOPE ?? "read-user",
});

app.use(session({ secret: process.env.SESSION_SECRET!, resave: false, saveUninitialized: false }));

app.get("/sso/login", (req, res) => {
  const state = sso.generateState();
  req.session.oauthState = state;
  res.redirect(sso.getAuthorizeUrl(state));
});

app.get("/callback", async (req, res) => {
  const state = req.query.state;
  const code = req.query.code;
  const expectedState = req.session.oauthState;
  delete req.session.oauthState;
  if (typeof state !== "string" || state !== expectedState || typeof code !== "string") {
    return res.status(400).send("Invalid SSO callback");
  }

  const token = await sso.exchangeCodeForToken(code);
  const user = await sso.getUser(token.access_token);

  req.session.user = {
    username: user.username,
    name: user.name,
    avatar: user.avatar_url ?? sso.ssoUrl("assets/images/dashboard/profile.png"),
    countAccess: user.oauth_client_users?.length ?? 0,
  };
  req.session.accessToken = token.access_token;
  res.redirect("/dashboard");
});

app.get("/dashboard", (req, res) => {
  const u = req.session.user;
  if (!u) return res.redirect("/sso/login");

  const htmlEntities: Record<string, string> = {
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;",
  };
  const escapeHtml = (value: string) => value.replace(/[&<>"']/g, (character) => htmlEntities[character]);

  res.send(`
    <img src="${escapeHtml(u.avatar)}" alt="${escapeHtml(u.name)}" width="48">
    <p>${escapeHtml(u.username)} — ${escapeHtml(u.name)}</p>
    <a href="${sso.ssoUrl("profile")}">Edit Profile</a>
    <a href="${sso.ssoUrl("edit-password")}">Edit Password</a>
    ${u.countAccess > 1 ? `<a href="${sso.ssoUrl("portal")}">Portal</a>` : ""}
    <a href="/sso/logout">Logout</a>
  `);
});

app.get("/sso/logout", (req, res) => {
  req.session.destroy(() => res.redirect(sso.ssoUrl("sso/logout")));
});
```

## React frontend (API returns user JSON)

```typescript
// GET /api/me — backend reads session/JWT, returns:
{
  "username": "1234567890",
  "name": "John Doe",
  "avatar": "https://...",
  "profileUrl": sso.ssoUrl("profile"),
  "editPasswordUrl": sso.ssoUrl("edit-password"),
  "portalUrl": sso.ssoUrl("portal"),
  "showPortal": countAccess > 1
}
```

After user edits profile on SSO, call `getUser(accessToken)` again to refresh `avatar_url`.

See [root README](../../README.md) · [INTEGRATION.md](../../docs/INTEGRATION.md)
