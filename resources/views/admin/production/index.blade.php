<x-app-layout>
    <x-slot name="header"><x-page-header title="Produksi" subtitle="Pesanan dalam tahap sample dan produksi, urut tenggat terdekat." /></x-slot>

    <x-card flush>
        @if ($orders->isEmpty())
            <x-empty text="Tidak ada pesanan yang sedang dikerjakan." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Tenggat</th><th>Pesanan</th><th>Pelanggan</th><th class="num">Jumlah</th><th>Status</th><th>Tahap terakhir</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($orders as $o)
                        @php($terakhir = $o->logs->last())
                        <tr>
                            <td>{{ $o->tanggal_tenggat?->translatedFormat('d M Y') ?? '-' }} @if ($o->deadlineDekat())<x-badge tone="danger">dekat</x-badge>@endif</td>
                            <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                            <td>{{ $o->customer?->nama }}</td>
                            <td class="num">{{ $o->jumlah_total }} pcs</td>
                            <td><x-status-badge group="order" :value="$o->status_order" :label="$o->statusLabel()" /></td>
                            <td>{{ $terakhir?->tahapanLabel() ?? '-' }}</td>
                            <td class="text-right"><a href="{{ route('admin.production.show', $o) }}" class="btn-secondary btn-sm">Kelola</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>