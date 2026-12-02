<?php
declare(strict_types=1);

namespace Worldline\HostedCheckout\Model\Webhook;

use OnlinePayments\Sdk\Domain\WebhooksEvent;
use Worldline\PaymentCore\Api\Data\PaymentProductsDetailsInterface;
use Worldline\PaymentCore\Api\Webhook\CustomProcessorStrategyInterface;
use Worldline\PaymentCore\Api\Webhook\ProcessorInterface;
use Worldline\PaymentCore\Model\Transaction\TransactionStatusInterface;

class In3CustomProcessorStrategy implements CustomProcessorStrategyInterface
{
    /**
     * @var In3OrderProcessor
     */
    private $in3OrderProcessor;

    public function __construct(In3OrderProcessor $in3OrderProcessor)
    {
        $this->in3OrderProcessor = $in3OrderProcessor;
    }

    public function getProcessor(WebhooksEvent $webhookEvent): ?ProcessorInterface
    {
        if (!$payment = $webhookEvent->getPayment()) {
            return null;
        }

        $redirectOutput = $payment->getPaymentOutput()->getRedirectPaymentMethodSpecificOutput();
        $statusCode = $payment->getStatusOutput()->getStatusCode();
        if (!$redirectOutput
            || $statusCode !== TransactionStatusInterface::CAPTURED_CODE
            || PaymentProductsDetailsInterface::IN3_PRODUCT_ID !== $redirectOutput->getPaymentProductId()
        ) {
            return null;
        }

        return $this->in3OrderProcessor;
    }
}
