<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Approval Pengecekan Mobil Tangki — {{ $inspection->code() }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-mark.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f1f5f9; }
        h1, h2, h3 { font-family: 'Hanken Grotesk', sans-serif; }
    </style>
</head>
<body class="text-on-surface antialiased">
    <div class="mx-auto max-w-3xl px-4 py-8">
        <div class="mb-4 flex items-center gap-sm">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-outline-variant bg-white p-1 overflow-hidden">
                <img src="{{ asset('images/logo-mark.png') }}" alt="Logo PT. Prakarsa Alam Segar" class="h-full w-full object-contain">
            </div>
            <div>
                <p class="text-label-md font-bold uppercase tracking-widest text-secondary">PT. Prakarsa Alam Segar — Command Center</p>
                <h1 class="text-title-lg font-bold text-on-surface">Approval Pengecekan Mobil Tangki</h1>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-4 flex items-start gap-sm rounded-xl border border-emerald-200 bg-emerald-50 px-md py-sm text-body-sm font-medium text-emerald-800">
                <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('warning'))
            <div class="mb-4 flex items-start gap-sm rounded-xl border border-amber-200 bg-amber-50 px-md py-sm text-body-sm font-medium text-amber-800">
                <span class="material-symbols-outlined text-[20px] text-amber-600">warning</span>
                <span>{{ session('warning') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-md py-sm text-body-sm text-red-700">
                <p class="font-bold">Periksa kembali isian Anda:</p>
                <ul class="mt-xs list-disc pl-md">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $statusClass = match ($inspection->status) {
                'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'rejected' => 'bg-red-50 text-red-700 border-red-200',
                default => 'bg-amber-50 text-amber-700 border-amber-200',
            };
        @endphp

        <div class="mb-4 rounded-2xl border border-outline-variant bg-white p-lg shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div>
                    <p class="font-mono text-body-sm text-secondary">{{ $inspection->code() }}</p>
                    <h2 class="text-headline-md font-bold text-on-surface">{{ $inspection->plate_number }} — {{ $inspection->driver_name }}</h2>
                    <p class="text-body-sm text-secondary">Petugas: {{ $inspection->user?->name ?? '-' }} · {{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB</p>
                </div>
                <span class="inline-flex items-center rounded-full border px-3 py-1 text-label-md font-bold {{ $statusClass }}">
                    {{ \App\Models\TankInspection::STATUSES[$inspection->status] ?? $inspection->status }}
                </span>
            </div>

            <dl class="mt-md grid grid-cols-1 gap-md border-t border-outline-variant pt-md text-body-sm sm:grid-cols-2">
                <div>
                    <dt class="text-label-md text-secondary">Perusahaan</dt>
                    <dd class="font-semibold text-on-surface">{{ $inspection->company ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-label-md text-secondary">Email Approver</dt>
                    <dd class="font-semibold text-on-surface">{{ $approverEmail }}</dd>
                </div>
            </dl>

            @if($inspection->notes)
                <div class="mt-md rounded-xl border border-outline-variant bg-slate-50 p-sm">
                    <p class="text-label-md text-secondary">Catatan Petugas</p>
                    <p class="mt-xs text-body-sm text-on-surface">{{ $inspection->notes }}</p>
                </div>
            @endif
        </div>

        <div class="mb-4 rounded-2xl border border-outline-variant bg-white p-lg shadow-sm">
            <h3 class="mb-md text-title-lg font-bold text-on-surface">Hasil Checklist</h3>
            <div class="space-y-sm">
                @foreach($inspection->answers as $answer)
                    <div class="rounded-xl border border-outline-variant bg-slate-50 p-sm">
                        <div class="flex items-start justify-between gap-sm">
                            <p class="text-body-sm font-bold text-on-surface">{{ $answer->item_name }}</p>
                            <span class="inline-flex flex-shrink-0 items-center rounded-full border px-2 py-0.5 text-label-sm font-bold {{ $answer->result === 'ok' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                                {{ \App\Models\TankInspection::RESULTS[$answer->result] ?? $answer->result }}
                            </span>
                        </div>
                        @if($answer->notes)
                            <p class="mt-xs text-label-md text-secondary">{{ $answer->notes }}</p>
                        @endif
                        @if(! empty($answerPhotoUrls[$answer->id]))
                            <div class="mt-sm flex flex-wrap gap-sm">
                                @foreach($answerPhotoUrls[$answer->id] as $index => $url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener">
                                        <img src="{{ $url }}" alt="Dokumentasi {{ $answer->item_name }} {{ $index + 1 }}"
                                             class="h-24 w-24 rounded-xl border border-outline-variant object-cover">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        @if($inspection->isPending() && $approveUrl && $rejectUrl)
            <div class="rounded-2xl border border-outline-variant bg-white p-lg shadow-sm">
                <h3 class="mb-md text-title-lg font-bold text-on-surface">Berikan Keputusan</h3>
                <form method="POST" action="{{ $approveUrl }}" class="space-y-sm">
                    @csrf
                    <label for="approval_notes" class="block text-body-sm font-bold text-on-surface">
                        Catatan Approval <span class="text-secondary font-normal">(wajib diisi jika menolak)</span>
                    </label>
                    <textarea id="approval_notes" name="approval_notes" rows="3" maxlength="2000"
                              placeholder="Tulis catatan persetujuan atau alasan penolakan..."
                              class="w-full resize-none rounded-xl border border-outline-variant bg-slate-50 px-sm py-xs text-body-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/10">{{ old('approval_notes') }}</textarea>

                    <div class="flex flex-col gap-sm sm:flex-row sm:justify-end">
                        <button type="submit" formaction="{{ $rejectUrl }}"
                                class="inline-flex items-center justify-center gap-xs rounded-xl bg-red-600 px-md py-sm text-body-sm font-bold text-white shadow-sm transition-all hover:opacity-90 active:scale-[0.98]">
                            <span class="material-symbols-outlined text-[18px]">cancel</span>
                            Tolak Pengecekan
                        </button>
                        <button type="submit" formaction="{{ $approveUrl }}"
                                class="inline-flex items-center justify-center gap-xs rounded-xl bg-emerald-600 px-md py-sm text-body-sm font-bold text-white shadow-sm transition-all hover:opacity-90 active:scale-[0.98]">
                            <span class="material-symbols-outlined text-[18px]">check_circle</span>
                            Setujui Pengecekan
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div class="rounded-2xl border border-outline-variant bg-white p-lg shadow-sm">
                <h3 class="mb-md text-title-lg font-bold text-on-surface">Keputusan Approval</h3>
                <dl class="grid grid-cols-1 gap-md text-body-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-label-md text-secondary">Status</dt>
                        <dd class="font-bold text-on-surface">{{ \App\Models\TankInspection::STATUSES[$inspection->status] ?? $inspection->status }}</dd>
                    </div>
                    <div>
                        <dt class="text-label-md text-secondary">Waktu Approval</dt>
                        <dd class="text-on-surface">{{ $inspection->approved_at?->format('d M Y, H:i') }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-label-md text-secondary">Email Approver</dt>
                        <dd class="text-on-surface">{{ $inspection->approval_email ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-label-md text-secondary">Catatan Approval</dt>
                        <dd class="mt-xs rounded-xl border border-outline-variant bg-slate-50 p-sm text-on-surface">{{ $inspection->approval_notes ?: '-' }}</dd>
                    </div>
                </dl>
            </div>
        @endif
    </div>
</body>
</html>
