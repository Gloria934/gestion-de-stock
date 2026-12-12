<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_store_id' => [
                'required',
                'integer',
                'exists:stores,id',
            ],
            'destination_store_id' => [
                'required',
                'integer',
                'different:source_store_id',
                'exists:stores,id',
            ],
            'article_id' => [
                'required',
                'integer',
                'exists:articles,id',
            ],
            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],
            'reason' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }
}
