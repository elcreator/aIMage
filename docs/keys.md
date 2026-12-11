# Keys

The easy way: **Connect with ai.artur.work** on the key panel. The manager signs in there and
presses Allow; the gateway creates a key just for this site, with a monthly spending cap, and
hands it back server-to-server (OAuth2 code + PKCE) - nothing is copied or pasted, and the key
never passes through the browser. An administrator can connect the site-wide key the same way.
Pasting a key by hand still works.

## See it in action

[![The key panel](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/02-key-panel.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aIMage/02-key-panel.mp4)

Three tiers, in order:

1. **The manager's own key** — set on the page, stored encrypted in `user_settings`.
2. **The site-wide key** — `AIMAGE_API_KEY` in the environment, or a settings row an
   administrator sets. Configuration wins over the row.
3. **Nothing** — the page asks for a key instead of failing.

Keys are encrypted at rest with AES-256-GCM (`Support\Crypt`), because Evolution CMS registers
no Laravel encrypter and a database dump is a routine artefact. The secret comes from
`AIMAGE_SECRET`, or from a generated `core/custom/aimage.secret` — never from the database
beside the ciphertext. A stored key is never sent back to the browser in full.

**You do not need to know the secret.** It is generated on first use and kept in
`core/custom/aimage.secret` (back that file up with the database, or set `AIMAGE_SECRET` so it
lives in your environment). Three things can happen to it, and none needs a manual step:

- *Moving to `AIMAGE_SECRET`*: the generated file keeps being read as the previous secret, and
  each saved key is rewritten under the new one the first time it is used.
- *Rotating*: put the old value in `AIMAGE_SECRET_PREVIOUS` (comma-separated for several), set
  the new `AIMAGE_SECRET`; saved keys are rewritten on first use, after which the old value can go.
- *Losing it* (restored database, rebuilt container, site moved without the file): the saved key
  cannot be read, and the page says so with the Connect button right there. Connecting again
  replaces the old key - no key is ever shown, copied or needed in advance.

Clip of the key panel: [Videos](videos.md#keys-and-files).
