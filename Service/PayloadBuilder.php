<?php
/**
 * Copyright © All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Greygsm\DhlLabels\Service;

use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderInterface;

class PayloadBuilder
{
    /**
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerSession $customerSession
     */
    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly CustomerSession $customerSession
    ) {}

    /**
     * Build order-based payload for DHL API
     *
     * @param OrderInterface $order
     * @return array
     */
    public function buildOrderPayload(OrderInterface $order): array
    {
        $shippingAddress = $order->getShippingAddress();
        $street = $shippingAddress->getStreetLine(1);

        return [
            'receiverId' => 'deu',
            'customerReference' => $order->getIncrementId(),
            'shipmentReference' => $order->getEntityId(),
            'shipper' => [
                'name1' => $shippingAddress->getFirstname() . ' ' . $shippingAddress->getLastname(),
                'name2' => $shippingAddress->getFirstname() . ' ' . $shippingAddress->getLastname(),
                'name3' => $shippingAddress->getFirstname() . ' ' . $shippingAddress->getLastname(),
                'addressStreet' => $this->extractStreetName($street),
                'addressHouse' => $this->extractHouseNumber($street),
                'city' => $shippingAddress->getCity(),
                'email' => $shippingAddress->getEmail() ?? $order->getCustomerEmail(),
                'phone' => $shippingAddress->getTelephone(),
                'postalCode' => $shippingAddress->getPostcode(),
                'state' => $shippingAddress->getRegionCode() ?? ''
            ],
            'itemWeight' => [
                'uom' => 'g',
                'value' => $this->getOrderWeightInKg($order)
            ],
            'itemValue' => [
                'currency' => $order->getOrderCurrencyCode() ?? 'EUR',
                'value' => (int) $order->getGrandTotal()
            ]
        ];
    }

    /**
     * Build return-only payload with receiverId and store config shipper address
     *
     * @return array
     */
    public function buildReturnPayload(): array
    {
        $customerId = $this->customerSession->getCustomerId();

        try {
            $customer = $this->customerRepository->getById($customerId);
        } catch (NoSuchEntityException|LocalizedException $e) {
            return [];
        }

        $address = $this->findCustomerDefaultShipping($customer);

        $name = 'Default Name';
        if($address?->getFirstname() || $address?->getLastname()) {
            $name = $address->getFirstname() . ' ' . $address->getLastname();
        }
        $street = $address?->getStreet()[0] ?? 'Unknown Street';

        return [
            'receiverId' => 'deu',
            'shipper' => [
                'name1' => $name,
                'addressStreet' => $this->extractStreetName($street),
                'addressHouse' => $this->extractHouseNumber($street),
                'postalCode' => $address?->getPostcode() ?? '00000',
                'city' => $address?->getCity() ?? 'Unknown City',
            ]
        ];
    }

    /**
     * Extracts house number from street line using regex.
     *
     * @param string $street
     * @return string
     */
    private function extractHouseNumber(string $street): string
    {
        preg_match('/\d+\w?$/', $street, $matches);

        return $matches[0] ?? '1';
    }

    /**
     * Extracts street name without house number.
     *
     * @param string $street
     * @return string
     */
    private function extractStreetName(string $street): string
    {
        return trim(preg_replace('/\s*\d+\w?$/', '', $street));
    }

    /**
     * @param OrderInterface $order
     * @return float
     */
    private function getOrderWeightInKg(OrderInterface $order): float
    {
        $weight = 0.0;
        foreach ($order->getAllVisibleItems() as $item) {
            $weight += ((float)$item->getWeight()) * (int)$item->getQtyOrdered();
        }

        return round($weight ?: 1.0, 2);
    }

    /**
     * @param CustomerInterface $customer
     * @return AddressInterface|mixed|null
     */
    private function findCustomerDefaultShipping(CustomerInterface $customer): mixed
    {
        $addresses = $customer->getAddresses();
        $defaultShippingId = $customer->getDefaultShipping();

        foreach ($addresses as $address) {
            if($address->getId() === $defaultShippingId) {
                return $address;
            }
        }

        return null;
    }
}
