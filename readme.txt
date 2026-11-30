=== Tuurio ID – Passkey Login, SSO & 2FA ===
Contributors: tuurio
Tags: passkey, sso, oidc, webauthn, mfa
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Passwordless WordPress login with passkeys, SSO and 2FA. Free for up to 1,000 monthly active users. Hosted in Germany.

== Description ==

Give your WordPress website a modern, secure sign-in – without building or maintaining your own identity infrastructure.

Tuurio ID brings passkeys, single sign-on (SSO) and two-factor authentication (2FA, also called MFA) to WordPress. Your WordPress users, roles and content stay on your website.

Two things set it apart. **Single sign-on:** one Tuurio ID works on all the websites and applications you connect; people sign in once, use one set of credentials and keep their account in one place. **Hosted passkeys at enterprise level:** Tuurio runs the passkeys and every process around them, from registration and recovery to protection against attacks and audit logs.

A guided setup connects your website in five steps.

= Why Tuurio ID =

* **Single sign-on across your sites and apps:** connect several WordPress websites, shops and your own applications to the same Tuurio ID.
* **Hosted passkeys, fully managed:** passkeys (WebAuthn/FIDO2) and 2FA run centrally at Tuurio, with recovery, brute-force protection and complete audit logs. Your website stores no passkeys.
* **Free to start:** the Personal plan is free for up to 1,000 monthly active users, passkeys and 2FA included.
* **Hosted in Germany:** Tuurio ID is operated by Tuurio GmbH and runs at STACKIT in Germany; all tenant data stay in the EU.
* **Open standards:** OpenID Connect and OAuth 2.0 with PKCE, signed tokens and TOTP.

= Who it is for =

* **Website owners with several sites:** one sign-in for all of them, managed in one place.
* **WooCommerce shops:** customers sign in, register and reach "My account" through Tuurio ID.
* **Communities and member sites:** BuddyPress registration through Tuurio ID.
* **Agencies:** set up the same sign-in for every client website.
* **Organisations with other web applications:** connect them to the same Tuurio ID through OpenID Connect.

= Features =

**Modern sign-in**

* Sign-in at Tuurio ID with passkey, password and second factor; the WordPress sign-in page asks for the e-mail address first.
* Sign-out from the website and from Tuurio; a sign-out block and a shortcode are included.

**Control and recovery**

* Protect your access: a passkey and recovery at Tuurio, emergency access and a further connected administrator.
* Optional two-person approval of critical changes by another connected administrator; it switches itself off while nobody else can approve.
* Sign-in approvals: if the website cannot safely match a person to an account, the person waits for your decision.

**WordPress integration**

* Registration of WooCommerce (compatible with HPOS), Dokan and BuddyPress.
* Multisite: activate it once for the whole network.

**Easy setup and operation**

* Recognises 30 plugins that affect signing in, explains each one and lets you decide (list in the FAQ).
* Diagnosis with cause and next step, a test sign-in, a test e-mail and a log.

= Tested with =

WordPress 7.0 to 7.2, PHP 8.2 to 8.5 and, in operation, these plugins (none required):

* WooCommerce 11.2

= External service =

This plugin relies on Tuurio ID, a sign-in service operated by Tuurio GmbH. A Tuurio ID account is needed. The plugin contacts Tuurio only after you have given your consent in the setup: when a person signs in or out, and for regular checks of the connection.

* Service: https://id.tuurio.com/en/public/
* Terms of use: https://id.tuurio.com/en/public/legal/terms
* Privacy policy: https://id.tuurio.com/en/public/legal/privacy
* Data processing agreement: https://id.tuurio.com/en/public/legal/avv
* Sub-processors: https://id.tuurio.com/en/public/legal/sub-processors
* Legal notice: https://id.tuurio.com/en/public/legal/imprint

= Support =

Ask in the support forum of this plugin on WordPress.org or write to wpsupport@tuurio.com.

= Security =

Report a suspected vulnerability privately to wpsupport@tuurio.com or through plugins@wordpress.org. Security fixes are released for the newest version.

= Credits =

Shield icon: "shield-lock-fill" of Bootstrap Icons, MIT licence (assets/LICENSE-bootstrap-icons.txt).

== Installation ==

1. Install and activate the plugin. In a network, use "Network Activate".
2. Open Tuurio ID → Setup and follow the five steps.
3. Finish the remaining tasks later; the dashboard shows what is still open.
4. Recommended: a cron job on the server, so that the regular checks also run when nobody visits the website. The diagnosis tells you whether you need one.

You need https://, PHP 8.2 or newer with cURL, and a Tuurio ID account that may add websites.

== Frequently Asked Questions ==

= Do I need a Tuurio ID account? =

Yes. The sign-in happens at Tuurio ID. The free Personal plan is fully usable with this plugin for up to 1,000 monthly active users; only premium features cost extra. Above 1,000 monthly active users, you get a notice to change the plan.

= Which personal data does Tuurio receive? =

As the sign-in service, Tuurio holds each person's Tuurio account, including the e-mail address. From your website it receives only the address of the website, random protection values and the language of the page, and it returns the account identifier and the e-mail address. Orders, profiles and content are not sent. Under Settings → Privacy the plugin suggests a text for your privacy policy.

= What happens if Tuurio cannot be reached? =

New sign-ins through Tuurio ID are not possible until it is reachable again. The administrators get an e-mail, the dashboard shows the disruption and links to the status page. Administrators can use the emergency access; it needs access to the server.

= Can people still sign in with a WordPress password? =

Connected accounts always sign in through Tuurio ID; when an account is connected, its other sessions end. Accounts that are not connected can keep their password; you can switch that off under Settings → Security rules.

= I use another two-factor or sign-in plugin. What happens? =

The plugin shows it under Tuurio ID → Other plugins with the next step. While the second step of another plugin is switched on, the sign-in through Tuurio ID pauses. Set up the second factor or a passkey at Tuurio and switch off the other two-factor plugin.

= Which plugins does it recognise? =

WooCommerce 11.2 is tested in operation. Every other entry was checked against the source code of the version named.

* Registration through Tuurio ID: WooCommerce 11.2, Dokan 5.3.4, BuddyPress 14.5.4.
* Own second step (sign-in through Tuurio ID pauses while it is on): Wordfence 9.1.0, WP 2FA 4.3.0, Two Factor 0.17.0, Really Simple Security 9.8.4, Security Optimizer 1.7.0.
* Other ways to sign in (notice with the next step): User Switching 1.12.2, Magic Login 2.8.1, Passwordless Login 1.1.4, Temporary Login Without Password 1.9.10, Ultimate Member 2.14.1, Theme My Login 7.3.1, Nextend Social Login 3.1.26, OpenID Connect Generic Client 3.11.3, BuddyBoss Platform 3.7.0.
* Notice: Cloudflare 4.14.5, NinjaFirewall 4.9.2.
* Shown in the diagnosis: WPS Hide Login 1.9.19, All-In-One Security 5.5.1, Simple Cloudflare Turnstile 1.44.5, reCAPTCHA 5.42, Loggedin 3.3.1, TranslatePress 3.3.8, WPML 5.6.3, Polylang 3.9.1, LiteSpeed Cache 7.9.2, WP Rocket 3.24, W3 Total Cache 2.11.0.

Other plugins that change the sign-in are shown too; you decide how to go on.

= My accounting or warehouse software stopped working. =

REST API keys and application passwords of an account connected with Tuurio stop working, because they are a separate way in. Use a technical account that is not connected with Tuurio.

= What happens when I deactivate the plugin? =

Every session that began through Tuurio ends, and the administrators get an e-mail. People sign in with their WordPress password again or set a new one with "Lost your password?". The data are kept in case you activate the plugin again; deleting the plugin removes them.

== Screenshots ==

1. The WordPress sign-in page: e-mail address first, or Tuurio ID directly.
2. The sign-in at Tuurio ID, with password or passkey.
3. The dashboard: is the sign-in through Tuurio ID running, and what is still open?
4. Setup, step 1: other plugins that affect signing in.
5. Setup, step 2: connect automatically (recommended) or with your own client.
6. Setup, step 2: waiting for your approval at Tuurio ID, with the setup code.
7. At Tuurio ID: you confirm which website is connected.
8. Setup, step 4: two precautions at Tuurio ID that protect your access.
9. Setup complete: the recommended next steps.
10. Protect your access: four precautions.
11. Connected accounts: the administrators, with the next step for those not connected.
12. Other plugins: what each one does and what to do.
13. The diagnosis: connection, keys and protection, with cause and next step.

== Changelog ==

= 1.1.0 =
* No "second administrator" to choose: the plugin counts the administrators connected with Tuurio ID.
* The two-person approval switches off and warns while nobody else can approve; no more confirmation links by e-mail.
* Connecting an account ends its other sessions.
* WooCommerce, Dokan and BuddyPress are recognised like any other plugin. An untested WooCommerce version needs your decision.
* Decisions on other plugins apply only to the version shown.
* WordPress 7.2 is supported.

= 1.0.0 =
* First release on WordPress.org.

== Upgrade Notice ==

= 1.1.0 =
Security update: plugin decisions apply only to the version shown. The tab "Second administrator" is removed; accounts, roles and connections stay. With only one connected administrator, the two-person approval switches off; you get an e-mail.
