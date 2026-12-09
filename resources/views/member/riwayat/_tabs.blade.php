<div class="mb-lg flex items-center gap-sm border-b border-outline-variant">
    <a href="{{ route('member.riwayat') }}"
       class="border-b-2 px-sm py-sm text-body-md font-bold transition-colors {{ request()->routeIs('member.riwayat') ? 'border-primary text-primary' : 'border-transparent text-secondary hover:text-on-surface' }}">
        Riwayat Scan
    </a>
    <a href="{{ route('member.riwayat.checkpoints') }}"
       class="border-b-2 px-sm py-sm text-body-md font-bold transition-colors {{ request()->routeIs('member.riwayat.checkpoints') ? 'border-primary text-primary' : 'border-transparent text-secondary hover:text-on-surface' }}">
        Status Checkpoint
    </a>
</div>
