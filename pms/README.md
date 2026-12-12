# Asset IQ PMS

*Property Management System · a Battle Cloud product*

**Asset IQ** is the back office for a property-management company. It covers estates, tenancies, rent and bills, money in and out, owner payouts, the care desk, messaging, sales, short stays and insights.

The tenant and owner **resident app** is a separate repo (`assetiq-portal`). Both apps share **one database, one `app.key` and one uploads folder**, and each carries an identical copy of `/core`.

- **Stack:** vanilla PHP 8.1+ and MySQL 8 / MariaDB 10.6+.
- **Front end:** loaded from CDNs (Tailwind, jQuery, Font Awesome, SweetAlert2, Chart.js, Quill; fonts are Barlow Condensed and Barlow), so there is no build step.

---

## 1. Install

```bash
# put this folder on the server, e.g. /var/www/html/assetiq-pms
cp config/config.sample.php config/config.php     # set db, urls, app.key, cron_token
php database/install.php            # creates the DB, schema, base data, admin + a full demo portfolio (≈80 s)
php database/install.php --no-demo  # production: base data and admin only
php database/install.php --fresh    # DROP the database and start again
```

- The web server must be able to write to `uploads/` and `storage/`.
- Works at a domain root or in a subfolder (`https://example.com/assetiq-pms`); the subfolder is detected from the request. If your server does something unusual, set `app.base_path` (e.g. `'/assetiq-pms'`) in the config.
- The shipped `.htaccess` files block `config/`, `core/`, `layout/`, `modules/`, `database/` and `uploads/`. On Nginx, add matching `deny all` rules.
- Uploaded files are only served through `file.php` to signed-in staff.

### Config (`config/config.php`)

| Key | Purpose |
|---|---|
| `app.pms_url`, `app.portal_url` | Full URLs used in emails, invitations and receipts (no trailing slash). |
| `app.key` | Secret of at least 32 characters; encrypts saved API keys. **Must be identical in the resident app.** |
| `app.env` | `production` on a live server. |
| `db` | The shared database (default `assetiq_pms`). |
| `uploads.dir` | Shared uploads folder. Point the resident app at the same path. |
| `cron_token` | Lets an HTTP scheduler call `cron.php?token=…`. |

## 2. Scheduled jobs

```cron
*/5 * * * *  php /var/www/html/assetiq-pms/cron.php          # runs whatever is due
# or one job: php cron.php billing|overdue|escalation|leases|penalties|reminders|campaigns|coop|ical|maintenance|insights|cleanup
# or over HTTP: https://example.com/assetiq-pms/cron.php?token=CRON_TOKEN&job=billing
```

| Job | What it does |
|---|---|
| `billing` | Sends each tenancy's bills on its billing day, including metered charges from approved readings. |
| `overdue` | Marks late bills. |
| `escalation` | Applies rent increases. |
| `leases` | Handles tenancy end dates and notices. |
| `penalties` | Charges late fees. |
| `reminders` | Sends the automatic nudges. |
| `campaigns` | Sends scheduled broadcasts. |
| `coop` | Pulls Co-op Bank transactions. |
| `ical` | Syncs booking-site calendars. |
| `maintenance` | Opens planned-upkeep requests. |
| `insights` | Builds the 6 am smart briefing. |
| `cleanup` | Clears old sessions and rate limits. |

## 3. Money in: M-Pesa, Co-op Bank, Stripe

Set up the paybill, bank and card accounts under **Money → Bank & till accounts**. An estate can also collect into its own account.

**Every connection starts in test mode.** **Money → Payment channels** has a "Send test payment" form that pushes a fake payment through the real pipeline: matching, applying to bills, receipt. When you're ready, add the real keys under **Setup → Connections** and switch test mode off.

| Provider | Callback URL |
|---|---|
| M-Pesa C2B validation | `{pms_url}/webhooks/mpesa.php?action=validate&i=mpesa_main` |
| M-Pesa C2B confirmation | `{pms_url}/webhooks/mpesa.php?action=confirm&i=mpesa_main` |
| M-Pesa STK result | `{pms_url}/webhooks/mpesa.php?action=stk&i=mpesa_main` |
| Co-op Bank IPN | `{pms_url}/webhooks/coop.php?k=SHARED_SECRET` |
| Stripe | `{pms_url}/webhooks/stripe.php?i=stripe_main` |
| iCal export | shown on each stay listing |

Payments are matched on the account reference: house number, tenancy number or the payer's phone. Matched money is applied oldest bill first. Anything Asset IQ can't place waits on **Money → Apply a receipt**, where you choose the person and share the amount across their bills. Anything extra is kept as credit.

## 4. Smart briefing (optional AI)

**Insights → Smart briefing** works out of the box with built-in rules. To get a written AI briefing, activate the `anthropic` connection under **Setup → Connections**, add an API key and turn test mode off.

## 5. Where things live

The black rail on the left holds the sections. The panel beside it lists the pages in that section.

| Section | Pages | Route prefix |
|---|---|---|
| Today | dashboard, alerts | `dashboard/*` |
| Estates | estates & blocks, houses, people, agreements, templates | `property/*` |
| Meters | readings, reading rounds, field reader (phone) | `property/*` |
| Rent & bills | tenancies, bills, bill runs, balances owed, deposits | `billing/*` |
| Money | apply a receipt, money received, payment channels, owner payouts, spending, statements, accounts, accounting export | `finance/*` |
| Care desk | service requests, planned upkeep, inspections, fundis | `crm/*` |
| Messaging | write, broadcasts, automatic nudges, templates, delivery log | `comms/*` |
| Sales | deal board, prospects, closed deals & commission | `sales/*` |
| Stays | calendar, reservations, listings & nightly rates, turnovers | `shortstay/*` |
| Insights | smart briefing, reports library | `reports/*` |
| Team | members, roles & rights, online now, activity log | `admin/*` |
| Setup | company settings, charges & tariffs, dropdown lists, connections | `config/*` |

How routing works:

- Pages: `index.php?r=module/page` loads `modules/<module>/<page>.php`.
- AJAX: `api.php?r=module/action` calls `modules/<module>/_api.php`, which checks the permission for every action.
- Shared logic is in `core/engines/`.
- Design tokens and the Asset IQ brand utilities (`ny-brandpanel`, `ny-dots`, `ny-skyline`, `ny-mark`) are in `assets/css/assetiq.css`. The art files are in `assets/img/`.

**Keep `/core` identical in both repos.** After changing anything in `core/`, copy it to `assetiq-portal/core`.

## 6. Demo logins (default install)

The demo company is Enkaji Property Managers Ltd, with three estates: Acacia Ridge (Lavington), Simba Plaza (Upper Hill) and Olkeri Gardens (Ongata Rongai).

| User | Password | Role |
|---|---|---|
| admin | AssetIQ@2026 | Super admin |
| wanjiru | AssetIQ@2026 | Estates manager |
| odhiambo | AssetIQ@2026 | Finance |
| kiprono | AssetIQ@2026 | Field reader (try the field reader on a phone) |
| amina | AssetIQ@2026 | Care desk |
| baraka | AssetIQ@2026 | Sales |
| nekesa | AssetIQ@2026 | Stays |

Resident-app logins are listed in that repo's README. **Remove or change the demo users before going live.**

## Brand

Asset IQ follows the Battle Cloud palette:

- **Signal blue** `#0D98FF`: the main accent (buttons, links, active navigation). In light mode it is shifted a touch deeper (`#0884E8`) so white button text stays readable.
- **Ignite orange** `#FF7606`: the "A" of the logo, the signal bar, the dot on the iQ mark and secondary highlights.
- **Black** `#000000`: navigation, hero panels and app icons.

**Type:** Barlow Condensed for headings (it matches the logo's condensed letters) and Barlow for body text, both from Google Fonts.

**Logo files** are in `assets/img/`:

| File | Use |
|---|---|
| `logo-full-light.svg` | Full logo with the tagline, for light backgrounds |
| `logo-full-dark.svg` | Full logo with the tagline, for dark backgrounds |
| `logo-wordmark.svg` | The ASSET IQ letters only |
| `logo-mark.svg` | The iQ icon |
| `favicon.png`, `apple-touch-icon.png` | Browser and phone icons |
