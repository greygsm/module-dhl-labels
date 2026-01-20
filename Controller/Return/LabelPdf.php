<?php

declare(strict_types=1);

namespace Greygsm\DhlLabels\Controller\Return;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RawFactory;
use Greygsm\DhlLabels\Model\LabelCreator;
use Psr\Log\LoggerInterface;

class LabelPdf implements HttpGetActionInterface
{
    /**
     * @param RawFactory $resultRawFactory
     * @param LoggerInterface $logger
     * @param LabelCreator $labelCreator
     */
    public function __construct(
        private readonly RawFactory $resultRawFactory,
        private readonly LoggerInterface $logger,
        private readonly LabelCreator $labelCreator,
    ) {}

    /**
     * @return \Magento\Framework\Controller\Result\Raw
     */
    public function execute(): \Magento\Framework\Controller\Result\Raw
    {
        $resultRaw = $this->resultRawFactory->create();

        try {

            $labelData = $this->labelCreator->create(LabelCreator::TYPE_RETURN);

            if (!isset($labelData['label']['b64'])) {
                return $resultRaw
                    ->setHttpResponseCode(500)
                    ->setContents(__('Failed to create label'));
            }

            $pdfContent = base64_decode($labelData['label']['b64']);

            return $resultRaw
                ->setHeader('Content-Type', 'application/pdf', true)
                ->setHeader('Content-Disposition', 'inline; filename="label.pdf"')
                ->setContents($pdfContent);
        } catch (\Exception $e) {
            $this->logger->error('DHL label ERROR: ' . $e->getMessage(), $e->getTrace());

            return $resultRaw
                ->setHttpResponseCode(500)
                ->setContents('Error: ' . $e->getMessage());
        }
    }
}
