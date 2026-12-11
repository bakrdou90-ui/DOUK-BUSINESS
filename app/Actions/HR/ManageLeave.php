<?php

namespace App\Actions\HR;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Demandes de congé : saisie, approbation (contrôle du solde de congés payés et des chevauchements), refus, annulation.
 */
class ManageLeave
{
    /** Jours ouvrables (du lundi au samedi) entre deux dates incluses. */
    public static function workingDays(string $from, string $to): float
    {
        $days = 0;
        for ($d = Carbon::parse($from); $d->lte(Carbon::parse($to)); $d->addDay()) {
            if (! $d->isSunday()) {
                $days++;
            }
        }

        return (float) $days;
    }

    public function request(array $data): LeaveRequest
    {
        $employee = Employee::findOrFail($data['employee_id']);
        if (! $employee->is_active) {
            throw new BusinessRuleException('Cet employé n\'est plus actif.', 'employee_id');
        }
        $days = isset($data['days']) && (float) $data['days'] > 0 ? round((float) $data['days'], 1) : self::workingDays($data['starts_on'], $data['ends_on']);
        if ($days <= 0) {
            throw new BusinessRuleException('La période ne contient aucun jour ouvrable.', 'ends_on');
        }
        $this->assertNoOverlap($employee, $data['starts_on'], $data['ends_on']);

        return LeaveRequest::create([...$data, 'days' => $days, 'status' => LeaveStatus::Pending, 'user_id' => auth()->id()]);
    }

    public function approve(LeaveRequest $leave, ?string $note = null): LeaveRequest
    {
        $this->expectPending($leave);

        return DB::transaction(function () use ($leave, $note) {
            $employee = Employee::whereKey($leave->employee_id)->lockForUpdate()->firstOrFail();
            if ($leave->type === LeaveType::Paid && (float) $leave->days > $employee->leaveBalance() + 0.01) {
                throw new BusinessRuleException(sprintf('Solde de congés insuffisant : %s jour(s) disponibles.', str_replace('.', ',', (string) $employee->leaveBalance())));
            }
            $this->assertNoOverlap($employee, $leave->starts_on->toDateString(), $leave->ends_on->toDateString(), $leave->id);
            $leave->update(['status' => LeaveStatus::Approved, 'decided_by' => auth()->id(), 'decided_at' => now(), 'decision_note' => $note]);

            return $leave;
        });
    }

    public function reject(LeaveRequest $leave, ?string $note = null): LeaveRequest
    {
        $this->expectPending($leave);
        $leave->update(['status' => LeaveStatus::Rejected, 'decided_by' => auth()->id(), 'decided_at' => now(), 'decision_note' => $note]);

        return $leave;
    }

    public function cancel(LeaveRequest $leave): LeaveRequest
    {
        if (! in_array($leave->status, [LeaveStatus::Pending, LeaveStatus::Approved], true)) {
            throw new BusinessRuleException('Cette demande est déjà clôturée.');
        }
        $leave->update(['status' => LeaveStatus::Cancelled, 'decided_by' => auth()->id(), 'decided_at' => now()]);

        return $leave;
    }

    private function expectPending(LeaveRequest $leave): void
    {
        if ($leave->status !== LeaveStatus::Pending) {
            throw new BusinessRuleException("Cette demande est déjà traitée ({$leave->status->label()}).");
        }
    }

    private function assertNoOverlap(Employee $employee, string $from, string $to, ?int $ignore = null): void
    {
        $overlap = $employee->leaveRequests()->whereIn('status', [LeaveStatus::Pending, LeaveStatus::Approved])
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore))
            ->whereDate('starts_on', '<=', $to)->whereDate('ends_on', '>=', $from)->exists();
        if ($overlap) {
            throw new BusinessRuleException('Une autre demande de congé couvre déjà une partie de cette période.', 'starts_on');
        }
    }
}
