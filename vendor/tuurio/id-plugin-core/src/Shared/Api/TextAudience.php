<?php

/**
 * The readers of a text a plugin shows or sends.
 *
 * Use cases UC-04 and UC-40. Requirements ANF-KERN-744 (every text states its kind and its readers; a
 * text without one of them is an error) and ANF-KERN-610 (which readers a text has is stated with the
 * text, and decides how the text names the sign-in service).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Shared\Api;

/**
 * Names who reads a text: only accounts with access to the administration, or visitors as well.
 *
 * The two groups read different names for the sign-in service (ANF-KERN-610): an administrator knows
 * the product by its name, a visitor knows the name the tenant gave its sign-in page. The readers are
 * stated with the text because the wording alone does not tell on which page a text appears.
 */
enum TextAudience : string
{
    /**
     * Only accounts with access to the administration read the text: the pages of the plugin there,
     * the diagnosis and its reports, and e-mails that go to these accounts only.
     */
    case Administration = 'administration';
    /**
     * Visitors and accounts without access to the administration read the text: messages of the
     * sign-in, the profile and e-mails to these accounts. A text that both groups read belongs here
     * (ANF-KERN-610).
     */
    case Visitors = 'visitors';
}
