<div class="mb-md flex items-center gap-sm border-b border-outline-variant">
    <a href="{{ route('patrol-history.index') }}"
       class="border-b-2 px-sm py-sm text-body-sm font-bold transition-colors {{ request()->routeIs('patrol-history.index') ? 'border-primary text-primary' : 'border-transparent text-secondary hover:text-on-surface' }}">
        Riwayat Scan
    </a>
    <a href="{{ route('patrol-history.report') }}"
       class="border-b-2 px-sm py-sm text-body-sm font-bold transition-colors {{ request()->routeIs('patrol-history.report') ? 'border-primary text-primary' : 'border-transparent text-secondary hover:text-on-surface' }}">
        Report Patroli
    </a>
</div>
