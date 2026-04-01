<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlanogramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tnMaquina' => ['required', 'integer', 'min:1'],
            'tnTipoMaquina' => ['required', 'integer', 'min:1'],
            'tnFilas' => ['required', 'integer', 'min:1'],
            'tnColumnas' => ['required', 'integer', 'min:1'],
            'tcNombreVersion' => ['nullable', 'string', 'max:255'],
            'lbEstado' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tnMaquina.required' => 'Debes seleccionar una maquina.',
            'tnMaquina.integer' => 'La maquina seleccionada no es valida.',
            'tnTipoMaquina.required' => 'Debes indicar el tipo de maquina.',
            'tnTipoMaquina.integer' => 'El tipo de maquina no es valido.',
            'tnFilas.required' => 'Las filas del planograma son obligatorias.',
            'tnFilas.integer' => 'Las filas del planograma deben ser numericas.',
            'tnColumnas.required' => 'Las columnas del planograma son obligatorias.',
            'tnColumnas.integer' => 'Las columnas del planograma deben ser numericas.',
            'tcNombreVersion.max' => 'El nombre o version no puede superar los 255 caracteres.',
            'lbEstado.boolean' => 'El estado del planograma no es valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $state = $this->input('lbEstado', 1);

        if (is_string($state)) {
            $normalized = strtolower(trim($state));
            $state = in_array($normalized, ['1', 'true', 'on', 'activo'], true) ? 1 : 0;
        }

        $version = $this->input('tcNombreVersion');

        if (is_string($version) && trim($version) === '') {
            $version = null;
        }

        $this->merge([
            'lbEstado' => $state,
            'tcNombreVersion' => $version,
        ]);
    }

    public function planogramPayload(): array
    {
        return [
            'tnMaquina' => (int) $this->validated('tnMaquina'),
            'tnTipoMaquina' => (int) $this->validated('tnTipoMaquina'),
            'tnFilas' => (int) $this->validated('tnFilas'),
            'tnColumnas' => (int) $this->validated('tnColumnas'),
            'tcNombreVersion' => $this->validated('tcNombreVersion'),
            'lbEstado' => (bool) ($this->validated('lbEstado') ?? true),
        ];
    }
}
