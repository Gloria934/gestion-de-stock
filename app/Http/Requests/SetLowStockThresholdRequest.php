<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetLowStockThresholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_id' => [
                'required',
                'integer',
                'exists:stores,id',
            ],
            'article_id' => [
                'required',
                'integer',
                'exists:articles,id',
            ],
            'threshold' => [
                'required',
                'integer',
                'min:0',
            ],
        ];
    }
}
