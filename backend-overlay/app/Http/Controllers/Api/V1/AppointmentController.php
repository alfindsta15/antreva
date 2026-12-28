<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Service;
use App\Services\AppointmentService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AppointmentController extends Controller
{
    public function __construct(private AppointmentService $appointments)
    {
    }

    public function index(Request $request)
    {
        $p = Appointment::where('customer_id', $request->user()->id)
            ->orderByDesc('starts_at')->paginate(min((int) $request->query('per_page', 20), 50));

        return ApiResponse::paginated($p, fn ($a) => $a->toApi());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'starts_at' => ['required', 'date'],
        ]);
        $branch = Branch::findOrFail($data['branch_id']);
        $service = Service::findOrFail($data['service_id']);

        $appt = $this->appointments->book($request->user(), $branch, $service, Carbon::parse($data['starts_at'], $branch->timezone));

        return ApiResponse::ok($appt->toApi(), 'Booking berhasil.', 201);
    }

    public function reschedule(Request $request, Appointment $appointment)
    {
        $data = $request->validate(['starts_at' => ['required', 'date']]);
        $appointment->load('branch');
        $start = Carbon::parse($data['starts_at'], $appointment->branch->timezone);

        return ApiResponse::ok($this->appointments->reschedule($request->user(), $appointment, $start)->toApi(), 'Booking dijadwalkan ulang.');
    }

    public function cancel(Request $request, Appointment $appointment)
    {
        return ApiResponse::ok($this->appointments->cancel($request->user(), $appointment)->toApi(), 'Booking dibatalkan.');
    }
}
