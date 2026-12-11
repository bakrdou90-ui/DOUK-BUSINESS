{{-- Onglets des ressources humaines --}}
<nav class="tabs" aria-label="Ressources humaines">
    <a href="{{ route('hr.employees.index') }}" @class(['tab', 'active' => request()->routeIs('hr.employees.*')])>Personnel</a>
    <a href="{{ route('hr.leaves.index') }}" @class(['tab', 'active' => request()->routeIs('hr.leaves.*')])>Congés et absences</a>
    <a href="{{ route('hr.payslips.index') }}" @class(['tab', 'active' => request()->routeIs('hr.payslips.*')])>Paie</a>
    <a href="{{ route('hr.contributions.index') }}" @class(['tab', 'active' => request()->routeIs('hr.contributions.*')])>Paramètres de paie</a>
</nav>
