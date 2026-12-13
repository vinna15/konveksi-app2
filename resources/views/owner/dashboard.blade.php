<x-app-layout>
    <div class="space-y-6">
        <x-greeting :nama="auth()->user()->nama" :sub="'Ringkasan kinerja usaha bulan '.now()->translatedFormat('F Y').'.'" />

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-stat-card :value="\App\Support\Format::rupiah($ringkasan['omzet'])" label="Omzet bulan ini" hint="Pembayaran valid" icon="wallet" />
            <x-stat-card :value="\App\Support\Format::rupiah($ringkasan['modal'])" label="Modal bahan" hint="Belanja bahan konveksi" icon="cart" />
            <x-stat-card :value="\App\Support\Format::rupiah($ringkasan['laba'])" label="Laba bersih" hint="Omzet - modal bahan" icon="chart" />
            <x-stat-card :value="$kpi['aktif']" label="Pesanan aktif" hint="Belum selesai / batal" :href="route('owner.monitoring.index')" icon="package" />
            <x-stat-card :value="$ringkasan['pesanan_baru']" label="Pesanan baru" hint="Bulan ini" icon="plus" />
            <x-stat-card :value="$ringkasan['pesanan_selesai']" label="Pesanan selesai" hint="Bulan ini" icon="check" />
            <x-stat-card :value="$kpi['deadline']" label="Deadline dekat" :hint="'Dalam '.config('konveksi.tenggat_dekat_hari').' hari'" tone="alert" icon="clock" />
            <x-stat-card :value="$kpi['belum_lunas']" label="Belum lunas" hint="Pesanan aktif ber-Deal" tone="alert" icon="alert" />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <x-card class="lg:col-span-2">
                <x-slot name="title">Omzet vs Modal (6 bulan)</x-slot>
                <div class="h-72"><canvas data-chart='@json($chartTren)'></canvas></div>
            </x-card>
            <x-card>
                <x-slot name="title">Kualitas QC bulan ini</x-slot>
                @if ($ringkasan['qc']['total'] > 0)
                    <div class="h-56"><canvas data-chart='@json($chartQc)'></canvas></div>
                    <p class="mt-3 text-center text-xs text-slate-500">Lolos {{ $ringkasan['qc']['rasio_lolos'] }}% · Reject {{ $ringkasan['qc']['rasio_reject'] }}%</p>
                @else
                    <x-empty text="Belum ada data QC bulan ini." />
                @endif
            </x-card>
        </div>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('reports.index') }}" class="btn-primary">Buka Laporan Lengkap</a>
            <a href="{{ route('owner.monitoring.index') }}" class="btn-secondary">Monitoring Pesanan</a>
            <a href="{{ route('owner.staff.index') }}" class="btn-secondary">Kelola Staf</a>
        </div>
    </div>
</x-app-layout>