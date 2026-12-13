<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Pesanan Saya" subtitle="Pantau semua pesanan PO Penuh dan Makloon Anda.">
            <x-slot name="actions">
                <a href="{{ route('customer.orders.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat Pesanan</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <x-card flush>
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-brand-line px-5 py-4">
            <div class="w-full sm:w-56">
                <label class="label" for="q">Cari kode</label>
                <input id="q" name="q" value="{{ request('q') }}" class="field" placeholder="PO-2026-001">
            </div>
            <div class="w-full sm:w-56">
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="field">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Order::STATUS_LABEL as $k => $v)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-secondary">Terapkan</button>
        </form>

        @if ($orders->isEmpty())
            <x-empty text="Tidak ada pesanan yang cocok." />
        @else
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Kode</th><th>Jenis</th><th>Model</th><th class="num">Jumlah</th><th>Tenggat</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($orders as $o)
                        <tr>
                            <td class="tabular font-medium text-brand-ink">{{ $o->kode_order }}</td>
                            <td>{{ $o->jenisLabel() }}</td>
                            <td>{{ $o->jenis_produk }}</td>
                            <td class="num">{{ $o->jumlah_total }} pcs</td>
                            <td>
                                {{ $o->tanggal_tenggat?->translatedFormat('d M Y') ?? '-' }}
                                @if ($o->deadlineDekat())<x-badge tone="danger">&lt; {{ config('konveksi.tenggat_dekat_hari') }} hari</x-badge>@endif
                            </td>
                            <td><x-status-badge group="order" :value="$o->status_order" :label="$o->statusLabel()" /></td>
                            <td><x-status-badge group="payment" :value="$o->status_pembayaran" :label="$o->paymentLabel()" /></td>
                            <td class="text-right"><a href="{{ route('customer.orders.show', $o) }}" class="btn-secondary btn-sm">Detail</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-brand-line px-5 py-3">{{ $orders->links() }}</div>
        @endif
    </x-card>
</x-app-layout>