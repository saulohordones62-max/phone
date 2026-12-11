<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDashboardPreferencesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->active ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $modules = ['clients', 'devices', 'products', 'finance', 'docs', 'users'];
        $allowedModules = array_values(array_filter(
            $modules,
            fn (string $module): bool => $this->user()?->allowed($module, 'view') ?? false,
        ));

        return [
            'favorites' => ['required', 'array', 'max:6'],
            'favorites.*' => ['required', 'string', 'distinct', Rule::in($allowedModules)],
            'module_order' => ['required', 'array', 'size:6'],
            'module_order.*' => ['required', 'string', 'distinct', Rule::in($modules)],
            'compact' => ['required', 'boolean'],
            'layout' => ['required', Rule::in(['grid', 'list'])],
        ];
    }
}
