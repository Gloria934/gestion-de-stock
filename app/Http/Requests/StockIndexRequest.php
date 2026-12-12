<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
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
            'status' => [
                'sometimes',
                'string',
                Rule::in(['all', 'low', 'normal']),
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
