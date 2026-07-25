<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveStickyNoteRequest;
use App\Models\StickyNote;
use App\Services\StickyNoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StickyNoteController extends Controller
{
    public function __construct(private readonly StickyNoteService $notes) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', StickyNote::class);

        $notes = StickyNote::query()
            ->whereBelongsTo($request->user())
            ->when($request->filled('status'), fn ($query) => $query->where('reminder_status', $request->string('status')))
            ->orderByRaw('pinned_desktop DESC')
            ->orderByRaw('remind_at IS NULL, remind_at ASC')
            ->latest('updated_at')
            ->get();

        return view('sticky-notes.index', [
            'notes' => $notes,
            'dueCount' => $notes->filter->isDue()->count(),
            'pinnedCount' => $notes->where('pinned_desktop', true)->count(),
        ]);
    }

    public function store(SaveStickyNoteRequest $request): RedirectResponse
    {
        $this->notes->create($request->validated(), $request->user());

        return back()->with('success', 'Đã tạo stick note.');
    }

    public function update(SaveStickyNoteRequest $request, StickyNote $stickyNote): RedirectResponse
    {
        $this->notes->update($stickyNote, $request->validated());

        return back()->with('success', 'Đã cập nhật stick note.');
    }

    public function destroy(Request $request, StickyNote $stickyNote): RedirectResponse
    {
        $this->authorize('delete', $stickyNote);
        $this->notes->delete($stickyNote);

        return back()->with('success', 'Đã xóa stick note.');
    }
}
