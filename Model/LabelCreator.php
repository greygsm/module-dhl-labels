<?php
/**
 * Copyright © All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Greygsm\DhlLabels\Model;

use Greygsm\DhlLabels\Service\DhlApiClient;
use Greygsm\DhlLabels\Service\PayloadBuilder;
use Magento\Sales\Api\Data\OrderInterface;

class LabelCreator
{
    public const string TYPE_ORDER = 'order';
    public const string TYPE_RETURN = 'return';

    /**
     * @param DhlApiClient $apiClient
     * @param PayloadBuilder $payloadBuilder
     */
    public function __construct(
        private readonly DhlApiClient $apiClient,
        private readonly PayloadBuilder $payloadBuilder
    ) {}

    /**
     * Create label by type
     *
     * @param string $type
     * @param OrderInterface|null $order
     * @return array|null
     */
    public function create(string $type, ?OrderInterface $order = null): ?array
    {
        $payload = match ($type) {
            self::TYPE_ORDER => $this->payloadBuilder->buildOrderPayload($order),
            self::TYPE_RETURN => $this->payloadBuilder->buildReturnPayload(),
            default => throw new \InvalidArgumentException("Unsupported label type: $type")
        };

        return $this->apiClient->createLabel($payload);
    }
}
