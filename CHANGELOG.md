# Changelog

## 1.9.0

*Optional anti-bot check on the public form.*

- **New: an ALTCHA anti-bot checkbox can be switched on for the public form**
  (Withdrawals → Settings → General), for shops whose withdrawal page starts
  attracting scripted submissions. It is self-hosted proof-of-work: the
  challenge is minted and signed on your own site with a key generated on first
  use, the widget ships with the plugin, and nothing — no request, no cookie, no
  personal data — reaches a third party, so it adds no GDPR processor of its
  own. Each solved challenge expires after fifteen minutes and is accepted once,
  so one solution cannot be replayed across a batch of submissions.
  Off by default, and deliberately so: it requires JavaScript, and the public
  form otherwise works without it. Turn it on when you actually have a spam
  problem. The honeypot field keeps working either way.
  The single-use guarantee holds under concurrency: a solved challenge is
  claimed with one atomic insert, so a batch of submissions fired at once
  carrying the same solution yields exactly one accepted request. Claim records
  are swept once the challenge they guard can no longer be solved.
- **Fixed: choosing "Partial order" never revealed the products field.** The
  script meant to reveal it looked for a radio name the form has not used, so
  the textarea stayed hidden and a customer could not name the items they were
  withdrawing from. It is now driven by CSS from the radio itself, which also
  makes it work with JavaScript disabled.
- **Fixed: every withdrawal status change wrote its order note twice.** The
  request lifecycle added the note and a second listener added its own copy, so
  linked orders accumulated duplicate notes. One note per change now.
- **Removed three front-end scripts that did nothing.** The public form, the
  admin screens and the checkout consents each shipped a script that was either
  never loaded or bound to selectors, classes and attributes the plugin does not
  emit. No behaviour depended on them; the public form and the admin screens now
  load a stylesheet only. Roughly 200 lines of unused admin CSS went with them.
- **Fixed documentation.** The README described a custom database table that the
  plugin never creates (requests live in a custom post type and its post meta),
  listed CSS classes that do not exist, and documented
  `trece_wdeu_status_changed` with its arguments in the wrong order and a status
  name the plugin never sets. All corrected.

## 1.8.0

*Article 16(l) exclusions, multilingual status resolution, consent control.*

- **Fixed: on WPML and Polylang sites, translated products and categories
  ignored their withdrawal status.** The status is stored on the product the
  merchant edits, normally the original-language one, so a customer browsing a
  translation got no exclusion notice, no Art. 16(m) / Art. 14(4)(a) checkout
  consent and no excluded items recorded on the order. The status now resolves
  back to the original product or category, an explicit status on a translation
  still wins, and the product editor states which status is in effect when the
  product inherits one. Single-language sites are unaffected.
- **Fixed: variations resolved to `standard` regardless of their parent.** Carts
  and order lines report the variation ID, which carries no status of its own,
  so every variable product marked as digital content or dated service was
  treated as freely withdrawable — no consent asked at checkout, no exclusion
  applied. A variation now falls back to its parent product.
- **New: Article 16(l) withdrawal status** for accommodation, transport of
  goods, vehicle rental, catering and leisure services tied to a specific date
  or period. Excluded outright, with no consent involved, and with its own
  product-page notice text. The digital-content status gets a notice pair too,
  shown by default (behaviour change): the wording explains the right ends once
  the customer consents at checkout and the content is supplied, rather than
  claiming it never existed. Clearing both its title and body hides it again.
- **New: the Art. 14(4)(a) service consent can be made mandatory** (Withdrawals
  → Settings → Checkout Consents). Off by default, since asking for the service
  to start inside the withdrawal window is the customer's choice; useful for
  shops whose service always starts there, such as live sessions or bookings.
- **New: eligible order statuses now gate the public form too.** They already
  gated the My Account button and the order listing, but a link kept from an
  older email could still open a request on an order in a status the merchant
  had excluded. Both the form and the one-click auto-start now check it.
- **Improved: the settings page warns when the withdrawal page is broken** —
  missing, in the trash, unpublished, or no longer containing the
  `[trece_withdrawal_form]` shortcode. Every front-end withdrawal link points at
  that page, and until now nothing said when they all led nowhere.
- **Improved: the public form's help texts are tied to their fields with
  `aria-describedby`**, so a screen reader announces each one with its field
  instead of as loose text, and the scope radios became a proper
  `fieldset`/`legend`.
- **Fixed: the form returned the customer to the site home** when the referer
  was unavailable — which is what security plugins restricting `/wp-admin/` do
  to the submission. It now falls back to the configured withdrawal page, so
  they land on the success screen.
- **New developer hooks** (20 filters and 5 actions in total):
  `trece_wdeu_consent_hook` and `trece_wdeu_consent_hook_priority` move the
  checkout checkboxes (or suppress the render), `trece_wdeu_consent_applies`
  decides per cart whether each consent is asked for,
  `trece_wdeu_consent_is_required` makes either one mandatory or optional,
  `trece_wdeu_eligible_statuses` and `trece_wdeu_email_ids` extend the order and
  email gates, `trece_wdeu_grace_days` adjusts the deadline margin alone, and
  `trece_wdeu_form_before_submit` / `trece_wdeu_after_form` are render points on
  the public form.

## 1.7.0

*GDPR export completeness, printable-annex fixes, checkout validation timing.*

- **Fixed: the personal-data export was incomplete.** The exporter returned five
  fields while the plugin stores fifteen, leaving out the name, email, IP
  address, user agent, receipt hash and the withdrawn items — the very data the
  privacy policy text says is kept. A subject access request now returns
  everything on file. The eraser also stops reporting a clean deletion: the
  request record survives in anonymised form as evidence of the exercised right,
  so WordPress is told data was *retained* and shown a message saying which.
- **Fixed: the printable Annex I.B view answered on every front-end URL.** Any
  address carrying `?print=annex` rendered the document, turning the whole site
  into printable-annex duplicates. It now answers only on the configured
  withdrawal page and sends `noindex,nofollow` plus no-cache headers, so nothing
  thin can be indexed. The view also declares its language and charset, loads a
  real stylesheet instead of an inline block, and offers a
  *Print / Save as PDF* button with a link back — replacing the `onload`
  handler that opened the print dialog unannounced.
- **Checkout consent is validated on `woocommerce_after_checkout_validation`**
  instead of `woocommerce_checkout_process`. Express gateways that render their
  own button (PayPal Payments and similar) run their pre-payment check on that
  hook only, so a missing consent now stops the payment window from opening
  instead of rejecting the order after the customer has been through it. The
  standard "Place order" flow is unaffected.
- **Each checkout consent can be switched off** independently, and so can the
  Annex I.B block. A disabled consent is not rendered, not required and not
  persisted — on the block checkout it is not even registered in the Store API
  schema. All three are on by default, so nothing changes unless you untick one.
- **Editable public-form texts**: an optional introduction above the form, and
  the wording of the consumer self-declaration checkbox. Both empty by default,
  both registered for WPML admin-text translation.

## 1.6.0

*Updates delivered from the GitHub repository.*

- **Updates from the GitHub repository.** The plugin now declares an
  `Update URI` and answers WordPress's own update check, so a new tag shows up
  under **Dashboard → Updates** like any other plugin and installs with the
  usual one-click update. No update library and no cron event of its own: the
  `update_plugins_{$hostname}` filter WordPress ships for self-hosted plugins
  does the work.
- A published release with a `.zip` asset is preferred, so you control exactly
  what lands on a live site; a plain tag falls back to GitHub's source archive.
  Tags with or without a leading `v` both work, and the highest version wins
  rather than the most recently pushed.
- Lookups are cached for six hours — WordPress checks for updates on most admin
  screens and the unauthenticated GitHub API allows 60 calls an hour per IP.
  **Check again** on the Updates screen bypasses the cache, so a freshly pushed
  tag is picked up immediately.

## 1.5.0

*Advisory deadline, order-number compatibility, scoped permissions,
multilingual links and unverified requests.*

- **Deadline is advisory by default (behaviour change).** The 14-day period
  legally runs from delivery, a date the shop cannot detect, so a request that
  looks late is no longer rejected: it is registered and flagged for review in
  the request list, the detail screen, the admin notification email and the CSV
  export. The previous hard block is still available as **Deadline →
  Enforcement → Strict**, for shops whose start date is reliable (services,
  digital content, shop pickup).
- **Order-number compatibility.** The resolver now tries `_order_number`,
  `_order_number_formatted`, `_alg_wc_full_custom_order_number` and
  `_alg_wc_custom_order_number` — covering Sequential Order Numbers (free and
  Pro) and Custom Order Numbers for WooCommerce (Tyche and WPFactory) — and
  accepts a literal order ID only when the order's displayed number matches
  what the customer typed, so internal IDs can no longer be probed in shops
  with custom numbering. New filters: `trece_wdeu_pre_resolve_order`,
  `trece_wdeu_order_number_meta_keys`, `trece_wdeu_resolve_order`.
- **Permissions per role.** Requests are now gated by a dedicated
  `manage_trece_withdrawals` capability instead of `manage_options`. The
  administrator always keeps access; other roles are ticked under **Settings →
  Permissions**. Sites upgrading keep Shop manager access so nothing breaks;
  new installs start administrator-only. Plugin configuration stays
  administrator-only.
- **Multilingual links.** Every front-end link to the withdrawal page (order
  emails, My Account, shortcodes, asset loading) now resolves to the
  translation in the visitor's language via Polylang or WPML, instead of always
  the canonical page.
- **Accept unmatched requests** (opt-in, off by default). When the order number
  and email match no order, register the request anyway flagged as *Unverified*
  for manual review instead of rejecting it upfront. Unverified requests are
  never linked to an order; the consumer is told on the review screen and can
  still correct the reference.
- **Configurable emails.** Several notification recipients, sender name and
  address, and editable accepted/rejected/completed body texts.
- **Consumer self-declaration** (opt-in, off by default): a required checkbox
  where the buyer declares they purchased as a consumer, stored with the
  request as proof. `consumer_check="yes"` shortcode attribute and
  `trece_wdeu_show_consumer_check` filter for per-page control.
- New `[trece_withdrawal_excluded_notice]` shortcode so page builders (Divi,
  Elementor, Bricks, ShopLentor) can place the Article 16 notice where the
  WooCommerce hook never fires.
- The auto-created page now ships a neutral legal template covering the
  withdrawal right and the Article 16 exceptions, plus an activation notice and
  Settings/Withdrawals links on the plugins screen.
- Fixed: validation errors were stored in a transient keyed on `session_id()`,
  which is empty unless PHP sessions are started — every visitor shared one key,
  so one visitor could be shown another's errors. Errors are now kept in memory
  for the request that produced them.
- Fixed: the receipt hash shown to the customer was computed differently from
  the one stored on the request, so the two never matched. There is now a single
  implementation.
- Fixed: bulk status changes skipped the activity log and the WooCommerce order
  note. All status changes go through one code path.
- Fixed: the acknowledgement email was recorded as sent even when `wp_mail()`
  rejected it.
- Uninstall now removes the plugin version/setup options and revokes the
  capability from every role.

## 1.4.0

*Security fix, admin menu and request-detail fixes.*

- **Security (important):** fixed an unauthenticated ownership-check bypass on the
  public withdrawal form. The review step could be reached with a crafted POST
  without verifying the request nonce or that the email matched the order, which
  disclosed a WooCommerce order's line items by order number and allowed forging
  withdrawal requests against arbitrary orders. The review token is now minted
  server-side only after the email-vs-order ownership check, the form no longer
  rebuilds order data from raw request input, and ownership is re-asserted before
  a request is created. **Upgrading is recommended.**
- Admin cleanup: removed the duplicate "Withdrawals" menu (the request list no
  longer renders twice), tidied the request-detail layout into a single
  "Activity Log" history with "Email Sent" shown in the Status box, and trimmed
  some dead internal code.

## 1.3.1
- Spanish String Translations fix

## 1.3.0

*Country applicability, audit trail, and admin UX.*

- **Country applicability:** new "Applicability (Country)" settings — restrict
  the withdrawal flow to selected billing countries (defaults to the EU
  countries enabled in WooCommerce). Gating applies to checkout consent
  (classic + block), order emails, the My Account flow, and the public form.
  Disabled by default, so existing behaviour is unchanged until enabled.
- **Per-request activity log:** withdrawal requests now keep an audit trail
  (submission, status changes, with actor and IP) shown in a new "Activity Log"
  metabox on the request detail screen.
- **Admin UX:** pending-withdrawal count on the WooCommerce dashboard status
  widget, and a "Review request" notice on the order edit screen when a request
  is pending.
- Fixed: the GDPR personal-data exporter and eraser iterated request IDs as if
  they were arrays, so they exported/erased nothing; they now resolve each
  request correctly and redact IPs stored in the activity log.
- **WPML compatibility:** `wpml-config.xml` registers the consent/notice texts
  as translatable admin texts, copies the product and category withdrawal
  status to translations, and marks the internal request CPT as
  non-translatable.

## 1.2.0

*Block checkout, guest flow and download-based eligibility.*

- **Block-based checkout (Store API) support:** consent checkboxes now render on
  the WooCommerce block checkout via `woocommerce_register_additional_checkout_field`,
  shown only when the cart contains a matching digital_content / service_early
  product. The classic checkout path is unchanged.
- **Guest withdrawal flow:** customer order emails for guest orders now include a
  one-click, tokenized "Submit a withdrawal request" link (validated with
  `hash_equals`) that takes the guest straight to the review step without
  re-entering order details.
- **Download-based eligibility (Art. 16(m)):** a downloadable digital product is
  excluded from withdrawal only once consent was given **and** the file was
  actually downloaded; consented-but-not-downloaded items keep the right.
  Non-downloadable digital content is still governed by consent alone.
- Shared consent-persistence logic between classic and block checkout; cached
  per-status product index busted on product/category changes.

## 1.1.0

*Mixed-order (digital + physical) differentiation.*

- Withdrawal requests now capture the actual order line items, classified into
  withdrawable vs. excluded under Art. 16, instead of free text.
- The review step shows per-line checkboxes for withdrawable items and lists the
  items excluded from the right of withdrawal; the selection is validated server
  side so excluded items can never be smuggled back in.
- `scope` (full/partial) and the excluded-items list are now derived
  automatically from the order and stored on the request.
- New `Trece_WDEU_WC_Product::classify_order_items()` helper, reused by the
  My Account eligibility check and the public form.
- Fixed: free-text "Products affected" was discarded when saving a request.
- Fixed: confirmation/notification emails rendered empty fields due to a
  meta-key prefix mismatch in `get_withdrawal()`.
- Fixed: status-change email crashed on send (`send_status_change` method name
  mismatch).
- Fixed: the public two-step form did not advance to the review step after a
  valid step 1.
- Excluded items are now decoded for display in the admin detail view and the
  CSV export.

## 1.0.0

*Initial release.*

- Two-step withdrawal form with Annex I.B model form.
- SHA-256 receipt hashing for tamper-proof confirmation.
- Checkout consent checkboxes for digital content (Art. 16(m)) and services (Art. 14(4)(a)).
- Product exclusion system with category inheritance under Art. 16.
- Full admin management panel with withdrawal request list and detail views.
- Email notifications to admin and customer.
- WooCommerce and standalone mode support.
- HPOS (High-Performance Order Storage) compatible.
- GDPR-compliant data handling.
- Spanish (es_ES) translation included.
- 7 filters and 3 actions for developer customisation.