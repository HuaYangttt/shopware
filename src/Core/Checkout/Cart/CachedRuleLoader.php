<?php declare(strict_types=1);

namespace Shopware\Core\Checkout\Cart;

use Shopware\Core\Content\Rule\RuleCollection;
use Shopware\Core\Framework\Api\Context\SalesChannelApiSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Log\Package;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * @final Depend on the AbstractRuleLoader which is the definition of public API for this scope
 */
#[Package('checkout')]
class CachedRuleLoader extends AbstractRuleLoader
{
    final public const CACHE_KEY = 'cart_rules';
    final public const CACHE_IDS_KEY = 'cart_rule_ids_';

    /**
     * @internal
     */
    public function __construct(
        private readonly AbstractRuleLoader $decorated,
        private readonly CacheInterface $cache
    ) {
    }

    public function getDecorated(): AbstractRuleLoader
    {
        return $this->decorated;
    }

    public function load(Context $context /* int $type = 0 */): RuleCollection
    {
        $key = self::CACHE_KEY;
        $type = 0;

        if (\func_num_args() >= 2) {
            $type = \func_get_arg(1);
            $source = $context->getSource();

            $key .= '_' . $type;
            if ($source instanceof SalesChannelApiSource) {
                $key .= '_' . $source->getSalesChannelId();
            }
        }

        // @phpstan-ignore-next-line arguments.count
        return $this->cache->get($key, fn (): RuleCollection => $this->decorated->load($context, $type));
    }

    public function loadIds(Context $context, int $type = 0): array
    {
        $source = $context->getSource();

        $key = self::CACHE_IDS_KEY . $type;
        if ($source instanceof SalesChannelApiSource) {
            $key .= '_' . $source->getSalesChannelId();
        }

        return $this->cache->get($key, fn (): array => $this->decorated->loadIds($context, $type));
    }
}
