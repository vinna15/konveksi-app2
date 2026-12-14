@php
    $po = $order->isPo();
    $tampil = $order->designs->sortByDesc('created_at');
    $acc = $order->sudahAccDesain();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Kerja Desain — '.$order->kode_order"
            :subtitle="$po ? 'PO Penuh: unggah mockup untuk direview pelanggan.' : 'Makloon: nilai kelayakan teknis file pelanggan (bukan ACC final). Admin tidak mengubah desain pelanggan.'">
            <x-slot name="actions"><a href="{{ route('admin.orders.show', $order) }}" class="btn-secondary">Kembali</a></x-slot>
        </x-page-header>
    </x-slot>

    @if ($acc)
        <div class="mb-6 rounded-lg border border-emerald-200 bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">
            Desain final {{ $order->desainFinal()->namaVersi() }} sudah di-ACC dan terkunci.
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            @forelse ($tampil as $d)
                @php($cek = ! $po && $d->tipe_file === 'file_produksi_makloon' && $d->status_desain === 'menunggu_review' && ! $acc)
                <x-card x-data="{ revisi: false }">
                    <div class="flex flex-col gap-5 md:flex-row">
                        <div class="md:w-48">
                            @if ($d->isImage())
                                <a href="{{ $d->url() }}" target="_blank"><img src="{{ $d->url() }}" alt="{{ $d->namaVersi() }}" class="h-36 w-full rounded-lg border border-brand-line object-cover"></a>
                            @else
                                <div class="flex h-36 w-full flex-col items-center justify-center rounded-lg border border-dashed border-brand-line bg-slate-50 text-xs text-slate-500">
                                    <x-icon name="file" class="mb-2 h-7 w-7 text-slate-400" />
                                    @if ($d->url())<a href="{{ $d->url() }}" target="_blank" class="text-brand-steel hover:underline">Buka berkas</a>@else Tidak ada berkas @endif
                                </div>
                            @endif
                            @if ($d->link_eksternal)<a href="{{ $d->link_eksternal }}" target="_blank" rel="noopener" class="mt-2 block text-xs text-brand-steel hover:underline">Tautan Google Drive</a>@endif
                        </div>
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold">{{ $d->namaVersi() }} · {{ $d->tipeLabel() }}</h3>
                                @if ($d->tipe_file !== 'referensi_po')<x-status-badge group="design" :value="$d->status_desain" :label="$d->statusLabel()" />@endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Diunggah {{ $d->uploader?->nama }} · {{ $d->created_at->translatedFormat('d M Y H:i') }}</p>
                            @if ($d->catatan_revisi)
                                <div class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm"><p class="text-xs font-medium text-brand-ink">Catatan</p><p class="text-slate-600">{{ $d->catatan_revisi }}</p></div>
                            @endif

                            @if ($cek)
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.designs.acc', $d) }}" onsubmit="return confirm('Nyatakan file layak teknis? ACC final tetap oleh pelanggan.')">@csrf
                                        <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Tandai Layak Teknis</button>
                                    </form>
                                    <button type="button" @click="revisi = !revisi" class="btn-secondary">Minta Perbaikan</button>
                                </div>
                                <form x-show="revisi" x-cloak method="POST" action="{{ route('admin.designs.revision', $d) }}" class="mt-3 space-y-2">@csrf
                                    <x-form.textarea name="catatan_revisi" label="Alasan perbaikan (mis. file pecah, belum siap cetak)" required rows="3" />
                                    <button class="btn-primary btn-sm">Kirim ke Pelanggan</button>
                                </form>
                            @elseif (! $po && $d->tipe_file === 'file_produksi_makloon' && $d->status_desain === 'layak_teknis' && ! $acc)
                                <p class="mt-3 text-xs text-slate-500">Sudah dinyatakan layak teknis. Menunggu ACC final pelanggan.</p>
                            @endif
                        </div>
                    </div>
                </x-card>
            @empty
                <x-card><x-empty text="Belum ada berkas desain." /></x-card>
            @endforelse
        </div>

        <div>
            @if ($po && ! $acc)
                <x-card>
                    <x-slot name="title">Unggah Mockup Baru</x-slot>
                    <form method="POST" action="{{ route('admin.designs.mockup', $order) }}" enctype="multipart/form-data" class="space-y-4">@csrf
                        <div>
                            <label class="label" for="design_file">Berkas (JPG/PNG/PDF, maks. 10 MB)</label>
                            <input id="design_file" type="file" name="design_file" class="field" accept=".jpg,.jpeg,.png,.pdf">
                            @error('design_file')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <x-form.input name="link_eksternal" label="Atau tautan Google Drive" type="url" placeholder="https://drive.google.com/..." />
                        <button class="btn-primary w-full">Unggah Mockup</button>
                        <p class="hint">Versi (V1, V2, ...) dibuat otomatis. Versi lama menjadi kedaluwarsa.</p>
                    </form>
                </x-card>
            @elseif (! $po && ! $acc)
                <x-card><p class="text-sm text-slate-600">Menunggu pelanggan mengunggah file produksi, atau tinjau file yang sudah masuk di sebelah kiri.</p></x-card>
            @endif
        </div>
    </div>
</x-app-layout>