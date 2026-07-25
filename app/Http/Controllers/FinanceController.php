<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('finance.view'), 403);

        $month = $request->string('month')->value() ?: now()->format('Y-m');
        $query = FinancialTransaction::query()
            ->with('creator:id,name')
            ->whereYear('transaction_date', substr($month, 0, 4))
            ->whereMonth('transaction_date', substr($month, 5, 2));
        $transactions = (clone $query)->latest('transaction_date')->latest()->get();

        return view('admin.finance', [
            'transactions' => $transactions,
            'income' => $transactions->where('type', 'income')->sum('amount'),
            'expense' => $transactions->where('type', 'expense')->sum('amount'),
            'month' => $month,
            'canManage' => $request->user()->hasPermission('finance.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403);
        $transaction = FinancialTransaction::create([
            ...$this->validated($request),
            'created_by' => $request->user()->id,
        ]);
        $this->audit->log($request, 'finance.created', $transaction, ['amount' => $transaction->amount]);

        return back()->with('success', 'Đã ghi nhận giao dịch.');
    }

    public function update(Request $request, FinancialTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403);
        $transaction->update($this->validated($request));
        $this->audit->log($request, 'finance.updated', $transaction);

        return back()->with('success', 'Đã cập nhật giao dịch.');
    }

    public function destroy(Request $request, FinancialTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403);
        $this->audit->log($request, 'finance.deleted', $transaction, ['amount' => $transaction->amount]);
        $transaction->delete();

        return back()->with('success', 'Đã xóa giao dịch.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999999'],
            'transaction_date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
