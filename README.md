# Asset IQ

*Property Management System · a Battle Cloud product*

| Path | What it is |
|---|---|
| `index.html`, `site/` | Public landing page for assetiq.co.ke, with a guided **virtual tour** and a presentation mode for client meetings |
| `pms/` | The office: estates, tenancies, bills, M-Pesa / bank / card collections, owner payouts, care desk, messaging, sales, short stays, insights (see `pms/README.md`) |
| `portal/` | The resident app for tenants and owners (see `portal/README.md`) |
| `deploy/` | Apache site file and step-by-step server setup (`deploy/DEPLOY.md`) |

**Live layout:**

- `https://assetiq.co.ke/` is the landing page.
- `/pms/` is the office.
- `/portal/` is the resident app.

## Landing page

- **Stack:** static HTML/CSS/JS with no build step. Fonts come from Google Fonts and icons from Font Awesome (cdnjs).
- **Contact details:** the demo-request form opens the visitor's email app. Set the email address, phone and WhatsApp number at the top of `site/js/site.js` (the `CONTACT` object).
- **Tour steps:** the `STEPS` array in `site/js/site.js` holds each step's screenshot, title, text and key points. Screenshots are in `site/img/tour/` (WebP, captured from the demo data).
- **Using the tour:**
  - **Play** advances every 9 seconds.
  - **← / →** step through.
  - **Space** pauses.
  - **Presentation mode** goes full screen for meetings.
