<?php

/**
 * One area of the installation with its website addresses, as the system binding reports it.
 *
 * Use cases UC-01, UC-03 and UC-12. Requirements ANF-KERN-138 (1) (a list of website addresses, one or
 * more per area, to which the duties towards Tuurio, the return and the diagnosis refer), ANF-KERN-602
 * (the addresses registered at Tuurio) and ANF-KERN-621 D11 (the registered addresses match today's).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Binding\Api;

use TuurioId\Core\Shared\Api\InvalidInput;
use TuurioId\Core\Shared\Api\SiteAddress;
/**
 * Names an area and every address under which it is reached.
 *
 * An installation without areas has exactly one; areas that share a host differ in the path of their
 * base address. Several addresses of one area are for example one domain per language.
 */
final class SiteArea
{
    /**
     * Creates the area after checking it.
     *
     * @param string            $area      The area's identifier; the binding keeps it stable.
     * @param string            $name      The name the host shows for the area.
     * @param list<SiteAddress> $addresses Every address of the area, the main one first; at least one.
     *
     * @throws InvalidInput If the identifier is empty or no address is given.
     */
    public function __construct(public readonly string $area, public readonly string $name, public readonly array $addresses)
    {
        if ($area === '' || $addresses === []) {
            throw new InvalidInput('An area needs an identifier and at least one address');
        }
    }
}
