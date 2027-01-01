<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
    <a href="{{ route('school.finances.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.index') ? 'btn-primary' : 'btn-light' }}">
        Vue d'ensemble
    </a>
    <a href="{{ route('school.finances.payments.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.payments.*', 'school.finances.receipts.*') ? 'btn-primary' : 'btn-light' }}">
        Paiements & reçus
    </a>
    <a href="{{ route('school.finances.invoices.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.invoices.*') ? 'btn-primary' : 'btn-light' }}">
        Factures
    </a>
    <a href="{{ route('school.finances.installments.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.installments.*') ? 'btn-primary' : 'btn-light' }}">
        Échéanciers
    </a>
    <a href="{{ route('school.finances.contracts.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.contracts.*') ? 'btn-primary' : 'btn-light' }}">
        Contrats élèves
    </a>
    <a href="{{ route('school.finances.fees.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.fees.*') ? 'btn-primary' : 'btn-light' }}">
        Tarifs & frais
    </a>
    <a href="{{ route('school.finances.levels.index', $school->slug) }}"
       class="btn {{ request()->routeIs('school.finances.levels.*') ? 'btn-primary' : 'btn-light' }}">
        Niveaux
    </a>
</div>
