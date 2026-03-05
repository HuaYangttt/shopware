<?php declare(strict_types=1);

namespace Shopware\Core\Framework\DataAbstractionLayer\Field\Flag;

use Shopware\Core\Framework\Log\Package;

#[Package('framework')]
abstract class Flag
{
    /**
     * Returns a readable name for the flag
     *
     * @return \Generator<string, bool|string|float|list<string>|array<string, string|null>>
     */
    abstract public function parse(): \Generator;
}
