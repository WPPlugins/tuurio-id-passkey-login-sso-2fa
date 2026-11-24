<?php

/**
 * The limits and residual risks, at the end of the setup and on their own page.
 *
 * Use case UC-01, step 7. Requirements ANF-KERN-634 (1) (each entry of this system with a sentence of
 * what the administrator can do, marked as read only after their confirmation, reachable afterwards;
 * an entry an update brings is shown once more), ANF-KERN-429, ANF-WP-106 and ANF-WP-413.
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\ResidualRisk;
use TuurioId\Core\Diagnostics\Api\ResidualRisks;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Protection\Api\HardeningLink;
use TuurioId\Core\Settings\Api\CoreSettings;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\Checks\PeriodicChecksCheck;
use TuurioId\WordPress\Checks\PluginPropertyCheck;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\HostDiagnosis;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\Texts;
/**
 * Shows every entry once, in two groups: first how this website stands for the entries the plugin
 * can look at, then what to keep in mind before a change. Entries that wait for a confirmation are
 * marked as new, and the form that confirms them stands below the groups.
 *
 * An entry of the first group says in one line how the website stands (in order, needs attention, or
 * for the administrator to check where the website cannot see it) and in one sentence what they can
 * do; a button leads there unless the entry is in order. The page has short sentences of its own for
 * that; the full sentences of the entries stay in the handbook and the reports (ANF-KERN-634 (2)).
 *
 * The core keeps which entries were confirmed; the form names the entries the page showed, so that an
 * entry added meanwhile stays pending. Which group an entry belongs to is a matter of this binding's
 * pages ({@see self::ON_THIS_WEBSITE}); an entry the binding does not know stands in the second group
 * with the core's sentences.
 */
final class LimitsScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::LIMITS;
    /**
     * The entries the page shows with the state of this website, in the order they are shown.
     */
    public const ON_THIS_WEBSITE = array('GR-05', 'GR-04', 'GR-07', 'GR-10');
    /**
     * The checks of the diagnosis about other plugins whose finding the page points to above its
     * entries: a login form of another plugin, a plugin that cannot cope with a sign-in through
     * another service, a second step of another plugin, asked for or not, and a password lock another
     * plugin overrides (ANF-WP-204, ANF-WP-210, ANF-WP-213). The sign-in way past the plugin has its
     * own entry (GR-05); the plain list of the known and unknown plugins is no finding by itself.
     */
    public const PLUGIN_WARNINGS = array('WP-204', 'WP-210', 'WP-210-SECOND', 'WP-210-NOT-ASKED', 'WP-213-OVERRIDDEN');
    /**
     * State of an entry: the administrator should look at it.
     */
    public const ATTENTION = 'attention';
    /**
     * State of an entry: in order on this website.
     */
    public const IN_ORDER = 'ok';
    /**
     * State of an entry: the website cannot tell, or the choice is the administrator's.
     */
    public const TO_CHECK = 'check';
    /**
     * Creates the page.
     *
     * @param ResidualRisk[]                                                                                                    $pending The entries no administrator confirmed yet.
     * @param ResidualRisk[]                                                                                                    $entries Every entry of this system.
     * @param FormToken|null                                                                                                    $token   The protection value of the confirmation, while entries wait.
     * @param string                                                                                                            $service The name of the sign-in service.
     * @param UserMessage|null                                                                                                  $refused The message of the previous confirmation, if it was refused or
     *                                                                                                                                   failed; null for none.
     * @param array<string, array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null}> $site    How this website stands ({@see self::site()}).
     */
    private function __construct(private readonly array $pending, private readonly array $entries, private readonly ?FormToken $token, private readonly string $service, private readonly ?UserMessage $refused, private readonly array $site)
    {
    }
    /**
     * {@inheritDoc}
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen
    {
        return self::read($core, $request, \TuurioId\WordPress\Admin\Html::requested_message(array(UserMessage::SetupExpired)));
    }
    /**
     * Reads the entries.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param UserMessage|null       $refused The message of the previous confirmation, if it was refused
     *                                        or failed; null for none.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public static function read(CoreServices $core, ServerRequestInterface $request, ?UserMessage $refused): self
    {
        $pending = $core->residual_risks->pending();
        return new self($pending, $core->residual_risks->entries(), array() === $pending ? null : $core->residual_risks->form($request), \TuurioId\WordPress\Admin\Html::service($core), $refused, self::site($core));
    }
    /**
     * Tells how this website stands for the entries of {@see self::ON_THIS_WEBSITE}.
     *
     * The answers come from where the plugin already has them: the diagnosis' check of plugins with a
     * way to sign in past the plugin (ANF-WP-207), its check of the regular runs (ANF-WP-405) and the
     * setting that creates new accounts at once. In a network that setting belongs to each site, so
     * the page of the installation leaves it to the administrator; what administrators of the tenant
     * may do the website cannot see at all (ANF-KERN-427).
     *
     * @param CoreServices $core The core's services.
     *
     * @return array<string, array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null}> By the entry's identifier: `state` (one of
     *                                             {@see self::ATTENTION}, {@see self::IN_ORDER} and
     *                                             {@see self::TO_CHECK}), `variant` (the key of the
     *                                             sentences), `names` (list<string>, what was found)
     *                                             and `link` (address and label of the button, or null).
     *
     * @throws \RuntimeException If the durable store fails.
     */
    public static function site(CoreServices $core): array
    {
        $service = \TuurioId\WordPress\Admin\Html::service($core);
        $diagnosis = array(AdminPages::url(AdminPages::DIAGNOSIS), \TuurioId\WordPress\Admin\AdminTexts::limits_action('diagnosis', $service));
        $plugins = array(AdminPages::tab(AdminPages::DIAGNOSIS, \TuurioId\WordPress\Admin\DiagnosisScreen::TAB_PLUGINS), \TuurioId\WordPress\Admin\AdminTexts::limits_action('plugins', $service));
        $sign_in = array(AdminPages::tab(AdminPages::SETTINGS, 'sign-in'), \TuurioId\WordPress\Admin\AdminTexts::limits_action('sign_in', $service));
        $past = (new PluginPropertyCheck(KnownPlugins::SIGN_IN_WAY_PAST, new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR)))->run();
        $found = DiagnosisStatus::Ok !== $past->status;
        $runs = DiagnosisStatus::Ok === (new PeriodicChecksCheck())->run()->status;
        if (is_multisite()) {
            $create = array(self::TO_CHECK, 'each_site', $sign_in);
        } elseif (\true === CoreSettings::valueIn($core->settings->snapshot(), CoreSettings::AUTO_CREATE, $core->parts->areas->currentArea())) {
            $create = array(self::TO_CHECK, 'on', $sign_in);
        } else {
            $create = array(self::IN_ORDER, 'off', null);
        }
        $connection = $core->settings->connection();
        $tuurio = null === $connection ? null : HardeningLink::TuurioAdministration->tuurioUrl($connection->issuer);
        return array('GR-05' => self::fact($found ? self::ATTENTION : self::IN_ORDER, $found ? 'found' : 'none', $found ? $plugins : null, array_map('strval', $past->values)), 'GR-04' => self::fact($runs ? self::IN_ORDER : self::ATTENTION, $runs ? 'running' : 'stopped', $runs ? null : $diagnosis), 'GR-07' => self::fact($create[0], $create[1], $create[2]), 'GR-10' => self::fact(self::TO_CHECK, 'unseen', null === $tuurio ? null : array($tuurio, \TuurioId\WordPress\Admin\AdminTexts::limits_action('tuurio', $service))));
    }
    /**
     * Counts the checks of {@see self::PLUGIN_WARNINGS} that are not in order on this website.
     *
     * The checks only read the list of the active plugins and their settings. A check that fails is
     * left out here; the diagnosis shows it as not checked.
     *
     * @return int The number of checks with a finding.
     */
    public static function plugin_findings(): int
    {
        $found = 0;
        foreach (HostDiagnosis::checks() as $check) {
            if (!in_array($check->id(), self::PLUGIN_WARNINGS, \true)) {
                continue;
            }
            try {
                $found += DiagnosisStatus::Ok === $check->run()->status ? 0 : 1;
            } catch (\Throwable) {
                continue;
            }
        }
        return $found;
    }
    /**
     * Builds what {@see self::site()} says about one entry.
     *
     * @param string                           $state   The state.
     * @param string                           $variant The key of the sentences.
     * @param array{0: string, 1: string}|null $link    Address and label of the button, or null.
     * @param string[]                         $names   What was found.
     *
     * @return array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null} The answer.
     */
    private static function fact(string $state, string $variant, ?array $link, array $names = array()): array
    {
        return array('state' => $state, 'variant' => $variant, 'names' => array_values($names), 'link' => $link);
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return null === $this->token ? array() : array($this->token->bindingCookie);
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-limits">';
        \TuurioId\WordPress\Admin\Html::head(Texts::text(UserMessage::RisksHeading));
        if (null !== $this->refused) {
            \TuurioId\WordPress\Admin\Html::notice('error', \TuurioId\WordPress\Admin\Html::say($this->refused, $this->service), \true);
        }
        $fresh = array_values(array_map(static fn(ResidualRisk $entry): string => $entry->id, $this->pending));
        self::entries($this->entries, $this->service, $this->site, $fresh);
        if (null !== $this->token) {
            self::confirm_form($this->pending, $this->token, array(), null);
        }
        echo '</div>';
    }
    /**
     * Writes the entries that wait with the form that confirms them.
     *
     * @param ResidualRisk[]                                                                                                    $pending The entries.
     * @param FormToken                                                                                                         $token   The protection value of the form.
     * @param string                                                                                                            $service The name of the sign-in service.
     * @param array<string, string>                                                                                             $query   Values of the form's address, for the page it leads back to.
     * @param string|null                                                                                                       $button  The label of the button, or null for the core's "I have read this".
     * @param array<string, array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null}> $site    How this website stands ({@see self::site()}).
     */
    public static function confirmation(array $pending, FormToken $token, string $service, array $query, ?string $button = null, array $site = array()): void
    {
        self::entries($pending, $service, $site);
        self::confirm_form($pending, $token, $query, $button);
    }
    /**
     * Writes the form that confirms the entries the page showed as read.
     *
     * @param ResidualRisk[]        $pending The entries that wait.
     * @param FormToken             $token   The protection value of the form.
     * @param array<string, string> $query   Values of the form's address.
     * @param string|null           $button  The label of the button, or null for the core's "I have read this".
     */
    private static function confirm_form(array $pending, FormToken $token, array $query, ?string $button): void
    {
        \TuurioId\WordPress\Admin\Html::form('risks_confirm', $token, array(ResidualRisks::SHOWN_FIELD => implode(',', array_map(static fn(ResidualRisk $entry): string => $entry->id, $pending))), $query);
        echo '<p class="tuurio-id-actions">';
        \TuurioId\WordPress\Admin\Html::submit($button ?? Texts::text(UserMessage::RisksConfirm), \true);
        echo '</p></form>';
    }
    /**
     * Writes entries in their two groups, below the sentence that says how many of them need the
     * administrator (ANF-KERN-634).
     *
     * The first group holds the entries with the state of this website ({@see self::ON_THIS_WEBSITE}),
     * the second what to keep in mind before a change. Every entry is shown, with a sentence of what
     * the administrator can do. A group without an entry is left out. Where the state of the website
     * is shown and a check about other plugins has a finding ({@see self::plugin_findings()}), a
     * warning above the groups leads to the list of the other plugins (ANF-WP-211).
     *
     * @param ResidualRisk[]                                                                                                    $entries The entries.
     * @param string                                                                                                            $service The name of the sign-in service.
     * @param array<string, array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null}> $site    How this website stands ({@see self::site()}).
     * @param string[]                                                                                                          $fresh   The identifiers of the entries to mark as new.
     */
    public static function entries(array $entries, string $service, array $site = array(), array $fresh = array()): void
    {
        $here = array();
        $later = array();
        foreach ($entries as $entry) {
            $place = array_search($entry->id, self::ON_THIS_WEBSITE, \true);
            if (\false === $place || !isset($site[$entry->id])) {
                $later[] = $entry;
            } else {
                $here[$place] = $entry;
            }
        }
        ksort($here);
        $attention = count(array_filter($here, static fn(ResidualRisk $entry): bool => self::ATTENTION === $site[$entry->id]['state']));
        echo '<p class="tuurio-id-lead">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_lead($attention)) . '</p>';
        $plugins = array() === $site ? 0 : self::plugin_findings();
        if ($plugins > 0) {
            echo '<div class="notice inline notice-warning tuurio-id-limits-plugins"><p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::diagnosis_plugins_found($plugins)) . ' <a href="' . esc_url(AdminPages::tab(AdminPages::DIAGNOSIS, \TuurioId\WordPress\Admin\DiagnosisScreen::TAB_PLUGINS)) . '">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::diagnosis_tab('plugins')) . '</a></p></div>';
        }
        if (array() !== $here) {
            echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_group('here')) . '</h2><ul class="card tuurio-id-limits-list">';
            foreach ($here as $entry) {
                self::site_entry($entry, $site[$entry->id], $service, in_array($entry->id, $fresh, \true));
            }
            echo '</ul>';
        }
        if (array() !== $later) {
            echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_group('later')) . '</h2><dl class="card tuurio-id-limits-later">';
            foreach ($later as $entry) {
                self::later_entry($entry, $service, in_array($entry->id, $fresh, \true));
            }
            echo '</dl>';
        }
    }
    /**
     * Writes one entry with the state of this website: the state, one line that names it, one sentence
     * of what the administrator can do and, unless it is in order, the button that leads there.
     *
     * @param ResidualRisk                                                                                       $entry   The entry.
     * @param array{state: string, variant: string, names: list<string>, link: array{0: string, 1: string}|null} $fact    What {@see self::site()} says about it.
     * @param string                                                                                             $service The name of the sign-in service.
     * @param bool                                                                                               $fresh   True to mark the entry as new.
     */
    private static function site_entry(ResidualRisk $entry, array $fact, string $service, bool $fresh): void
    {
        $state = $fact['state'];
        $variant = $fact['variant'];
        $names = implode(', ', $fact['names']);
        $link = $fact['link'];
        $icon = match ($state) {
            self::ATTENTION => 'dashicons-warning',
            self::IN_ORDER => 'dashicons-yes-alt',
            default => 'dashicons-info-outline',
        };
        echo '<li class="' . esc_attr('is-' . $state) . '"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span><div class="tuurio-id-limit">';
        echo '<h3><span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_state($state)) . ': </span>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_site($entry->id, $variant, 'title', $service, $names));
        self::badge($fresh);
        echo '</h3><p>' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_site($entry->id, $variant, 'text', $service, $names)) . '</p></div>';
        if (null !== $link && self::IN_ORDER !== $state) {
            $away = str_starts_with($link[0], 'https://') && !str_starts_with($link[0], home_url());
            echo '<a class="button' . (self::ATTENTION === $state ? ' button-primary' : '') . '" href="' . esc_url($link[0]) . '"' . ($away ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc_html($link[1]);
            if ($away) {
                echo ' <span class="screen-reader-text">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::checklist('new_tab', $service)) . '</span><span class="dashicons dashicons-external" aria-hidden="true"></span>';
            }
            echo '</a>';
        }
        echo '</li>';
    }
    /**
     * Writes one entry to keep in mind: the occasion on the left, one sentence on the right.
     *
     * An entry without short sentences of this page is shown with the core's heading and sentences.
     *
     * @param ResidualRisk $entry   The entry.
     * @param string       $service The name of the sign-in service.
     * @param bool         $fresh   True to mark the entry as new.
     */
    private static function later_entry(ResidualRisk $entry, string $service, bool $fresh): void
    {
        $when = \TuurioId\WordPress\Admin\AdminTexts::limits_later($entry->id, 'when', $service);
        $then = \TuurioId\WordPress\Admin\AdminTexts::limits_later($entry->id, 'then', $service);
        if ('' === $when || '' === $then) {
            $risk = null === $entry->risk ? \TuurioId\WordPress\Admin\AdminTexts::host_text((string) $entry->hostRiskKey) : \TuurioId\WordPress\Admin\Html::say($entry->risk, $service);
            $remedy = null === $entry->remedy ? null === $entry->hostRemedyKey ? '' : \TuurioId\WordPress\Admin\AdminTexts::host_text($entry->hostRemedyKey) : \TuurioId\WordPress\Admin\Html::say($entry->remedy, $service);
            $when = null === $entry->title ? $risk : \TuurioId\WordPress\Admin\Html::say($entry->title, $service);
            $then = trim((null === $entry->title ? '' : $risk . ' ') . ('' === $remedy ? \TuurioId\WordPress\Admin\AdminTexts::limits_nothing_to_do() : \TuurioId\WordPress\Admin\AdminTexts::limits_what_to_do($remedy)));
        }
        echo '<dt>' . esc_html($when);
        self::badge($fresh);
        echo '</dt><dd>' . esc_html($then) . '</dd>';
    }
    /**
     * Writes the mark of an entry that waits for its confirmation.
     *
     * @param bool $fresh True to write the mark.
     */
    private static function badge(bool $fresh): void
    {
        if ($fresh) {
            echo ' <span class="tuurio-id-badge">' . esc_html(\TuurioId\WordPress\Admin\AdminTexts::limits_new()) . '</span>';
        }
    }
    // phpcs:enable
}
