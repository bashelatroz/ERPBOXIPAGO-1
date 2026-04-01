<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Services\Boxipago\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ErpProductController extends Controller
{
    public function store(StoreProductRequest $request, ProductService $productService): RedirectResponse
    {
        $result = $productService->createProduct(
            $request->session()->get('boxipago', []),
            $request->productPayload(),
        );

        if (($result['unauthorized'] ?? false) === true) {
            return $this->redirectToExpiredSessionLogin($request);
        }

        if (! $result['success']) {
            return redirect()
                ->route('erp.section', 'productos')
                ->withInput()
                ->with('product_error', $result['message'])
                ->with('product_form_should_open', true);
        }

        return redirect()
            ->route('erp.section', 'productos')
            ->with('product_status', $result['message']);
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
