<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\CourierEarning;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

/** Reportes por transportista para un periodo, en pantalla, PDF o Excel (solo administradores). */
class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports, Settings $settings): View|Response
    {
        [$from, $to] = $this->period($request, $settings);
        $courier = $request->integer('transportista') ?: null;
        $rows = $reports->couriers($from, $to, $courier);

        $format = $request->query('formato');
        if ($format === 'pdf') {
            return Pdf::loadView('panel.reports.pdf', compact('rows', 'from', 'to') + ['name' => $settings->get('name')])
                ->setPaper('letter', 'landscape')
                ->download($this->filename($from, $to, 'pdf'));
        }
        if ($format === 'excel') {
            return $this->excel($rows, $from, $to);
        }

        return view('panel.reports.index', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'courier' => $courier,
            'couriers' => User::query()->where('role', User::ROLE_COURIER)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} Por defecto, el mes en curso. */
    private function period(Request $request, Settings $settings): array
    {
        $today = $settings->today();
        $parse = function (?string $value) use ($settings): ?CarbonImmutable {
            return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false
                ? CarbonImmutable::parse($value, $settings->timezone())->startOfDay() : null;
        };
        $from = $parse($request->query('desde')) ?? $today->startOfMonth();
        $to = $parse($request->query('hasta')) ?? $today;
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        // Un año como máximo, para que el reporte no sea eterno.
        if ($from->diffInDays($to) > 366) {
            $from = $to->subYear();
        }

        return [$from, $to];
    }

    private function filename(CarbonImmutable $from, CarbonImmutable $to, string $extension): string
    {
        return 'transportistas-'.$from->toDateString().'-'.$to->toDateString().'.'.$extension;
    }

    private function excel(Collection $rows, CarbonImmutable $from, CarbonImmutable $to): Response
    {
        $path = tempnam(sys_get_temp_dir(), 'rep');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues([
            __('Transportista'), __('Entregados'), __('Fallidos'), __('Éxito %'), __('Kilómetros'),
            ...array_map(fn ($kind) => __($kind), array_values(array_diff_key(CourierEarning::KINDS, ['expense' => 1]))),
            __('Total ganado'), __('Gastos reembolsados'), __('Cobrado contra entrega'), __('Calificación'), __('Calificaciones'),
        ]));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues([
                $row['user']->name, $row['delivered'], $row['failed'], $row['success'], $row['kilometers'],
                ...array_map(fn ($kind) => $row['by_kind'][$kind] ?? 0, array_keys(array_diff_key(CourierEarning::KINDS, ['expense' => 1]))),
                ReportService::money($row['earned']), ReportService::money($row['reimbursed']), ReportService::money($row['collected']),
                $row['rating'], $row['ratings'],
            ]));
        }
        $writer->close();

        return response()->download($path, $this->filename($from, $to, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
