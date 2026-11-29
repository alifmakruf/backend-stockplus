<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExportRecord;
use App\Models\History;
use App\Models\Item;
use App\Models\WorkspaceSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockPlusController extends Controller
{
    public function bootstrap(): JsonResponse
    {
        $items = Item::query()
            ->orderBy('id')
            ->get(['code', 'name', 'type', 'group', 'brand', 'cost', 'price', 'stock', 'is_new']);

        $history = History::query()
            ->latest('id')
            ->get()
            ->map(fn (History $h) => [
                'id' => $h->id,
                'type' => $h->type,
                'by' => $h->by,
                'shift' => $h->shift,
                'date' => $h->date_label,
                'status' => $h->status,
                'rows' => $h->rows,
            ]);

        $exports = ExportRecord::query()->latest('id')->limit(50)->get();

        return response()->json([
            'items' => $items,
            'history' => $history,
            'exports' => $exports,
            'settings' => WorkspaceSetting::getAllMap(),
        ]);
    }

    public function storeItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:64'],
            'group' => ['nullable', 'string', 'max:64'],
            'brand' => ['nullable', 'string', 'max:64'],
            'cost' => ['nullable', 'integer', 'min:0'],
            'price' => ['nullable', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer'],
        ]);

        $item = Item::updateOrCreate(
            ['code' => strtoupper(trim($data['code']))],
            [
                'name' => strtoupper(trim($data['name'])),
                'type' => $data['type'] ?? $data['group'] ?? 'ACC',
                'group' => $data['group'] ?? $data['type'] ?? 'ACC',
                'brand' => strtoupper($data['brand'] ?? 'NO MERK'),
                'cost' => $data['cost'] ?? 0,
                'price' => $data['price'] ?? 0,
                'stock' => $data['stock'] ?? 0,
                'is_new' => true,
            ]
        );

        return response()->json($item, 201);
    }

    private function isAdminRole($user): bool
    {
        return in_array($user?->role, ['Admin', 'Superadmin'], true);
    }

    public function importItems(Request $request): JsonResponse
    {
        if (! $this->isAdminRole($request->user())) {
            return response()->json(['message' => 'Hanya Admin yang dapat meng-import EXPORT DATA 2.'], 403);
        }

        $data = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'rows' => ['required', 'array', 'min:1'],
        ]);

        $now = now();
        $existingCodes = Item::query()->pluck('code')->map(fn ($c) => strtoupper($c))->flip();
        $added = 0;
        $updated = 0;
        $payloadByCode = [];

        foreach ($data['rows'] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $code = mb_substr(strtoupper(trim((string) ($row['code'] ?? ''))), 0, 64);
            if ($code === '') {
                continue;
            }
            $name = mb_substr(strtoupper(trim((string) ($row['name'] ?? ''))), 0, 255) ?: 'TANPA NAMA';
            $type = mb_substr(trim((string) ($row['type'] ?? $row['group'] ?? 'ACC')) ?: 'ACC', 0, 64);
            $group = mb_substr(trim((string) ($row['group'] ?? $row['type'] ?? 'ACC')) ?: 'ACC', 0, 64);
            $brand = mb_substr(strtoupper(trim((string) ($row['brand'] ?? 'NO MERK'))) ?: 'NO MERK', 0, 64);

            if (! isset($payloadByCode[$code])) {
                if (isset($existingCodes[$code])) {
                    $updated++;
                } else {
                    $added++;
                    $existingCodes[$code] = true;
                }
            }

            $payloadByCode[$code] = [
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'group' => $group,
                'brand' => $brand,
                'cost' => max(0, (int) round((float) ($row['cost'] ?? 0))),
                'price' => max(0, (int) round((float) ($row['price'] ?? 0))),
                'stock' => (int) round((float) ($row['stock'] ?? 0)),
                'is_new' => false,
                'last_imported_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $payload = array_values($payloadByCode);
        if (empty($payload)) {
            return response()->json(['message' => 'Tidak ada baris valid dengan KODEITEM.'], 422);
        }

        DB::transaction(function () use ($payload, $data, $now) {
            foreach (array_chunk($payload, 300) as $chunk) {
                Item::upsert(
                    $chunk,
                    ['code'],
                    ['name', 'type', 'group', 'brand', 'cost', 'price', 'stock', 'is_new', 'last_imported_at', 'updated_at']
                );
            }

            WorkspaceSetting::putMany([
                'lastImportAt' => $now->toIso8601String(),
                'lastImportFilename' => $data['filename'],
                'lastImportCount' => count($payload),
            ]);
        });

        return response()->json([
            'addedCount' => $added,
            'updatedCount' => $updated,
            'total' => count($payload),
            'settings' => WorkspaceSetting::getAllMap(),
        ]);
    }

    public function storeHistory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:30'],
            'by' => ['required', 'string', 'max:100'],
            'shift' => ['required', 'string', 'max:20'],
            'date' => ['required', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:30'],
            'rows' => ['required', 'array', 'min:1'],
        ]);

        $history = History::create([
            'type' => $data['type'],
            'by' => $data['by'],
            'shift' => $data['shift'],
            'date_label' => $data['date'],
            'status' => $data['status'] ?? 'Terkirim',
            'rows' => $data['rows'],
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $history->id,
            'type' => $history->type,
            'by' => $history->by,
            'shift' => $history->shift,
            'date' => $history->date_label,
            'status' => $history->status,
            'rows' => $history->rows,
        ], 201);
    }

    public function markImported(Request $request, int $id): JsonResponse
    {
        if (! $this->isAdminRole($request->user())) {
            return response()->json(['message' => 'Hanya Admin yang dapat mengubah status import.'], 403);
        }

        $history = History::findOrFail($id);
        $history->update(['status' => 'Sudah di-import']);

        return response()->json(['ok' => true, 'status' => $history->status]);
    }

    public function storeExport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'shift' => ['required', 'string', 'max:20'],
            'rows' => ['required', 'array', 'min:1'],
        ]);

        $totalQty = collect($data['rows'])->sum(fn ($r) => (int) ($r['qty'] ?? 0));

        $export = ExportRecord::create([
            'filename' => $data['filename'],
            'shift' => $data['shift'],
            'exported_by' => $request->user()->name,
            'user_id' => $request->user()->id,
            'item_count' => count($data['rows']),
            'total_qty' => $totalQty,
            'rows' => $data['rows'],
            'status' => 'Terkirim',
        ]);

        return response()->json($export, 201);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        if (! $this->isAdminRole($request->user())) {
            return response()->json(['message' => 'Hanya Admin yang dapat mengubah pengaturan.'], 403);
        }

        $data = $request->validate([
            'driveFolderUrl' => ['nullable', 'string', 'max:500'],
        ]);

        WorkspaceSetting::putMany([
            'driveFolderUrl' => $data['driveFolderUrl'] ?? '',
        ]);

        return response()->json(WorkspaceSetting::getAllMap());
    }

    public function resetDemo(Request $request): JsonResponse
    {
        if (! $this->isAdminRole($request->user())) {
            return response()->json(['message' => 'Hanya Admin yang dapat mereset data.'], 403);
        }

        DB::transaction(function () {
            Item::query()->delete();
            History::query()->delete();
            ExportRecord::query()->delete();
            WorkspaceSetting::query()->delete();
            (new DatabaseSeeder())->run();
        });

        return $this->bootstrap();
    }
}
