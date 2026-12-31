# Dubai Ejari Services — Hostinger delivery

**Domain:** https://dubaiejariservices.com  
**WhatsApp / phone:** +971 55 167 7962  
**Location:** BurJuman, Bur Dubai, UAE  
**Confirmed advertised offer:** New Ejari assistance starting from AED 2,500, subject to eligibility, scope and final quote. Government fees, VAT and workspace inclusions need to be confirmed before taking payment.

## 1. What you received

- `public_html/`: the complete ready-to-upload English and Arabic static website; 32 core pages in each language, plus 12 bilingual articles (88 HTML pages total). No frontend framework, CDN, JavaScript runtime or package installation required on Hostinger.
- `public_html/assets/css/site.css`: shared responsive design system, locally hosted fonts, accessible focus states, reduced-motion support and RTL layouts.
- `public_html/assets/js/site.js`: vanilla JS navigation, filters, multi-step form and checkout interactions.
- `public_html/assets/js/data/`: one file each for service, pricing, blog, portfolio and public configuration data.
- `public_html/api/`: PHP server endpoints for CSRF, submissions, SMTP, Stripe checkout creation, payment verification and webhook handling.
- `private/`: configuration and quote examples. This directory MUST remain outside the public document root.
- `tools/`: optional local content generation and quote creation utilities. The pre-generated HTML is ready to upload; Node is not required on hosting.
- `sitemap.xml`, `robots.txt`, canonical links, alternate language tags, metadata and structured data.
- Two original AI-generated illustrative architectural photos, locally optimized into responsive WebP images. They are not photographs of your actual premises. Locally hosted Manrope/Inter font files carry their original OFL licenses. Arabic uses a system Tahoma/Arial fallback (IBM Plex Sans Arabic was not available locally).

## 2. Upload and activate on Hostinger

1. Back up any existing website in hPanel. Do not overwrite an existing production site without confirmation.
2. Select the hosting account for dubaiejariservices.com. Open File Manager and locate the domain's document root, usually `public_html`.
3. Upload **the contents** of the supplied `public_html/` into your domain's `public_html/`. Include the hidden `.htaccess` file. Do not upload the parent project ZIP itself into a web-accessible folder.
4. Create a sibling folder called `private` **outside** `public_html`, and upload the supplied private example files there. If your hosting has a different layout, adjust the configuration path in `public_html/api/common.php` to the real private location. Set restrictive file/directory permissions (e.g. 600 files, 700 directories, compatible with the PHP user).
5. Enable a supported PHP version, e.g. PHP 8.2 or later, with cURL, OpenSSL, sessions and preferably mbstring enabled. No Composer or package manager needed. Check hosting plan compatibility.
6. Enable SSL/HTTPS for your domain. Redirect HTTP and www traffic to the canonical apex HTTPS URL; configure `base_url` exactly as the site origin. Secure session cookies require HTTPS.
7. Open https://dubaiejariservices.com and https://dubaiejariservices.com/ar/; verify pages and menus. If your Apache/LiteSpeed host rejects any .htaccess directive, review error logs and use compatible equivalent controls. Verify the 404 route.

Website pages can also be viewed locally by opening `public_html/index.html`. Local file preview will not run PHP, Stripe or SMTP.

## 3. Configure real email delivery

Create a business mailbox using Hostinger Email (e.g. a service mailbox on your own domain). We have not invented your business email; confirm it first.

Copy `private/config.example.php` to `private/config.php` and fill in:
- `smtp_host`: smtp.hostinger.com
- `smtp_port`: 465
- `smtp_security`: ssl (implicit TLS)
- `smtp_user`: full actual Hostinger Email mailbox
- `smtp_password`: mailbox password
- `recipient`: your monitored inbox for requests
- `base_url`: https://dubaiejariservices.com
- `storage`: a writable PRIVATE path

Hostinger also supports STARTTLS on port 587; if required, set both port and security to 587/starttls. See https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-for-hostinger-email/ and https://www.hostinger.com/support/4305847-set-up-hostinger-email-on-your-applications-and-devices/.

Use accurate SPF, DKIM and DMARC settings from Hostinger for the mailbox domain. Do not expose SMTP passwords in JavaScript, HTML or source shared publicly. SMTP uses TLS and authenticates with the sending mailbox.

The contact and application forms perform input validation, CSRF verification, honeypot checks, minimum submit delay, per-IP rate limiting and authenticated SMTP delivery; success is shown only after a private enquiry record is saved. Request references are displayed to customers. SMTP notification is then attempted; if it fails, submissions remain in the private storage/enquiries folder. Review those records regularly and manage retention. The customer receives an on-screen confirmation; no unsolicited automated email is sent. For the independent form email settings, copy private/form-mail.example.php to private/form-mail.php and enter the sending mailbox credentials there; this does not overwrite the Stripe configuration. Test both forms on HTTPS with valid and invalid submissions, and verify inbox delivery.

## 4. Configure Stripe secure checkout

This is a quote-based payment flow: customers **cannot buy an ineligible tenancy or pay the advertised starting price as if it were a confirmed package**. Your team reviews eligibility and provides an agreed written quote first.

1. Open and approve your Stripe merchant account. Confirm Stripe supports your business/activity and that your service complies with Stripe terms and local requirements.
2. Use Stripe test mode first. Add the Stripe secret API key to `stripe_secret` in the private config. Never put a secret in public JavaScript.
3. In Stripe's dashboard, configure a webhook endpoint at:
   `https://dubaiejariservices.com/api/stripe-webhook.php`
   Subscribe to `checkout.session.completed` and `checkout.session.async_payment_succeeded`. Put the endpoint signing secret into `stripe_webhook_secret`. Configure separate test/live credentials.
4. Copy `private/quotes.example.json` to `private/quotes.json`. Only create a payment quote after checking eligibility, actual tenancy where applicable, service scope and written pricing. Use a unique high-entropy reference (random 48 hex characters) per customer. The quote maps reference to:
   - amount_fils (integer, AED amount multiplied by 100, including all agreed charges)
   - description (clear service description)
   - expires_at (future ISO date and time, at least 31 minutes away)
   - eligible: true
   The optional supplied `tools/make-quote.js` creates a correctly structured random quote locally if Node is already available. Alternatively generate a strong random reference in a trusted password manager and edit quotes.json using hPanel; do not reuse it. Keep all references private and send only the relevant reference to the customer.
5. Direct the customer to https://dubaiejariservices.com/checkout.html or its Arabic version. Share the private reference separately. The server looks up the authoritative amount; the browser cannot provide or change the charge.
6. Test the full redirect to Stripe test checkout, cancellation, successful payment, direct visits to the return page without a verified session, repeated or expired reference, webhook signature rejection, event replay and verified payment email. The verified return page uses Stripe's server API and checks the recorded amount/currency and quote. The webhook uses timestamped raw-body HMAC verification and durable per-quote state. Reconcile in Stripe Dashboard before fulfilling; no automatic registration or fulfilment is performed.
7. Only after testing and approval, enter the corresponding live keys and webhook secret. Use a new quote for any session that has closed, expired or already been paid. If a quote needs a change, expire the old Stripe Checkout Session and issue a new reference. Do not edit a live quote. All quotes are in AED.

Stripe docs: https://docs.stripe.com/api/checkout/sessions/create ; https://docs.stripe.com/webhooks ; https://docs.stripe.com/checkout/fulfillment .
Never collect credit-card numbers in a website form or WhatsApp chat. Stripe hosted Checkout collects card details. Payment methods enabled by Stripe and merchant eligibility can vary.

## 5. Changing content without redesigning the site

You've received pre-rendered static HTML for Google indexing and social sharing. The source of truth is the JS data:

- Add a blog entry to `assets/js/data/blog-data.js`. Preserve the fields (title, slug, author, publishDate, excerpt, featuredImage, categories, tags, seoTitle, metaDescription, fullArticle, service, sources). Localized text is [English, Arabic]. Each article section is a heading/body pair.
- Add real client projects to `assets/js/data/portfolio-data.js` only after permission. Each project includes title, slug, client, category, shortDescription, fullDescription, services, technologies, completionDate, featuredImage, galleryImages, optional websiteUrl. No invented client projects or testimonials are included.
- Place new WebP assets in `assets/images/`, with valid filenames and meaningful actual image descriptions in source where appropriate.
- `node tools/generate.js` is an optional **local authoring tool**, not a hosting requirement. It automatically generates list pages, individual bilingual pages, navigation, SEO metadata and sitemap. The output is deterministic and unrelated layout is not redesigned. Upload updated data, changed list/detail HTML, images and sitemap.xml. If you ask ChatGPT to add a blog or portfolio item later, provide this ZIP or open this saved file so it can update the data and regenerate the affected HTML for you.

The central data files do not run as a database in production. Editing them on the server alone does not change static pages. This is essential for the approved static SEO approach.

## 6. Launch checklist and validation

Before going live:
- Confirm exact legal name, business/trade licence details, customer support email, office unit/address (currently only BurJuman locality supplied).
- Confirm final package inclusions, applicable authority requirements, taxes/government fees and timings; no guarantee of government approval is advertised.
- Review the bilingual legal/privacy/refund wording with qualified local counsel and update it to the actual business identity, data handling, retention periods, refund terms and consumer obligations. Public legal pages are draft policy baseline, not verified legal advice.
- Configure SMTP and Stripe; complete all test cases above. Protect private files and check direct URLs cannot access them. Rate-limit storage is private and should be reviewed/pruned routinely (delete old rate files only; retain payment records under your retention policy).
- Validate external provider links, browser navigation and form UX on desktop/mobile, including Arabic RTL. Test keyboard focus, reduced motion, contrast, zoom and screen reader use. Check responsive layout on iOS/Android.
- Submit sitemap.xml to Google Search Console after correct domain/SSL. Run PageSpeed Insights on real hosted pages. Analytics is not activated (add only with an appropriate privacy/consent setup).
- Publish authorized portfolio stories and genuine testimonials as they become available; there are no fabricated project claims.
- Add an appropriate production monitoring/backup routine, HTTPS and regular security review.

**Validation performed in this workspace:** generator and JavaScript passed Node syntax checks; all 88 local HTML documents have exactly one H1, title, description and no missing local href/src/action targets or duplicate IDs in the automated static audit. HTML includes alternate language links and SEO metadata. A browser and PHP runtime were not available in this workspace (Chromium launcher had no browser executable), so visual/interactive browser QA and PHP lint/live SMTP/Stripe testing must be run on the host before production activation. This is a configuration-ready release, not a claim that live email or payments have been tested.

Official Ejari reference: https://dubailand.gov.ae/en/eservices/register-renew-tenancy-contract and https://dubailand.gov.ae/en/eservices/campaign-for-ejari-services. Dubai Ejari Services is an independent service provider, not a government department.
