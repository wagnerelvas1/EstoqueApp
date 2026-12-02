<?php

namespace App\Http\Requests;

use App\Services\AppearanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppearanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'theme' => [
                'required',
                'string',
                Rule::in([
                    AppearanceService::THEME_LIGHT,
                    AppearanceService::THEME_DARK,
                ]),
            ],
        ];
    }

    /**
     * Get custom validation messages in pt-BR.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme.required' => 'Selecione o tema desejado para a interface.',
            'theme.string' => 'O formato do tema informado é inválido.',
            'theme.in' => 'O tema selecionado deve ser claro (light) ou escuro (dark).',
        ];
    }
}
