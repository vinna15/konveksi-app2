<x-app-layout>
    <x-slot name="header"><x-page-header title="Kebutuhan Belanja Bahan" subtitle="Kebutuhan sejenis dari banyak pesanan digabung. Hanya pesanan dengan DP terpenuhi; urut tenggat terdekat. Pembelian boleh bertahap." /></x-slot>

    @error('ids')<div class="mb-4 rounded-lg bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]">{{ $message }}</div>@enderror

    <form method="POST" action="{{ route('admin.shopping.bought') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @forelse ($grup as $g)
            <x-card flush>
                <x-slot name="title">{{ $g->nama_bahan }}{{ $g->merek_bahan ? ' — '.$g->merek_bahan : '' }}</x-slot>
                <x-slot name="actions">
                    <span class="text-xs text-slate-500">{{ $g->kategori }} · total sisa <strong class="text-brand-ink">{{ $g->total_sisa + 0 }} {{ $g->satuan }}</strong> dari {{ $g->total_kebutuhan + 0 }} {{ $g->satuan }}</span>
                </x-slot>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th class="w-10"></th><th>Tenggat</th><th>Pesanan</th><th class="num">Sisa</th><th class="w-28">Dibeli kali ini</th><th>Merek aktual</th><th class="w-40">Harga beli (Rp)</th><th>Foto nota</th></tr></thead>
                        <tbody>
                        @foreach ($g->baris as $m)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $m->id }}" class="rounded border-brand-line text-brand-navy" @checked(in_array($m->id, old('ids', [])))></td>
                                <td>{{ $m->order->tanggal_tenggat?->translatedFormat('d M Y') ?? '-' }}
                                    @if ($m->order->deadlineDekat())<x-badge tone="danger">dekat</x-badge>@endif</td>
                                <td class="tabular font-medium text-brand-ink">{{ $m->order->kode_order }}<span class="block text-xs font-normal text-slate-500">{{ $m->order->customer?->nama }}</span></td>
                                <td class="num">{{ $m->sisaBeli() + 0 }} {{ $m->satuan }}<span class="block text-xs text-slate-500">dibeli {{ $m->jumlah_dibeli + 0 }}</span></td>
                                <td>
                                    <input type="number" step="0.01" min="0.01" max="{{ $m->sisaBeli() }}" name="items[{{ $m->id }}][jumlah_dibeli]" value="{{ old("items.{$m->id}.jumlah_dibeli") }}" class="field text-right">
                                    @error("items.{$m->id}.jumlah_dibeli")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </td>
                                <td><input name="items[{{ $m->id }}][merek_bahan]" value="{{ old("items.{$m->id}.merek_bahan", $m->merek_bahan) }}" class="field"></td>
                                <td>
                                    <input type="number" min="0" name="items[{{ $m->id }}][biaya_belanja]" value="{{ old("items.{$m->id}.biaya_belanja") }}" class="field text-right">
                                    @error("items.{$m->id}.biaya_belanja")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </td>
                                <td><input type="file" name="items[{{ $m->id }}][foto_nota]" class="field text-xs"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @empty
            <x-card><x-empty text="Tidak ada bahan yang perlu dibeli." /></x-card>
        @endforelse

        @if ($grup->isNotEmpty())
            <div class="flex justify-end">
                <button class="btn-primary">Catat Pembelian</button>
            </div>
        @endif
    </form>

    <x-card flush class="mt-6">
        <x-slot name="title">Pembelian terakhir</x-slot>
        @if ($riwayat->isEmpty())
            <x-empty text="Belum ada riwayat belanja." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Pesanan</th><th>Bahan</th><th>Merek</th><th class="num">Dibeli</th><th class="num">Total biaya</th><th>Nota terakhir</th></tr></thead>
                    <tbody>
                    @foreach ($riwayat as $m)
                        <tr>
                            <td class="tabular">{{ $m->order->kode_order }}</td><td>{{ $m->nama_bahan }}</td><td>{{ $m->merek_bahan ?? '-' }}</td>
                            <td class="num">{{ $m->jumlah_dibeli + 0 }} {{ $m->satuan }}</td><td class="num">@rp($m->biaya_belanja)</td>
                            <td class="text-xs">@if ($m->fotoNotaUrl())<a href="{{ $m->fotoNotaUrl() }}" target="_blank" class="text-brand-steel hover:underline">Lihat</a>@else - @endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>