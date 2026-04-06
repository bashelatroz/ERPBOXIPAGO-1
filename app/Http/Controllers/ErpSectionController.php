<?php

namespace App\Http\Controllers;

use App\Services\Boxipago\ProductService;
use App\Services\Erp\SectionDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ErpSectionController extends Controller
{
    private const SECTIONS = [
        'tablero' => 'TABLERO',
        'productos' => 'PRODUCTOS',
        'maquinas' => 'MAQUINAS',
        'planograma' => 'PLANOGRAMA',
        'pedidos' => 'VENTAS',
        'usuarios' => 'USUARIOS',
        'alertas' => 'ALERTAS',
    ];

    public function show(
        Request $request,
        string $section,
        ProductService $productService,
        SectionDataService $sectionDataService,
    ): View|RedirectResponse {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);

        $productsData = in_array($section, ['productos', 'planograma'], true)
            ? $productService->getProductsData(
                $request->session()->get('boxipago', []),
                $request->integer('page', 1),
                $request->url(),
                $request->except('page'),
            )
            : null;

        $machinesData = $section === 'maquinas'
            ? $sectionDataService->getMachinesData($request)
            : null;

        $planogramData = $section === 'planograma'
            ? $sectionDataService->getPlanogramData($request)
            : null;

        $salesData = $section === 'pedidos'
            ? $sectionDataService->getSalesData($request)
            : null;

        if ($this->shouldExpireSession($productsData, $machinesData, $planogramData, $salesData)) {
            return $this->redirectToExpiredSessionLogin($request);
        }

        return view('erp.section', [
            'currentSection' => $section,
            'currentSectionLabel' => self::SECTIONS[$section],
            'sections' => self::SECTIONS,
            'userEmail' => data_get($request->session()->get('boxipago'), 'email'),
            'productsData' => $productsData,
            'machinesData' => $machinesData,
            'planogramData' => $planogramData,
            'salesData' => $salesData,
        ]);
    }

    private function shouldExpireSession(?array ...$datasets): bool
    {
        foreach ($datasets as $dataset) {
            if (($dataset['unauthorized'] ?? false) === true) {
                return true;
            }
        }

        return false;
    }

    private function redirectToExpiredSessionLogin(Request $request): RedirectResponse
    {
        $request->session()->forget('boxipago');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'tcCorreo' => 'La sesion expiro. Vuelve a iniciar sesion.',
        ]);
    }
}
