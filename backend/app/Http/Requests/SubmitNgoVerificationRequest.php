<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitNgoVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ngo'
            && $this->user()?->ngoProfile !== null;
    }

    public function rules(): array
    {
        return [
            'evidence_reference' => ['required_without:evidence_file', 'nullable', 'string', 'max:2000'],
            'evidence_file' => [
                'required_without:evidence_reference',
                'nullable',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:5120',
            ],
            'evidence_image' => [
                'nullable',
                'image',
                'mimetypes:image/jpeg,image/png',
                'dimensions:max_width=4000,max_height=4000',
                'max:5120',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
