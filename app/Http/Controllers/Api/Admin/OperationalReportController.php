<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\B2bSale;
use App\Models\HubInventory;
use App\Models\PickupRequest;
use App\Models\WasteHub;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationalReportController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $validated = $this->validated($request);
        $hubIds = $this->hubIds($request, $validated['waste_hub_id'] ?? null);

        $pickupsByStatus = $this->pickupQuery($hubIds, $validated)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $completed = $this->pickupQuery($hubIds, $validated)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(total_weight), 0) as waste_weight_kg, COALESCE(SUM(total_points), 0) as points_earned')
            ->first();

        $sales = B2bSale::query()
            ->whereIn('waste_hub_id', $hubIds)
            ->where('status', 'paid')
            ->when(isset($validated['date_from']), fn ($query) => $query->whereDate('sold_at', '>=', $validated['date_from']))
            ->when(isset($validated['date_to']), fn ($query) => $query->whereDate('sold_at', '<=', $validated['date_to']))
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(total_revenue), 0) as revenue')
            ->first();

        $inventoryWeight = HubInventory::query()
            ->whereIn('waste_hub_id', $hubIds)
            ->sum('stock_weight_kg');

        $capacity = WasteHub::query()
            ->whereIn('id', $hubIds)
            ->selectRaw('COALESCE(SUM(capacity_kg), 0) as total_capacity')
            ->value('total_capacity');

        return response()->json([
            'data' => [
                'filters' => [
                    'date_from' => $validated['date_from'] ?? null,
                    'date_to' => $validated['date_to'] ?? null,
                    'waste_hub_id' => $validated['waste_hub_id'] ?? null,
                ],
                'pickups_by_status' => $pickupsByStatus,
                'completed_pickups' => (int) $completed->total,
                'waste_weight_kg' => (float) $completed->waste_weight_kg,
                'points_earned' => (int) $completed->points_earned,
                'paid_b2b_sales' => (int) $sales->total,
                'paid_b2b_revenue' => (float) $sales->revenue,
                'inventory_weight_kg' => (float) $inventoryWeight,
                'capacity_kg' => (float) $capacity,
                'capacity_utilization_percent' => (float) $capacity > 0
                    ? round((float) $inventoryWeight / (float) $capacity * 100, 2)
                    : null,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $this->validated($request);
        $hubIds = $this->hubIds($request, $validated['waste_hub_id'] ?? null);
        $rows = [
            ['metric', 'value'],
        ];

        foreach ($this->pickupQuery($hubIds, $validated)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get() as $pickupStatus) {
            $rows[] = ['pickups_'.$pickupStatus->status, $pickupStatus->total];
        }

        $completed = $this->pickupQuery($hubIds, $validated)
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(total_weight), 0) as waste_weight_kg, COALESCE(SUM(total_points), 0) as points_earned')
            ->first();
        $rows[] = ['completed_pickups', $completed->total];
        $rows[] = ['waste_weight_kg', $completed->waste_weight_kg];
        $rows[] = ['points_earned', $completed->points_earned];

        $sales = B2bSale::query()
            ->whereIn('waste_hub_id', $hubIds)
            ->where('status', 'paid')
            ->when(isset($validated['date_from']), fn ($query) => $query->whereDate('sold_at', '>=', $validated['date_from']))
            ->when(isset($validated['date_to']), fn ($query) => $query->whereDate('sold_at', '<=', $validated['date_to']))
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(total_revenue), 0) as revenue')
            ->first();
        $rows[] = ['paid_b2b_sales', $sales->total];
        $rows[] = ['paid_b2b_revenue', $sales->revenue];

        $inventoryWeight = HubInventory::query()->whereIn('waste_hub_id', $hubIds)->sum('stock_weight_kg');
        $capacity = WasteHub::query()->whereIn('id', $hubIds)->sum('capacity_kg');
        $rows[] = ['inventory_weight_kg', $inventoryWeight];
        $rows[] = ['capacity_kg', $capacity];
        $rows[] = [
            'capacity_utilization_percent',
            (float) $capacity > 0 ? round((float) $inventoryWeight / (float) $capacity * 100, 2) : '',
        ];

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka output laporan CSV.');
            }

            foreach ($rows as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, 'ecowaste-operational-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{date_from?: string, date_to?: string, waste_hub_id?: int}
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'date_from' => ['sometimes', 'required', 'date'],
            'date_to' => [
                'sometimes',
                'required',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $toTimestamp = strtotime((string) $value);
                    $fromTimestamp = strtotime((string) $request->input('date_from'));

                    if ($request->filled('date_from') && $toTimestamp !== false && $fromTimestamp !== false && $toTimestamp < $fromTimestamp) {
                        $fail('Tanggal akhir harus sama dengan atau setelah tanggal awal.');
                    }
                },
            ],
            'waste_hub_id' => [
                $request->user()->role === 'superadmin' ? 'sometimes' : 'prohibited',
                'integer',
                'exists:waste_hubs,id',
            ],
        ]);

        return $validated;
    }

    /**
     * @return list<int>
     */
    private function hubIds(Request $request, ?int $requestedHubId): array
    {
        if ($request->user()->role === 'admin_hub') {
            $hubIds = $request->user()->managedHubs()->pluck('id')->map(fn ($id) => (int) $id)->all();
            abort_if($hubIds === [], JsonResponse::HTTP_FORBIDDEN, 'Akun ini belum mengelola hub.');

            return $hubIds;
        }

        abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);

        return $requestedHubId === null
            ? WasteHub::query()->pluck('id')->all()
            : [$requestedHubId];
    }

    /**
     * @param  list<int>  $hubIds
     * @param  array{date_from?: string, date_to?: string}  $filters
     */
    private function pickupQuery(array $hubIds, array $filters): Builder
    {
        return PickupRequest::query()
            ->whereIn('waste_hub_id', $hubIds)
            ->when(isset($filters['date_from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['date_to']));
    }
}
