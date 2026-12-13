@php
    $terakhir = $order->logSampleTerakhir();
    $menunggu = $order->sampleMenungguReview();
    $riwayat = $order->logs->whereIn('tahapan', ['pembuatan_sample', 'revisi_sample', 'acc_sample'])->reverse();
    $batasKonfirmasi = $menunggu ? $terakhir->created_at->copy()->addHours(config('konveksi.batas_konfirmasi_sample_jam')) : null;
    $gratisTersisa = $order->sisaKuotaRevisiGratis();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Review & ACC Sample — '.$order->kode_order"
            :subtitle="'Maksimal '.config('konveksi.kuota_revisi_sample_gratis').'x revisi gratis. Revisi berikutnya dikenai biaya tambahan.'">
            <x-slot name="actions"><a href="{{ route('customer.orders.show', $order) }}" class="btn-secondary">Kembali</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($menunggu)
                <x-card x-data="{ revisi: false }">
                    <x-slot name="title">Sample Menunggu Keputusan Anda</x-slot>
                    <div class="flex flex-col gap-5 md:flex-row">
                        <div class="md:w-64">
                            @if ($terakhir->fotoUrl())
                                <a href="{{ $terakhir->fotoUrl() }}" target="_blank"><img src="{{ $terakhir->fotoUrl() }}" alt="Foto sample" class="h-56 w-full rounded-lg border border-brand-line object-cover"></a>
                            @endif
                        </div>
                        <div class="flex-1 space-y-3 text-sm">
                            <p class="text-slate-600">{{ $terakhir->keterangan ?: 'Hasil pembuatan sample 1 pcs.' }}</p>
                            <p class="rounded-lg bg-[#FEF3C7] px-3 py-2 text-xs text-[#92400E]">
                                Mohon konfirmasi sebelum {{ $batasKonfirmasi->translatedFormat('d M Y H:i') }} ({{ config('konveksi.batas_konfirmasi_sample_jam') }} jam sejak sample diunggah).
                            </p>
                            <p class="text-xs text-slate-500">
                                Revisi gratis tersisa: <strong class="text-brand-ink">{{ $gratisTersisa }}</strong> dari {{ config('konveksi.kuota_revisi_sample_gratis') }}.
                                @if ($gratisTersisa === 0) Revisi berikutnya akan dikenai biaya tambahan sample. @endif
                            </p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <form method="POST" action="{{ route('customer.samples.acc', $order) }}" onsubmit="return confirm('ACC sample dan buka produksi massal?')">
                                    @csrf
                                    <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> ACC Sample</button>
                                </form>
                                <button type="button" @click="revisi = !revisi" class="btn-secondary">Minta Revisi</button>
                            </div>
                            <form x-show="revisi" x-cloak method="POST" action="{{ route('customer.samples.revision', $order) }}" class="space-y-2">
                                @csrf
                                <x-form.textarea name="catatan" label="Catatan revisi" required rows="3" />
                                <button class="btn-primary btn-sm">Kirim Catatan Revisi</button>
                            </form>
                        </div>
                    </div>
                </x-card>
            @else
                <x-card>
                    <p class="text-sm text-slate-600">
                        @if ($order->logTahapan('acc_sample'))
                            Sample sudah di-ACC. Produksi massal berjalan.
                        @elseif ($order->status_order === 'pembuatan_sample')
                            Admin sedang mengerjakan sample. Anda akan diminta meninjau setelah foto hasil diunggah.
                        @else
                            Tahap sample dibuka setelah DP terverifikasi.
                        @endif
                    </p>
                </x-card>
            @endif
        </div>

        <x-card>
            <x-slot name="title">Riwayat Sample</x-slot>
            @forelse ($riwayat as $log)
                <div class="mb-3 border-b border-brand-line pb-3 last:mb-0 last:border-0 last:pb-0">
                    <p class="text-sm font-medium text-brand-ink">{{ $log->tahapanLabel() }}</p>
                    <p class="text-xs text-slate-500">{{ $log->created_at->translatedFormat('d M Y H:i') }}</p>
                    @if ($log->keterangan)<p class="mt-1 text-xs text-slate-600">{{ $log->keterangan }}</p>@endif
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada aktivitas sample.</p>
            @endforelse
        </x-card>
    </div>
</x-app-layout>