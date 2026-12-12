# Asset IQ Portal

*Resident & owner self-service · a Battle Cloud product*

The tenant and owner side of **Asset IQ**. Residents pay rent and bills by M-Pesa or card, ask for help and follow the replies, read statements and keep their tenancy papers. Owners also see their earnings and payouts. It installs on a phone like an app (PWA) and works on desktop too.

- **Stack:** vanilla PHP 8.1+ and MySQL, with CDN front-end assets, so there is no build step.
- **Database:** the app has **no database of its own**. It runs on the Asset IQ PMS database and shares the PMS's `/core` (copied here verbatim) and its uploads folder.

---

## 1. Install

1. Install the PMS first (`assetiq-pms`). Its installer creates every table this app uses (`prt_*`).
2. Put this folder on the server, e.g. `/var/www/html/assetiq-portal`, or on its own subdomain such as `my.example.co.ke`.
3. Copy `config/config.sample.php` to `config/config.php` and set:
   - **`db`**: the same database as the PMS.
   - **`app.key`**: exactly the same value as the PMS.
   - **`uploads.dir`**: the PMS `uploads/` folder. The default `__DIR__ . '/../../assetiq-pms/uploads'` works when both folders sit side by side.
   - **`app.portal_url` / `app.pms_url`**: the same values as in the PMS config.
4. Serve over **HTTPS**. Phones only offer to install the app on HTTPS (or localhost).

- Subfolder installs work out of the box.
- `.htaccess` blocks `config/`, `core/`, `lib/`, `layout/`, `pages/` and `uploads/`.
- **Keep `/core` identical to the PMS.**

## 2. How residents get in

1. In the PMS, start a tenancy with "Email resident app activation links" ticked, or open a person's **Resident app** tab and press **Send activation link**.
2. They get an email with a link (`activate.php?token=…`), valid for 7 days.
3. They choose their **own username** (3–30 characters: lowercase letters, numbers, `.` and `_`) and a password (8+ characters with a number), then accept the terms.
4. They land on Home with a welcome message. After that they sign in with their username or email. "Forgot password" emails a link that works for one hour.

## 3. Installing on a phone

| Platform | What happens |
|---|---|
| Android / Chrome / Edge | The browser's install offer is caught and shown as Asset IQ's own **Install Asset IQ** banner and button. One tap installs it. |
| iPhone / iPad (Safari) | iOS has no install offer, so Asset IQ shows **three illustrated steps**: Share → Add to Home Screen → Add. |

- Closing the banner hides it for 7 days, but Home keeps a small install card until the app is installed.
- Installs are recorded on the account and feed the PMS **resident-app adoption** report.
- `sw.js` caches the app shell, and `offline.html` shows when there's no network.

## 4. Pages

| `?p=` | Purpose |
|---|---|
| `home` | Greeting, the "to pay now" ticket, shortcut tiles, notices, help requests, bills to settle, houses, news |
| `units`, `unit` | Each house: overview, bills, meters (residents can send their own reading with a photo), tenancy agreement, parking, amenities and rules, and the tenancy journey |
| `invoices`, `invoice` | Bills to pay, all bills, receipts. Pay by **M-Pesa STK push**, card or paybill. Printable bill |
| `statements` | Account statement; owners also get an owner statement. Printable |
| `tickets`, `new-ticket`, `ticket` | Ask for help with photos, chat with the office, rate the fix, reopen |
| `inbox` | Messages and alerts |
| `documents`, `document` | Tenancy agreement and other papers |
| `revenue`, `remittance` | **Owners:** earnings, fees and costs, paid out vs not yet paid out, estate status, payouts |
| `profile` | Contact details, password, light/dark |

**Layout:** on desktop, the black top bar holds the navigation. On a phone, the bottom bar has Home, House, a raised blue **Pay** button, Help and More.

While the PMS payment connections are in **test mode** (the default), "Pay with M-Pesa" completes instantly with a test receipt and no real money moves.

## 5. Demo logins (password `Portal@2026`)

These work after the PMS demo install.

| User | Who |
|---|---|
| nyokabi | Tenant, Acacia Ridge A-G01 (paid up) |
| otieno | Tenant, A-G02 (behind on rent, good for the pay demo) |
| ndungu | Tenant, A-101 |
| kilele | Company tenant, Kilele Freight Ltd at Simba Plaza |
| lemayian | Owner of Block A (Earnings page at scale) |
| abdi | Owner of several houses, some tenants pay late |
| wairimu | Co-owner (60%) |
| naisula | Owner who lives in one house and keeps another empty |

**Remove or reset these before going live.**
