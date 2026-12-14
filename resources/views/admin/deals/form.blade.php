@php
    $deal = $order->sudahDeal();
    $siapDeal = $order->sudahAccDesain() && ! $deal && ! in_array($order->status_order, ['selesai', 'batal'], true);
    $biayaSampleDefault = old('biaya_sample_awal', $order->biaya_sample_awal);
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Deal — '.$order->kode_order" :subtitle="$order->customer?->nama.' · '.$order->ringkasanProduk()">
            <x-slot name="actions"><a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary">Detail Pesanan</a></x-slot>
        </x-page-header>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-1">
            <x-card>
                <x-slot name="title">Status Deal</x-slot>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between"><dt>Desain</dt><dd class="font-medium text-brand-ink">{{ $order->sudahAccDesain() ? 'ACC final '.$order->desainFinal()->namaVersi() : 'Belum di-ACC' }}</dd></div>
                    <div class="flex justify-between"><dt>Deal</dt><dd class="font-medium text-brand-ink">{{ $deal ? $order->tanggal_deal->translatedFormat('d M Y H:i') : 'Belum dicatat' }}</dd></div>
                </dl>
                @if ($deal && $order->catatan_deal)
                    <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $order->catatan_deal }}</p>
                @endif
            </x-card>

            @include('partials.order-timeline')
        </div>

        <div class="lg:col-span-2">
            @if ($deal)
                <div class="rounded-lg border border-emerald-200 bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">Deal sudah dicatat. Spesifikasi pesanan kini read-only bagi pelanggan.</div>
                <div class="mt-6">@include('partials.order-summary', ['tampilPelanggan' => true])</div>
            @elseif ($siapDeal)
                <x-card>
                    <x-slot name="title">Catat Deal</x-slot>
                    <form method="POST" action="{{ route('admin.deals.store', $order) }}" class="space-y-6"
                          x-data="{ sample: {{ old('butuh_sample', $order->butuh_sample) ? 'true' : 'false' }}, kirim: '{{ old('metode_pengiriman', $order->metode_pengiriman ?? 'ambil_sendiri') }}' }">
                        @csrf
                        <div>
                            <p class="mb-2 text-sm font-medium text-brand-ink">Harga satuan per baris ukuran</p>
                            <div class="overflow-x-auto rounded-lg border border-brand-line">
                                <table class="tbl">
                                    <thead><tr><th>Model</th><th>Ukuran</th><th>Varian</th><th>Dimensi (cm)</th><th class="num">Jumlah</th><th class="w-44">Harga satuan (Rp)</th></tr></thead>
                                    <tbody>
                                    @foreach ($order->sizes as $s)
                                        <tr>
                                            <td class="font-medium text-brand-ink">{{ $s->model_pakaian }}<span class="block text-xs font-normal text-slate-500">{{ $s->kategoriLabel() }}</span></td>
                                            <td>{{ $s->ukuran }}</td>
                                            <td>{{ $s->varian ?? '-' }}</td>
                                            <td class="text-xs">
                                                @foreach ($s->dimensiTampil() as $label => $nilai)<span class="block">{{ $label }}: @cm($nilai)</span>@endforeach
                                            </td>
                                            <td class="num">{{ $s->jumlah_awal }}</td>
                                            <td><input type="number" min="1" step="1" name="harga[{{ $s->id }}]" value="{{ old('harga.'.$s->id, $s->harga_satuan) }}" class="field text-right" required></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @error('harga.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @error('harga')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label class="flex items-center gap-2 text-sm font-medium text-brand-ink">
                                    <input type="checkbox" name="butuh_sample" value="1" x-model="sample" class="rounded border-brand-line text-brand-navy"> Pelanggan butuh sample 1 pcs
                                </label>
                                <p class="hint">Sample dikerjakan setelah DP. Revisi gratis maks. {{ config('konveksi.kuota_revisi_sample_gratis') }}x.</p>
                            </div>
                            <div x-show="sample" x-cloak>
                                <label class="label" for="biaya_sample_awal">Biaya sample awal (Rp)</label>
                                <input id="biaya_sample_awal" type="number" min="0" name="biaya_sample_awal" value="{{ $biayaSampleDefault }}" class="field">
                                @error('biaya_sample_awal')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="label" for="metode_pengiriman">Metode pengiriman</label>
                                <select id="metode_pengiriman" name="metode_pengiriman" x-model="kirim" class="field">
                                    <option value="ambil_sendiri">Ambil sendiri</option>
                                    <option value="diantar_kurir">Diantar kurir / ekspedisi</option>
                                </select>
                            </div>
                            <x-form.input name="tanggal_tenggat" label="Tanggal tenggat" type="date" :value="$order->tanggal_tenggat?->format('Y-m-d')" required />

                            <div class="sm:col-span-2" x-show="kirim === 'diantar_kurir'" x-cloak>
                                <x-form.textarea name="alamat_pengiriman" label="Alamat pengiriman" rows="2" :value="$order->alamat_pengiriman" />
                            </div>
                            <div class="sm:col-span-2">
                                <x-form.textarea name="catatan_deal" label="Catatan kesepakatan" rows="3" :value="$order->catatan_deal" />
                            </div>
                        </div>

                        <div class="flex items-center justify-between rounded-lg bg-brand-mist px-4 py-3 text-sm text-brand-navy">
                            <span>Setelah disimpan, spesifikasi pelanggan menjadi read-only dan tagihan DP (minimal 50% produksi + sample) terbit.</span>
                        </div>
                        <div class="flex justify-end"><button class="btn-primary" onclick="return confirm('Catat Deal? Spesifikasi akan terkunci.')">Simpan Deal</button></div>
                    </form>
                </x-card>
            @else
                <x-card><p class="text-sm text-slate-600">Deal dapat dicatat setelah desain di-ACC final oleh pelanggan.</p></x-card>
                <div class="mt-6">@include('partials.order-summary', ['tampilPelanggan' => true])</div>
            @endif
        </div>
    </div>
</x-app-layout>