<?php

declare(strict_types=1);

namespace Greygsm\DhlLabels\Service;

use GuzzleHttp\ClientFactory;
use Greygsm\DhlLabels\Model\Config;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;
use GuzzleHttp\Exception\GuzzleException;

class DhlApiClient
{
    private const string TOKEN_ENDPOINT = '/parcel/de/account/auth/ropc/v1/token';
    private const string ORDER_ENDPOINT = '/parcel/de/shipping/returns/v1/orders';

    /**
     * @param Config $config
     * @param ClientFactory $httpClientFactory
     * @param LoggerInterface $logger
     * @param SerializerInterface $serializer
     */
    public function __construct(
        private readonly Config $config,
        private readonly ClientFactory $httpClientFactory,
        private readonly LoggerInterface $logger,
        private readonly SerializerInterface $serializer
    ) {}

    /**
     * Authenticate and return token string.
     *
     * @return string|null
     */
    public function getAccessToken(): ?string
    {
        $client = $this->httpClientFactory->create();

        $url = rtrim($this->config->getApiBaseUrl(), '/') . self::TOKEN_ENDPOINT;

        try {
            $response = $client->request('POST', $url, [
                'form_params' => [
                    'grant_type' => 'password',
                    'client_id' => $this->config->getClientId(),
                    'client_secret' => $this->config->getClientSecret(),
                    'username' => $this->config->getApiUser(),
                    'password' => $this->config->getApiPassword(),
                ],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Accept' => '*/*',
                ]
            ]);

            $body = $response->getBody()->getContents();
            $data = $this->serializer->unserialize($body);

            return $data['access_token'] ?? null;
        } catch (GuzzleException $e) {
            $this->logger->error('[DHL API] Token Error: ' . $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->critical('[DHL API] Token Unexpected Error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Send return label creation request.
     *
     * @param array $payload
     * @return array|null
     */
    public function createLabel(array $payload): ?array
    {
        $client = $this->httpClientFactory->create();

        $token = $this->getAccessToken();

        if (!$token) {
            return null;
        }

        $url = rtrim($this->config->getApiBaseUrl(), '/') . self::ORDER_ENDPOINT . '?labelType=BOTH';

        try {
            $response = $client->request('POST', $url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                ],
                'body' => $this->serializer->serialize($payload),
            ]);

            $body = $response->getBody()->getContents();
            return $this->serializer->unserialize($body);

        } catch (GuzzleException $e) {
            $this->logger->error('[DHL API] CreateLabel Error: ' . $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->critical('[DHL API] CreateLabel Unexpected Error: ' . $e->getMessage());
        }

        return null;
    }
}
