<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserCheckoutRequest;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class UserController extends Controller
{
    /**
     * Tab 1: Belanja (Shopping Catalog).
     */
    public function shop(Request $request): View
    {
        $search = $request->input('search');
        $selectedCategory = $request->input('category', 'Semua');

        $categories = Product::where('is_active', true)
            ->distinct()
            ->pluck('category')
            ->toArray();

        $query = Product::where('is_active', true);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($selectedCategory && $selectedCategory !== 'Semua') {
            $query->where('category', $selectedCategory);
        }

        $products = $query->orderBy('id', 'desc')->get();
        $cartCount = Cart::where('user_id', Auth::id())->sum('quantity');

        return view('user.shop', compact('products', 'categories', 'search', 'selectedCategory', 'cartCount'));
    }

    /**
     * Tab 2: Keranjang (Shopping Cart).
     */
    public function cart(): View
    {
        $user = Auth::user();
        $carts = Cart::with('product')
            ->where('user_id', $user->id)
            ->get();

        // Update items that might have gone out of stock
        foreach ($carts as $cart) {
            if ($cart->product && $cart->product->stock <= 0 && $cart->is_selected) {
                $cart->is_selected = false;
                $cart->save();
            }
        }

        $selectedTotal = $carts->where('is_selected', true)
            ->filter(fn ($c) => $c->product && $c->product->stock > 0)
            ->sum(fn ($c) => (float) $c->product->price * $c->quantity);

        return view('user.cart', compact('carts', 'selectedTotal'));
    }

    /**
     * Add product to cart.
     */
    public function addToCart(Request $request): RedirectResponse
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = Product::findOrFail($request->product_id);

        if ($product->stock <= 0) {
            return back()->with('error', "Maaf, stok {$product->name} sedang habis.");
        }

        $qty = (int) ($request->quantity ?? 1);
        $cart = Cart::where('user_id', Auth::id())->where('product_id', $product->id)->first();

        if ($cart) {
            $cart->quantity = min($cart->quantity + $qty, $product->stock);
            $cart->is_selected = true;
            $cart->save();
        } else {
            Cart::create([
                'user_id' => Auth::id(),
                'product_id' => $product->id,
                'quantity' => min($qty, $product->stock),
                'is_selected' => true,
            ]);
        }

        return back()->with('success', "{$product->name} berhasil ditambahkan ke keranjang!");
    }

    /**
     * Update cart item quantity or selected status.
     */
    public function updateCart(Request $request, int $id): RedirectResponse
    {
        $cart = Cart::with('product')->where('user_id', Auth::id())->findOrFail($id);

        if ($request->has('action')) {
            if ($request->action === 'increment') {
                if ($cart->quantity < $cart->product->stock) {
                    $cart->increment('quantity');
                } else {
                    return back()->with('error', "Stok maksimal {$cart->product->stock} tercapai.");
                }
            } elseif ($request->action === 'decrement') {
                if ($cart->quantity > 1) {
                    $cart->decrement('quantity');
                } else {
                    $cart->delete();
                    return back()->with('success', 'Barang dihapus dari keranjang.');
                }
            } elseif ($request->action === 'toggle_select') {
                if ($cart->product->stock > 0) {
                    $cart->is_selected = !$cart->is_selected;
                    $cart->save();
                } else {
                    return back()->with('error', 'Barang habis tidak dapat dicentang.');
                }
            }
        }

        return back();
    }

    /**
     * Remove item from cart.
     */
    public function removeFromCart(int $id): RedirectResponse
    {
        Cart::where('user_id', Auth::id())->where('id', $id)->delete();
        return back()->with('success', 'Barang berhasil dihapus dari keranjang.');
    }

    /**
     * Process checkout for selected cart items or buy-now direct item.
     */
    public function checkout(UserCheckoutRequest $request, OrderService $orderService): RedirectResponse
    {
        try {
            $order = $orderService->createUserOrder(Auth::user(), $request->validated());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.history')->with('success', "Pesanan #{$order->order_number} berhasil dibuat dengan status Belum Lunas. Menunggu konfirmasi pelunasan dari Seller.");
    }

    /**
     * Tab 3: History (Pesanan Saya).
     */
    public function history(): View
    {
        $orders = Order::with(['items', 'seller', 'user'])
            ->where('user_id', Auth::id())
            ->orderBy('id', 'desc')
            ->get();

        return view('user.history', compact('orders'));
    }

    /**
     * Cancel an unpaid (pending) order owned by the authenticated user.
     */
    public function cancelOrder(int $id, OrderService $orderService): RedirectResponse
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);

        try {
            $cancelled = $orderService->cancelByUser($order, Auth::user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('user.history')
            ->with('success', "Pesanan #{$cancelled->order_number} berhasil dibatalkan dan stok barang dikembalikan.");
    }

    /**
     * Download receipt PDF or render thermal print view for user order.
     */
    public function downloadReceipt(Request $request, int $id, ReceiptService $receiptService): mixed
    {
        $order = Order::where('user_id', Auth::id())->findOrFail($id);

        return $receiptService->buildReceiptResponse($order, $request->query('mode'));
    }
}
