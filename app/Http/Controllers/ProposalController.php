<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('proposals.view'), 403);

        $canManage = $request->user()->hasPermission('proposals.manage');
        $proposals = Proposal::query()
            ->with(['creator:id,name', 'reviewer:id,name'])
            ->when(! $canManage, fn ($query) => $query->where('creator_id', $request->user()->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(20);

        return view('admin.proposals', compact('proposals', 'canManage'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('proposals.submit'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'category' => ['required', Rule::in(['process', 'product', 'cost', 'workplace', 'other'])],
            'priority' => ['required', Rule::in(['low', 'normal', 'high'])],
        ]);

        $proposal = Proposal::create([...$data, 'creator_id' => $request->user()->id]);
        $this->audit->log($request, 'proposal.created', $proposal, ['title' => $proposal->title]);

        return back()->with('success', 'Đã gửi đề xuất.');
    }

    public function update(Request $request, Proposal $proposal): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('proposals.manage'), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'reviewing', 'approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $proposal->update([
            ...$data,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        $this->audit->log($request, 'proposal.reviewed', $proposal, ['status' => $proposal->status]);

        return back()->with('success', 'Đã cập nhật đề xuất.');
    }

    public function destroy(Request $request, Proposal $proposal): RedirectResponse
    {
        $allowed = $request->user()->hasPermission('proposals.manage')
            || ($proposal->creator_id === $request->user()->id && $proposal->status === 'new');
        abort_unless($allowed, 403);

        $this->audit->log($request, 'proposal.deleted', $proposal, ['title' => $proposal->title]);
        $proposal->delete();

        return back()->with('success', 'Đã xóa đề xuất.');
    }
}
