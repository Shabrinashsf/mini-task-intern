<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalog\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('categories', 'name')->ignore($this->route('category')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                function (string $attribute, mixed $value, \Closure $fail) {
                    $category = $this->route('category');

                    if (! $category instanceof Category) {
                        return;
                    }

                    if ((int) $value === $category->id) {
                        $fail('Kategori tidak bisa menjadi induk dari dirinya sendiri.');
                    } elseif ($category->children()->exists()) {
                        $fail('Kategori yang sudah memiliki subkategori tidak bisa dijadikan subkategori.');
                    }
                },
            ],
        ];
    }
}
