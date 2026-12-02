<?php

namespace App\Controller\Api;

use App\Repository\WarehouseRepository;
use App\Service\CsvExportService;
use App\Service\ReportingService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reports')]
final class ReportController
{
    public function __construct(
        private readonly ReportingService $reporting,
        private readonly CsvExportService $csv,
        private readonly WarehouseRepository $warehouses,
        private readonly Security $security,
    ) {
    }

    #[Route('/orders/status-summary', methods: ['GET'])]
    public function orderStatusSummary(): JsonResponse
    {
        $user = $this->security->getUser();

        return new JsonResponse($this->reporting->orderStatusSummary($user->getOrganization()));
    }

    #[Route('/products/best-selling', methods: ['GET'])]
    public function bestSelling(Request $request): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->query->get('limit', 10)));

        return new JsonResponse($this->reporting->bestSellingProducts($limit));
    }

    #[Route('/inventory/low-stock/{warehouseCode}.csv', methods: ['GET'])]
    public function lowStockCsv(string $warehouseCode): Response
    {
        $warehouse = $this->warehouses->findOneByCode($warehouseCode);
        if ($warehouse === null) {
            return new JsonResponse(['error' => ['code' => 'NOT_FOUND']], 404);
        }

        $items = $this->reporting->lowStockReport($warehouse);
        $rows = array_map(static fn ($i) => [
            $i->getProductVariant()->getSku(),
            $i->getAvailableQuantity(),
            $i->getLowStockThreshold(),
        ], $items);

        $csv = $this->csv->toCsv(['sku', 'available', 'threshold'], $rows);

        return new Response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="low_stock_'.$warehouseCode.'.csv"',
        ]);
    }
}
