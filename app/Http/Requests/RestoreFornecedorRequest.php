<?php

namespace App\Http\Requests;

use App\Models\Fornecedor;
use Illuminate\Foundation\Http\FormRequest;

class RestoreFornecedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('fornecedor');

        return $target instanceof Fornecedor && ($this->user()?->can('restore', $target) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirmacao' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmacao.boolean' => 'A confirmação de restauração informada é inválida.',
        ];
    }
}
