<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CurrentRestaurant;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrMenuController extends Controller
{
    private const DEFAULT_TABLES = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10'];

    public function __construct(private CurrentRestaurant $current) {}

    public function index(): View
    {
        $restaurant = $this->current->restaurant();

        return view('qr-menu.index', [
            'restaurant' => $restaurant,
            'tables' => $this->tables($restaurant),
        ]);
    }

    public function updateTables(Request $request): RedirectResponse
    {
        $restaurant = $this->current->restaurant();

        $validated = $request->validate([
            'tables' => ['required', 'string', 'max:2000'],
        ]);

        $tables = collect(explode("\n", str_replace(',', "\n", $validated['tables'])))
            ->map(fn ($table) => trim($table))
            ->filter()
            ->unique()
            ->take(100)
            ->values()
            ->all();

        if ($tables === []) {
            return back()->with('error', __('Enter at least one table number.'));
        }

        $restaurant->setSetting('qr_tables', json_encode($tables, JSON_THROW_ON_ERROR));

        return back()->with('status', __('Table QR codes updated.'));
    }

    public function qr(string $table): Response
    {
        $restaurant = $this->current->restaurant();
        $url = route('guest.order', ['restaurant' => $restaurant, 'table' => $table]);

        $svg = (string) QrCode::format('svg')->size(300)->margin(1)->generate($url);

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function pdf(): Response
    {
        $restaurant = $this->current->restaurant();
        $tables = $this->tables($restaurant);

        $codes = collect($tables)->map(fn ($table) => [
            'table' => $table,
            'image' => 'data:image/svg+xml;base64,'.base64_encode(
                (string) QrCode::format('svg')->size(220)->margin(1)->generate(
                    route('guest.order', ['restaurant' => $restaurant, 'table' => $table])
                )
            ),
        ])->all();

        $html = view('qr-menu.pdf', [
            'restaurant' => $restaurant,
            'codes' => $codes,
        ])->render();

        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="table-qr-codes.pdf"',
        ]);
    }

    /**
     * @return list<string>
     */
    private function tables($restaurant): array
    {
        $stored = json_decode($restaurant->setting('qr_tables') ?? '', true);

        if (is_array($stored) && $stored !== []) {
            return array_values(array_filter($stored, fn ($table) => is_string($table) && $table !== ''));
        }

        return self::DEFAULT_TABLES;
    }
}
