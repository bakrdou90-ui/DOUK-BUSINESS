{{-- Détail d'un bulletin ($payslip, $money) --}}
<table class="table payslip-table">
    <thead><tr><th>Rubrique</th><th class="num">Base</th><th class="num">Taux sal.</th><th class="num">Retenue salarié</th><th class="num">Taux pat.</th><th class="num">Part patronale</th></tr></thead>
    <tbody>
        <tr><td>Salaire de base</td><td class="num"></td><td></td><td class="num">{{ $money($payslip->base_salary) }}</td><td></td><td></td></tr>
        @if ((float) $payslip->overtime)<tr><td>Heures supplémentaires</td><td></td><td></td><td class="num">{{ $money($payslip->overtime) }}</td><td></td><td></td></tr>@endif
        @if ((float) $payslip->bonuses)<tr><td>Primes</td><td></td><td></td><td class="num">{{ $money($payslip->bonuses) }}</td><td></td><td></td></tr>@endif
        <tr><th>Salaire brut</th><td></td><td></td><th class="num">{{ $money($payslip->gross) }}</th><td></td><td></td></tr>
        @foreach ($payslip->details ?? [] as $line)
            <tr>
                <td>{{ $line['name'] }}</td>
                <td class="num">{{ $money($line['base']) }}</td>
                <td class="num">{{ (float) $line['employee_rate'] ? App\Support\Format::quantity($line['employee_rate']).' %' : '' }}</td>
                <td class="num">{{ $line['employee'] ? '− '.$money($line['employee']) : '' }}</td>
                <td class="num">{{ (float) $line['employer_rate'] ? App\Support\Format::quantity($line['employer_rate']).' %' : '' }}</td>
                <td class="num">{{ $line['employer'] ? $money($line['employer']) : '' }}</td>
            </tr>
        @endforeach
        @if ((float) $payslip->allowances)<tr><td>Indemnités non soumises (transport…)</td><td></td><td></td><td class="num">+ {{ $money($payslip->allowances) }}</td><td></td><td></td></tr>@endif
        @if ((float) $payslip->advances)<tr><td>Avances et retenues diverses</td><td></td><td></td><td class="num">− {{ $money($payslip->advances) }}</td><td></td><td></td></tr>@endif
    </tbody>
    <tfoot>
        <tr><th>Net à payer</th><td></td><td></td><th class="num">{{ $money($payslip->net_pay) }}</th><td></td><th class="num">{{ $money($payslip->employer_contributions) }}</th></tr>
    </tfoot>
</table>
