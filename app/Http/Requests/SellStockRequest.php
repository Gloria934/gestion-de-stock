<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SellStockRequest extends FormRequest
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
            'seller_id' => [
                'required',
                'integer',
                'exists:sellers,id',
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
