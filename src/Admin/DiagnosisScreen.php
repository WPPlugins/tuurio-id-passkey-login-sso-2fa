<?php

/**
 * The diagnosis with the test sign-in, the test e-mail, the checks of WordPress and the reports.
 *
 * Use cases UC-03 and UC-07, UC-40. Requirements ANF-KERN-621 (the page begins with the sentence of its
 * purpose; an overall state in one sentence with the number of checks per result; per check a state
 * and one sentence, with measured values, time and source; errors, hints and checks that could not
 * run stand first and open, checks in order may be folded; only administrators of the installation;
 * the test e-mail to the signed-in administrator), ANF-WP-211 (no tab for other plugins: one line
 * with their number and the way to the page "Other plugins"), ANF-KERN-622 (the test sign-in from a form `POST`
 * with a protection value), ANF-KERN-624 (the report for the support without secrets and persons,
 * with the checks of WordPress), ANF-KERN-625 (the audit report), ANF-KERN-626 (the overview for a
 * handover), ANF-KERN-703 (the sentences about WordPress are the binding's), ANF-WP-106, ANF-WP-413
 * and ANF-WP-414 (times in UTC).
 *
 * @package TuurioId\WordPress
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\WordPress\Admin;

defined('ABSPATH') || exit;
use TuurioIdVendor\Psr\Http\Message\ServerRequestInterface;
use TuurioId\Core\Diagnostics\Api\DiagnosisReport;
use TuurioId\Core\Diagnostics\Api\DiagnosisResult;
use TuurioId\Core\Diagnostics\Api\DiagnosisStatus;
use TuurioId\Core\Diagnostics\Api\TestSignInResult;
use TuurioId\Core\Protection\Api\FormToken;
use TuurioId\Core\Shared\Api\UserMessage;
use TuurioId\WordPress\AdminPages;
use TuurioId\WordPress\Checks\CallbackOwners;
use TuurioId\WordPress\CoreServices;
use TuurioId\WordPress\HostDiagnosisTexts;
use TuurioId\WordPress\OtherPlugins\Decisions;
use TuurioId\WordPress\OtherPlugins\Detection;
use TuurioId\WordPress\OtherPlugins\EntryVersionsCheck;
use TuurioId\WordPress\OtherPlugins\KnownPlugins;
use TuurioId\WordPress\Request;
use TuurioId\WordPress\Texts;
use TuurioId\WordPress\Wording;
/**
 * Runs the core's diagnosis when the page opens and shows its report.
 *
 * The page has no tabs. The checks about other plugins stand on the page "Other plugins"
 * ({@see OtherPluginsScreen}); here one line says how many plugins were recognised, how many wait for
 * a decision and how the worst of their checks stands, and leads there; those results count in the
 * overall state all the same. The diagnosis changes no data; opening the page again runs it again
 * ("Check again"). Its results hold the checks of WordPress after the core's own ({@see \TuurioId\WordPress\HostDiagnosis}); a
 * result of the core carries the core's sentence, a result of WordPress the key of the binding's
 * sentence, which {@see HostDiagnosisTexts} translates, one line per finding. The test sign-in, the
 * test e-mail and the downloads are forms with a protection value the binding issued
 * ({@see Forms::issue()}); their outcome comes back as a message or as the stored result of the test
 * sign-in.
 */
final class DiagnosisScreen implements \TuurioId\WordPress\Admin\Screen
{
    // phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- The properties of the core's objects keep the core's names.
    use \TuurioId\WordPress\Admin\Loads;
    /**
     * The page's slug.
     */
    public const PAGE = AdminPages::DIAGNOSIS;
    /**
     * The key of the tab of the other plugins that this page had before it had no tabs; an address with
     * it leads to the page "Other plugins" ({@see self::moved_address()}).
     */
    public const MOVED_TAB = 'plugins';
    /**
     * The checks about other plugins, which stand on the page "Other plugins": what other plugins do to
     * signing in (ANF-WP-204, ANF-WP-207, ANF-WP-210, ANF-WP-211, ANF-WP-213, ANF-WP-214). Every other
     * check stands on this page.
     */
    public const PLUGIN_CHECKS = array('WP-202', 'WP-501', 'WP-204', 'WP-207', 'WP-210', 'WP-210-SECOND', 'WP-210-NOT-ASKED', 'WP-402', 'WP-211', 'WP-502-SHOP', 'WP-211-UNKNOWN', 'WP-211-REGISTRATIONS', 'WP-211-MARKS', 'WP-213-OVERRIDDEN', 'WP-214-SESSIONS-PAST');
    /**
     * Tells whether a check belongs to the module "Other plugins" and stands on its page, never among the
     * checks of the diagnosis (ANF-WP-211): one of {@see self::PLUGIN_CHECKS} or a check of the version of
     * another plugin ({@see EntryVersionsCheck::ID_PREFIX}).
     *
     * @param string $check The identifier of the check.
     *
     * @return bool True for a check about other plugins.
     */
    public static function is_plugin_check(string $check): bool
    {
        return in_array($check, self::PLUGIN_CHECKS, \true) || str_starts_with($check, EntryVersionsCheck::ID_PREFIX);
    }
    /**
     * The state of a line whose check found an error; its sign is red ({@see self::card()}).
     */
    public const ERROR = 'error';
    /**
     * The forms of the page that carry a protection value of the binding.
     */
    private const FORMS = array('test_sign_in', 'test_mail', 'download_support', 'download_audit', 'download_handover');
    /**
     * The messages the page's forms send back.
     */
    private const MESSAGES = array(UserMessage::DiagnosisTestMailSent, UserMessage::DiagnosisTestMailFailed, UserMessage::DiagnosisCheckFailed, UserMessage::SetupExpired);
    /**
     * Creates the page.
     *
     * @param DiagnosisReport|null     $report   The report, or null for an account that is no
     *                                           administrator of the installation.
     * @param TestSignInResult|null    $test     The last test sign-in of this administrator.
     * @param array<string, FormToken> $tokens   The protection values of the forms, by form.
     * @param string                   $service  The name of the sign-in service.
     * @param UserMessage|null         $message  The message of the previous form.
     */
    private function __construct(private readonly ?DiagnosisReport $report, private readonly ?TestSignInResult $test, private readonly array $tokens, private readonly string $service, private readonly ?UserMessage $message)
    {
    }
    /**
     * Returns the address that took the place of a tab this page had before.
     *
     * @param string $tab The tab of the address, or an empty string.
     *
     * @return string|null The address of the page "Other plugins" for the earlier tab of the other
     *                     plugins, null for any other tab (ANF-WP-211 (s)).
     */
    public static function moved_address(string $tab): ?string
    {
        return self::MOVED_TAB === $tab ? AdminPages::url(AdminPages::OTHER_PLUGINS) : null;
    }
    /**
     * Prepares the page and sends its headers, or leads an earlier address to its new place; hooked
     * last into the page's load hook ({@see AdminPages::LOAD_PRIORITY}).
     */
    public static function load(): void
    {
        $moved = self::moved_address(\TuurioId\WordPress\Admin\Html::requested(AdminPages::TAB_PARAMETER));
        if (null !== $moved && wp_safe_redirect($moved)) {
            exit;
        }
        self::$current = self::prepare(CoreServices::instance(), Request::from_globals(AdminPages::url(self::PAGE)));
        AdminPages::send_headers(self::$current->set_cookies());
    }
    /**
     * {@inheritDoc}
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function prepare(CoreServices $core, ServerRequestInterface $request): \TuurioId\WordPress\Admin\Screen
    {
        return self::run($core, $request, \TuurioId\WordPress\Admin\Html::requested_message(self::MESSAGES));
    }
    /**
     * Runs the diagnosis and issues the forms' protection values.
     *
     * @param CoreServices           $core    The core's services.
     * @param ServerRequestInterface $request The request of the page.
     * @param UserMessage|null       $message The message of the previous form.
     *
     * @return self The page.
     *
     * @throws \RuntimeException If the plugin's stores fail.
     */
    public static function run(CoreServices $core, ServerRequestInterface $request, ?UserMessage $message): self
    {
        $report = $core->diagnosis->run();
        if (null === $report) {
            return new self(null, null, array(), \TuurioId\WordPress\Admin\Html::service(), null);
        }
        $tokens = array();
        foreach (self::FORMS as $form) {
            $token = \TuurioId\WordPress\Admin\Forms::issue($core, $request, $form);
            if (null !== $token) {
                $tokens[$form] = $token;
                $request = \TuurioId\WordPress\Admin\Html::same_browser($request, array($token->bindingCookie));
            }
        }
        return new self($report, $core->test_sign_in->result(), $tokens, \TuurioId\WordPress\Admin\Html::service(), $message);
    }
    /**
     * Writes one result as a line of the list: the state as a round sign, the name of the check, its
     * sentence and the fold with the measured values.
     *
     * The diagnosis and the page "Other plugins" write their results through this method, so that they
     * look the same (ANF-KERN-621). The state is also said in words to a screen reader; the sign alone is hidden from
     * it.
     *
     * @param DiagnosisResult $result  The result.
     * @param string[]        $names   The names of the plugins ({@see self::plugin_names()}).
     * @param string          $service The name of the sign-in service.
     */
    public static function card(DiagnosisResult $result, array $names, string $service): void
    {
        [$state, $icon] = match ($result->status) {
            DiagnosisStatus::Ok => array(\TuurioId\WordPress\Admin\LimitsScreen::IN_ORDER, 'dashicons-yes-alt'),
            DiagnosisStatus::NotChecked => $result->urgent() ? array('urgent', 'dashicons-clock') : array(\TuurioId\WordPress\Admin\LimitsScreen::TO_CHECK, 'dashicons-info-outline'),
            DiagnosisStatus::Hint => $result->urgent() ? array('urgent', 'dashicons-warning') : array(\TuurioId\WordPress\Admin\LimitsScreen::ATTENTION, 'dashicons-info-outline'),
            DiagnosisStatus::Error => array(self::ERROR, 'dashicons-dismiss'),
        };
        echo '<li class="' . esc_attr('is-' . $state) . '"><span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span><div class="tuurio-id-limit">';
        if ('urgent' === $state) {
            echo '<strong>' . esc_html(\TuurioId\WordPress\Admin\LimitsTexts::limits_state(\TuurioId\WordPress\Admin\LimitsScreen::ATTENTION)) . '</strong>';
        }
        echo '<h3><span class="screen-reader-text">' . esc_html(self::status($result->status)) . ': </span>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::check_title($result->check, $service)) . '</h3>';
        foreach (self::lines($result, $service) as $line) {
            echo '<p>';
            self::print_line($line, $names);
            echo '</p>';
        }
        self::details($result);
        echo '</div></li>';
    }
    /**
     * Returns the names of the other plugins the report can name, the longest first.
     *
     * These are the active plugins of the list of known plugins, under the name their own file
     * states, and the plugins outside that list the report found on the sign-in hooks (ANF-WP-211).
     * The longest name stands first, so that a name that contains another is found whole.
     *
     * @param DiagnosisReport $report The report.
     *
     * @return list<string> The names, not escaped.
     */
    public static function plugin_names(DiagnosisReport $report): array
    {
        $owners = new CallbackOwners(WP_PLUGIN_DIR, WPMU_PLUGIN_DIR);
        $names = array();
        foreach (KnownPlugins::active() as $slug => $file) {
            $names[] = $owners->name_of_file($file, KnownPlugins::PLUGINS[$slug]['name']);
        }
        foreach ($report->results as $result) {
            $folders = 'WP-211-UNKNOWN' === $result->check ? $result->details['plugins'] ?? array() : array();
            foreach (is_array($folders) ? $folders : array() as $folder) {
                $names[] = $owners->name((string) $folder);
            }
        }
        $names = array_values(array_unique(array_filter($names, static fn(string $name): bool => '' !== $name)));
        usort($names, static fn(string $one, string $other): int => strlen($other) <=> strlen($one));
        return $names;
    }
    /**
     * Writes one line of a finding; the first plugin it names stands out and leads to the plugins of
     * WordPress, searched for that name, where the plugin can be looked at and switched off.
     *
     * The line is plain text and is escaped here, part by part (ANF-KERN-433); a line that names no
     * plugin is written as it is.
     *
     * @param string   $line  The line, not escaped.
     * @param string[] $names The names of the plugins ({@see self::plugin_names()}).
     */
    private static function print_line(string $line, array $names): void
    {
        foreach ($names as $name) {
            $at = strpos($line, $name);
            if (\false === $at) {
                continue;
            }
            echo esc_html(substr($line, 0, $at)) . '<strong class="tuurio-id-plugin-name"><a href="' . esc_url(self_admin_url('plugins.php?s=' . rawurlencode($name))) . '">' . esc_html($name) . '</a></strong>' . esc_html(substr($line, $at + strlen($name)));
            return;
        }
        echo esc_html($line);
    }
    /**
     * Writes the fold with the measured values of a result, the time of the check and its source.
     *
     * @param DiagnosisResult $result The result.
     */
    private static function details(DiagnosisResult $result): void
    {
        echo '<details><summary>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::details()) . '</summary><ul>';
        foreach ($result->details as $name => $value) {
            echo '<li><code>' . esc_html((string) $name) . '</code>: ' . esc_html(is_array($value) ? implode(', ', $value) : (string) $value) . '</li>';
        }
        echo '<li>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::checked_at(\TuurioId\WordPress\Admin\Html::utc($result->checkedAt))) . '</li><li>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::source($result->source)) . '</li></ul></details>';
    }
    /**
     * Returns the sentence of a result, one line per finding.
     *
     * @param DiagnosisResult $result  The result.
     * @param string          $service The name of the sign-in service.
     *
     * @return list<string> The lines, not escaped: the core's sentence, or the binding's sentence of a
     *                      check of WordPress ({@see HostDiagnosisTexts::lines()}).
     */
    public static function lines(DiagnosisResult $result, string $service): array
    {
        if (null !== $result->message) {
            return array(\TuurioId\WordPress\Admin\Html::say($result->message, $service, $result->values));
        }
        return HostDiagnosisTexts::lines((string) $result->hostMessageKey, $result->parameters());
    }
    /**
     * {@inheritDoc}
     */
    public function set_cookies(): array
    {
        return \TuurioId\WordPress\Admin\Html::cookies(array_values(array_map(static fn(FormToken $token): string => $token->bindingCookie, $this->tokens)));
    }
    /**
     * {@inheritDoc}
     */
    public function render(): void
    {
        echo '<div class="wrap tuurio-id-diagnosis">';
        \TuurioId\WordPress\Admin\Html::head(Wording::text(UserMessage::DiagnosisTitle));
        $report = $this->report;
        if (null === $report) {
            \TuurioId\WordPress\Admin\Html::notice('error', Texts::text(UserMessage::OwnLinkNotAllowed));
            echo '</div>';
            return;
        }
        if (null !== $this->message) {
            $ok = UserMessage::DiagnosisTestMailSent === $this->message;
            \TuurioId\WordPress\Admin\Html::notice($ok ? 'success' : 'error', \TuurioId\WordPress\Admin\Html::say($this->message, $this->service), !$ok);
        }
        echo '<p class="tuurio-id-purpose">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::diagnosis_page('purpose')) . '</p>';
        $overall = $report->overall();
        $urgent = array_filter($report->results, static fn(DiagnosisResult $result): bool => $result->urgent());
        // The numbers count the checks this page lists; those about other plugins stand on their page
        // and count only in the overall state (ANF-WP-211, ANF-KERN-621).
        $shown = array_values(array_filter($report->results, static fn(DiagnosisResult $result): bool => !self::is_plugin_check($result->check)));
        $count = array_count_values(array_map(static fn(DiagnosisResult $result): string => $result->status->value, array_filter($shown, static fn(DiagnosisResult $result): bool => !$result->notSwitchedOn)));
        echo '<div class="notice inline notice-' . esc_attr(self::notice_type($overall, array() !== $urgent)) . '"><p>';
        if (DiagnosisStatus::Error !== $overall && array() !== $urgent) {
            echo '<strong>' . esc_html(\TuurioId\WordPress\Admin\LimitsTexts::limits_state(\TuurioId\WordPress\Admin\LimitsScreen::ATTENTION)) . '</strong> · ';
        }
        echo esc_html(\TuurioId\WordPress\Admin\CheckTexts::diagnosis_overall(self::status($overall), $count[DiagnosisStatus::Error->value] ?? 0, $count[DiagnosisStatus::Hint->value] ?? 0, $count[DiagnosisStatus::NotChecked->value] ?? 0, $count[DiagnosisStatus::Ok->value] ?? 0)) . '</p></div>';
        echo '<p class="description">' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::checked_at(\TuurioId\WordPress\Admin\Html::utc($report->ranAt))) . '</p>';
        $this->plugins_line($report);
        $this->results($shown);
        $this->test_sign_in();
        $this->actions();
        echo '</div>';
    }
    /**
     * Writes the line about the other plugins: how many were recognised, how many wait for a decision,
     * how the worst of their checks stands, and the way to the page "Other plugins" (ANF-WP-211).
     *
     * The worst result counts in the overall state of the page and in the state of the start page
     * (ANF-KERN-621, ANF-KERN-638); the checks themselves stand on the page "Other plugins".
     *
     * @param DiagnosisReport $report The report.
     */
    private function plugins_line(DiagnosisReport $report): void
    {
        $worst = DiagnosisStatus::Ok;
        $urgent = \false;
        foreach ($report->results as $result) {
            if (!self::is_plugin_check($result->check)) {
                continue;
            }
            $urgent = $urgent || $result->urgent();
            if ($result->status->weight() > $worst->weight()) {
                $worst = $result->status;
            }
        }
        echo '<div class="notice inline notice-' . esc_attr(self::notice_type($worst, $urgent)) . ' tuurio-id-diagnosis-plugins"><p>';
        if (DiagnosisStatus::Error !== $worst && $urgent) {
            echo '<strong>' . esc_html(\TuurioId\WordPress\Admin\LimitsTexts::limits_state(\TuurioId\WordPress\Admin\LimitsScreen::ATTENTION)) . '</strong> · ';
        }
        echo esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::diagnosis_page('plugins_line', (string) count(Detection::found()), (string) count(Decisions::open()), self::status($worst))) . ' <a href="' . esc_url(AdminPages::url(AdminPages::OTHER_PLUGINS)) . '">' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::other_plugins_title()) . '</a></p></div>';
    }
    /**
     * Writes the results of the checks, the core's and those of WordPress, in the card and the list the
     * page "Other plugins" uses ({@see self::card()}).
     *
     * Errors, then hints, then checks that could not run stand first and open, in this order; checks in
     * order are summarised with their number and fold open (ANF-KERN-621). A check that could not run is
     * never listed among those in order. A sentence of several lines, a check of WordPress that names
     * several plugins, has a line per plugin.
     *
     * @param DiagnosisResult[] $results The results.
     */
    private function results(array $results): void
    {
        $names = null === $this->report ? array() : self::plugin_names($this->report);
        $open = array();
        foreach (array(DiagnosisStatus::Error, DiagnosisStatus::Hint, DiagnosisStatus::NotChecked) as $status) {
            foreach ($results as $result) {
                if ($status === $result->status && $result->open()) {
                    $open[] = $result;
                }
            }
        }
        $fine = array_values(array_filter($results, static fn(DiagnosisResult $result): bool => DiagnosisStatus::Ok === $result->status));
        echo '<div class="card">';
        if (array() !== $open) {
            echo '<ul class="tuurio-id-limits-list tuurio-id-plugin-list tuurio-id-results">';
            foreach ($open as $result) {
                self::card($result, $names, $this->service);
            }
            echo '</ul>';
        }
        if (array() !== $fine) {
            echo '<details class="tuurio-id-checks-ok"><summary>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::diagnosis_ok(count($fine))) . '</summary><ul class="tuurio-id-limits-list tuurio-id-plugin-list tuurio-id-results">';
            foreach ($fine as $result) {
                self::card($result, $names, $this->service);
            }
            echo '</ul></details>';
        }
        // A check that runs only when the operator switches it on, and is not, stands apart with its
        // reason: neither among what is open nor among what is in order (ANF-KERN-746 (f)).
        $off = array_values(array_filter($results, static fn(DiagnosisResult $result): bool => $result->notSwitchedOn));
        if (array() !== $off) {
            echo '<details class="tuurio-id-checks-off"><summary>' . esc_html(\TuurioId\WordPress\Admin\DiagnosisTexts::diagnosis_off(count($off))) . '</summary><ul class="tuurio-id-limits-list tuurio-id-plugin-list tuurio-id-results">';
            foreach ($off as $result) {
                self::card($result, $names, $this->service);
            }
            echo '</ul></details>';
        }
        echo '</div>';
    }
    /**
     * Writes the result of the last test sign-in, step by step (D10).
     */
    private function test_sign_in(): void
    {
        echo '<h2>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::test_sign_in()) . '</h2>';
        $test = $this->test;
        if (null === $test) {
            echo '<p>' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::test_sign_in_none($this->service)) . '</p>';
            return;
        }
        $result = $test->asDiagnosis();
        echo '<p><strong>' . esc_html(implode(' ', self::lines($result, $this->service))) . '</strong> ' . esc_html(\TuurioId\WordPress\Admin\CheckTexts::checked_at(\TuurioId\WordPress\Admin\Html::utc($test->at))) . '</p><ol class="tuurio-id-check-lines">';
        foreach ($test->steps() as $step) {
            echo '<li>';
            self::print_status_cell($step[1]);
            echo ' · ' . esc_html(\TuurioId\WordPress\Admin\Html::say($step[0], $this->service)) . '</li>';
        }
        echo '</ol>';
    }
    /**
     * Writes the buttons: check again, test sign-in, test e-mail and the downloads.
     *
     * The box "Help" of the start page leads here to the report for support, by the anchor
     * {@see StartScreen::DOWNLOADS_ANCHOR} (ANF-KERN-638 (e), ANF-KERN-624).
     */
    private function actions(): void
    {
        echo '<div class="tuurio-id-actions tuurio-id-buttons" id="' . esc_attr(\TuurioId\WordPress\Admin\StartScreen::DOWNLOADS_ANCHOR) . '">';
        echo '<a class="button" href="' . esc_url(AdminPages::url(self::PAGE)) . '">' . esc_html(Texts::text(UserMessage::CheckAgain)) . '</a> ';
        $labels = array('test_sign_in' => \TuurioId\WordPress\Admin\CheckTexts::test_sign_in(), 'test_mail' => \TuurioId\WordPress\Admin\CheckTexts::test_mail(), 'download_support' => \TuurioId\WordPress\Admin\CheckTexts::download_support(), 'download_audit' => \TuurioId\WordPress\Admin\CheckTexts::download_audit(), 'download_handover' => \TuurioId\WordPress\Admin\CheckTexts::download_handover());
        foreach ($labels as $form => $label) {
            if (isset($this->tokens[$form])) {
                \TuurioId\WordPress\Admin\Html::form($form, $this->tokens[$form]);
                \TuurioId\WordPress\Admin\Html::submit($label, 'test_sign_in' === $form);
                echo '</form>';
            }
        }
        echo '</div>';
    }
    /**
     * Returns the name of a state.
     *
     * @param DiagnosisStatus $status The state.
     *
     * @return string `OK`, `Notice`, `Error` or `Not checked`, translated.
     */
    public static function status(DiagnosisStatus $status): string
    {
        return Texts::text(match ($status) {
            DiagnosisStatus::Ok => UserMessage::StatusOk,
            DiagnosisStatus::Hint => UserMessage::StatusNotice,
            DiagnosisStatus::Error => UserMessage::StatusError,
            DiagnosisStatus::NotChecked => UserMessage::StatusNotChecked,
        });
    }
    /**
     * Writes the cell of a state: a Dashicon hidden from assistive technology and the state's name.
     *
     * It writes instead of returning markup, so that every value is escaped at the point of output
     * (ANF-KERN-433) and no caller has to print markup it did not escape itself.
     *
     * @param DiagnosisStatus $status The state.
     */
    private static function print_status_cell(DiagnosisStatus $status): void
    {
        $icon = match ($status) {
            DiagnosisStatus::Ok => 'dashicons-yes-alt',
            DiagnosisStatus::Hint => 'dashicons-info-outline',
            DiagnosisStatus::Error => 'dashicons-dismiss',
            DiagnosisStatus::NotChecked => 'dashicons-minus',
        };
        echo '<span class="dashicons ' . esc_attr($icon) . '" aria-hidden="true"></span> ' . esc_html(self::status($status));
    }
    /**
     * Returns the class of the notice of the overall state.
     *
     * @param DiagnosisStatus $status The state.
     * @param bool            $urgent Whether a finding needs attention now.
     *
     * @return string `success`, `warning`, `error` or `info`.
     */
    private static function notice_type(DiagnosisStatus $status, bool $urgent): string
    {
        return match ($status) {
            DiagnosisStatus::Ok => 'success',
            DiagnosisStatus::Error => 'error',
            DiagnosisStatus::Hint, DiagnosisStatus::NotChecked => $urgent ? 'warning' : 'info',
        };
    }
    // phpcs:enable
}
