<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PosCheckoutRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class SellerController extends Controller
{
    /**
     * Tab 1: Toko & Kasir POS.
     */
    public function shop(Request $request): View
    {
        $products = Product::where('is_active', true)->orderBy('name', 'asc')->get();

        // Stok Tertipis (Urutkan dari stok paling sedikit)
        $thinnestProducts = Product::where('is_active', true)
            ->orderBy('stock', 'asc')
            ->limit(5)
            ->get();

        $recentPosOrder = null;
        if ($request->session()->has('last_order_id')) {
            $recentPosOrder = Order::with('items')->find($request->session()->get('last_order_id'));
        }

        $unpaidOrdersCount = Order::where('status', 'pending')->count();

        return view('seller.shop', compact('products', 'thinnestProducts', 'recentPosOrder', 'unpaidOrdersCount'));
    }

    /**
     * Process Kasir POS transaction.
     */
    public function posCheckout(PosCheckoutRequest $request, OrderService $orderService): RedirectResponse
    {
        try {
            $order = $orderService->createPosOrder(Auth::user(), $request->validated());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('seller.history')
            ->with('success', "Transaksi Kasir POS Berhasil! Struk #{$order->order_number} tercetak.")
            ->with('last_order_id', $order->id);
    }

    /**
     * Tab 2: Edit & Manajemen Produk (Create, Update, Delete).
     */
    public function products(Request $request): View
    {
        $search = $request->input('search');
        $query = Product::orderBy('id', 'desc');

        if ($search) {
            $query->where('name', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%");
        }

        $products = $query->get();
        $categories = ['Sembako', 'Makanan Ringan', 'Minuman', 'Kebutuhan Rumah', 'Bumbu Dapur', 'Lainnya'];

        return view('seller.products', compact('products', 'categories', 'search'));
    }

    /**
     * Store new product.
     */
    public function storeProduct(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(5);
        $validated['is_active'] = true;

        Product::create($validated);

        return back()->with('success', "Barang '{$validated['name']}' berhasil ditambahkan ke etalase!");
    }

    /**
     * Update product.
     */
    public function updateProduct(UpdateProductRequest $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $product->update($request->validated());

        return back()->with('success', "Barang '{$product->name}' berhasil diperbarui!");
    }

    /**
     * Delete product.
     */
    public function destroyProduct(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $name = $product->name;
        $product->delete();

        return back()->with('success', "Barang '{$name}' berhasil dihapus dari etalase.");
    }

    /**
     * Tab 3: History (Penjualan Toko, Pelunasan Pesanan & Download Struk).
     */
    public function history(Request $request): View
    {
        $statusFilter = $request->input('status');
        $query = Order::with(['items', 'seller', 'user'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('id', 'desc');

        if ($request->filled('source')) {
            $query->where('source', $request->input('source'));
        }

        if ($statusFilter && in_array($statusFilter, ['pending', 'paid', 'cancelled'], true)) {
            $query->where('status', $statusFilter);
        }

        $orders = $query->get();

        $totalCount = Order::count();
        $unpaidCount = Order::where('status', 'pending')->count();
        $paidCount = Order::where('status', 'paid')->count();
        $cancelledCount = Order::where('status', 'cancelled')->count();

        $highlightOrderId = session('last_order_id');
        $highlightOrder = $highlightOrderId ? Order::with(['items', 'seller', 'user'])->find($highlightOrderId) : null;

        return view('seller.history', compact(
            'orders',
            'highlightOrder',
            'statusFilter',
            'totalCount',
            'unpaidCount',
            'paidCount',
            'cancelledCount'
        ));
    }

    /**
     * Mark a pending customer order as paid (Lunas) by Seller.
     */
    public function markOrderPaid(Request $request, int $id, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'cash_received' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = Order::with('user')->findOrFail($id);
        $cashReceived = isset($validated['cash_received']) ? (float) $validated['cash_received'] : null;

        try {
            $settled = $orderService->markAsPaid($order, Auth::user(), $cashReceived);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('seller.history')
            ->with('success', "Pesanan #{$settled->order_number} berhasil dilunaskan! Pendapatan telah dicatat.")
            ->with('last_order_id', $settled->id);
    }

    /**
     * Download receipt PDF or render thermal print view.
     */
    public function downloadReceipt(Request $request, int $id, ReceiptService $receiptService): mixed
    {
        $order = Order::findOrFail($id);

        return $receiptService->buildReceiptResponse($order, $request->query('mode'));
    }
}
