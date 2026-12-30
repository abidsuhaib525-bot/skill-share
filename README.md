# Skillshare Downloader

Paste your Skillshare cookies once, then paste any class link. The server reads the
class, lists every lesson **with its thumbnail**, and lets you download video,
quality, and subtitles.

Visitors never need a Skillshare account — the owner's cookies do the work.

Cookie management lives behind a login at **`/admin`**. Visitors only ever see the
class link box; they cannot read, replace or test the cookies.

## Pages

| URL | What it is | Auth |
|---|---|---|
| `/` | landing page — hero, how it works, features, player, FAQ | public |
| `/login` · `/signup` | same page, two tabs; email + password | public |
| `/app` | the product: paste a class link, watch, download | visitor account |
| `/admin` | cookies, live test, status, class tester | owner only |
| `/logout` | ends the visitor session | — |

## Design system — Green Room

One system across landing, auth, app and admin, defined at the top of `assets/ui.css`:

- **Colour** — paper white, forest ink (`#07150f`), one electric mint signal (`#00ff84`) and a deep green for text (`#07713f`). Dark sections use the same ink as surface. Every literal lives in `:root`.
- **Type** — Bricolage Grotesque for display and headings (tight tracking, optical size), Manrope for body and UI, a system mono for chips and code. Loaded from Google Fonts on every page.
- **Shape** — 20/26px radii, pill buttons, flat paper. No glow orbs, no background shader on the landing page; depth comes from borders, one hard mint offset behind the hero player (`.stage::before`) and soft shadows.
- **Landing sections** — hero + interactive player preview · ledger stats · three numbered steps (plain green display numerals, no chips) · two wide interactive cards (quality pin, subtitle pick) · four small features as hairline editorial rows (no icon tiles) · dark player panel · two-column FAQ · big-type CTA · liquid glass footer.
- **App page** — Green Room paper chrome from `assets/app.css` (ink pill buttons, display-font card headings, 2-row lesson controls, editorial lesson cards); the player modal keeps dark ink/mint chrome scoped to `#modal` in `app.php`. The hero mint slab (`.stage::before`) is scoped to `.mock-wrap` so it never lands on the video stage.
- **Auth pages** — split screen: dark ink panel with a course-list preview (thumbnail tiles, current lesson row, durations), and a paper form side with underline tabs, a show/hide password toggle, live 8-character hint on signup, inline alert with icon, and a pending button state. On phones the panel collapses and the brand + back link move into a top row.
- **Hero player preview (`#demo`)** — a working mini player in the hero: play/pause preview with a ticking progress bar, a Quality panel (Auto · 1080p → 240p) and a Subtitles panel (Off · Roman Urdu · English · Deutsch · Español · Français). Picking an option updates the player and closes the panel, the same behaviour as the real `/app` player. Feature cards `#fq` and `#fs` repeat the quality pin and subtitle pick as chips.
- Names of the transition version: `.tag` / `.eyebrow` tracked-caps pills are gone; the section headings carry the word-mask reveal and the copy stays short.

## Motion

The landing page is a GSAP + CSS motion build, all of it vendored — no CDN, no build step:

| File | Role |
|---|---|
| `assets/vendor/gsap.min.js` · `ScrollTrigger.min.js` | animation runtime (3.12.5, checked in) |
| `assets/motion.js` | splash screen, masked headline, scroll choreography, count-ups, magnetic buttons |
| `assets/scrollfx.js` + `.css` | direction/stagger reveals, heading word masks, soft pointer spotlight, card lift, hero parallax |
| `assets/webgl.js` | optional fragment shader (not loaded by the landing page in the Green Room design; kept for reuse) |
| `assets/pagefx.js` | short entrance for `/login` and `/app` |

Everything degrades: no WebGL → the canvas hides, no GSAP → the splash is removed and every
`.reveal` is shown, `prefers-reduced-motion` → static page with no splash and no scroll bar,
background tab → intro skipped (rAF is throttled there), and a 5.2s safety timer force-completes
the intro if the ticker ever stalls.

### Meniscus tab bar

`assets/meniscus.js` + `assets/meniscus.css` — the liquid tab bar, ported vanilla from the
React original so it runs with no bundle step. The selected tab is a bead; the bar's edge is a
liquid surface that dips beneath it. The dip is one parametric socket cut into a single SVG path
(shoulder arc, bowl arc, shoulder arc) so it leans into the direction of travel and stretches
with speed. One critically damped spring drives it: no overshoot, no wobble. The bead can be
dragged; taps, drags and arrow keys all select.

```js
const bar = Meniscus.mount(document.getElementById('tabbar'), {
  items: [{ label: 'Top', icon: '<path .../>', accent: '#00ff84' }, ...],
  value: 0,
  height: 70,
  onChange: (i) => {},
});
bar.set(2);   // move the bead without firing onChange
```

Two placements ship. On phones the bar is the site's nav — fixed to the bottom, five short tabs
(Home · How · Features · Player · FAQ), hidden from 1024px up. On desktop the same bar sits
**centred in the header**, with the brand on one side and the auth buttons on the other. It uses
`flip: true`, so the liquid surface is its bottom edge and the bead hangs under the active
link as a drop. The row is words only; the active link's glyph lives inside the bead, so a tab
never carries two things at once and the bead is what moves.

```js
Meniscus.mount(el, { ..., height: 46, bead: 34, gap: 3, drop: 9, flip: true, inline: true, stiffness: 210 });
```

- `bead` — fixed bead diameter in px (otherwise it is derived from the bar height).
- `gap` — clearance between bead and socket; how far the surface wraps around it.
- `drop` — how far the bead hangs past the liquid edge, in px. The socket is cut to match, so
  the surface only bites the part of the bead that is really inside the plate. `0` centres the
  bead on the edge (the phone bar); `9` keeps the desktop labels clear of it.
- `flip` — mirror the geometry vertically, so the surface (and the drop) is the bottom edge.
- `inline` — lay the bar out in the page instead of pinning it; tabs become a centred word
  row, the bead follows each tab's centre and carries that tab's icon inside it.

Either way the bead follows the scroll position through a scrollspy, not just the finger.

**A tap moves the bar and the page as one gesture.** The page is tweened by hand, frame by frame
(ease-in-out, so a long jump neither launches nor stops with a lurch), with the stylesheet's
`scroll-behavior: smooth` suspended for the ride; every frame also places the bead, so it walks
alongside the content instead of springing to the destination first. An `onChange` handler that
returns `true` takes that job over: `bar.rideTo(i, progress)` and `bar.rideEnd()`.
The scrollspy stays out of the way until the jump lands, and the wheel or a touch hands control
back to the reader immediately.

### Liquid glass footer

`assets/glassfooter.js` + `assets/glassfooter.css` — the landing-page footer, ported vanilla
from a React original. A frosted glass plate on a painted mint gradient, elastic edges that bend
toward the pointer, a lens that follows it, click ripples, and a real three.js extruded glass
wordmark.

```html
<section class="ft-stage"><div id="glass-footer"></div></section>
<script type="module" src="/assets/glassfooter.js"></script>
```

| File | Role |
|---|---|
| `assets/vendor/three.module.min.js` | three.js r160 core, checked in |
| `assets/vendor/FontLoader.js` · `TextGeometry.js` | patched imports to point at the vendored core |
| `assets/fonts/helvetiker-bold.typeface.json` | the wordmark font |
| `assets/glassfooter.css` | `.ft-stage` backdrop, the `lgwf` / `g-*` glass system, container queries |

- The plate edge is one SVG path (rounded rect, sampled into cubic segments) rebuilt every frame
  from four damped edge springs — the bend follows the pointer's distance to each side.
- Rim refraction is an SVG `feDisplacementMap` fed by a painted displacement surface, applied as a
  `--glass-refraction` custom property; it is opt-in per element and only put on the link panel.
- The wordmark measures its own bounding box, centres on it, and fits the camera to that box, so
  the same code reads correctly at 1120px and at 358px. `TextGeometry` in this build reads
  `height`, not `depth` — passing `depth` silently falls back to 50 and shreds the letters.
- No photo, no external asset: the backdrop is a canvas-painted gradient, reused as the
  PMREM environment for the glass material, so there is nothing to CORS and nothing to fetch.
- GSAP is **not** required. Entrance stagger, letter lean and the content reveal are hand-rolled
  with `requestAnimationFrame`, so the footer still moves if `gsap.min.js` never loads.
- `prefers-reduced-motion` drops the lean, the springs and the entrance; letters still render
  statically. No WebGL or no font → a plain text wordmark in the same type.
- The newsletter form was dropped (there is no backend for it); the column is a `Start free →`
  CTA to `/signup` instead.

### Scroll + hover motion

`assets/scrollfx.js` + `assets/scrollfx.css` — the second motion layer. It never owns visibility:
`motion.js` keeps the `.rv` / `.in` contract, this file only chooses *how* each block arrives.

| Effect | Where |
|---|---|
| direction + stagger (`data-fx`, `--fx-d`) | `.step`, `.feat`, `.faq details`, `.stats > div`, `.checklist li`, `.menu-row` |
| word-by-word heading masks (`.wsplit`) | every `.h2` in a section |
| soft pointer spotlight (`.fx-spot`) | feature and step cards, the player panel (tinted wash, no glow) |
| calm icon tint (`.fx-ico`) | feature icons, step numerals |
| scroll parallax (`.fx-par`) | the hero player mock |

- Text nodes are split only, so `<span class="hl">` and `<br>` inside a heading survive the word mask.
- Everything is gated on `(hover: hover) and (pointer: fine)` (no spotlight or magnets on touch) and on
  `prefers-reduced-motion` (no transforms, no masks, no shine — content is simply present).
- The tab bar's jump calls `window.__ccScrollFx()` next to `__ccReveal()`, so a 2000px glide does not
  fly past a heading that never got its reveal.

```bash
assets/scrollfx.js   # variants, word masks, pointer effects, parallax
assets/scrollfx.css  # the same, as CSS: .rv[data-fx], .w-word, .fx-spot
```

**One fix rode along:** the old reveal fallback was "if nothing is revealed after 2.6s, reveal
everything". On this landing page the first revealable sits below the fold, so it fired on every
load and every scroll reveal was already spent before the reader arrived. It now checks whether
the observer ever delivered an entry (`ioFired`), which is the thing it was actually trying to
detect — and scroll reveals play for real.

---
Routing is done by `router.php` so none of these need `.php` or a trailing slash.
Pages are plain PHP, the design system is one stylesheet (`assets/ui.css`), and the
app overrides it with `assets/app.css`; there is no build step.

Accounts are stored in `data/users.json` as `password_hash()` verifiers. Every
account uses the owner's Skillshare session, so a visitor never needs a plan.

## Admin (`/admin`)

```
http://127.0.0.1:8090/admin
```

| Action | What it does |
|---|---|
| Login / Logout | owner-only, password hashed in `data/config.json` |
| Status | TLS backend, cookie state, cookie age, logged-in account, ffmpeg, PHP |
| Save | paste a raw `Cookie` header, JSON export, or Netscape `cookies.txt` |
| Test live | hits the Skillshare profile page and reports `live` / `guest` / `blocked` |
| Clear | deletes the cookie file (every visitor's player stops working) |
| Class tester | paste a class link, see the lesson list and count before publishing |

Details:

- credentials are created on first run from the constants in `app/Admin.php`,
  then only the **hash** is stored — the plain password is never written
- session cookie is `HttpOnly` + `SameSite=Lax`, server-side, and expires after
  8 idle hours
- five wrong passwords from one IP pauses logins for 10 minutes
- `api.php?a=cookie`, `cookie_test` and `cookie_clear` return **401** without a session;
  `class`, `resolve`, `meta`, `play`, `sub`, `dl`, `zip_check`, `dl_zip` and `dl_res`
  require a signed-in visitor account (`ssdl_user`)

`router.php` is what makes `/admin` work on the PHP built-in server (`serve.ps1`
passes it), so no `/admin/` trailing slash and no `.php` in the URL.

## What you get per lesson

| Feature | Source | Needs ffmpeg |
|---|---|---|
| Thumbnail + duration in the list | class page `unitsData` | no |
| Video, best quality (1080p) | `/downloads/default.mp4` | no |
| Video at 1080 / 720 / 480 / 360 / 240 | HLS renditions | **yes** |
| Subtitles (.vtt / .srt), every language Skillshare published | HLS subtitle playlists | no |
| Class resources (attachments) | `classBySKU.resources` GraphQL | no |
| One-click ZIP exports | streaming ZIP writer (`app/ZipStream.php`) | no |

Every lesson also **plays in the page** before you download it: click a thumbnail
and it streams from the CDN with adaptive quality (hls.js) and a Netflix-style
control overlay.

### Player

| Control | What it does |
|---|---|
| Click the video | play / pause (or double click for fullscreen) |
| Progress bar | click or drag to seek, buffered range shown behind |
| ⏮ 10 / 10 ⏭ | jump back / forward 10 seconds |
| Volume slider | 0–100%, mute button beside it |
| **CC** | every subtitle language Skillshare published, styled cues, Off option |
| **⚙ settings** | quality (Auto or 1080/720/480/360/240) and speed (0.5×–2×) |
| ⏭ in the bar | jump to the next lesson in the class |
| Keyboard | space/k play, ←/→ 10s, ↑/↓ volume, f fullscreen, m mute, c subtitles, Esc close |

Quality chosen in the player also applies to the **Download** button, so a viewer
on a slow connection can watch at 240p and keep the file small.

#### How the quality switch actually works

Left to itself, hls.js treats a manual level pick as a suggestion: adaptive
selection takes the level back on the next fragment and the picture silently
climbs back up. So a pick does not "hint" at hls.js — the player fetches the
signed master playlist, keeps **only the chosen rendition**, and hands hls.js a
one-rendition playlist. With a single level in the manifest there is nothing for
ABR to switch to. Audio and subtitle groups are copied across, so sound and
captions survive the switch.

| Picked | Result |
|---|---|
| Auto | the full master playlist again, ABR chooses per network |
| 1080/720/480/360/240 | pinned single-rendition playlist, badge shows the live height |
| a rendition the browser refuses | falls back to the server-side remux of that exact quality |

The pick is sticky: it survives auto-advance to the next lesson, and the Download
button follows it. Choosing a new class resets to Auto.

### Downloads & exports

- **Single video** — the lesson Download button saves exactly one .mp4 (the quality
  selector on the card / in the player decides which rendition). Downloads run
  through a hidden frame, so a failed request shows an error message instead of
  saving a stray `api.json`.
- **Download all (ZIP)** — one archive for the whole class. Choose
  *ZIP — with resources*, *ZIP — without resources*, or *Resources only (ZIP)*.
  Videos sit under `<Class>/videos/`, attachments under `<Class>/resources/`.
  Nothing is buffered to disk or memory: bytes are streamed straight into the ZIP
  response; CRC32 and ZIP64 records are written per entry.
- **Resources per lesson** — when a class has resources, each lesson card and the
  player header get a Resources button that saves a ZIP of the attachments matched
  to that lesson (title / "Lesson N" match, falling back to all class resources).
- Resource URLs are resolved through Skillshare's GraphQL with the owner's cookies,
  so resources only appear while those cookies are logged in. HTML links are saved
  as `.url` shortcuts instead of useless HTML files. A failed source is skipped
  and listed in `_MISSING.txt` at the archive root.

Course listing, thumbnails and durations cost **one** request. Quality and subtitle
menus resolve a lesson only when you open them, then cache for 15 minutes.

## Requirements

- PHP 8.1+ with `curl`, `openssl`, `mbstring`, `json`, and `exec()` enabled
- Python 3.9+ with `curl_cffi` (`pip install curl_cffi`)
- ffmpeg - optional, only for picking a resolution other than best
- A Skillshare account with an active plan (playback = download access)

No browser automation. No database.

## Why Python is required

Cloudflare scores the TLS fingerprint before it ever reads a cookie, so plain PHP
curl gets a "Just a moment" challenge even with a perfect session. `helper/fetch.py`
uses **curl_cffi** to present a real Chrome fingerprint, which is what makes
cookies-only mode possible. The app detects it automatically (`backend: "auto"`).

## How it works

1. **Class page** — `GET /en/classes/<slug>/<id>` with the saved cookies. The page
   carries a `unitsData` blob with every unit and session, including
   `thumbnails.large`, `videoLength` and `videoLengthSeconds`.
2. **Lesson media** — `GET /sessions/<sessionId>/stream` returns a signed Cloudflare
   Stream master playlist. That one file describes everything else:
   - `#EXT-X-STREAM-INF` lines → one video rendition per resolution
   - `TYPE=AUDIO` → the audio rendition that pairs with them
   - `TYPE=SUBTITLES` → one playlist per language, each pointing at a `.vtt`
3. **Best download** — the signed token also serves
   `<signed-root>/downloads/default.mp4`: the muxed upload at 1080p. Streamed
   straight through with Range support, so downloads resume.
4. **Quality download** — ffmpeg pulls the chosen video rendition and the audio
   rendition with `-c copy` and writes a fragmented MP4 straight to the client, so
   the bytes start flowing after a few seconds instead of after the whole file.
5. **Subtitles** — the `.vtt` is proxied as-is, or converted to `.srt`.
6. **Playback** — `api.php?a=play` hands the browser the signed master playlist.
   The signed URLs are public and send `Access-Control-Allow-Origin: *`, so the
   browser streams straight from Cloudflare: no server bandwidth, instant seeking,
   adaptive quality. Nothing is re-encrypted or proxied.

## Cookies

Export from a browser where you are logged into Skillshare. Paste either:

- the **JSON export** (array of `{name, value, domain}` objects),
- a **Netscape `cookies.txt`** dump, or
- a raw `Cookie: a=1; b=2` header

Click **Save cookies**. The status pill turns green with your email address.
Re-save when lessons stop loading.

## Endpoints

| Route | Purpose |
|---|---|
| `GET /` | UI |
| `GET api.php?a=health` | backend, cookie state, logged-in user, ffmpeg present |
| `POST api.php?a=cookie` | `{"cookies": "<json \| netscape \| header>"}` |
| `POST api.php?a=class` | `{"url": "<class link>"}` → `{title, cover, lessons[]}` |
| `GET api.php?a=play&sid=<id>` | signed HLS + MP4 URL, qualities, subtitle languages (feeds the player) |
| `GET api.php?a=meta&sid=<id>` | that lesson's qualities + subtitle languages |
| `GET api.php?a=dl&sid=<id>&q=best\|1080\|720\|480\|360\|240&n=<name>` | video |
| `GET api.php?a=sub&sid=<id>&lang=<tag>&fmt=vtt\|srt&n=<name>` | subtitles |
| `POST api.php?a=zip_check` | `{"url","mode","q"}` → validates a ZIP export before download |
| `GET api.php?a=dl_zip&url=<class>&mode=withres\|nores&q=best\|240..1080` | whole-class ZIP |
| `GET api.php?a=dl_res&url=<class>[&sid=<lesson>]` | resources-only ZIP (class or matched lesson) |

## Configuration (`data/config.json`)

```json
{
    "backend": "auto",
    "python": "python",
    "impersonate": "chrome",
    "ffmpeg": "ffmpeg",
    "proxy": null,
    "timeout": 40
}
```

- `backend` — `auto` | `python` | `curl`
- `impersonate` — `chrome`, `chrome131`, `safari` …
- `ffmpeg` — absolute path if it is not on `PATH`; leave as-is and the app finds it
- `proxy` — `http://user:pass@host:port` if the host IP gets flagged

## Failure table

| Symptom | Cause | Fix |
|---|---|---|
| `Cloudflare ne block kar diya` | curl fingerprint or flagged host IP | ensure Python + `curl_cffi` work; add a residential proxy |
| `Is lesson ka access nahi` | account has no active plan | log into Skillshare in the browser, confirm the plan |
| `Lesson list nahi mili` | class page layout changed, or cookies are a guest session | re-export cookies while logged in |
| `ffmpeg nahi mila` | ffmpeg missing | install it, or set the full path in `config.json` |
| Player: "is browser mein video codec nahi hai" | that Chromium build ships without H.264 | open the app in Chrome, Edge, Firefox or Safari |
| Player goes straight to progressive | browser has no MSE/H.264 for hls.js | expected fallback — it plays the 1080p file instead of failing |
| Status `guest` | cookies saved but no `skillshare_user_` | you exported cookies while logged out |
| `fetch helper fail` | Python missing or `exec()` disabled | `pip install curl_cffi`, enable `exec` |
| Quality download shows no size | fragmented MP4 streams without `Content-Length` | expected - the browser shows progress but not total size |
| Resources button missing / empty | owner cookies logged out, or class has no attachments | re-save cookies via `/admin`; GraphQL `resources` is auth-gated |
| ZIP stops early | browser cancelled or source CDN dropped | retry; failed entries are listed in `_MISSING.txt` inside the ZIP |

## Deploying

Shared PHP hosting usually disables `exec()` and has no Python, so this needs a
VPS (any 1 GB instance). Install PHP + Python + `curl_cffi` (+ ffmpeg for quality
options), drop this folder in, point the web root at it, then open
`api.php?a=health` and confirm every pill is green.

`data/` must be writable by the web server.
