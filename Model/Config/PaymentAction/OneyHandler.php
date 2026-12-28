<?php
declare(strict_types=1);

namespace Worldline\HostedCheckout\Model\Config\PaymentAction;

use Magento\Sales\Api\Data\OrderPaymentInterface;
use Worldline\HostedCheckout\Model\Config\PaymentActionReplaceHandlerInterface;
use Worldline\PaymentCore\Api\Data\PaymentProductsDetailsInterface;
use Worldline\PaymentCore\Api\PaymentRepositoryInterface;

/**
 * Oney 3x, Oney 4x and Oney 3x-4x are direct sale only (sent with requiresApproval = false),
 * so the order is always captured, whatever payment action is configured
 */
class OneyHandler implements PaymentActionReplaceHandlerInterface
{
    private const ONEY_PAYMENT_ACTION = 'authorize_capture';

    private const ONEY_PRODUCT_IDS = [
        PaymentProductsDetailsInterface::ONEY_3X_PRODUCT_ID,
        PaymentProductsDetailsInterface::ONEY_4X_PRODUCT_ID,
        PaymentProductsDetailsInterface::ONEY_3X_4X_PRODUCT_ID,
    ];

    /**
     * @var PaymentRepositoryInterface
     */
    private $paymentRepository;

    public function __construct(PaymentRepositoryInterface $paymentRepository)
    {
        $this->paymentRepository = $paymentRepository;
    }

    public function getPaymentAction(OrderPaymentInterface $payment): ?string
    {
        $incrementId = $payment->getOrder()->getIncrementId();

        $worldlinePayment = $this->paymentRepository->get($incrementId);
        $paymentProductId = (int) $worldlinePayment->getPaymentProductId();

        return in_array($paymentProductId, self::ONEY_PRODUCT_IDS, true)
            ? self::ONEY_PAYMENT_ACTION : null;
    }
}
