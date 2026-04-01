<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlanogramRequest;
use App\Services\Boxipago\PlanogramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ErpPlanogramController extends Controller
{
    public function store(StorePlanogramRequest $request, PlanogramService $planogramService): RedirectResponse
    {
        $result = $planogramService->createPlanogram(
            $request->session()->get('boxipago', []),
            $request->planogramPayload(),
        );

        if (($result['unauthorized'] ?? false) === true) {
            return $this->redirectToExpiredSessionLogin($request);
        }

        $redirectParameters = [
            'section' => 'planograma',
            'machine' => $request->integer('tnMaquina'),
        ];

        if (! $result['success']) {
            return redirect()
                ->route('erp.section', $redirectParameters)
                ->withInput()
                ->with('planogram_error', $result['message'])
                ->with('planogram_form_should_open', true);
        }

        return redirect()
            ->route('erp.section', $redirectParameters)
            ->with('planogram_status', $result['message']);
    }



    public function storeCells(Request $request, int $planogram, PlanogramService $planogramService): RedirectResponse
    {
        $validated = $request->validate([
            'machine' => ['required', 'integer', 'min:1'],
            'laCeldas' => ['required', 'string'],
        ], [
            'machine.required' => 'No se identifico la maquina del planograma.',
            'laCeldas.required' => 'No hay cambios para guardar.',
        ]);

        $decodedCells = json_decode((string) $validated['laCeldas'], true);

        if (! is_array($decodedCells) || $decodedCells === []) {
            return redirect()
                ->route('erp.section', [
                    'section' => 'planograma',
                    'machine' => (int) $validated['machine'],
                    'planogram' => $planogram,
                ])
                ->with('planogram_error', 'No hay cambios validos para guardar.');
        }

        $normalizedCells = collect($decodedCells)
            ->filter(fn ($cell): bool => is_array($cell))
            ->map(fn (array $cell): array => [
                'tnPlanogramaCelda' => (int) data_get($cell, 'tnPlanogramaCelda', 0),
                'tnProducto' => (int) data_get($cell, 'tnProducto', 0),
                'tnCantidad' => max((int) data_get($cell, 'tnCantidad', 0), 0),
            ])
            ->filter(fn (array $cell): bool => $cell['tnPlanogramaCelda'] > 0
                && $cell['tnProducto'] > 0)
            ->unique(fn (array $cell): string => (string) $cell['tnPlanogramaCelda'])
            ->values()
            ->all();

        if ($normalizedCells === []) {
            return redirect()
                ->route('erp.section', [
                    'section' => 'planograma',
                    'machine' => (int) $validated['machine'],
                    'planogram' => $planogram,
                ])
                ->with('planogram_error', 'No se pudieron preparar celdas validas para guardar.');
        }

        $result = $planogramService->assignProductsToCells(
            $request->session()->get('boxipago', []),
            $planogram,
            $normalizedCells,
        );

        if (($result['unauthorized'] ?? false) === true) {
            return $this->redirectToExpiredSessionLogin($request);
        }

        $redirectParameters = [
            'section' => 'planograma',
            'machine' => (int) $validated['machine'],
            'planogram' => $planogram,
        ];

        if (! $result['success']) {
            return redirect()
                ->route('erp.section', $redirectParameters)
                ->with('planogram_error', $result['message']);
        }

        return redirect()
            ->route('erp.section', $redirectParameters)
            ->with('planogram_status', $result['message']);
    }


    public function activate(Request $request, int $planogram, PlanogramService $planogramService): RedirectResponse
    {
        $validated = $request->validate([
            'machine' => ['required', 'integer', 'min:1'],
        ], [
            'machine.required' => 'No se identifico la maquina del planograma.',
        ]);

        $result = $planogramService->activatePlanogram(
            $request->session()->get('boxipago', []),
            $planogram,
        );

        if (($result['unauthorized'] ?? false) === true) {
            return $this->redirectToExpiredSessionLogin($request);
        }

        $redirectParameters = [
            'section' => 'planograma',
            'machine' => (int) $validated['machine'],
            'planogram' => $planogram,
        ];

        if (! $result['success']) {
            return redirect()
                ->route('erp.section', $redirectParameters)
                ->with('planogram_error', $result['message']);
        }

        return redirect()
            ->route('erp.section', $redirectParameters)
            ->with('planogram_status', $result['message']);
    }
    private function redirectToExpiredSessionLogin(Request $request): RedirectResponse
    {
        $request->session()->forget('boxipago');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors([
                'tcCorreo' => 'La sesion expiro. Vuelve a iniciar sesion.',
            ]);
    }
}
