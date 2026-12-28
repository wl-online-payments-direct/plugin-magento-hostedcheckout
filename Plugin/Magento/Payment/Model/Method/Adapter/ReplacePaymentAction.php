<?php
declare(strict_types=1);

namespace Worldline\HostedCheckout\Plugin\Magento\Payment\Model\Method\Adapter;

use Worldline\PaymentCore\Model\Order\ValidatorPool\DiscrepancyValidator;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Model\Method\Adapter;
use Worldline\HostedCheckout\Model\Config\PaymentActionReplaceHandlerInterface;
use Worldline\HostedCheckout\Model\Data\OrderPaymentContainer;
use Worldline\HostedCheckout\Gateway\Config\Config;
use Worldline\HostedCheckout\Service\CreateHostedCheckoutRequest\Order\ShoppingCartDataBuilder;
use Magento\Sales\Model\Order\Payment;
use Magento\Store\Model\ScopeInterface;

class ReplacePaymentAction
{
    public const WORLD_LINE_CHEQUE_VACANCES_ONLINE_METHOD = 'worldline_redirect_payment_5412';
    public const WORLD_LINE_CHEQUE_VACANCES_ONLINE_LEGACY_METHOD = 'worldline_redirect_payment_5403';
    public const CVCO_ADJUSTABLE_AMOUNT_PATH = 'payment/worldline_redirect_payment_5412/adjustable_amount';
    public const WORLD_LINE_ILLICADO_METHOD = 'worldline_redirect_payment_3112';

    /**
     * @var PaymentActionReplaceHandlerInterface[]
     */
    private $handlers;

    /**
     * @var OrderPaymentContainer
     */
    private $orderPaymentContainer;

    /**
     * @var DiscrepancyValidator
     */
    private $discrepancyValidator;

    private $scopeConfig;

    public function __construct(
        OrderPaymentContainer $orderPaymentContainer,
        DiscrepancyValidator $discrepancyValidator,
        ScopeConfigInterface $scopeConfig,
        $handlers = []
    ) {
        $this->handlers = $handlers;
        $this->orderPaymentContainer = $orderPaymentContainer;
        $this->discrepancyValidator = $discrepancyValidator;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Change the payment action value for some WL payments
     *
     * @param Adapter $subject
     * @param string|null $result
     * @return string|null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetConfigPaymentAction(Adapter $subject, ?string $result = null): ?string
    {
        if ($this->isAuthorizeCaptureMethod($subject)) {
            return Config::AUTHORIZE_CAPTURE;
        }

        if ($this->isOrderWithDiscrepancy($subject)) {
            return Config::AUTHORIZE;
        }

        if (!$payment = $this->orderPaymentContainer->getPayment()) {
            return $result;
        }

        foreach ($this->handlers as $handler) {
            if (!$handler instanceof PaymentActionReplaceHandlerInterface) {
                continue;
            }

            if ($paymentAction = $handler->getPaymentAction($payment)) {
                return $paymentAction;
            }
        }

        return $result;
    }

    /**
     * @param Adapter $subject
     *
     * @return bool
     * @throws LocalizedException
     */
    private function isOrderWithDiscrepancy(Adapter $subject): bool
    {
        $payment = $subject->getInfoInstance();

        if ($payment instanceof Payment && strpos($payment->getMethod(), 'worldline') === 0) {
            $order = $payment->getOrder();
            $incrementId = $order->getIncrementId();

            return $this->discrepancyValidator->compareAmounts((float)$order->getGrandTotal(), $incrementId);
        }

        return false;
    }

    private function isAuthorizeCaptureMethod(Adapter $subject): bool
    {
        return $subject->getCode() === self::WORLD_LINE_CHEQUE_VACANCES_ONLINE_LEGACY_METHOD
            || ($subject->getCode() === self::WORLD_LINE_CHEQUE_VACANCES_ONLINE_METHOD
                && $this->isCvcoAdjustableAmount($subject))
            || $subject->getCode() === ShoppingCartDataBuilder::WORLD_LINE_MEAL_VAUCHER_METHOD
            || $subject->getCode() === self::WORLD_LINE_ILLICADO_METHOD;
    }

    private function isCvcoAdjustableAmount(Adapter $subject): bool
    {
        $storeId = $subject->getStore();

        return $this->scopeConfig->isSetFlag(
            self::CVCO_ADJUSTABLE_AMOUNT_PATH,
            ScopeInterface::SCOPE_STORE,
            $storeId !== null ? (int)$storeId : null
        );
    }
}
