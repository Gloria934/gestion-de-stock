<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockOperationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => [
                'sometimes',
                'string',
                Rule::in(['all', 'supply', 'sale', 'transfer']),
            ],
            'seller_id' => [
                'sometimes',
                'integer',
                'exists:sellers,id',
            ],
            'store_id' => [
                'sometimes',
                'integer',
                'exists:stores,id',
            ],
            'article_id' => [
                'sometimes',
                'integer',
                'exists:articles,id',
            ],
            'date_from' => [
                'sometimes',
                'date',
            ],
            'date_to' => [
                'sometimes',
                'date',
                'after_or_equal:date_from',
            ],
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
            'page' => [
                'sometimes',
                'integer',
                'min:1',
            ],
        ];
    }
}
