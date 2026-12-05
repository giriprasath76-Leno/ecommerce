<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogueWriteRequest extends FormRequest
{
    public function definition(): array
    {
        $module = config('catalogue_admin.'.$this->route('module'));
        abort_unless(is_array($module), 404);

        return $module;
    }

    public function authorize(): bool
    {
        $module = $this->definition();
        if (! isset($module['write']) || ($this->route('id') && ($module['append_only'] ?? false))) {
            return false;
        }

        $user = $this->user();
        $permission = $this->route('module') === 'products' && ! $this->route('id')
            ? 'catalogue.create' : $module['write'];

        return $user?->hasPermission($permission) === true;
    }

    public function rules(): array
    {
        $rules = $this->definition()['rules'];
        if ($this->route('id') && $this->route('module') === 'media') {
            $rules['file'] = str_replace('required|', 'nullable|', $rules['file']);
        }

        return [
            ...$rules,
            'reason' => $this->route('module') === 'price-preview' ? 'nullable|string|max:255' : 'required|string|max:255',
        ];
    }
}
