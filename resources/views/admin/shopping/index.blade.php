<x-app-layout>
    <x-slot name="header"><x-page-header title="Kebutuhan Belanja Bahan" subtitle="Hanya pesanan yang DP-nya sudah valid. Diurutkan dari tenggat terdekat." /></x-slot>

    @error('ids')<div class="mb-4 rounded-lg bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]">{{ $message }}</div>@enderror

    <form method="POST" action="{{ route('admin.shopping.bought') }}" enctype="multipart/form-data">
        @csrf
        <x-card flush>
            @if ($items->isEmpty())
                <x-empty text="Tidak ada bahan yang perlu dibeli." />
            @else
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th class="w-10"></th><th>Tenggat</th><th>Pesanan</th><th>Bahan</th><th>Jumlah</th><th>Merek aktual</th><th class="w-40">Harga beli (Rp)</th><th>Foto nota</th></tr></thead>
                        <tbody>
                        @foreach ($items as $m)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $m->id }}" class="rounded border-brand-line text-brand-navy" @checked(in_array($m->id, old('ids', [])))></td>
                                <td>{{ $m->order->tanggal_tenggat?->translatedFormat('d M Y') ?? '-' }}
                                    @if ($m->order->deadlineDekat())<x-badge tone="danger">dekat</x-badge>@endif</td>
                                <td class="tabular font-medium text-brand-ink">{{ $m->order->kode_order }}<span class="block text-xs font-normal text-slate-500">{{ $m->order->customer?->nama }}</span></td>
                                <td>{{ $m->nama_bahan }}<span class="block text-xs text-slate-500">{{ $m->kategoriLabel() }}</span></td>
                                <td>{{ $m->jumlah_kebutuhan }}</td>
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
                <div class="flex justify-end border-t border-brand-line px-5 py-3">
                    <button class="btn-primary">Tandai Sudah Dibeli</button>
                </div>
            @endif
        </x-card>
    </form>

    <x-card flush class="mt-6">
        <x-slot name="title">Terakhir dibeli</x-slot>
        @if ($riwayat->isEmpty())
            <x-empty text="Belum ada riwayat belanja." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Pesanan</th><th>Bahan</th><th>Merek</th><th class="num">Harga beli</th><th>Nota</th></tr></thead>
                    <tbody>
                    @foreach ($riwayat as $m)
                        <tr>
                            <td class="tabular">{{ $m->order->kode_order }}</td><td>{{ $m->nama_bahan }}</td><td>{{ $m->merek_bahan ?? '-' }}</td>
                            <td class="num">@rp($m->biaya_belanja)</td>
                            <td class="text-xs">@if ($m->fotoNotaUrl())<a href="{{ $m->fotoNotaUrl() }}" target="_blank" class="text-brand-steel hover:underline">Lihat</a>@else - @endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>