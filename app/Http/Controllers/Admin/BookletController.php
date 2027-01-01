<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanBooklet;
use App\Support\BookletPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** The repayment booklets: printed or saved once paid. The payment itself is made with the cards. */
class BookletController extends Controller
{
    public function pdf(Request $request, LoanBooklet $booklet)
    {
        $booklet->load(['loanApplication' => fn ($loan) => $loan->with(['user.zone', 'user.sacco', 'repayments', 'guarantors'])]);
        if ($booklet->cancelled_at || ! in_array($booklet->loanApplication->status, [...LoanBooklet::LOANS, 'completed'], true)) {
            return redirect()->route('admin.cards.create', ['user_id' => $booklet->user_id])->with('error', __('bkt_no_print'));
        }

        $format = in_array($request->query('format'), BookletPdf::FORMATS, true) ? $request->query('format') : 'a5';
        $file = new BookletPdf($booklet);
        $pdf = $file->make($format);
        $content = $pdf->output();
        $booklet->markPrinted($request->user());

        return response($content, 200, [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => ($request->boolean('save') ? 'attachment' : 'inline') . '; filename="' . $file->name($format) . '"',
        ]);
    }

    /** A payment typed by mistake. Once printed, a booklet cannot be cancelled. */
    public function cancel(LoanBooklet $booklet)
    {
        $done = DB::transaction(function () use ($booklet) {
            $booklet = LoanBooklet::whereKey($booklet->id)->lockForUpdate()->first();
            if ($booklet->printed_at || $booklet->cancelled_at) {
                return false;
            }
            $booklet->update(['cancelled_at' => now()]);
            // The receipt is kept, the money is no longer counted
            $booklet->payment->update(['status' => 'reversed']);

            return true;
        });

        return redirect()->route('admin.cards.create', ['user_id' => $booklet->user_id])->with($done ? 'success' : 'error', __($done ? 'bkt_cancel_ok' : 'bkt_cancel_no'));
    }
}
