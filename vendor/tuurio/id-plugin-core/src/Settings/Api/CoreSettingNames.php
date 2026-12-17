<?php

/**
 * The names of the settings the core stores.
 *
 * Use cases UC-12, UC-08 and UC-01. Requirements ANF-KERN-206, ANF-KERN-401, ANF-KERN-426,
 * ANF-KERN-430, ANF-KERN-431, ANF-KERN-601, ANF-KERN-602, ANF-KERN-603, ANF-KERN-607 and ANF-KERN-742:
 * each setting has one name, used by the core and by every system binding that stores it.
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Settings\Api;

/**
 * Declares the name of every stored setting and the groups of names that one step changes together.
 *
 * The names are read through {@see CoreSettings}, which implements this interface, for example
 * `CoreSettings::TENANT_DOMAIN`; the interface holds no behaviour.
 */
interface CoreSettingNames
{
    /**
     * Setting: the tenant domain.
     */
    public const TENANT_DOMAIN = 'tenant_domain';
    /**
     * Setting: the client ID.
     */
    public const CLIENT_ID = 'client_id';
    /**
     * Setting: whether accounts without a link may sign in with the website's own password.
     */
    public const PASSWORD_LOGIN_FOR_UNLINKED = 'password_login_for_unlinked';
    /**
     * Setting: maximum session duration in seconds for accounts without backend access.
     */
    public const MAX_SECONDS_WITHOUT_BACKEND = 'session_max_seconds_without_backend';
    /**
     * Setting: inactivity limit in seconds for accounts without backend access.
     */
    public const IDLE_SECONDS_WITHOUT_BACKEND = 'session_idle_seconds_without_backend';
    /**
     * Setting: maximum session duration in seconds for accounts with backend access.
     */
    public const MAX_SECONDS_WITH_BACKEND = 'session_max_seconds_with_backend';
    /**
     * Setting: inactivity limit in seconds for accounts with backend access.
     */
    public const IDLE_SECONDS_WITH_BACKEND = 'session_idle_seconds_with_backend';
    /**
     * Setting: addresses of trusted upstream servers (proxies), as a list of IP addresses.
     */
    public const TRUSTED_PROXIES = 'trusted_proxies';
    /**
     * Setting: when the point "strengthen the sign-in at Tuurio" of the checklist was ticked.
     */
    public const HARDENING_SIGN_IN = 'hardening_sign_in';
    /**
     * Setting: when the point "set up recovery at Tuurio" of the checklist was ticked.
     */
    public const HARDENING_RECOVERY = 'hardening_recovery';
    /**
     * Setting: when the point "know the emergency access" of the checklist was ticked.
     */
    public const HARDENING_EMERGENCY_ACCESS = 'hardening_emergency_access';
    /**
     * A setting of earlier versions: when the point "set up a second administrator" of the checklist
     * was ticked. The point is no longer ticked (ANF-KERN-426 (d)); the name stays known only so that
     * the update can remove the stored value through the one write path
     * (`Protection\Api\AdministratorsUpdate`, ANF-KERN-627).
     */
    public const LEGACY_HARDENING_SECOND_ADMIN = 'hardening_second_admin';
    /**
     * Setting: when an administrator agreed that the website connects to Tuurio (ANF-KERN-601).
     */
    public const CONSENT_AT = 'consent_at';
    /**
     * Setting: the identifier of the account that agreed.
     */
    public const CONSENT_ACCOUNT = 'consent_account';
    /**
     * Setting: the account pool of the account that agreed.
     */
    public const CONSENT_POOL = 'consent_pool';
    /**
     * Setting: the client secret in the protected form of the system binding, never in plain text
     * (ANF-KERN-431).
     */
    public const CLIENT_SECRET = 'client_secret';
    /**
     * Setting: the identifier of the access data stored last; every storing of access data gets a new
     * one.
     */
    public const SETUP_ID = 'setup_id';
    /**
     * Setting: the {@see self::SETUP_ID} whose access data passed the check of the connection last
     * (ANF-KERN-603).
     */
    public const CONNECTION_CHECKED = 'connection_checked';
    /**
     * Setting of the area: connect accounts without backend access automatically (ANF-KERN-607).
     */
    public const AUTO_LINK = 'auto_link_unlinked';
    /**
     * Setting of the area: create new accounts automatically (ANF-KERN-607, ANF-KERN-139).
     */
    public const AUTO_CREATE = 'auto_create_accounts';
    /**
     * Setting of the area: the role of new accounts, only one without backend access (ANF-KERN-607).
     */
    public const DEFAULT_ROLE = 'default_role';
    /**
     * Setting of an entry point: admit new accounts from it at once (true) or put them into the waiting
     * room (false), stored by `area|entry` (ANF-KERN-144, ANF-KERN-607).
     */
    public const ENTRY_AUTO_CREATE = 'entry_auto_create_accounts';
    /**
     * Setting of an entry point: the role of the accounts the core creates from it, only one without
     * backend access, stored by `area|entry` (ANF-KERN-144, ANF-KERN-607).
     */
    public const ENTRY_DEFAULT_ROLE = 'entry_default_role';
    /**
     * Setting of the installation: the four-eyes approval (ANF-KERN-607, ANF-KERN-423).
     */
    public const FOUR_EYES = 'four_eyes_approval';
    /**
     * Setting of the installation: the limit of new waiting-room entries per hour (ANF-KERN-607,
     * ANF-KERN-115).
     */
    public const WAITING_ROOM_LIMIT = 'waiting_room_hourly_limit';
    /**
     * Setting of the area: the contact for users who get stuck (ANF-KERN-607).
     */
    public const CONTACT = 'support_contact';
    /**
     * Setting of the area: the website's name in the head of the e-mails; empty for the name in the
     * system (ANF-KERN-607, ANF-KERN-616).
     */
    public const MAIL_SITE_NAME = 'mail_site_name';
    /**
     * Setting of the area: the image of the installation embedded as logo in the e-mails, by the
     * binding's identifier of the file; empty for none (ANF-KERN-616).
     */
    public const MAIL_LOGO = 'mail_logo';
    /**
     * Setting of the area: the accent colour of the e-mails as `#rrggbb`; empty for the neutral one
     * (ANF-KERN-616).
     */
    public const MAIL_COLOR = 'mail_color';
    /**
     * Setting of the area: the sender details of the e-mails, plain text up to 1,000 characters on up to
     * ten lines; empty for the default sentence (ANF-KERN-616, ANF-KERN-742). The name stays that of the
     * former footer, so a footer entered before counts as sender details unchanged (ANF-KERN-742 (c)).
     */
    public const MAIL_FOOTER = 'mail_footer';
    /**
     * Setting of the area: the address of the imprint, an `https://` address of the area's website;
     * empty for none (ANF-KERN-616, ANF-KERN-742 (e)).
     */
    public const MAIL_IMPRINT = 'mail_imprint';
    /**
     * Setting of the area: true once an administrator confirmed that the area needs no sender details;
     * the open item of the start page goes, and the confirmation can be taken back (ANF-KERN-742 (b)).
     */
    public const MAIL_SENDER_NONE = 'mail_sender_none';
    /**
     * Setting: the time an administrator chose "Do this later" in the step of the setup on the sender
     * details; the setup no longer leads to the step, the open item stays (ANF-KERN-742 (a)).
     */
    public const MAIL_SENDER_LATER = 'mail_sender_later';
    /**
     * Setting: the time of the update from a version without sender details; while an area lacks them,
     * the binding shows its notice after the update (ANF-KERN-742 (c)). A new installation never has it.
     */
    public const MAIL_SENDER_NOTICE = 'mail_sender_notice';
    /**
     * Setting: the time an administrator completed the setup, or the time of the update that found a
     * website of an earlier version connected (ANF-KERN-637 (c), (d); {@see SetupCompletion},
     * {@see SetupCompletedUpdate}). A new installation has it only after the completion.
     */
    public const SETUP_COMPLETED = 'setup_completed';
    /**
     * Setting: true if, at the first setup, the website had no account besides the administrator who
     * set it up; then the own password sign-in for accounts without a link is to be switched off once
     * that administrator's account is linked (ANF-KERN-607 (1), UC-01 step 8, UC-08 step 4).
     */
    public const PASSWORD_LOGIN_PRESET_OFF = 'password_login_preset_off';
    /**
     * Setting: the client ID in Tuurio's proof of the registration after a guided setup
     * (ANF-KERN-602 (e), ANF-KERN-621 D11); absent after a setup by hand.
     */
    public const REGISTERED_CLIENT_ID = 'registered_client_id';
    /**
     * Setting: the login return addresses in Tuurio's proof of the registration, a list.
     */
    public const REGISTERED_REDIRECT_URIS = 'registered_redirect_uris';
    /**
     * Setting: the logout return addresses in Tuurio's proof of the registration, a list.
     */
    public const REGISTERED_POST_LOGOUT_URIS = 'registered_post_logout_uris';
    /**
     * Setting: the logout notification address in Tuurio's proof of the registration, if it names one.
     */
    public const REGISTERED_BACK_CHANNEL_URI = 'registered_back_channel_logout_uri';
    /**
     * Setting: the address of the tenant's administration Tuurio named in the guided setup
     * (ANF-KERN-602 (e), ANF-KERN-505, ANF-KERN-629); never derived.
     */
    public const TENANT_ADMIN_URL = 'tenant_admin_url';
    /**
     * Setting: the name of the tenant's plan Tuurio named in the guided setup (ANF-KERN-605).
     */
    public const TENANT_PLAN = 'tenant_plan';
    /**
     * Setting: the identifier of the website's tenant at Tuurio, set once and then only compared
     * (ANF-KERN-747). It is no part of a setup: new access data and the change of the tenant domain
     * keep it; only the removal of the website deletes it.
     */
    public const TENANT_ID = 'tenant_id';
    /**
     * An unresolved contradiction before the tenant was established (ANF-KERN-747 (4)).
     * Independent of the connection and the identifiers last reported for individual links.
     */
    public const TENANT_ID_CONFLICT = 'tenant_id_conflict';
    /**
     * Setting an earlier version kept: the client IDs of previous clients for a task to delete them.
     * There is no such task any more (ANF-KERN-749 (f)); the next takeover of access data removes it,
     * and nothing reads it.
     */
    public const PREVIOUS_CLIENT_ID = 'previous_client_id';
    /**
     * Setting: the time at which the values an earlier version stored for the entry points of the system
     * itself were taken over into their area (ANF-KERN-607 "Update", ANF-KERN-144 (7)). Its presence is the
     * mark "taken over": from then on such an entry point follows its area alone ({@see SystemEntryUpdate}).
     */
    public const SYSTEM_ENTRIES_TAKEN_OVER = 'system_entries_taken_over';
    /**
     * Setting: the note about that takeover, the list of its facts ({@see SystemEntryUpdate::FACTS}),
     * while no administrator has confirmed it (ANF-KERN-607, ANF-KERN-638 (b)).
     */
    public const ENTRIES_UPDATE_NOTE = 'entries_update_note';
    /**
     * The facts a note {@see self::ENTRIES_UPDATE_NOTE} can hold, in the order the note shows them
     * ({@see SystemEntryUpdate::WAITING}, {@see SystemEntryUpdate::STRICTER}, {@see SystemEntryUpdate::ROLE}).
     */
    public const ENTRIES_UPDATE_FACTS = ['waiting', 'stricter', 'role'];
    /**
     * The settings a setup leaves besides the access data: every new access data replace them or
     * remove them in the same write (ANF-KERN-602, supplement N2).
     */
    public const REGISTRATION_FIELDS = [self::REGISTERED_CLIENT_ID, self::REGISTERED_REDIRECT_URIS, self::REGISTERED_POST_LOGOUT_URIS, self::REGISTERED_BACK_CHANNEL_URI, self::TENANT_ADMIN_URL, self::TENANT_PLAN];
}
