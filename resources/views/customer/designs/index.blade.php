@php
    $po = $order->isPo();
    $tampil = $order->designs->sortByDesc('created_at');
    $acc = $order->sudahAccDesain();
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Review & ACC Desain — '.$order->kode_order"
            :subtitle="$po ? 'Tinjau mockup dari desainer. Setelah di-ACC, desain terkunci.' : 'Admin memeriksa kelayakan teknis file Anda; ACC final tetap keputusan Anda.'">
            <x-slot name="actions">
                <a href="{{ route('customer.orders.show', $order) }}" class="btn-secondary">Kembali</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    @if ($acc)
        <div class="mb-6 rounded-lg border border-emerald-200 bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]">
            Desain final {{ $order->desainFinal()->namaVersi() }} sudah di-ACC dan terkunci sebagai acuan produksi.
        </div>
    @endif

    <div class="space-y-4">
        @forelse ($tampil as $d)
            @php($menunggu = $d->status_desain === 'menunggu_review' && ! $acc)
            @php($siapAccMakloon = $d->status_desain === 'layak_teknis' && ! $acc)
            <x-card x-data="{ revisi: false }">
                <div class="flex flex-col gap-5 md:flex-row">
                    <div class="md:w-56">
                        @if ($d->isImage())
                            <a href="{{ $d->url() }}" target="_blank"><img src="{{ $d->url() }}" alt="Desain {{ $d->namaVersi() }}" class="h-44 w-full rounded-lg border border-brand-line object-cover"></a>
                        @else
                            <div class="flex h-44 w-full flex-col items-center justify-center rounded-lg border border-dashed border-brand-line bg-slate-50 text-center text-xs text-slate-500">
                                <x-icon name="file" class="mb-2 h-8 w-8 text-slate-400" />
                                @if ($d->url())<a href="{{ $d->url() }}" target="_blank" class="text-brand-steel hover:underline">Buka berkas</a>@else Tidak ada berkas @endif
                            </div>
                        @endif
                        @if ($d->link_eksternal)
                            <a href="{{ $d->link_eksternal }}" target="_blank" rel="noopener" class="mt-2 block text-xs text-brand-steel hover:underline">Tautan Google Drive</a>
                        @endif
                    </div>

                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold">{{ $d->namaVersi() }} · {{ $d->tipeLabel() }}</h3>
                            @if ($d->tipe_file !== 'referensi_po')
                                <x-status-badge group="design" :value="$d->status_desain" :label="$d->statusLabel()" />
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Diunggah {{ $d->uploader?->nama }} · {{ $d->created_at->translatedFormat('d M Y H:i') }}</p>

                        @if ($d->catatan_revisi)
                            <div class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                <p class="text-xs font-medium text-brand-ink">Catatan</p>
                                <p class="text-slate-600">{{ $d->catatan_revisi }}</p>
                            </div>
                        @endif

                        {{-- PO Penuh: pelanggan menekan ACC / minta revisi pada mockup terbaru --}}
                        @if ($po && $d->tipe_file === 'mockup_po' && $menunggu)
                            <div class="mt-4 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('customer.designs.acc', $d) }}"
                                      onsubmit="return confirm('ACC desain final? Setelah di-ACC desain terkunci.')">
                                    @csrf
                                    <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> ACC Desain Final</button>
                                </form>
                                <button type="button" @click="revisi = !revisi" class="btn-secondary">Minta Revisi</button>
                            </div>
                            <form x-show="revisi" x-cloak method="POST" action="{{ route('customer.designs.revision', $d) }}" class="mt-3 space-y-2">
                                @csrf
                                <x-form.textarea name="catatan_revisi" label="Catatan revisi" required rows="3" />
                                <button class="btn-primary btn-sm">Kirim Catatan Revisi</button>
                            </form>
                        @endif

                        {{-- Makloon: ACC final hanya setelah Admin menyatakan layak teknis (AC33) --}}
                        @if (! $po && $d->tipe_file === 'file_produksi_makloon')
                            @if ($siapAccMakloon)
                                <p class="mt-3 text-xs text-slate-600">Admin menyatakan file ini layak teknis. Anda dapat meng-ACC final atau mengunggah versi baru.</p>
                                <form method="POST" action="{{ route('customer.designs.acc', $d) }}" class="mt-3"
                                      onsubmit="return confirm('ACC file final? Setelah di-ACC file terkunci.')">
                                    @csrf
                                    <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> ACC File Final</button>
                                </form>
                            @elseif ($menunggu)
                                <p class="mt-3 text-xs text-slate-500">Menunggu pengecekan kelayakan teknis oleh Admin. ACC belum dapat dilakukan.</p>
                            @endif
                        @endif
                    </div>
                </div>
            </x-card>
        @empty
            <x-card><x-empty text="Belum ada berkas desain." /></x-card>
        @endforelse

        @if ($po && ! $acc && $order->designs->where('tipe_file', 'mockup_po')->isEmpty())
            <p class="text-sm text-slate-500">Desainer sedang menyiapkan mockup V1 berdasarkan referensi Anda.</p>
        @endif

        {{-- Makloon: unggah versi perbaikan --}}
        @if (! $po && ! $acc)
            <x-card>
                <x-slot name="title">Unggah Versi Baru File Desain</x-slot>
                <form method="POST" action="{{ route('customer.designs.store', $order) }}" enctype="multipart/form-data" class="grid gap-5 md:grid-cols-2">
                    @csrf
                    <div>
                        <label for="design_file" class="label">File desain (CDR, AI, PDF, PNG, JPG)</label>
                        <input id="design_file" name="design_file" type="file" accept=".jpg,.jpeg,.png,.pdf,.cdr,.ai" class="field !p-2 text-xs">
                        @error('design_file')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <x-form.input name="link_eksternal" label="Atau tautan Google Drive" type="url" placeholder="https://drive.google.com/..." />
                    <x-form.textarea name="catatan" label="Catatan perbaikan" class="md:col-span-2" rows="2" />
                    <div class="md:col-span-2"><button class="btn-primary">Kirim Versi Baru</button></div>
                </form>
            </x-card>
        @endif
    </div>
</x-app-layout>