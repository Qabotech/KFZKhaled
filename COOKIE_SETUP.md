# Cookie consent setup (DSGVO / TTDSG)

**Status:** pilot on the home page (`/`) only. The banner, the map gate and the footer link "Cookie-Einstellungen" exist on the home page only. The cookie removal (see "What was changed outside the banner" below) applies site-wide.

## Files

| File | Role |
|---|---|
| `resources/js/consent/consentManager.ts` | Consent manager without Vue: storage, `hasConsent()`, `onConsentChange()`, `loadScript()`, log |
| `resources/js/consent/useConsent.ts` | Reactive wrapper for Vue components |
| `resources/js/components/CookieConsent.vue` | Banner: first layer and settings view |
| `resources/js/components/ConsentGate.vue` | Blocks an embed (iframe or widget) until its category is granted |
| `resources/css/components/cookie-consent.css` | Styles (tokens only, 150 ms ease-out, reduced motion respected) |

## Categories

| Key | Label | Default | Services today |
|---|---|---|---|
| `notwendig` | Notwendig | always on (cannot be switched off) | the consent record in `localStorage` (strictly necessary, § 25 Abs. 2 Nr. 2 TTDSG) |
| `statistik` | Statistik | **off** | none |
| `marketing` | Marketing | **off** | **Google Maps** embed (contact section) |
| `praeferenzen` | Präferenzen | **off** | none |

Nothing optional is pre-selected. Until the visitor decides, every optional category counts as refused.

## What was gated

| Existing script or tag | Category | How it is blocked |
|---|---|---|
| Google Maps iframe (`HomePage.vue`, contact section) | Marketing | Wrapped in `<ConsentGate category="marketing">`. Until consent the iframe is **not in the page at all**, so nothing is requested from Google. A placeholder explains this and offers "Karte laden" (grants Marketing) and "Cookie-Einstellungen". |

Verified in a browser on the production build:
- **First visit and after "Alle ablehnen":** 0 requests to google.com, gstatic.com or googleapis.com, and 0 cookies.
- **After "Alle akzeptieren":** the map loads, which makes about 40 Google requests.
- **After withdrawal:** the iframe is removed immediately.

## What was changed outside the banner

- **Laravel no longer sets cookies.** The session and `XSRF-TOKEN` cookies were removed from the web middleware (`bootstrap/app.php`). The site has no forms or login, so they weren't strictly necessary. **The site now sets no cookies at all before consent.** A test covers every page, a redirect and the 404 page (`tests/Feature/RoutesTest.php`). If a form or login is added later, re-add `StartSession` and `ValidateCsrfToken` and list them under "Notwendig".
- **No Google Fonts on the home page.** It now uses self-hosted fonts (separate commit).

## Not gated: third-party requests without cookies (flagged for follow-up)

| Request | Pages | Recommendation |
|---|---|---|
| Font Awesome CSS and fonts from cdnjs.cloudflare.com | all | Self-host (only 3 icons are used) |
| Unsplash photos from images.unsplash.com (3) | home | Self-host the same files |
| Inter from Google Fonts | Impressum, Datenschutz, AGB (not home) | Switch those pages to the self-hosted fonts at rollout |

These send the visitor's IP address to a third party but set no cookies. They need a legal basis (DSGVO Art. 6), not cookie consent; self-hosting removes the issue.

## Consent record and log

- **Record:** stored in `localStorage` under `kfz-consent`:
  ```json
  { "schema": 1, "policyVersion": 1, "id": "<uuid>", "timestamp": "<ISO 8601>",
    "choices": { "notwendig": true, "statistik": false, "marketing": false, "praeferenzen": false } }
  ```
  The banner shows again if any of these is true:
  - `schema` or `policyVersion` doesn't match the code
  - the record is older than 12 months
  - the record is missing or unreadable
- **Log:** `kfz-consent-log` holds the last 20 decisions, each with `id`, `timestamp`, `action` (`accept_all`, `reject_all`, `save` or `gate`), `policyVersion` and `choices`.
- **⚠ The log is stored locally only.** No backend endpoint exists (and there is no database), so the log is not sent anywhere. It is therefore no proof of consent towards authorities; that would need a server-side log, for example a small Laravel endpoint writing timestamp, choices and the random consent ID (no IP address) to a log file. The record's `id` is already there to link the two.
- **Blocked storage** (for example strict private modes): consent is kept in memory for the current page view, and the banner appears again on the next visit.

## How withdrawal works

1. **The "Cookie-Einstellungen" link** at the bottom right of the footer reopens the banner on its first layer, so withdrawing takes one click, as giving consent does. The placeholder of any blocked embed has the same link.
2. **Choosing "Alle ablehnen"** (or switching a category off and choosing "Auswahl speichern") updates the record and the log right away.
3. **Gated embeds disappear immediately.** `ConsentGate` reacts to the change, for example by removing the map iframe.
4. **A script that already ran can't be unloaded.** If a category whose script was loaded through `loadScript()` is withdrawn, the page reloads so it starts without that script.
5. **Cookies Google already set** in its own (third-party) context can't be deleted by this site. Visitors can delete them in their browser. Mention this in the privacy policy.

## How to add a new script or embed

**A script** (for example analytics under Statistik):
```ts
import { loadScript } from '@/consent/consentManager'; // or a relative path
loadScript({ category: 'statistik', src: 'https://example-analytics.com/script.js', id: 'analytics' });
```
The script is injected only once Statistik is granted, either right away or as soon as the visitor agrees. Any setup code that depends on it belongs in an `onConsentChange` callback that checks `hasConsent('statistik')`.

**An iframe or widget:**
```vue
<ConsentGate category="marketing" service="YouTube" purpose="Hier zeigen wir ein Video." action-label="Video laden">
  <iframe src="https://www.youtube-nocookie.com/embed/…"></iframe>
</ConsentGate>
```

**Never** put a third-party `<script>` or `<iframe>` directly in `app.blade.php` or a component.

**Every time you add a service:**
1. List it in the matching category text in `CookieConsent.vue`, and in the banner text if it's significant.
2. Bump `POLICY_VERSION` in `consentManager.ts`, so everyone is asked again.
3. Add it to this file and to the privacy policy (`/datenschutz`).

## Accessibility

- The banner is a non-modal `role="dialog"`. Opening it moves focus to its heading, and after a decision focus returns to the element that opened it.
- Tab order: privacy-policy link, Alle akzeptieren, Alle ablehnen, Einstellungen.
- Escape goes from settings back to the first layer. When the banner was reopened, Escape closes it and keeps the existing choice.
- Category toggles are native checkboxes with `role="switch"`, each with a label and a description linked to it.
- Contrast on `--color-surface`: text 8.5:1, button labels ≥9:1, borders and switch outlines ≥3:1, focus ring 7.1:1.
- Under `prefers-reduced-motion` all transitions are off.

## Open points (outside this step)

1. **The privacy policy (`/datenschutz`) must be updated.** It still describes cookies and forms that don't exist and doesn't mention the consent tool, Google Maps (including the USA transfer), Font Awesome, Unsplash or Google Fonts. Legal text is not written here.
2. **The banner exists on the home page only during the pilot.** If a visitor follows the privacy-policy link from the banner, the banner isn't shown on `/datenschutz`. That resolves itself at rollout, when the banner moves to `App.vue`.
3. **The consent log is local only** (see above).
