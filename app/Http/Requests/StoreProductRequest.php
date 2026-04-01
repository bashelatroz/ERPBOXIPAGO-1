<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tcNombre' => ['required', 'string', 'max:255'],
            'tnPrecio' => ['required', 'numeric', 'min:0'],
            'tcDetalle' => ['required', 'string', 'max:2000'],
            'tnUnidad' => ['required', 'integer', 'in:1,2,3,4,5'],
            'tnContenidoUnidad' => ['required', 'numeric', 'min:0'],
            'tnPesoUnitarioGramos' => ['required', 'numeric', 'min:0'],
            'lbEstado' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tcNombre.required' => 'El nombre del producto es obligatorio.',
            'tnPrecio.required' => 'El precio es obligatorio.',
            'tnPrecio.numeric' => 'El precio debe ser numerico.',
            'tcDetalle.required' => 'El detalle del producto es obligatorio.',
            'tnUnidad.required' => 'Debes seleccionar una unidad.',
            'tnUnidad.in' => 'La unidad seleccionada no es valida.',
            'tnContenidoUnidad.required' => 'El contenido por unidad es obligatorio.',
            'tnContenidoUnidad.numeric' => 'El contenido por unidad debe ser numerico.',
            'tnPesoUnitarioGramos.required' => 'El peso unitario es obligatorio.',
            'tnPesoUnitarioGramos.numeric' => 'El peso unitario debe ser numerico.',
            'lbEstado.required' => 'Debes indicar el estado del producto.',
            'lbEstado.boolean' => 'El estado del producto no es valido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $state = $this->input('lbEstado');

        if (is_string($state)) {
            $normalized = strtolower(trim($state));
            $state = in_array($normalized, ['1', 'true', 'on', 'activo'], true) ? 1 : 0;
        }

        $this->merge([
            'lbEstado' => $state,
        ]);
    }

    public function productPayload(): array
    {
        return [
            'tcNombre' => (string) $this->validated('tcNombre'),
            'tnPrecio' => (float) $this->validated('tnPrecio'),
            'tcDetalle' => (string) $this->validated('tcDetalle'),
            'tnUnidad' => (int) $this->validated('tnUnidad'),
            'tnContenidoUnidad' => (float) $this->validated('tnContenidoUnidad'),
            'tnPesoUnitarioGramos' => (float) $this->validated('tnPesoUnitarioGramos'),
            'lbEstado' => (int) $this->validated('lbEstado'),
        ];
    }
}
