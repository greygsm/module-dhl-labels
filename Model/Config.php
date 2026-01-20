<?php
declare(strict_types=1);

namespace Greygsm\DhlLabels\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\ScopeInterface;

class Config implements ArgumentInterface
{
    private const string XML_PATH_ENABLE_MODULE = 'dhl_labels/general/enable_module';
    private const string XML_PATH_SANDBOX_MODE = 'dhl_labels/general/sandbox_mode';

    private const string XML_PATH_SANDBOX_API_BASE_URL = 'dhl_labels/sandbox_credentials/sandbox_api_base_url';
    private const string XML_PATH_SANDBOX_API_USER = 'dhl_labels/sandbox_credentials/sandbox_api_user';
    private const string XML_PATH_SANDBOX_API_PASSWORD = 'dhl_labels/sandbox_credentials/sandbox_api_password';
    private const string XML_PATH_SANDBOX_CLIENT_ID = 'dhl_labels/sandbox_credentials/sandbox_client_id';
    private const string XML_PATH_SANDBOX_CLIENT_SECRET = 'dhl_labels/sandbox_credentials/sandbox_client_secret';

    private const string XML_PATH_PRODUCTION_API_BASE_URL = 'dhl_labels/production_credentials/production_api_base_url';
    private const string XML_PATH_PRODUCTION_API_USER = 'dhl_labels/production_credentials/production_api_user';
    private const string XML_PATH_PRODUCTION_API_PASSWORD = 'dhl_labels/production_credentials/production_api_password';
    private const string XML_PATH_PRODUCTION_CLIENT_ID = 'dhl_labels/production_credentials/production_client_id';
    private const string XML_PATH_PRODUCTION_CLIENT_SECRET = 'dhl_labels/production_credentials/production_client_secret';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {}

    /**
     * Check if the DHL Labels module is enabled.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLE_MODULE, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Check if sandbox mode is enabled.
     *
     * @return bool
     */
    public function isSandboxMode(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SANDBOX_MODE, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Get the API base URL depending on the environment mode.
     *
     * @return string
     */
    public function getApiBaseUrl(): string
    {
        return $this->getValue(
            $this->isSandboxMode() ? self::XML_PATH_SANDBOX_API_BASE_URL : self::XML_PATH_PRODUCTION_API_BASE_URL
        );
    }

    /**
     * Get the API user depending on the environment mode.
     *
     * @return string
     */
    public function getApiUser(): string
    {
        return $this->getValue(
            $this->isSandboxMode() ? self::XML_PATH_SANDBOX_API_USER : self::XML_PATH_PRODUCTION_API_USER
        );
    }

    /**
     * Get the API password depending on the environment mode.
     *
     * @return string
     */
    public function getApiPassword(): string
    {
        return $this->getValue(
            $this->isSandboxMode() ? self::XML_PATH_SANDBOX_API_PASSWORD : self::XML_PATH_PRODUCTION_API_PASSWORD
        );
    }

    /**
     * Get the API client ID depending on the environment mode.
     *
     * @return string
     */
    public function getClientId(): string
    {
        return $this->getValue(
            $this->isSandboxMode() ? self::XML_PATH_SANDBOX_CLIENT_ID : self::XML_PATH_PRODUCTION_CLIENT_ID
        );
    }

    /**
     * Get the API client Secret depending on the environment mode.
     *
     * @return string
     */
    public function getClientSecret(): string
    {
        return $this->getValue(
            $this->isSandboxMode() ? self::XML_PATH_SANDBOX_CLIENT_SECRET : self::XML_PATH_PRODUCTION_CLIENT_SECRET
        );
    }

    /**
     * Get config value by path.
     *
     * @param string $path
     * @return string
     */
    private function getValue(string $path): string
    {
        return (string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE);
    }
}
