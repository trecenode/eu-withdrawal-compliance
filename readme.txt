=== Withdrawal EU Law Compliance ===
Contributors: ulloa
Tags: woocommerce, withdrawal, consumer-rights, gdpr, compliance
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The complete EU withdrawal toolkit: one-click withdrawal function, checkout consents, Annex I.B form, Article 16 exclusions and proof of receipt.

== Description ==

From **19 June 2026**, every online shop selling to consumers in the European Union must offer a digital withdrawal function that is at least as easy to use as the purchase itself. A button on its own does not meet it: the directive also asks for a confirmation step, an acknowledgement of receipt on a durable medium, and clear information about which products are excluded.

This plugin ships that whole toolkit, ready to switch on, with or without WooCommerce.

= What your customer sees =

* **A withdrawal page of their own**, created for you on activation, with a clean form that works on any theme.
* **A two-step confirmation.** The form leads to a review screen showing exactly what they are about to send, and the request is only registered when they press "Confirm withdrawal" — so nobody exercises their right by accident. It works even with JavaScript disabled.
* **One click from the order email.** Customers reach the review screen with their order already filled in, whether they have an account or checked out as a guest.
* **A "Right of withdrawal" tab in My Account**, listing their orders with a Withdraw button while the order is still eligible, and their own past requests with the current status.
* **An acknowledgement email** that reproduces the full content of their declaration, the exact date and time it was sent, and a unique receipt code.
* **Clear notices on products that are excluded**, shown right where they decide to buy instead of buried in a terms page.
* **The official Annex I.B model withdrawal form**, filled in with your shop details, with a printable version for customers who prefer paper.

= What you get as a shop owner =

* **A complete request log** with status tracking: pending, accepted, rejected, completed. Every request keeps the customer details, the affected items, the date, and the technical evidence you would need in a dispute.
* **Proof you can stand behind.** Every request carries a tamper-evident receipt code, and every acknowledgement records whether it was accepted for delivery and when.
* **Emails handled for you**: acknowledgement to the customer, notification to your team (several recipients allowed, reply-to set to the customer), and a follow-up on every status change — all with wording you can rewrite.
* **Bulk handling.** Mark several requests accepted, rejected or completed at once, each with its notification.
* **CSV export** for accounting and consumer-protection audits: the whole log, or filtered by status and date range.
* **Access under control.** Requests hold personal data, so you choose which roles besides the administrator may see them. New installs start administrator-only.
* **An anti-bot check for the day you need it.** Optional self-hosted ALTCHA on the public form — no third-party service, no cookies, nothing about your visitors leaving your site. Off by default.
* **Every setting explained** on the page itself, tagged Mandatory, Recommended or Optional so you can fill it in without guessing.

= Checkout consents, the part most plugins skip =

The directive expects two specific consents before a shop can rely on the matching exception. Both are built in, both are recorded as proof on the order — with the exact wording shown, the accepted or declined state, the timestamp, the IP address and the browser used.

* **Digital content (Art. 16(m))** — a mandatory checkbox for immediate supply. The order cannot be placed without it, and the payment window of express gateways such as PayPal will not even open.
* **Service started early (Art. 14(4)(a))** — the customer's request to begin during the withdrawal period, which lets you charge pro rata if they later withdraw. Optional by default, and switchable to mandatory for shops whose service always starts straight away, like live sessions or bookings.

Both work on the classic checkout **and** on the newer block checkout, with no extra setup.

= Article 16 exclusions, included =

A single **Withdrawal status** selector on each product, and on each product category, decides everything at once: whether a consent is asked for at checkout, whether a notice appears on the product page, and whether the item can be withdrawn at all.

* **Standard** — the full 14-day right.
* **Digital content (Art. 16(m))** — the right ends once the customer consents and the content is supplied.
* **Service started early (Art. 14(4)(a))** — pro-rata liability once the customer asks you to begin.
* **Dated accommodation, transport, car rental, catering or leisure (Art. 16(l))** — excluded outright, no consent involved. Hotel nights, event tickets, transport, rentals, catering.
* **Other Article 16 exception** — sealed goods, personalised items, and the rest of the catch-alls.

Set it once and it carries: categories pass it down to their subcategories, product variations take it from their parent product, and translations take it from the original-language product. Category-level exclusions with full subcategory inheritance are part of the plugin, not sold separately.

= Selling outside the EU too? =

You can limit the whole withdrawal flow to the countries you actually owe it to. Orders billed elsewhere are left alone: no checkout consent, no button, no notice in their emails. Leave it off and every customer is offered the same rights.

= Works with or without WooCommerce =

With WooCommerce active, the plugin adds the checkout consents, the My Account tab, the withdrawal notice in your transactional emails, a Withdrawal column on the orders screen, and a private note on the order at every step of the request.

Without WooCommerce, the form, the request log, the emails, the receipt code, the Annex I.B model and the privacy tools all work exactly the same, so a services site or a booking page is covered too.

Order numbering is respected as it is: sequential and custom order-number plugins are recognised out of the box, so your customers type the reference they were given, not an internal number.

= Multilingual shops =

Compliance cannot depend on the language someone happened to browse in, so WPML and Polylang are supported with nothing to configure. Set a product's withdrawal status once and it holds across every translation; every link — withdrawal page, printable form, email button, product notice — follows the visitor's language; and the texts you write yourself stay translatable from your usual translation screen.

= Privacy, built in =

* A suggested Privacy Policy section, ready to review and publish.
* Withdrawal requests included in the personal-data export a customer can request.
* Erasure handled honestly: the identifying fields are cleared, while the anonymised record survives as evidence that the right was exercised — and your site is told exactly what was kept and why.

No second GDPR plugin needed.

= Built to stay out of the way =

* Styles and scripts load only where they are actually used: the withdrawal page, product pages that really show a notice, and the plugin's own admin screens.
* Form help text is announced correctly by screen readers, and the form is fully usable from the keyboard.
* Compatible with WooCommerce High-Performance Order Storage from day one.
* Anti-spam on the public form, and a privacy-policy acceptance step before anything is sent.

= Legal note =

This plugin provides technical tools to help you comply with EU Directive 2023/2673 and the consumer-rights directives it amends. It is not legal advice and it does not guarantee compliance on its own. Have your setup and your wording reviewed by a legal advisor.

== Installation ==

1. Install the plugin from **Plugins → Add New**, or upload the ZIP file through **Plugins → Add New → Upload Plugin**.
2. Activate it. A withdrawal page is created for you automatically, ready to review and publish.
3. Go to **Withdrawals → Settings** and fill in the essentials: the withdrawal page, your trader details for the Annex I.B model form, and the address that should receive request notifications.
4. Open **Withdrawals → Settings → Checkout Consents** and adjust the wording of the two consent checkboxes to match how your shop works.
5. Set the **Withdrawal status** on any product or product category that is not a standard 14-day case.
6. Add a link to the withdrawal page in your footer or main menu, so it stays visible throughout the withdrawal period.

Prefer to place the form somewhere else, add a permanent link from a widget area, or show the exclusion notice inside a page-builder product template? Three shortcodes are provided for exactly that, and each one is documented on the settings page.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

No. The form, the request log, the emails, the receipt code, the Annex I.B model form and the privacy tools all work on a plain WordPress site. WooCommerce adds the checkout consents, order matching, the My Account tab and the order screens.

= Is anything locked behind a paid version? =

No. Everything described on this page is included. There is no premium tier, no add-on and no upsell.

= What happens when a customer sends a request? =

They fill in the form, review a summary of exactly what they are about to declare, and confirm. The request is stored in your log, they receive an acknowledgement with their receipt code, and your team is notified by email. From there you accept, reject or complete it, and every change notifies the customer with your own wording.

= Does it refund the money automatically? =

No, and deliberately so. A withdrawal request is a declaration, not a refund order: you decide how and when to refund, in your shop or your payment provider, exactly as you do today. The plugin records the declaration, proves it was received, and keeps the trail.

= Can it reject requests that arrive too late? =

By default it flags them for you instead of rejecting them, because the 14-day period legally starts on delivery — a date your shop cannot know for certain. If your start date is reliable (services, digital content, shop pickup), you can switch to strict mode and let it block late requests. You can also add grace days.

= What if the order number does not match anything? =

By default the customer is asked to check the reference. You can also switch on a mode that accepts the request anyway, flagged as unverified for you to review by hand — highlighted in the notification email, in the list, in the request detail and in the CSV export.

= Does it work with the new block-based checkout? =

Yes. The consent checkboxes work on both the classic checkout and the block checkout, with the same recording of evidence.

= Will it slow my shop down? =

No. Nothing is loaded on pages that do not need it, and the product-page notice only loads its styles when a notice is actually shown.

= Does it work on a multilingual shop? =

Yes, with WPML and with Polylang, and there is nothing to configure. Your own texts are translatable from the usual String Translation screen.

= Is my customers' data safe? =

Requests hold personal data, so access is limited to the administrator and to the roles you explicitly allow. Requests are included in personal-data exports, and erasure clears the identifying fields while keeping an anonymised record as evidence of the exercised right.

== Screenshots ==

1. The public withdrawal form, with the Annex I.B model form available underneath.
2. The review step: the customer confirms exactly what they are declaring before anything is registered.
3. The request log, with status, order and receipt code at a glance.
4. A single request in detail, including the consents captured at checkout.
5. The settings page, with every option tagged Mandatory, Recommended or Optional.
6. The withdrawal status selector on a product, with the Article 16 options.
7. The consent checkboxes at checkout.
8. The "Right of withdrawal" tab in My Account.

== Changelog ==

= 1.9.0 =
* New: an optional anti-bot check on the public form, powered by self-hosted ALTCHA. Off by default; switch it on under Settings → General when you start receiving spam requests. Nothing is sent to a third party, no cookies are set, and the widget is bundled with the plugin. It needs JavaScript, so the form no longer works without it while the check is on.

= 1.8.0 =
* New: a dedicated withdrawal status for dated accommodation, transport, car rental, catering and leisure services (Article 16(l)) — excluded outright, with its own product-page notice.
* New: a product-page notice for digital content, explaining that the right ends once the customer consents at checkout and the content is supplied. Shown by default; clear its title and body to hide it.
* New: the service-start consent can be made mandatory, for shops whose service always begins inside the withdrawal period.
* Fixed: on WPML and Polylang shops, products and categories in a translated language ignored their withdrawal status. No exclusion notice, no checkout consent and no excluded items recorded. The status now carries across translations, and a status set on a translation still wins.
* Fixed: product variations ignored the status of their parent product, so variable products marked as digital content or excluded were treated as freely withdrawable.
* Fixed: a link kept from an older email could open a request on an order whose status you had excluded. Both the form and the one-click link now respect your eligible order statuses.
* Fixed: after sending a request, some security setups sent the customer to the site home page instead of the confirmation screen.
* Improved: the settings page now warns when the withdrawal page is missing, in the trash, unpublished or no longer contains the form, instead of leaving every withdrawal link pointing nowhere.
* Improved: form help text is now announced together with its field by screen readers.

= 1.7.0 =
* Fixed: the personal-data export was incomplete; a subject access request now returns everything on file, and erasure reports honestly what was kept as evidence.
* Fixed: the printable model form answered on any address of the site. It now answers only on the withdrawal page, is kept out of search engines, and offers a proper Print / Save as PDF button.
* Improved: checkout consent is now validated before express payment windows (PayPal and similar) open, instead of rejecting the order on the way back.
* New: each checkout consent, and the Annex I.B block, can be switched off independently.
* New: editable introduction above the public form, and editable wording for the consumer self-declaration.

= 1.6.0 =
* Improved: updates are delivered through the standard WordPress update screen.

= 1.5.0 =
* New: the withdrawal deadline is advisory by default — late requests are flagged for review instead of turned away — with optional grace days and an optional strict mode.
* New: compatibility with sequential and custom order-number plugins.
* New: a Permissions section to choose which roles may view and manage requests.
* New: requests that match no order can be accepted as unverified for manual review.
* Improved: on multilingual shops, every link now follows the visitor's language.

= 1.4.0 and earlier =
* Two-step confirmation, receipt code, Annex I.B model form, checkout consents, Article 16 exclusions with category inheritance, My Account tab, CSV export, GDPR integration and the standalone mode.

== Upgrade Notice ==

= 1.8.0 =
Fixes two cases where exclusions and checkout consents were silently skipped: translated products on WPML/Polylang shops, and variations of variable products. Adds the Article 16(l) status for dated services. Recommended for every shop.
