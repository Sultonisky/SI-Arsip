<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArchiveYearRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manage_archive_years') || $this->user()->can('manage-arsip');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'year' => [
                'sometimes',
                'required',
                'string',
                'digits:4',
                Rule::unique('archive_years', 'year')->ignore($this->route('archiveYear')),
            ],
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
        ];
    }
}
