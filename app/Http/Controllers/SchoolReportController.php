<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\SchoolProfile;
use App\Services\SchoolReportExportService;
use App\Services\SchoolReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class SchoolReportController extends Controller
{
    public function __construct(private readonly SchoolReportService $service) {}

    public function index(Request $request): View
    {
        $data = $this->build($request);

        if ($data['status'] !== null) {
            $data['details'] = $this->service
                ->details($data['selectedRombels'], $data['start'], $data['end'], $data['status']);
        }

        return view('reports.school', $data);
    }

    public function export(Request $request, SchoolReportExportService $export): BinaryFileResponse
    {
        $data = $this->build($request);

        $details = $data['status'] !== null
            ? $this->service->detailRows($data['selectedRombels'], $data['start'], $data['end'], $data['status'])
            : null;

        $path = $export->write($data['rows'], $data['totals'], $data['month'], $data['status'], $details);

        return response()
            ->download($path, $export->filename($data['month'], $data['status']))
            ->deleteFileAfterSend(true);
    }

    public function pdf(Request $request): Response
    {
        $data = $this->build($request);

        $pdf = Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4', 'landscape');

        $suffix = $data['status'] !== null ? '-'.$data['status'] : '';

        return $pdf->download('rekap-sekolah-'.$data['month']->format('Y-m').$suffix.'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function build(Request $request): array
    {
        $user = $request->user();
        $visible = $this->service->visibleRombels($user);

        $month = $this->resolveMonth($request);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $status = $request->string('status')->toString();
        $status = array_key_exists($status, Attendance::STATUSES) ? $status : null;

        $rombelId = $request->integer('rombel');
        $selectedRombels = $rombelId > 0
            ? $visible->filter(fn (Rombel $rombel) => $rombel->id === $rombelId)->values()
            : $visible;

        $rows = $this->service->summary($selectedRombels, $start, $end);

        return [
            'dailyTrend' => $this->service->dailyTrend($selectedRombels, $start, $end),
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'status' => $status,
            'statuses' => Attendance::STATUSES,
            'rombelId' => $rombelId > 0 ? $rombelId : null,
            'visibleRombels' => $visible,
            'selectedRombels' => $selectedRombels,
            'rows' => $rows,
            'totals' => $this->service->totals($rows),
            'details' => null,
            'schoolProfile' => SchoolProfile::current(),
        ];
    }

    private function resolveMonth(Request $request): Carbon
    {
        $value = $request->string('month')->toString();

        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
        }

        return now()->startOfMonth();
    }
}
