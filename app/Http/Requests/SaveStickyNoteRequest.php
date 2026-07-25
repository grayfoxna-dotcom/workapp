<?php

namespace App\Http\Requests;

use App\Models\StickyNote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStickyNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stickyNote = $this->route('stickyNote');

        return $stickyNote instanceof StickyNote
            ? $this->user()->can('update', $stickyNote)
            : $this->user()->can('create', StickyNote::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:10000'],
            'color' => ['required', Rule::in(['yellow', 'rose', 'blue', 'green', 'violet'])],
            'remind_at' => ['nullable', 'date'],
            'reminder_status' => ['nullable', Rule::in(['pending', 'snoozed', 'completed', 'dismissed'])],
            'result' => ['nullable', 'string', 'max:10000'],
            'pinned_desktop' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'remind_at' => $this->input('remind_at') ?: null,
            'pinned_desktop' => $this->boolean('pinned_desktop'),
        ]);
    }
}
