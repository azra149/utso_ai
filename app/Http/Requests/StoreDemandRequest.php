<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDemandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Kullanıcının bu isteği yapmaya yetkisi var
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'author' => 'required|string|max:100',
            'description' => 'required|string|min:10',
            'document' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:10240', // Max 10MB
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Talep veya başlık alanı zorunludur.',
            'category.required' => 'Lütfen bir kategori seçiniz.',
            'author.required' => 'Ekleyen/Yazar bilgisi gereklidir.',
            'description.required' => 'Açıklama alanı boş bırakılamaz.',
            'description.min' => 'Açıklama en az 10 karakter olmalıdır.',
            'document.mimes' => 'Yüklenen dosya yalnızca PDF, Word veya Excel formatında olabilir.',
            'document.max' => 'Dosya boyutu en fazla 10 MB olmalıdır.',
        ];
    }
}