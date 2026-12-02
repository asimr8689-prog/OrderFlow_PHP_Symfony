<?php

namespace App\Controller\Api;

use App\Dto\Request\CreateOrderRequest;
use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use App\Repository\ProductVariantRepository;
use App\Repository\WarehouseRepository;
use App\Security\OrderVoter;
use App\Service\OrderService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\MessageBusInterface;
use App\Message\OrderConfirmedMessage;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/orders')]
final class OrderController
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly OrderRepository $orders,
        private readonly ProductVariantRepository $variants,
        private readonly WarehouseRepository $warehouses,
        private readonly Security $security,
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly MessageBusInterface $bus,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        $status = $request->query->get('status') ? OrderStatus::from($request->query->get('status')) : null;
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));

        $orders = $this->orders->search($user->getOrganization(), $status, $page, $limit);

        return new JsonResponse(array_map([$this, 'serializeOrder'], $orders));
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->security->isGranted(OrderVoter::MANAGE) || throw new AccessDeniedException();

        /** @var CreateOrderRequest $dto */
        $dto = $this->serializer->deserialize($request->getContent(), CreateOrderRequest::class, 'json');
        $violations = $this->validator->validate($dto);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[$violation->getPropertyPath()][] = $violation->getMessage();
            }
            throw new \App\Exception\ValidationFailedException($errors);
        }

        $warehouse = $this->warehouses->findOneByCode($dto->warehouseCode);
        if ($warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND', 'message' => 'Unknown warehouse code.']], 404);
        }

        $lines = [];
        foreach ($dto->lines as $line) {
            $variant = $this->variants->findOneBySku($line->sku);
            if ($variant === null) {
                return new JsonResponse(['error' => ['code' => 'NOT_FOUND', 'message' => "Unknown SKU: {$line->sku}"]], 404);
            }
            $lines[] = ['productVariant' => $variant, 'quantity' => $line->quantity, 'unitPrice' => $variant->effectivePrice()];
        }

        $user = $this->security->getUser();
        $order = $this->orderService->createOrder($user->getOrganization(), $dto->customerEmail, $lines, $warehouse, $user, $dto->discountPercent);
        $order->setCustomerName($dto->customerName);
        $order->setShippingAddress($dto->shippingAddress);

        return new JsonResponse($this->serializeOrder($order), 201);
    }

    #[Route('/{orderNumber}', methods: ['GET'])]
    public function get(string $orderNumber): JsonResponse
    {
        $order = $this->orders->findOneByOrderNumber($orderNumber);
        if ($order === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        return new JsonResponse($this->serializeOrder($order));
    }

    #[Route('/{orderNumber}/status', methods: ['PATCH'])]
    public function updateStatus(string $orderNumber, Request $request): JsonResponse
    {
        $order = $this->orders->findOneByOrderNumber($orderNumber);
        if ($order === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $this->security->isGranted(OrderVoter::MANAGE, $order) || throw new AccessDeniedException();

        $data = json_decode($request->getContent(), true) ?? [];
        $to = OrderStatus::from((string) $data['status']);
        $this->orderService->transitionStatus($order, $to, $this->security->getUser(), $data['note'] ?? null);

        if ($to === OrderStatus::CONFIRMED) {
            $this->bus->dispatch(new OrderConfirmedMessage((int) $order->getId(), 'order-confirmed-'.$order->getOrderNumber()));
        }

        return new JsonResponse($this->serializeOrder($order));
    }

    #[Route('/{orderNumber}/cancel', methods: ['POST'])]
    public function cancel(string $orderNumber, Request $request): JsonResponse
    {
        $order = $this->orders->findOneByOrderNumber($orderNumber);
        if ($order === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }
        $this->security->isGranted(OrderVoter::CANCEL, $order) || throw new AccessDeniedException();

        $data = json_decode($request->getContent(), true) ?? [];
        $this->orderService->transitionStatus($order, OrderStatus::CANCELLED, $this->security->getUser(), $data['reason'] ?? null);

        return new JsonResponse($this->serializeOrder($order));
    }

    private function serializeOrder(\App\Entity\Order $order): array
    {
        return [
            'orderNumber' => $order->getOrderNumber(),
            'status' => $order->getStatus()->value,
            'customerEmail' => $order->getCustomerEmail(),
            'subtotal' => $order->getSubtotal(),
            'tax' => $order->getTaxAmount(),
            'shipping' => $order->getShippingAmount(),
            'discount' => $order->getDiscountAmount(),
            'total' => $order->getTotalAmount(),
            'partiallyFulfilled' => $order->isPartiallyFulfilled(),
            'items' => array_map(static fn ($i) => [
                'sku' => $i->getProductVariant()->getSku(),
                'quantity' => $i->getQuantity(),
                'shippedQuantity' => $i->getShippedQuantity(),
                'unitPrice' => $i->getUnitPrice(),
                'lineTotal' => $i->getLineTotal(),
            ], $order->getItems()->toArray()),
        ];
    }
}
