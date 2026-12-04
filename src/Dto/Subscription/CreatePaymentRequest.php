<?php

declare(strict_types=1);

namespace ShopeePay\Dto\Subscription;

use InvalidArgumentException;
use ShopeePay\Dto\Common\Money;

/**
 * Initiate a Subscription recurring debit. Service code 54, sent to the
 * same `/v1.1/debit/payment-host-to-host` endpoint as Link & Pay create
 * (design doc, service-code map).
 *
 * There is NO `subscriptionId` in this request: it is not in ShopeePay's
 * field list for Subscription Create Payment Order, the Partner Hub
 * (Track B) validator rejects it, and the sandbox treats the debit
 * identically with or without it (2026-11-27). A merchant-initiated
 * recurring debit is marked inside `additionalInfo.metadata` instead
 * (`paymentInitiation: "SUBSCRIPTION"` plus `billingDetail`); callers pass
 * that through `$additionalInfo` and it is forwarded as given.
 *
 * Notify on completion is service code 52 (not 56) — `EventFactory`
 * routes those to `SubscriptionPaymentCompleted` / `SubscriptionPaymentFailed`.
 *
 * `partnerReferenceNo` MUST be unique per recurring charge attempt.
 */
final class CreatePaymentRequest
{
    public readonly string $partnerReferenceNo;
    public readonly Money $amount;
    public readonly string $accountToken;

    /** @var array<string, mixed> */
    public readonly array $additionalInfo;

    /** @var array<int, array<string, mixed>> */
    public readonly array $urlParam;

    /**
     * @param array<string, mixed>            $additionalInfo
     * @param array<int, array<string, mixed>> $urlParam
     */
    public function __construct(
        string $partnerReferenceNo,
        Money $amount,
        string $accountToken,
        array $additionalInfo = [],
        array $urlParam = [],
    ) {
        if (trim($partnerReferenceNo) === '') {
            throw new InvalidArgumentException('partnerReferenceNo must not be empty');
        }
        if (trim($accountToken) === '') {
            throw new InvalidArgumentException('accountToken must not be empty');
        }

        $this->partnerReferenceNo = $partnerReferenceNo;
        $this->amount             = $amount;
        $this->accountToken       = $accountToken;
        $this->additionalInfo     = $additionalInfo;
        $this->urlParam           = $urlParam;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        // Per the sandbox-verified shape (CLAUDE.md, svc 54): accountToken lives
        // inside additionalInfo, not top-level; no subscriptionId; urlParams is
        // always emitted.
        $additionalInfo = $this->additionalInfo;
        $additionalInfo['accountToken'] = $this->accountToken;

        return [
            'partnerReferenceNo' => $this->partnerReferenceNo,
            'amount'             => $this->amount->toArray(),
            'urlParams'          => $this->urlParam,
            'additionalInfo'     => $additionalInfo,
        ];
    }
}
