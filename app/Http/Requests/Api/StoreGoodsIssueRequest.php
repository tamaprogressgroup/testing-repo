<?php
namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreGoodsIssueRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
          
            'warehouse_id' => ['required', Rule::exists('m_warehouses', 'id')],
            'issue_date' => 'required|date',
            'reference_type' => 'nullable|string|max:255',
            'reference_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => ['required', Rule::exists('m_items', 'id')],
            'items.*.quantity' => 'required|numeric|min:0.0001',
        ];
    }
}