<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUploadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create_archive') || $this->user()->can('upload-dokumen');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'year' => [
                'required',
                'string',
                'digits:4',
                Rule::exists('archive_years', 'year')->where('is_active', true),
            ],
            'type' => 'required|in:masuk,keluar',
            'classification' => 'required|in:biasa,terbatas,rahasia',
            'file' => ['required', 'file', 'mimes:pdf,docx,doc,xlsx,xls,pptx,ppt,jpg,jpeg,png', 'max:51200'], // 50MB
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year.exists' => 'Tahun anggaran tidak tersedia atau sedang nonaktif.',
            'file.mimes' => 'Format berkas harus berupa PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, atau PNG.',
            'file.max' => 'Ukuran berkas tidak boleh melebihi 50 MB. Kompres file terlebih dahulu sebelum mengunggah.',
        ];
    }
}
