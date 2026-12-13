<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $aktif = Order::with(['designs', 'appointment', 'logs'])
            ->where('customer_id', $user->id)->aktif()->get();

        $kpi = [
            'aktif' => $aktif->count(),
            'review_desain' => $aktif->filter(fn (Order $o) => $o->isPo()
                && $o->designs->where('tipe_file', 'mockup_po')->where('status_desain', 'menunggu_review')->isNotEmpty())->count(),
            'perbaikan_file' => $aktif->filter(fn (Order $o) => ! $o->isPo() && $o->status_order === 'revisi')->count(),
            'jadwal' => $aktif->filter(fn (Order $o) => $o->sudahAccDesain() && ! $o->sudahDeal()
                && (! $o->appointment || $o->appointment->status_appointment === 'reschedule'))->count(),
            'bayar_dp' => $aktif->filter(fn (Order $o) => $o->sudahDeal() && ! $o->sudahDpLunas())->count(),
            'review_sample' => $aktif->filter(fn (Order $o) => $o->sampleMenungguReview())->count(),
            'pelunasan' => $aktif->filter(fn (Order $o) => $o->sudahQc() && $o->status_pembayaran !== 'lunas')->count(),
            'bahan_rusak' => $aktif->filter(fn (Order $o) => $o->materials()->where('status_pengadaan', 'bahan_rusak')->exists())->count(),
        ];

        $terbaru = Order::where('customer_id', $user->id)->latest()->take(5)->get();

        return view('customer.dashboard', compact('kpi', 'terbaru'));
    }
}