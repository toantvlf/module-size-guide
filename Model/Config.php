<?php
declare(strict_types=1);

namespace TVTCommerce\SizeGuide\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads etc/adminhtml/system.xml's single Enable field. Website scope, per the spec — a
 * merchant running multiple websites off one Magento instance can turn Size Guide off for one
 * website without affecting the others.
 */
class Config
{
    private const XML_PATH_ENABLED = 'tvtcommerce_sizeguide/general/enabled';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_WEBSITE);
    }
}
