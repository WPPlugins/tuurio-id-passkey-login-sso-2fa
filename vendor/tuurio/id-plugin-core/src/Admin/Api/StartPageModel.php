<?php

/**
 * The page model of the start page: the facts of the diagnostics, arranged for the page.
 *
 * Use cases UC-03 and UC-20. Requirements ANF-KERN-638 (the start page: state, figures, what is open in
 * two blocks, last events) and ANF-KERN-703 (modules with fixed boundaries: the diagnostics find the
 * facts, the administration arranges them for a page).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Admin\Api;

use TuurioId\Core\Diagnostics\Api\StartPage;
/**
 * Reads the facts of the start page and hands them to the binding as {@see StartOverview}.
 *
 * The model reads only: it asks {@see StartPage::overview()}, which checks that the person is an
 * administrator and runs the diagnosis afresh, and arranges the answer. It keeps nothing, so every
 * call shows the state of that moment.
 *
 * Example, on the binding's start page:
 *
 * ```php
 * $overview = $startPageModel->overview($openDecisions);
 * if ($overview !== null && $overview->nothingOpen()) {
 *     echo 'Nothing is open.';
 * }
 * ```
 */
final class StartPageModel
{
    /**
     * Creates the model.
     *
     * @param StartPage $page The start page of the diagnostics, which reads the facts.
     */
    public function __construct(private readonly StartPage $page)
    {
    }
    /**
     * Reads the overview for the person of the current session.
     *
     * @param int          $extensions   The number of other extensions of the system that wait for a
     *                                   decision of an administrator which locks nothing, as the
     *                                   binding counts them; 0 for a binding without.
     * @param list<string> $hostStopping The keys of the binding's sentences whose error stops every
     *                                   sign-in through Tuurio.
     *
     * @return StartOverview|null The overview, or null if the person is no administrator of the
     *                            installation.
     *
     * @throws \RuntimeException If a store fails, or if a further source cannot read its state.
     *
     * @phpstan-impure
     */
    public function overview(int $extensions = 0, array $hostStopping = []): ?\TuurioId\Core\Admin\Api\StartOverview
    {
        $facts = $this->page->overview($extensions, $hostStopping);
        return $facts === null ? null : \TuurioId\Core\Admin\Api\StartOverview::of($facts);
    }
}
