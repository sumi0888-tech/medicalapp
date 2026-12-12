# Anuj Nursing Home HTML integration guide

## What is delivered
58 complete document pages plus compatibility redirects. `page-directory.html` links all public, patient and admin screens. `components.html` shows shared input fields, native datepicker, select, textarea, buttons, badges, tables and dialogs.

Run using any static server (Hostinger, Apache/XAMPP, or `python3 -m http.server` in the extracted folder). There is no npm install or build requirement. Direct file opening may have browser-specific sessionStorage limitations; use HTTP for review.

## Shared directories
- css/template.css: retained medical template styles; teal/navy palette, reference hero, responsive navigation and information panels.
- css/components.css: shared forms, buttons, layouts, date cards, tables, notifications and print rules.
- css/pages.css: small page-specific rules.
- js/jquery.min.js: local jQuery, license header retained.
- js/demo-store.js: fictional data and mock repository operations. Replace with PHP AJAX endpoints.
- js/components.js: shared UI and rendering helpers.
- js/booking.js: common patient/admin doctor/date/fee UI.
- js/patient.js, js/admin.js, js/public.js: page interactions.
- components/: reusable header/footer and basic form fragments, also inlined in full HTML documents for direct opening. Extract these into PHP view includes.
- fixtures/: example integration JSON, not functioning endpoints.

## Review journeys
1. Patient login: 9000000000; demo OTP 123456. No SMS is sent. Direct navigation is allowed because this is a mockup.
2. New registration -> OTP -> family profiles. Use fictional values. Aadhaar is deliberately discarded by demo handlers.
3. Aarav Demo + Dr Deepak + tomorrow -> review -> free follow-up -> booking received.
4. Meera Demo + Dr Deepak + today -> review -> simulated payment -> booking received.
5. Both generate an eight-character alphanumeric ID, status Pending Clinic Verification, token Pending. No automatic clinic success is fabricated.
6. Click Simulate clinic sync, or simulate it in admin/sync.html, to assign a demo token. Repeat processing does not assign another token.
7. Appointment details -> cancellation request -> matching admin appointment -> approve -> simulate refund completion.
8. Admin/doctors.html -> edit and schedules -> add off date. Booking disables it. Existing appointments remain visible for manual handling.
9. Admin/widgets.html -> save -> homepage updates within the same browser session.
10. Reset demo in top bar restores initial records.

## Demo assumptions requiring final client approval
- Appointments are today/tomorrow in Asia/Kolkata.
- One daily queue per physician.
- Five-day eligibility is same patient/doctor, original appointment date as day one, and is not extended by free follow-ups.
- Do not allow another active appointment for the same patient/doctor/date.
- Demo fees: Dr Deepak Rs 500; Dr Poonam Rs 600. These are not actual hospital fees.
- Dr Poonam has tomorrow off as a demonstration.
- Sample queue current token is 18; there is no live queue feed or waiting-time estimate.
- Cancellation approval and full demo refunds illustrate the flow only; real policy/cutoffs are not decided.

## PHP Model View integration
Use root public entry pages, /patient and /admin entry pages, /models readable PDO SQL, /views shared templates and /api JSON endpoints. No ORM required. Keep database credentials, secrets, logs and /db migrations outside public access. Model functions provide the data currently in ANH.data. IDs in browser URLs are not authorization: enforce patient ownership and admin roles server-side.

Replace data-form handlers with jQuery AJAX POST requests and show server validation errors in `.form-status`. Do not move fee calculation, OTP verification, authorization, payment verification or token assignment into client JavaScript. Disable submit while requests are in progress and deduplicate submissions server-side. Date/card availability must be rechecked by PHP.

## Clinic runner contract
GET /api/appointments/get: authenticated batch of pending bookings including patient, physician, appointment date, payment status/amount/reference, and free follow-up origin. See fixtures/appointments-get.json.
POST /api/appointments/post/:id: authenticated clinic result with the same booking ID, external registration/appointment ID and token. See fixtures/appointments-post.json. Save pending jobs durably, deduplicate by booking/event ID in both systems, and accept retries without creating duplicate clinic records. Real SQL Server query placeholders belong in the Node models; unimplemented queries must leave bookings pending.

## Payments and SMS
All checkout, webhook, refund, OTP and reCAPTCHA screens are non-functional integration mockups. No external calls occur. Configuration secrets/passwords entered into mock settings are not persisted. Production uses server-side password hashing, encrypted provider secrets, server-side webhook verification, amount/order validation and separate payment/booking/sync statuses. No cash option.

Receipt and slip pages provide browser Print / Save as PDF. QR is visibly labelled as a placeholder; generate a real QR code server-side pointing to a protected/limited verification reference. This prototype does not create downloadable PDF files.

## Public CMS performance
HTML contains the initial public content. On PHP publishing, store CMS changes in MySQL then atomically regenerate only affected cached public HTML fragments. Keep private portal content outside shared caches. Prototype CMS updates are session-based visual demonstrations, not actual disk caching.

## Assets and launch
Hospital content is adapted from the client brief. Doctor photographs are clearly marked placeholders. Reference stock photos are retained for review and require replacement or appropriate licensing for production. No real medical records are included. Review pages use noindex; remove this only from approved public pages at production launch. Retain noindex and authentication for private areas. Final privacy/refund policy wording needs hospital approval.

## Updated patient identity flow
Existing patient login uses registration number plus matching registered mobile from web MySQL, without OTP. Clinic runner must sync the patient registration/mobile directory before login can succeed; updates are upserts keyed by stable clinic patient ID. Never let patients edit their registered mobile. OTP is only for new registration. One login opens one patient; My Patients and linking screens are removed. Dashboard and navigation show that patient, and appointment/history/payment queries must filter by the authenticated patient on the server. This prototype demonstrates matching from fictional session data and is not real authentication. Example login ANH45218 / 9000000000 or ANH45219 / 9000000000. Registration still uses demo OTP 123456. Earlier family-account and OTP-login guidance is superseded.
