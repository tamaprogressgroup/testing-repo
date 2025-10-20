<?php
namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreGoodsTransferRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'from_warehouse_id' => ['required', 'different:to_warehouse_id', Rule::exists('m_warehouses', 'id')],
            'to_warehouse_id' => ['required', Rule::exists('m_warehouses', 'id')],
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => ['required', Rule::exists('m_items', 'id')],
            'items.*.quantity' => 'required|numeric|min:0.0001',
        ];
    }
}