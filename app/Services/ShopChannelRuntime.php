<?php

namespace App\Services;

use App\Mail\ShopOrderConfirmation;
use App\Models\Order;
use App\Models\OrdersProduct;
use App\Models\ProductsAttribute;
use App\Models\ShopChannel;
use App\Models\ShopChannelPrivateAccess;
use App\Models\ShopChannelProduct;
use App\Models\User;
use App\Models\VisitedChannel;
use App\Support\OrderItemStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class ShopChannelRuntime
{
    private const CART_KEY = 'shop_channel_cart';

    private const CHANNEL_KEY = 'shop_channel_id';

    private const PRIVATE_ACCESS_KEY = 'shop_channel_private_access_id';

    private const MANAGED_CHANNEL_KEY = 'shop_channel_manager';

    private const PRIVATE_PROOF_KEY = 'shop_channel_private_access_proof';

    public function seedDemoDataIfAllowed(): ?ShopChannel
    {
        return null;
    }

    public function currentChannel(): ShopChannel
    {
        $shop = Session::has(self::CHANNEL_KEY)
            ? ShopChannel::find(Session::get(self::CHANNEL_KEY))
            : null;

        abort_unless($shop && $this->isChannelAvailable($shop), 403, 'Shop 채널 입장이 필요합니다.');

        return $shop;
    }

    public function hasActiveChannelAccess(): bool
    {
        if (! Session::has(self::CHANNEL_KEY)) {
            return false;
        }

        $shop = ShopChannel::find(Session::get(self::CHANNEL_KEY));
        if (! $shop || ! $this->isChannelAvailable($shop)) {
            $this->leaveChannel();

            return false;
        }

        if ((int) $shop->is_public === 1) {
            return true;
        }

        $manager = Auth::guard('admin')->user();
        $managed = Session::get(self::MANAGED_CHANNEL_KEY, []);
        if ($manager && ($managed['shop_id'] ?? null) === $shop->id
            && ($managed['admin_id'] ?? null) === $manager->id && (int) $manager->vendor_id === (int) $shop->vendor_id
            && app(ChannelDashboard::class)->canView($manager, 'shop')) {
            return true;
        }

        $accessId = Session::get(self::PRIVATE_ACCESS_KEY);

        $access = $accessId ? ShopChannelPrivateAccess::whereKey($accessId)
            ->where('shop_channel_id', $shop->id)
            ->first() : null;

        return $access && hash_equals($this->accessProof($access), (string) Session::get(self::PRIVATE_PROOF_KEY, ''));
    }

    public function leaveChannel(): void
    {
        Session::forget([self::CHANNEL_KEY, self::PRIVATE_ACCESS_KEY, self::PRIVATE_PROOF_KEY, self::MANAGED_CHANNEL_KEY, self::CART_KEY]);
    }

    public function enterManagedChannel(ShopChannel $shop): void
    {
        $manager = Auth::guard('admin')->user();
        abort_unless($manager && (int) $manager->vendor_id === (int) $shop->vendor_id
            && app(ChannelDashboard::class)->canView($manager, 'shop'), 403);
        abort_unless($this->isChannelAvailable($shop), 404);
        Session::forget(self::PRIVATE_ACCESS_KEY);
        Session::put(self::CHANNEL_KEY, $shop->id);
        Session::put(self::MANAGED_CHANNEL_KEY, ['shop_id' => $shop->id, 'admin_id' => $manager->id]);
    }

    public function enterChannel(string $entryCode): ?ShopChannel
    {
        $shop = ShopChannel::where('channel_code', trim($entryCode))->first();

        if (! $shop || ! $this->isChannelAvailable($shop) || (int) $shop->is_public !== 1) {
            return null;
        }

        Session::forget(self::PRIVATE_ACCESS_KEY);
        Session::forget(self::MANAGED_CHANNEL_KEY);

        Session::put(self::CHANNEL_KEY, $shop->id);
        $this->recordAuthenticatedVisit($shop);

        return $shop;
    }

    public function enterPrivateAccess(ShopChannelPrivateAccess $access): ?ShopChannel
    {
        Session::forget(self::MANAGED_CHANNEL_KEY);
        $access->loadMissing('shopChannel');
        if (! $access->shopChannel || ! $this->isChannelAvailable($access->shopChannel) || (int) $access->shopChannel->is_public !== 0) {
            return null;
        }
        $access->forceFill([
            'first_accessed_at' => $access->first_accessed_at ?: now(),
            'access_count' => (int) $access->access_count + 1,
        ])->save();

        Session::put(self::PRIVATE_ACCESS_KEY, $access->id);
        Session::put(self::PRIVATE_PROOF_KEY, $this->accessProof($access));
        Session::put(self::CHANNEL_KEY, $access->shopChannel->id);
        Session::regenerate(true);
        $this->recordAuthenticatedVisit($access->shopChannel);

        return $access->shopChannel;
    }

    public function recordAuthenticatedVisit(?ShopChannel $shop = null): void
    {
        if (! Auth::id()) {
            return;
        }
        $shop = $shop ?: $this->currentChannel();

        $visit = VisitedChannel::where('user_id', Auth::id())
            ->where('vendor_id', $shop->vendor_id)
            ->where(function ($query) use ($shop) {
                $query->where('shop_channel_id', $shop->id)->orWhereNull('shop_channel_id');
            })
            ->first();
        if ($visit) {
            $visit->shop_channel_id = $shop->id;
            $visit->touch();
            $visit->save();
        } else {
            VisitedChannel::create([
                'user_id' => Auth::id(),
                'vendor_id' => $shop->vendor_id,
                'shop_channel_id' => $shop->id,
            ]);
        }

    }

    private function accessProof(ShopChannelPrivateAccess $access): string
    {
        return hash('sha256', $access->id.'|'.$access->phone_normalized.'|'.$access->entry_code);
    }

    public function isChannelAvailable(ShopChannel $shop): bool
    {
        if ((int) $shop->status !== 1 || $shop->closure_status === 'approved') {
            return false;
        }
        if ((int) $shop->use_period_type === 1) {
            if ($shop->start_at && now()->lt($shop->start_at)) {
                return false;
            }
            if ($shop->end_at && now()->gt($shop->end_at)) {
                return false;
            }
        }

        return true;
    }

    public function products(?string $type = null)
    {
        $shop = $this->currentChannel();
        $query = ShopChannelProduct::with(['product' => fn ($query) => $query->with(['images', 'category'])->withCount('approvedRatings')->withAvg('approvedRatings', 'rating'), 'shopChannel'])
            ->where('shop_channel_id', $shop->id)
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->whereHas('product', fn ($query) => $query->where('status', 1));

        if ($type) {
            $query->where('product_type', $type);
        }

        return $query->orderBy('id')->get();
    }

    public function cartItems(): array
    {
        $shop = $this->currentChannel();
        $cart = app(MemberCart::class)->read($this->currentChannel());
        $ids = array_unique(array_map('intval', array_keys($cart)));
        $products = ShopChannelProduct::with(['product.images', 'product.attributes', 'shopChannel'])
            ->whereIn('id', $ids)
            ->where('shop_channel_id', $shop->id)
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->whereHas('product', fn ($query) => $query->where('status', 1))
            ->get()
            ->keyBy('id');

        $items = [];
        $quantities = [];
        foreach ($cart as $key => $row) {
            $quantities[(int) $key] = ($quantities[(int) $key] ?? 0) + max(1, (int) ($row['qty'] ?? 1));
        }
        foreach ($cart as $key => $row) {
            $id = (int) $key;
            if (! $products->has($id)) {
                unset($cart[$key]);

                continue;
            }

            $shopProduct = $products[$id];
            $qty = max(1, (int) ($row['qty'] ?? 1));
            $jointPrice = app(JointPurchasePricingService::class)->projectedPriceForProduct((int) $shopProduct->product_id, $quantities[$id]);
            $price = (float) ($jointPrice['unit_price'] ?? ($shopProduct->selling_price ?: $shopProduct->product_price));
            $adjustment = (float) ($shopProduct->product->attributes->firstWhere('size', $row['option'] ?? '기본옵션')?->price_delta ?? 0);
            $price += $adjustment;
            $items[] = [
                'id' => $id,
                'key' => $key,
                'shop_product' => $shopProduct,
                'product' => $shopProduct->product,
                'joint_purchase' => $jointPrice['joint_purchase'] ?? null,
                'joint_price_tier_id' => $jointPrice['tier_id'] ?? null,
                'projected_joint_quantity' => $jointPrice['projected_quantity'] ?? null,
                'option' => $row['option'] ?? '기본옵션',
                'qty' => $qty,
                'price' => $price,
                'option_price_adjustment' => $adjustment,
                'line_total' => $price * $qty,
            ];
        }

        Session::put(self::CART_KEY, $cart);

        return $items;
    }

    public function totals(): array
    {
        return app(ShopOrderTotals::class)->calculate($this->cartItems());
    }

    public function checkoutItems(): array
    {
        $items = $this->cartItems();
        $selection = Session::get('shop_checkout_selection');
        if (! $selection) return $items;
        if ((int) $selection['channel_id'] !== (int) $this->currentChannel()->id) return [];
        return array_values(array_filter($items, fn ($item) => in_array((string)$item['key'], $selection['keys'], true)));
    }

    public function selectForCheckout(array $keys): void
    {
        $available = array_map(fn ($row) => (string)$row['key'], $this->cartItems());
        $keys = array_values(array_unique(array_map('strval', $keys)));
        if (! $keys || array_diff($keys, $available)) {
            throw ValidationException::withMessages(['cart' => '주문할 상품을 선택해 주세요. 삭제되거나 판매 중지된 상품은 다시 확인해 주세요.']);
        }
        Session::put('shop_checkout_selection', ['channel_id' => $this->currentChannel()->id, 'keys' => $keys]);
    }

    public function addToCart(int $shopProductId, int $qty = 1, string $option = '기본옵션'): void
    {
        $this->addOptionsToCart($shopProductId, [['qty' => $qty, 'option' => $option]]);
    }

    public function addOptionsToCart(int $shopProductId, array $selections): void
    {
        app(MemberCart::class)->mutate(fn () => $this->addOptionsToCartUnlocked($shopProductId, $selections));
    }

    private function addOptionsToCartUnlocked(int $shopProductId, array $selections): void
    {
        $shop = $this->currentChannel();

        $shopProduct = ShopChannelProduct::where('id', $shopProductId)
            ->where('shop_channel_id', $shop->id)
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->whereHas('product', fn ($query) => $query->where('status', 1))
            ->firstOrFail();

        $cart = app(MemberCart::class)->read($this->currentChannel());
        foreach ($selections as $selection) {
            $option = trim($selection['option'] ?? '') ?: '기본옵션';
            $this->validateOption($shopProduct, $option);
            $key = null;
            foreach ($cart as $existingKey => $row) {
                if ((int) $existingKey === $shopProductId && ($row['option'] ?? '기본옵션') === $option) {
                    $key = $existingKey;
                    break;
                }
            }
            if ($key === null) {
                $key = $shopProductId;
                $attempt = 0;
                // A row may have changed options while retaining its original key.
                while (isset($cart[$key])) {
                    $key = $shopProductId.':'.substr(hash('sha256', $option."\0".$attempt++), 0, 16);
                }
            }
            $cart[$key] = ['qty' => ($cart[$key]['qty'] ?? 0) + max(1, (int) $selection['qty']), 'option' => $option];
        }
        $quantity = collect($cart)->filter(fn ($row, $key) => (int) $key === $shopProductId)->sum('qty');
        $this->validatePurchasableQuantity($shopProduct, $quantity);

        foreach ($cart as $key => $row) {
            if ((int) $key === $shopProductId) {
                $this->validateOption($shopProduct, $row['option'], $row['qty']);
            }
        }

        app(MemberCart::class)->save($this->currentChannel(), $cart);
    }

    public function removeFromCart(int|string $cartKey): void
    {
        app(MemberCart::class)->mutate(fn () => $this->removeFromCartUnlocked($cartKey));
    }

    private function removeFromCartUnlocked(int|string $cartKey): void
    {
        $cart = app(MemberCart::class)->read($this->currentChannel());
        unset($cart[$cartKey]);
        app(MemberCart::class)->save($this->currentChannel(), $cart);
    }

    public function updateCart(int $shopProductId, int $qty, string $option, ?string $cartKey = null): void
    {
        app(MemberCart::class)->mutate(fn () => $this->updateCartUnlocked($shopProductId, $qty, $option, $cartKey));
    }

    private function updateCartUnlocked(int $shopProductId, int $qty, string $option, ?string $cartKey = null): void
    {
        $shop = $this->currentChannel();
        $shopProduct = ShopChannelProduct::whereKey($shopProductId)
            ->where('shop_channel_id', $shop->id)
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->whereHas('product', fn ($query) => $query->where('status', 1))
            ->firstOrFail();

        $cart = app(MemberCart::class)->read($this->currentChannel());
        $key = $cartKey ?? (string) $shopProductId;
        abort_unless((int) $key === $shopProductId && isset($cart[$key]), 404);
        $option = trim($option) ?: '기본옵션';
        $this->validateOption($shopProduct, $option);
        $cart[$key] = [
            'qty' => max(1, $qty),
            'option' => $option,
        ];
        foreach ($cart as $otherKey => $row) {
            if ((string) $otherKey !== (string) $key && (int) $otherKey === $shopProductId && ($row['option'] ?? '기본옵션') === $option) {
                $cart[$key]['qty'] += $row['qty'];
                unset($cart[$otherKey]);
            }
        }
        $quantity = collect($cart)->filter(fn ($row, $key) => (int) $key === $shopProductId)->sum('qty');
        $this->validatePurchasableQuantity($shopProduct, $quantity);
        foreach ($cart as $rowKey => $row) {
            if ((int) $rowKey === $shopProductId) {
                $this->validateOption($shopProduct, $row['option'], $row['qty']);
            }
        }
        app(MemberCart::class)->save($this->currentChannel(), $cart);
    }

    public function isFreeReview(): bool
    {
        if (! Auth::check() || ! Session::has(self::CHANNEL_KEY)) {
            return false;
        }
        $shop = $this->currentChannel();
        return ! $shop->is_public && ! $shop->use_purchase_sms
            && cache()->has("free-review:{$shop->id}:".Auth::id());
    }

    public function canCheckout(): bool
    {
        return $this->isFreeReview() || (config('shop_channel.payment_driver') === 'mock' && app()->environment(['local', 'testing']));
    }

    public function canRegister(): bool
    {
        return ! app()->environment('production') || ! config('shop_channel.require_published_terms', true)
            || $this->hasPublishedRegistrationPolicies();
    }

    public function hasPublishedRegistrationPolicies(): bool
    {
        foreach (['terms_url', 'privacy_url', 'third_party_url'] as $document) {
            $url = config('shop_channel.'.$document);
            if (! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                return false;
            }
        }

        return filled(config('shop_channel.terms_version'));
    }

    private function validateOption(ShopChannelProduct $shopProduct, string $option, int $quantity = 1): void
    {
        $attributes = $shopProduct->product->attributes;
        if ($attributes->isNotEmpty() && ! $attributes->contains(fn ($attribute) => (int) $attribute->status === 1 && $attribute->size === $option)) {
            throw ValidationException::withMessages(['option' => '판매 중인 상품 옵션을 선택해 주세요.']);
        }
        if ($shopProduct->product->stock_usage === 'used') {
            $attribute = $attributes->firstWhere('size', $option);
            if (! $attribute || (int) $attribute->stock < $quantity) {
                throw ValidationException::withMessages(['qty' => '선택한 옵션의 재고가 부족합니다.']);
            }
        }
    }

    public function checkout(Request $request): Order
    {
        if (! $this->canCheckout()) {
            throw ValidationException::withMessages(['payment_method' => '현재 결제를 이용할 수 없습니다. 판매자에게 문의해 주세요.']);
        }

        $shop = $this->currentChannel();
        $token = $request->input('checkout_token');
        if ($token && ($previous = $this->previousCheckout($token, $shop))) return $previous;
        $items = $this->checkoutItems();
        if (empty($items)) {
            abort(422, '장바구니가 비어 있습니다.');
        }

        $review = $this->isFreeReview();
        if (! $review && ! app()->environment(['local', 'testing'])) {
            abort(403);
        }
        try { return DB::transaction(function () use ($request, $shop, $items, $token, $review) {
            if (Auth::id()) {
                User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            }
            $lockedProducts = ShopChannelProduct::with('product')
                ->whereIn('id', collect($items)->pluck('id'))
                ->where('shop_channel_id', $shop->id)
                ->where('status', 1)
                ->where('approval_status', 'approved')
                ->whereHas('product', fn ($query) => $query->where('status', 1))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($lockedProducts->count() !== collect($items)->pluck('id')->unique()->count()) {
                throw ValidationException::withMessages([
                    'cart' => '판매가 중지되었거나 주문할 수 없는 상품이 포함되어 있습니다.',
                ]);
            }

            $quantities = collect($items)->groupBy('id')->map(fn ($rows) => $rows->sum('qty'));
            $attributes = ProductsAttribute::whereIn('product_id', $lockedProducts->pluck('product_id'))
                ->orderBy('id')->lockForUpdate()->get()->groupBy('product_id');
            foreach ($lockedProducts as $lockedProduct) {
                $lockedProduct->product->setRelation('attributes', $attributes->get($lockedProduct->product_id, collect()));
            }
            $optionQuantities = collect($items)->groupBy(fn ($row) => $row['product']->id.':'.$row['option'])->map(fn ($rows) => $rows->sum('qty'));
            foreach ($items as &$item) {
                $shopProduct = $lockedProducts->get($item['id']);
                $this->validateOption($shopProduct, $item['option'], $optionQuantities[$shopProduct->product_id.':'.$item['option']]);
                $this->validatePurchasableQuantity($shopProduct, (int) $quantities[$item['id']]);
                $item['shop_product'] = $shopProduct;
                $item['product'] = $shopProduct->product;
                $jointPrice = app(JointPurchasePricingService::class)->projectedPriceForProduct((int) $shopProduct->product_id, (int) $quantities[$item['id']]);
                $item['joint_purchase'] = $jointPrice['joint_purchase'] ?? null;
                $item['joint_price_tier_id'] = $jointPrice['tier_id'] ?? null;
                $item['price'] = (float) ($jointPrice['unit_price'] ?? ($shopProduct->selling_price ?: $shopProduct->product_price));
                $item['option_price_adjustment'] = (float) ($shopProduct->product->attributes->firstWhere('size', $item['option'])?->price_delta ?? 0);
                $item['price'] += $item['option_price_adjustment'];
                if ($item['price'] < 0) {
                    throw ValidationException::withMessages(['option' => '옵션 적용 가격을 확인해 주세요.']);
                }
                $item['line_total'] = $item['price'] * $item['qty'];
            }
            unset($item);

            $totals = app(ShopOrderTotals::class)->calculate($items, $request->only('address', 'pincode'));
            if ($review) {
                $row = reset($items);
                $key = "free-review:{$shop->id}:".Auth::id();
                if (count($items) !== 1 || $row['joint_purchase'] || $row['price'] != 0
                    || $row['product']->vendor_id != $shop->vendor_id || $row['product']->product_price != 0
                    || $row['shop_product']->reward_points || $totals['total'] != 0 || $totals['shipping'] != 0
                    || $request->integer('channel_points') || $request->integer('me9_points')
                    || ! $token || cache()->pull($key) !== (int) $row['id']) {
                    throw ValidationException::withMessages(['cart' => '지정된 0원 시연 상품만 주문할 수 있습니다.']);
                }
            }
            if ($request->filled('expected_total') && abs((float) $request->input('expected_total') - $totals['total']) > 0.01) {
                throw ValidationException::withMessages(['shipping' => '배송비 또는 상품금액이 변경되었습니다. 최종 금액을 다시 확인해 주세요.']);
            }
            // The storefront has one point input. Split it only after locking the
            // member, so concurrent checkouts cannot spend an old wallet balance.
            if ($request->has('point_use')) {
                $balances = app(CustomerPointService::class)->balances((int) Auth::id(), (int) $shop->id);
                $channelPoints = min((int) $request->input('point_use'), max(0, $balances['channel']));
                $request->merge(['channel_points' => $channelPoints, 'me9_points' => (int) $request->input('point_use') - $channelPoints]);
            }
            $pointAllocations = app(CustomerPointService::class)->allocateForCheckout(
                (int) Auth::id(), (int) $shop->id,
                (int) $request->input('channel_points', 0), (int) $request->input('me9_points', 0), $items, $totals
            );
            $usedPoints = (int) $request->input('channel_points', 0) + (int) $request->input('me9_points', 0);

            $order = new Order;
            $order->checkout_token = $token;
            $order->address_detail = $request->input('address_detail');
            $order->recipient_email = $request->input('recipient_email') ?: $request->input('email');
            $order->checkout_consent_snapshot = json_encode(['policy' => 'privacy', 'sha256' => hash_file('sha256', resource_path('policies/privacy.json')), 'review_only' => $review || app()->environment(['local','testing']), 'confirmed_at' => now()->toIso8601String()], JSON_THROW_ON_ERROR);
            $order->user_id = Auth::id() ?: 0;
            $order->name = $request->input('name', Auth::user()->name ?? '비회원');
            $order->address = $request->input('address', '서울특별시 중구 세종대로 110');
            $order->city = $request->input('city') ?? '';
            $order->state = $request->input('state') ?? '';
            $order->country = '대한민국';
            $order->pincode = $request->input('pincode', '04524');
            $order->mobile = $request->input('mobile', '010-0000-0000');
            $order->email = $request->input('email', Auth::user()->email ?? 'guest@me9.local');
            $order->buyer_name = $request->input('buyer_name') ?: $order->name;
            $order->buyer_mobile = Auth::check() ? (Auth::user()->mobile ?: '') : ($request->input('buyer_mobile') ?: $order->mobile);
            $order->delivery_memo = $request->input('delivery_memo');
            $order->order_confirmed_at = now();
            $order->shipping_charges = $totals['shipping'];
            $order->coupon_code = '';
            $order->coupon_amount = 0;
            $order->order_status = 'Payment Captured';
            $order->payment_method = $review ? '시연 전용' : $request->input('payment_method', 'Card');
            $order->payment_gateway = $review ? 'DEMO' : 'Me9 Mock Payment';
            $order->used_point = $usedPoints;
            $order->grand_total = $totals['total'] - $usedPoints;
            $order->save();

            $jointPurchaseIds = [];
            $createdItems = collect();
            foreach ($items as $item) {
                $shopProduct = $item['shop_product'];
                $product = $item['product'];
                $status = OrderItemStatus::PAID;
                $originalPrice = (float) ($shopProduct->selling_price ?: $shopProduct->product_price) + $item['option_price_adjustment'];
                $isJointPurchase = ! empty($item['joint_purchase']);
                $policy = app(OrderSettlementPolicy::class)->capture($shop, $shopProduct, $product);
                $policy['shipping_policy'] = $totals['shipping_policies'][$item['id']] ?? null;
                $stockAttribute = $product->stock_usage === 'used' ? $product->attributes->firstWhere('size', $item['option']) : null;
                $orderItem = OrdersProduct::create([
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                    'vendor_id' => $shop->vendor_id,
                    'shop_channel_id' => $shop->id,
                    'shop_channel_product_id' => $shopProduct->id,
                    'joint_purchase_id' => $item['joint_purchase']->id ?? null,
                    'joint_price_tier_id' => $item['joint_price_tier_id'] ?? null,
                    'admin_id' => $product->admin_id ?? 0,
                    'product_id' => $product->id,
                    'distributor_id' => $shopProduct->distributor_id ?: $product->distributor_id,
                    'product_code' => $product->product_code,
                    'product_name' => $product->product_name,
                    'product_color' => $product->product_color ?: '-',
                    'product_size' => $item['option'],
                    'option_price_adjustment' => $item['option_price_adjustment'],
                    'product_price' => $item['price'],
                    'supply_price' => $shopProduct->product_price ?: $product->product_price,
                    'selling_price' => $item['price'],
                    'original_unit_price' => $isJointPurchase ? $originalPrice : null,
                    'original_line_total' => $isJointPurchase ? round($originalPrice * $item['qty'], 2) : null,
                    'repriced_unit_price' => $isJointPurchase ? $item['price'] : null,
                    'repriced_line_total' => $isJointPurchase ? $item['line_total'] : null,
                    'reprice_adjustment_amount' => $isJointPurchase ? round(($originalPrice * $item['qty']) - $item['line_total'], 2) : 0,
                    'reprice_status' => $isJointPurchase && $originalPrice != $item['price'] ? 'pending_repayment' : null,
                    'product_qty' => $item['qty'],
                    'line_total' => $item['line_total'],
                    'item_status' => OrderItemStatus::label($status),
                    'status_code' => $status,
                    'commission' => round($item['line_total'] * 0.1),
                    'settlement_status' => 'pending',
                    'payment_gateway_type' => $policy['payment_gateway_type'],
                    'settlement_policy_snapshot' => $policy,
                    'shipping_amount_snapshot' => $totals['shipping_by_item'][$item['key']],
                    'used_point_amount' => array_sum($pointAllocations[$item['key']]),
                    'point_usage_snapshot' => $pointAllocations[$item['key']],
                    'paid_line_total_snapshot' => $item['line_total'],
                    'stock_deducted_qty' => $shopProduct->stock !== null ? $item['qty'] : 0,
                    'stock_attribute_id' => $stockAttribute?->id,
                    'attribute_stock_deducted_qty' => $stockAttribute ? $item['qty'] : 0,
                ]);
                app(CustomerPointService::class)->recordSpend($order, $orderItem);
                $createdItems->push($orderItem);

                if ($stockAttribute) {
                    $stockAttribute->stock -= $item['qty'];
                    $stockAttribute->save();
                }

                if ($shopProduct->stock !== null) {
                    $shopProduct->stock = (int) $shopProduct->stock - (int) $item['qty'];
                    $shopProduct->save();
                }

                if ($isJointPurchase) {
                    $jointPurchaseIds[] = (int) $item['joint_purchase']->id;
                }
            }

            foreach (array_unique($jointPurchaseIds) as $jointPurchaseId) {
                app(JointPurchasePricingService::class)->repricePurchase($jointPurchaseId);
            }

            if (Session::has(self::PRIVATE_ACCESS_KEY)) {
                ShopChannelPrivateAccess::where('id', Session::get(self::PRIVATE_ACCESS_KEY))
                    ->where('shop_channel_id', $shop->id)
                    ->increment('purchase_count');
            }

            if ($shop->use_purchase_sms) {
                DB::afterCommit(fn () => app(ShopChannelSmsService::class)->send(
                    $shop,
                    $order,
                    $createdItems->first(),
                    ShopChannelSmsService::TYPE_PURCHASE
                ));
            }

            if (! $review) DB::afterCommit(function () use ($shop, $order, $createdItems) {
                try {
                    if (app()->environment('local')) {
                        Mail::mailer('log')->to($order->email, $order->name)->send(new ShopOrderConfirmation($shop, $order, $createdItems));
                    } else {
                        Mail::to($order->email, $order->name)->queue(new ShopOrderConfirmation($shop, $order, $createdItems));
                    }
                } catch (\Throwable $e) {
                    Log::error('Shop order email failed', ['order_id' => $order->id, 'message' => $e->getMessage()]);
                }
            });

            $cart = app(MemberCart::class)->read($shop);
            foreach ($items as $item) unset($cart[$item['key']]);
            app(MemberCart::class)->save($shop, $cart);
            Session::forget('shop_checkout_selection');
            Session::put('last_shop_order_id', $order->id);
            Session::put('nonmember_order_id', $order->id);

            return $order;
        }); } catch (\Illuminate\Database\QueryException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062 && $token && ($previous = $this->previousCheckout($token, $shop))) return $previous;
            throw $exception;
        }
    }

    private function previousCheckout(string $token, ShopChannel $shop): ?Order
    {
        return Order::where('checkout_token', $token)->where('user_id', Auth::id() ?: 0)
            ->whereHas('orders_products', fn ($query) => $query->where('shop_channel_id', $shop->id))->first();
    }

    private function validatePurchasableQuantity(ShopChannelProduct $shopProduct, int $quantity): void
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages(['qty' => '주문 수량은 1개 이상이어야 합니다.']);
        }

        $purchaseLimit = (int) ($shopProduct->purchase_limit ?? 0);
        $product = $shopProduct->product;
        if ($product?->purchase_limit_enabled) {
            if ($quantity < (int) $product->purchase_min_qty) {
                throw ValidationException::withMessages(['qty' => '이 상품은 최소 '.$product->purchase_min_qty.'개부터 주문할 수 있습니다.']);
            }
            $productLimit = (int) $product->purchase_max_qty;
            if ($productLimit > 0) {
                $purchaseLimit = $purchaseLimit > 0 ? min($purchaseLimit, $productLimit) : $productLimit;
            }
        }
        if ($purchaseLimit > 0 && $quantity > $purchaseLimit) {
            throw ValidationException::withMessages([
                'qty' => '이 상품은 한 번에 '.$purchaseLimit.'개까지 주문할 수 있습니다.',
            ]);
        }

        if ($shopProduct->stock !== null && $quantity > (int) $shopProduct->stock) {
            throw ValidationException::withMessages([
                'qty' => '재고가 부족합니다. 현재 주문 가능 수량은 '.max(0, (int) $shopProduct->stock).'개입니다.',
            ]);
        }
    }
}
