<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'purchase_order_id' => ['required', Rule::exists('t_purchase_orders', 'id')],
            'warehouse_id' => ['required', Rule::exists('m_warehouses', 'id')],
            'received_date' => 'required|date',
            'supplier_do_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.po_item_id' => [ // ID dari purchase_order_items
                'required', 
                Rule::exists('t_purchase_order_items', 'id')
            ],
            'items.*.quantity_received' => 'required|numeric|min:0.0001',
        ];
    }
}