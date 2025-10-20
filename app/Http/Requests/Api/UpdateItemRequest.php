<?php
namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Item; 

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
     
        $itemId = $this->route('item') instanceof Item ? $this->route('item')->id : $this->route('item');

        return [
            'sku' => [
                'required', 
                'string', 
                'max:50', 
              
                Rule::unique('m_items', 'sku')->ignore($itemId) 
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'unit_of_measure' => 'required|string|max:10',
        ];
    }
}