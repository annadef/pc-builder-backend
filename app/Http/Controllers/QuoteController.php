<?php

/**
 * Genera e recupera preventivi per le build StackPC dell'utente autenticato.
 * Consente l'export dello snapshot configurazione in HTML o CSV per condivisione e archivio.
 */

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesBuild;
use App\Models\Build;
use App\Models\Quote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteController extends Controller
{
    use AuthorizesBuild;

    public function index(Request $request, Build $build): JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $quotes = Quote::where('build_id', $build->id)
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($quotes);
    }

    public function show(Request $request, Build $build): JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $quote = Quote::where('build_id', $build->id)
            ->where('user_id', $request->user()->id)
            ->latest()
            ->first();

        if (! $quote) {
            return response()->json([
                'message' => 'Non c\'è ancora un preventivo da scaricare. Genera il preventivo prima di esportare.',
            ], 404);
        }

        return response()->json($quote);
    }

    public function store(Request $request, Build $build): JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $quote = $this->createQuoteFromBuild($build, $request->user()->id);

        return response()->json($quote, 201);
    }

    public function downloadExport(Request $request, Build $build): StreamedResponse|Response|JsonResponse
    {
        $this->authorizeBuild($request, $build);

        $request->validate([
            'format' => ['sometimes', 'string', 'in:html,csv'],
        ]);

        $quote = $this->resolveQuoteForDownload($build, $request->user()->id);

        if (! $quote) {
            return response()->json([
                'message' => 'Non c\'è ancora un preventivo da scaricare. Genera il preventivo prima di esportare.',
            ], 404);
        }

        $snapshot = $quote->snapshot ?? [];
        $format = $request->query('format', 'html');

        if ($format === 'html') {
            return response()->view('quotes.export', [
                'quote' => $quote,
                'build' => $build,
                'snapshot' => $snapshot,
            ]);
        }

        $filename = 'quote-build-'.$build->id.'-'.$quote->id.'.csv';

        return response()->streamDownload(function () use ($snapshot, $quote, $build) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Quote ID', $quote->id]);
            fputcsv($out, ['Build ID', $build->id]);
            fputcsv($out, ['Build name', $snapshot['build']['name'] ?? $build->name]);
            fputcsv($out, ['Total price', (string) ($snapshot['build']['total_price'] ?? $quote->price)]);
            fputcsv($out, ['Total watt', (string) ($snapshot['build']['total_watt'] ?? '')]);
            fputcsv($out, []);

            fputcsv($out, ['Category', 'Component', 'SKU', 'Qty', 'Unit price', 'Line price', 'Watt (unit)', 'Brand']);

            foreach (($snapshot['items'] ?? []) as $row) {
                fputcsv($out, [
                    $row['category_slug'] ?? null,
                    $row['name'] ?? null,
                    $row['sku'] ?? null,
                    $row['quantity'] ?? null,
                    (string) ($row['unit_price'] ?? ''),
                    (string) ($row['line_price'] ?? ''),
                    (string) ($row['unit_watt'] ?? ''),
                    $row['brand'] ?? null,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function createQuoteFromBuild(Build $build, int $userId): Quote
    {
        $build->loadMissing(['items.component.category']);

        return Quote::create([
            'build_id' => $build->id,
            'user_id' => $userId,
            'price' => $build->total_price,
            'snapshot' => $this->makeSnapshot($build),
        ]);
    }

    protected function resolveQuoteForDownload(Build $build, int $userId): ?Quote
    {
        return Quote::where('build_id', $build->id)
            ->where('user_id', $userId)
            ->whereNotNull('snapshot')
            ->latest()
            ->first();
    }

    protected function makeSnapshot(Build $build): array
    {
        return [
            'build' => [
                'id' => $build->id,
                'name' => $build->name,
                'status' => $build->status,
                'total_price' => (string) $build->total_price,
                'total_watt' => $build->total_watt,
            ],
            'items' => $build->items->map(function ($item) {
                $component = $item->component;
                return [
                    'category_slug' => $component?->category?->slug,
                    'component_id' => $component?->id,
                    'name' => $component?->name,
                    'sku' => $component?->sku,
                    'brand' => $component?->brand,
                    'quantity' => $item->quantity,
                    'unit_price' => (string) ($component?->price ?? 0),
                    'line_price' => (string) $item->price,
                    'unit_watt' => $component?->watt,
                    'attributes' => $component?->attributes,
                ];
            })->values()->all(),
        ];
    }
}
