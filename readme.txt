=== Tuurio ID – Passkey Login, SSO & 2FA ===
Contributors: tuurio
Tags: passkey, sso, oidc, webauthn, mfa
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Passwordless WordPress login with passkeys, SSO and 2FA. Free for up to 1,000 monthly active users. Hosted in Germany.

== Description ==

Give your WordPress website a modern, secure sign-in – without building or maintaining your own identity infrastructure.

Tuurio ID brings passkeys, single sign-on (SSO) and two-factor authentication (2FA, also called MFA) to WordPress. Your WordPress users, roles and content stay on your website.

A guided setup connects your website in five steps.

= Why Tuurio ID =

* **Single sign-on across your sites and apps:** connect several WordPress websites, shops and your own applications of one operator to the same Tuurio ID. Agencies repeat the setup for each client.
* **Passkeys, app codes and recovery from one source:** passkeys (WebAuthn/FIDO2), 2FA and account recovery run at Tuurio, without a second plugin. Logs and attack protection stay outside the website. A break-in there does not erase them.
* **Free to start:** the Personal plan is free for up to 1,000 monthly active users, passkeys and 2FA included. Sign-in runs at a Tuurio address, your own domain in paid plans.
* **Hosted in Germany:** Tuurio ID is operated by Tuurio GmbH and runs at STACKIT in Germany. All tenant data stay in the EU.
* **Open standards:** OpenID Connect and OAuth 2.0 with PKCE, signed tokens and TOTP.

= Features =

**Modern sign-in**

* Sign-in at Tuurio ID with a passkey, or with a password and a second factor. While WordPress passwords are allowed, the WordPress sign-in page asks for the e-mail address first.
* Sign-out with a block or a shortcode. People can also sign out at Tuurio.

**Control and recovery**

* Protect your access: a passkey and recovery at Tuurio, emergency access and a further connected administrator.
* Optional two-person approval of critical changes by another connected administrator. If nobody else can approve, the plugin switches it off and tells you.
* Pending sign-ins: if the website cannot safely match a person to an account, the person waits for your decision.
* Change to a new client (your website's entry at Tuurio ID) of the same tenant. Connected accounts stay connected. After a leaked secret, delete the old client at Tuurio.

**WordPress integration**

* Registration of WooCommerce (compatible with HPOS), Dokan and BuddyPress.
* Multisite: activate it once for the whole network.
* Works with block themes: the plugin's pages use your theme's page template.

**Easy setup and operation**

* Clear e-mails with your sender details and the address of your legal notice.
* Recognises 30 plugins that affect signing in, explains each and lets you decide (the main ones in the FAQ).
* Diagnosis with cause and next step, test sign-in, test e-mail and log.

= Tested with =

WordPress 7.0–7.2, PHP 8.2–8.5 and this optional plugin:

* WooCommerce 11.2

= External service =

This plugin relies on Tuurio ID, a sign-in service operated by Tuurio GmbH. A Tuurio ID account is needed. The plugin contacts Tuurio only after you agree in the setup: to register your website, when a person signs in or out, to check sessions, and for regular connection checks.

* Service: https://id.tuurio.com/en/public/
* Terms of use: https://id.tuurio.com/en/public/legal/terms
* Privacy policy: https://id.tuurio.com/en/public/legal/privacy
* Data processing agreement: https://id.tuurio.com/en/public/legal/avv
* Sub-processors: https://id.tuurio.com/en/public/legal/sub-processors
* Legal notice: https://id.tuurio.com/en/public/legal/imprint

= Support =

Ask in this plugin's support forum on WordPress.org or write to wpsupport@tuurio.com.

= Security =

Report a suspected vulnerability privately to wpsupport@tuurio.com or through plugins@wordpress.org. Security fixes are released for the newest version.

= Credits =

Shield icon: "shield-lock-fill" of Bootstrap Icons, MIT licence (assets/LICENSE-bootstrap-icons.txt).

== Installation ==

1. Install and activate the plugin. In a network, use "Network Activate".
2. Open Tuurio ID → Setup and follow the five steps.
3. Finish the remaining tasks later. The dashboard lists them.
4. Recommended: a cron job on the server, so the checks run when nobody visits. The diagnosis shows whether you need one.

You need https://, PHP 8.2 or newer with cURL, and a Tuurio ID account that may add websites.

== Frequently Asked Questions ==

= Do I need a Tuurio ID account? =

Yes. The sign-in happens at Tuurio ID. The free Personal plan is fully usable with this plugin for up to 1,000 monthly active users. Only premium features cost extra. At the limit, people already active that month can still sign in. Others need the next month or a larger plan.

= Which personal data does Tuurio receive? =

As the sign-in service, Tuurio holds each person's Tuurio account, including the e-mail address. At sign-in your website sends its address, random protection values, the language of the page and, if the person typed it there, the e-mail address. Tuurio returns the account identifier, the e-mail address and whether it was confirmed, and the person's name. Orders, profiles and content are not sent. Under Settings → Privacy the plugin suggests a text for your privacy policy.

= What happens if Tuurio cannot be reached? =

New sign-ins through Tuurio ID are not possible until it is reachable again. The administrators get an e-mail. The dashboard shows the disruption and links to the status page. Administrators with server access can use the emergency access.

= Can people still sign in with a WordPress password? =

Connected accounts always sign in through Tuurio ID. Connecting an account ends its other sessions. Accounts not connected can still sign in with their WordPress password. You can switch that off under Tuurio ID → Settings → Security.

= I use another two-factor or sign-in plugin. What happens? =

The plugin shows it under Tuurio ID → Other plugins with the next step. Some two-factor plugins pause the sign-in through Tuurio ID (list below). Set up a passkey or a second factor at Tuurio first. Then switch off the other plugin's two-factor feature.

= Which plugins does it recognise? =

We tested WooCommerce 11.2 in operation and reviewed the source of the other versions listed.

* Registration through Tuurio ID: WooCommerce 11.2, Dokan 5.3.4, BuddyPress 14.5.4.
* Pause the sign-in through Tuurio ID while active: WP 2FA 4.3.0, Two Factor 0.17.0. While their two-factor switch is on: Wordfence 9.1.0, Really Simple Security 9.8.4, Security Optimizer 1.7.0.
* Other ways to sign in (notice with the next step): User Switching 1.12.2, Magic Login 2.8.1, Passwordless Login 1.1.4, Temporary Login Without Password 1.9.10, Ultimate Member 2.14.1, Theme My Login 7.3.1, Nextend Social Login 3.1.26, OpenID Connect Generic Client 3.11.3, BuddyBoss Platform 3.7.0.
* Notice: Cloudflare 4.14.5, NinjaFirewall 4.9.2.

Other plugins that change the sign-in are shown too. The plugin asks for a decision only when it detects a conflict.

= My accounting or warehouse software stopped working. =

REST API keys and application passwords of an account connected with Tuurio stop working, because they are a separate way in. Use a technical account not connected with Tuurio.

= What happens when I deactivate the plugin? =

Every session that began through Tuurio ends, and the administrators get an e-mail. Users, roles and content stay. People sign in with their WordPress password again or set a new one with "Lost your password?". In a network, connected accounts stay locked until an administrator lifts the lock. The plugin's data are kept in case you activate it again. Deleting the plugin removes them.

== Screenshots ==

1. The WordPress sign-in page: e-mail address first, or Tuurio ID directly.
2. The sign-in at Tuurio ID, with password or passkey.
3. The dashboard: sign-in status, key figures and open tasks.
4. Setup, step 1: other plugins that affect signing in.
5. Setup, step 2: connect automatically (recommended) or with your own client.
6. Setup, step 2: waiting for your approval at Tuurio ID.
7. At Tuurio ID: you confirm which website is connected.
8. Setup, step 4: who your e-mails come from, with a preview.
9. Setup, step 5: what is set up, and "Complete setup".
10. Your access: what protects your access to the website.
11. Connected accounts: the administrators, with the next step for those not connected.
12. Other plugins: what each one does and what to do.
13. Settings: five tabs that save separately.
14. The diagnosis: connection, keys and protection, with cause and next step.

== Changelog ==

= 1.3.0 =
* Security update: improved session checks for account linking and approvals.
* The dashboard shows sign-in status, key figures and open tasks. The menu shows the count.
* The setup has five steps and ends with "Complete setup". Securing your access continues in the settings tab "Your access".
* Change to a new client of the same tenant without disconnecting accounts.
* E-mails have a clearer layout, with your sender details and the address of your legal notice at the end. The setup asks for them once.
* Links in e-mails about one entry lead straight to that entry.
* With the own password sign-in off, the sign-in page goes straight to Tuurio.
* The sign-in dialog of the administration asks for the e-mail address first. Tuurio opens in a window of its own.
* The plugin asks for a decision about another plugin only when it detects a conflict. You can take the decision back.

== Upgrade Notice ==

= 1.3.0 =
Security update for account linking and approvals. New dashboard and settings in five tabs. The plugin asks once for email sender details. Admin sign-in opens Tuurio in a separate window.

