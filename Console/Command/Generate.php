<?php
/**
 * Copyright © All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Greygsm\DhlLabels\Console\Command;

use Greygsm\DhlLabels\Service\DhlApiClient;
use Greygsm\DhlLabels\Service\PayloadBuilder;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class Generate extends Command
{
    private const string ORDER_ID_ARGUMENT = "order-id";
    private const string DEBUG_OPTION = "debug";

    /**
     * @param DhlApiClient $apiClient
     * @param PayloadBuilder $payloadBuilder
     * @param SerializerInterface $serializer
     * @param OrderRepositoryInterface $orderRepository
     */
    public function __construct(
        private readonly DhlApiClient $apiClient,
        private readonly PayloadBuilder $payloadBuilder,
        private readonly SerializerInterface $serializer,
        private readonly OrderRepositoryInterface $orderRepository,
    ) {
        parent::__construct();
    }

    /**
     * @inheritdoc
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $orderId = (int) $input->getArgument(self::ORDER_ID_ARGUMENT);
        $debug = (bool) $input->getOption(self::DEBUG_OPTION);

        try {
            $order = $this->orderRepository->get($orderId);
        } catch (\Exception $e) {
            $io->error('Order not found: ' . $e->getMessage());

            return Command::FAILURE;
        }

//        $payload = $this->payloadBuilder->buildOrderPayload($order);
        $payload = $this->payloadBuilder->buildReturnPayload($order);

        if ($debug) {
            $io->note("Payload:");
            $io->writeln($this->serializer->serialize($payload));
        }

        $response = $this->apiClient->createLabel($payload);

        if ($response) {
            $io->success('Label created successfully');
            $io->writeln($this->serializer->serialize($response));
            return Command::SUCCESS;
        }

        $io->error('Label generation failed');

        return Command::FAILURE;
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName("lc_dhllabels:generate");
        $this->setDescription("Generate DHL return label for given order");
        $this->setDefinition([
            new InputArgument(self::ORDER_ID_ARGUMENT, InputArgument::REQUIRED, "Order ID"),
            new InputOption(self::DEBUG_OPTION, "-d", InputOption::VALUE_NONE, "Show debug output")
        ]);
        parent::configure();
    }
}
