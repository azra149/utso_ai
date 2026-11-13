<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BudgetItem;
use App\Models\BudgetPayment;
use App\Support\BudgetSync;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\BudgetPayment;
use App\Support\BudgetSync;

class BudgetPaymentController extends Controller
{
    public function store(Request $request, BudgetItem $item)
    {
        $data = $request->validate([
            'vendor'        => 'required|string|max:150',
            'invoice_no'    => 'nullable|string|max:80',
            'invoice_date'  => 'nullable|date',
            'amount'        => 'required|numeric|min:0.01|max:1000000000',
            'status'        => ['required', Rule::in(BudgetPayment::STATUSES)],
            'payment_date'  => 'required_if:status,Ödendi|nullable|date',
            'document_note' => 'nullable|string|max:255',
        ], [
            'payment_date.required_if' => 'Ödendi olarak kaydedilen ödemede ödeme tarihi zorunludur.',
        ]);

        $data['project_id'] = $item->project_id;
        $odeme = $item->payments()->create($data);

        BudgetSync::gorev($item->task_id);

        $yanit = redirect()->route('admin.budget.edit', $item->id)->with('success', 'Ödeme kaydı eklendi.');

        $benzer = BudgetSync::benzerler($odeme);
        if ($benzer->isNotEmpty()) {
            $yanit->with('error', 'Dikkat: bu satıcı ve fatura numarası ' . $benzer->count()
                . ' başka kayıtta da var. Çifte finansman olabilir, kontrol edin.');
        }

        return $yanit;
    }

    public function destroy(BudgetPayment $payment)
    {
        $item = $payment->item;
        $payment->delete();

        BudgetSync::gorev($item->task_id, true);

        return redirect()->route('admin.budget.edit', $item->id)->with('success', 'Ödeme kaydı silindi.');
    }
}