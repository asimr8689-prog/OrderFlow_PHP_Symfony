<?php

namespace App\Controller\Api;

use App\Repository\OrderRepository;
use App\Repository\PaymentRepository;
use App\Security\OrderVoter;
use App\Service\RefundService;
use App\Service\PaymentService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/api/payments')]
final class PaymentController
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly RefundService $refundService,
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly Security $security,
    ) {
    }

    #[Route('/charge', methods: ['POST'])]
    public function charge(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $order = $this->orders->findOneByOrderNumber((string) $data['orderNumber']);
        if ($order === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $this->security->isGranted(OrderVoter::MANAGE, $order) || throw new AccessDeniedException();

        $idempotencyKey = (string) ($data['idempotencyKey'] ?? ('charge-'.$order->getOrderNumber()));
        $payment = $this->paymentService->charge($order, $idempotencyKey, (float) $order->getTotalAmount());

        return new JsonResponse([
            'id' => $payment->getId(),
            'status' => $payment->getStatus()->value,
            'providerReference' => $payment->getProviderReference(),
        ], 201);
    }

    #[Route('/{id}/refund', methods: ['POST'])]
    public function refund(int $id, Request $request): JsonResponse
    {
        $payment = $this->payments->find($id);
        if ($payment === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $this->security->isGranted(OrderVoter::MANAGE, $payment->getOrder()) || throw new AccessDeniedException();

        $data = json_decode($request->getContent(), true) ?? [];
        $refund = $this->refundService->refund($payment, (float) $data['amount'], $data['reason'] ?? null);

        return new JsonResponse(['id' => $refund->getId(), 'amount' => $refund->getAmount()], 201);
    }
}
