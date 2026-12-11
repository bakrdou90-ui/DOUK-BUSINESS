<?php

namespace App\Http\Controllers\HR;

use App\Actions\HR\ManageLeave;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\HR\LeaveRequestRequest;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Congés et absences : demandes, décisions, suivi.
 */
class LeaveRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LeaveRequest::class);
        $status = LeaveStatus::tryFrom((string) $request->query('status'));

        return view('hr.leaves.index', [
            'leaves' => LeaveRequest::with(['employee', 'decider'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->integer('employee'), fn ($q, $id) => $q->where('employee_id', $id))
                ->latest('starts_on')->latest('id')
                ->paginate($this->perPage($request))->withQueryString(),
            'employees' => Employee::orderBy('last_name')->get(['id', 'first_name', 'last_name']),
            'pending' => LeaveRequest::where('status', LeaveStatus::Pending)->count(),
            'absentToday' => LeaveRequest::with('employee')->where('status', LeaveStatus::Approved)
                ->whereDate('starts_on', '<=', now(Format::timezone())->toDateString())
                ->whereDate('ends_on', '>=', now(Format::timezone())->toDateString())->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', LeaveRequest::class);

        return view('hr.leaves.form', [
            'employees' => Employee::where('is_active', true)->orderBy('last_name')->get(['id', 'first_name', 'last_name'])
                ->mapWithKeys(fn ($e) => [$e->id => $e->fullName()])->all(),
            'types' => collect(LeaveType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(),
            'employeeId' => $request->integer('employee') ?: null,
            'today' => now(Format::timezone())->toDateString(),
        ]);
    }

    public function store(LeaveRequestRequest $request, ManageLeave $action): RedirectResponse
    {
        $leave = $action->request($request->validated());

        return redirect()->route('hr.leaves.index')->with('status', sprintf('Demande enregistrée : %s jour(s).', Format::quantity($leave->days)));
    }

    public function approve(Request $request, LeaveRequest $leave, ManageLeave $action): RedirectResponse
    {
        $this->authorize('update', $leave);
        $action->approve($leave, $this->note($request));

        return back()->with('status', 'Congé approuvé.');
    }

    public function reject(Request $request, LeaveRequest $leave, ManageLeave $action): RedirectResponse
    {
        $this->authorize('update', $leave);
        $action->reject($leave, $this->note($request));

        return back()->with('status', 'Demande refusée.');
    }

    public function cancel(LeaveRequest $leave, ManageLeave $action): RedirectResponse
    {
        $this->authorize('update', $leave);
        $action->cancel($leave);

        return back()->with('status', 'Demande annulée.');
    }

    private function note(Request $request): ?string
    {
        $note = trim((string) $request->input('decision_note'));

        return $note === '' ? null : mb_substr($note, 0, 500);
    }
}
