<?php

namespace App\Http\Requests;

use App\Enums\NoteStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateNoteStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regla 3: el estado solo puede ser pending, in_progress o completed.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(NoteStatus::class)],
        ];
    }
}
