<?php

namespace App\Http\Requests;

use App\Models\Produto;
use Illuminate\Foundation\Http\FormRequest;

class RestoreProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('produto');

        return $target instanceof Produto && ($this->user()?->can('restore', $target) ?? false);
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
