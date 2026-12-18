<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrdersProduct;
use App\Models\SettlementExecution;
use App\Models\SettlementRun;
use App\Services\SettlementCalculator;
use App\Services\OrderSettlementPolicy;
use App\Support\OrderItemStatus;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class SettlementController extends Controller
{
    public function index(Request $request, SettlementCalculator $calculator)
    {
        Session::put('page', 'settlements');

        $request->validate(['period'=>['nullable','string',\Illuminate\Validation\Rule::in(array_keys($calculator->periodOptions()))]]);
        $period = $calculator->normalizePeriod($request->query('period'));
        $periodOptions = $calculator->periodOptions();
        $shopId=$request->integer('shop_channel_id') ?: null;
        $shops=\App\Models\ShopChannel::with('vendor')->orderBy('channel_code')->get();
        $selectedShop=$shopId ? $shops->firstWhere('id',$shopId) : null;
        if($shopId && !$selectedShop)abort(404);
        $hasSelection=$request->filled('period') && $selectedShop;
        $previewRows = $calculator->preview($period,null,$shopId);
        $runs = SettlementRun::where('period', $period)->when($shopId,fn($q)=>$q->where('shop_channel_id',$shopId))
            ->orderBy('vendor_name')
            ->orderBy('shop_channel_name')
            ->get()
            ->keyBy('settlement_key');

        $rows = $previewRows->map(function (array $row) use ($runs) {
            $run = $runs->get($row['settlement_key']);
            $row['run'] = $run;
            $row['status'] = $run?->status ?? 'preview';
            $row['run_id'] = $run?->id;

            return $row;
        });

        $previewKeys = $previewRows->pluck('settlement_key')->all();
        $runs->reject(fn (SettlementRun $run) => in_array($run->settlement_key, $previewKeys, true))->each(function (SettlementRun $run) use (&$rows) {
            $rows->push([
                'settlement_key' => $run->settlement_key,
                'settlement_role' => $run->settlement_role ?? 'seller',
                'payment_gateway_type' => $run->payment_gateway_type ?? 'me9_pg',
                'period' => $run->period,
                'vendor_id' => $run->vendor_id,
                'shop_channel_id' => $run->shop_channel_id,
                'vendor_name' => $run->vendor_name,
                'shop_channel_name' => $run->shop_channel_name,
                'settlement_type' => $run->settlement_type,
                'settlement_rate' => $run->settlement_rate,
                'order_count' => $run->order_count,
                'item_count' => $run->item_count,
                'quantity' => $run->quantity,
                'gross_sales_amount' => $run->gross_sales_amount,
                'supply_amount' => $run->supply_amount,
                'sales_profit_amount' => $run->sales_profit_amount,
                'invoice_sales_amount' => $run->invoice_sales_amount,
                'invoice_purchase_amount' => $run->invoice_purchase_amount,
                'point_deposit_amount' => $run->point_deposit_amount,
                'point_used_amount' => $run->point_used_amount,
                'sms_postpaid_amount' => $run->sms_postpaid_amount,
                'payout_amount' => $run->payout_amount,
                'settlement_amount' => $run->settlement_amount,
                'admin_amount' => $run->admin_amount,
                'status' => $run->status,
                'run' => $run,
                'run_id' => $run->id,
            ]);
        });

        $totals = [
            'order_count' => $rows->sum('order_count'),
            'quantity' => $rows->sum('quantity'),
            'gross_sales_amount' => $rows->sum('gross_sales_amount'),
            'supply_amount' => $rows->sum('supply_amount'),
            'sales_profit_amount' => $rows->sum('sales_profit_amount'),
            'invoice_sales_amount' => $rows->sum('invoice_sales_amount'),
            'invoice_purchase_amount' => $rows->sum('invoice_purchase_amount'),
            'point_deposit_amount' => $rows->sum('point_deposit_amount'),
            'point_used_amount' => $rows->sum('point_used_amount'),
            'sms_postpaid_amount' => $rows->sum('sms_postpaid_amount'),
            'payout_amount' => $rows->sum('payout_amount'),
            'settlement_amount' => $rows->sum('settlement_amount'),
            'admin_amount' => $rows->sum('admin_amount'),
        ];

        $executions = SettlementExecution::with(['vendor', 'shopChannel', 'settlementRun'])
            ->where('period', $period)->when($shopId,fn($q)=>$q->where('shop_channel_id',$shopId))
            ->latest('executed_at')
            ->latest('id')
            ->get();

        return view('admin.settlements.index', compact('period', 'periodOptions', 'rows', 'totals', 'executions','shops','selectedShop','hasSelection'));
    }

    public function generate(Request $request, SettlementCalculator $calculator)
    {
        $request->validate(['period'=>['required',\Illuminate\Validation\Rule::in(array_keys($calculator->periodOptions()))],'shop_channel_id'=>'nullable|integer|exists:shop_channels,id']);
        $period = $calculator->normalizePeriod($request->input('period'));
        $shop=$request->filled('shop_channel_id') ? \App\Models\ShopChannel::findOrFail($request->integer('shop_channel_id')) : null;
        $runs = $calculator->generate($period, Auth::guard('admin')->id(),null,$shop?->id);

        return redirect()
            ->route('admin.settlements.index', ['period' => $period, 'shop_channel_id' => $shop?->id])
            ->with('success_message', $period.' 정산 자료 '.$runs->count().'건을 생성했습니다.');
    }

    public function show($id)
    {
        Session::put('page', 'settlements');

        $settlement = SettlementRun::with('items')->findOrFail($id);
        $items = $settlement->items()->orderBy('confirmed_at')->paginate(30);
        $detailTotals = $this->totalsFromRows($settlement->items);
        $isBalanced = $this->totalsMatch($settlement, $detailTotals);
        $isPreview = false;

        return view('admin.settlements.show', compact('settlement', 'items', 'detailTotals', 'isBalanced', 'isPreview'));
    }

    public function preview(Request $request, SettlementCalculator $calculator)
    {
        Session::put('page', 'settlements');

        $request->validate(['period'=>['nullable','string',\Illuminate\Validation\Rule::in(array_keys($calculator->periodOptions()))]]);
        $period = $calculator->normalizePeriod($request->query('period'));
        $vendorId = (int) $request->query('vendor_id');

        if (! $vendorId) {
            return redirect()->route('admin.settlements.index')
                ->with('error_message', '정산 대상 채널과 기간을 먼저 선택해 주세요.');
        }

        $shopChannelId = $this->normalizeShopChannelId($request->query('shop_channel_id'));
        $summary = $calculator->preview($period, $vendorId, $shopChannelId)->first();

        if (! $summary) {
            return redirect()->route('admin.settlements.index')
                ->with('error_message', '선택한 조건에 해당하는 정산 내역이 없습니다.');
        }

        $rows = $calculator->items($period, $vendorId, $shopChannelId)
            ->map(fn (array $row) => (object) $row)
            ->values();
        $items = $this->paginateRows($rows, $request, route('admin.settlements.preview'));
        $settlement = (object) array_merge($summary, [
            'id' => null,
            'status' => 'preview',
            'executed_at' => null,
            'executed_by' => null,
        ]);
        $detailTotals = $this->totalsFromRows($rows);
        $isBalanced = $this->totalsMatch($settlement, $detailTotals);
        $isPreview = true;

        return view('admin.settlements.show', compact('settlement', 'items', 'detailTotals', 'isBalanced', 'isPreview'));
    }

    public function complete($id)
    {
        $settlement = SettlementRun::with('items')->findOrFail($id);

        return redirect()
            ->route('admin.settlements.show', $settlement->id)
            ->with('success_message', '정산 리스트는 구매확정 주문 기준으로 생성되며 완료 상태 변경은 사용하지 않습니다. 실제 집행 여부는 정산 집행 등록에서 관리해 주세요.');
    }

    public function storeExecution(Request $request)
    {
        $data = $request->validate([
            'period' => ['required',\Illuminate\Validation\Rule::in(array_keys(app(SettlementCalculator::class)->periodOptions()))],
            'shop_channel_id'=>'nullable|integer|exists:shop_channels,id',
            'recipient_vendor_id'=>'nullable|integer|exists:vendors,id',
            'settlement_run_id' => 'nullable|integer|exists:settlement_runs,id',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0',
            'executed_at' => 'nullable|date',
            'memo' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|max:10240|mimes:xls,xlsx,csv,pdf',
        ]);

        $run = ! empty($data['settlement_run_id'])
            ? SettlementRun::find($data['settlement_run_id'])
            : null;

        $shop=!empty($data['shop_channel_id']) ? \App\Models\ShopChannel::findOrFail($data['shop_channel_id']) : $run?->shopChannel;
        if (!$shop || ($run && ($run->period!==$data['period'] || (int)$run->shop_channel_id!==$shop->id))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['shop_channel_id'=>'정산월과 대상 채널이 일치하는 집행 내역을 입력해 주세요.']);
        }
        $recipient=(int)($data['recipient_vendor_id'] ?? $run?->vendor_id ?? $shop->vendor_id);
        if (($run && (int)$run->vendor_id!==$recipient) || ($recipient!==(int)$shop->vendor_id && app(SettlementCalculator::class)->preview($data['period'],$recipient,$shop->id)->isEmpty())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['recipient_vendor_id'=>'선택 채널의 정산 대상 판매자를 확인해 주세요.']);
        }
        $attachmentPath=null;
        try {
            $attachment=$request->file('attachment');
            if($attachment) {
                $attachmentPath=$attachment->store('settlement_executions','local');
                if(!$attachmentPath)throw new \RuntimeException('Attachment storage failed');
            }
            \Illuminate\Support\Facades\DB::transaction(fn()=>SettlementExecution::create([
                'period'=>$data['period'],'settlement_run_id'=>$run?->id,'vendor_id'=>$recipient,'shop_channel_id'=>$shop->id,
                'title'=>$data['title'],'amount'=>$data['amount'],'executed_at'=>$data['executed_at']??now(),
                'registered_by'=>Auth::guard('admin')->id(),'memo'=>$data['memo']??null,'attachment_disk'=>'local',
                'attachment_path'=>$attachmentPath,'attachment_name'=>$attachment?->getClientOriginalName(),
            ]));
        } catch (\Throwable $exception) {
            if($attachmentPath)Storage::disk('local')->delete($attachmentPath);
            throw $exception;
        }
        return redirect()->route('admin.settlements.index',['period'=>$data['period'],'shop_channel_id'=>$shop->id])
            ->with('success_message','정산 집행 내역을 등록했습니다.');
    }

    public function downloadExecutionAttachment($id)
    {
        $execution = SettlementExecution::findOrFail($id);

        if (! $execution->attachment_path || ! Storage::disk($execution->attachment_disk ?: 'public')->exists($execution->attachment_path)) {
            abort(404);
        }

        return Storage::disk($execution->attachment_disk ?: 'public')->download($execution->attachment_path, $execution->attachment_name ?: basename($execution->attachment_path));
    }

    public function payoutDetail($id)
    {
        return $this->amountDetail($id, 'payout');
    }

    public function billingDetail($id)
    {
        return $this->amountDetail($id, 'billing');
    }

    public function payoutExport($id)
    {
        $settlement = $this->settlementQuery()->with('items.orderItem.shopChannel')->findOrFail($id);

        return $this->downloadCsv(
            'settlement_payout_'.$settlement->period.'_'.$settlement->id.'.csv',
            ['등록일', '채널아이디', '주문번호', 'PG구분', '자사PG 결제액', '공용PG 결제액', '자사포인트(별도기록없음)', 'Me9포인트(통합사용액)', '상품가', '배송비', '할인금액', '매출액', '채널 지급액', '지급사유'],
            $this->payoutRows($settlement)
        );
    }

    public function billingExport($id)
    {
        $settlement = $this->settlementQuery()->with('items.orderItem.shopChannel')->findOrFail($id);

        return $this->downloadCsv(
            'settlement_billing_'.$settlement->period.'_'.$settlement->id.'.csv',
            ['등록일', '채널아이디', '주문번호', 'PG구분', '상품+수수료', '배송비', 'SMS수수료', '지급포인트', '채널청구액', '청구사유'],
            $this->billingRows($settlement)
        );
    }

    public function export($id)
    {
        $settlement = $this->settlementQuery()->with(['items.orderItem.order', 'items.orderItem.shopChannelProduct'])->findOrFail($id);

        return $this->downloadCsv(
            'settlement_'.$settlement->period.'_'.$settlement->id.'.csv',
            [
                '등록일',
                '주문번호',
                '주문유형',
                '상품유형',
                '구분',
                'PG결제',
                '포인트결제',
                '상품가',
                '배송비',
                '할인금액',
                '상품+수수료',
                '배송비',
                'SMS수수료 건수',
                'SMS수수료 비용',
                '제공포인트',
                '정산비용',
            ],
            $this->settlementExcelRows($settlement)
        );
    }

    public function exportExtraShipping($id)
    {
        $settlement = $this->settlementQuery()->with('items.orderItem.shopChannel')->findOrFail($id);

        return $this->downloadCsv(
            'settlement_extra_shipping_'.$settlement->period.'_'.$settlement->id.'.csv',
            ['주문번호', '상품명', '상태', 'PG구분', '반품배송비', '교환배송비', '기타추가배송비', '추가배송비 합계', '택배사', '송장번호', '처리일'],
            $this->extraShippingRows($settlement)
        );
    }

    public function workbook(Request $request,$period,SettlementCalculator $calculator)
    {
        $request->merge(['period'=>$period]);
        $data=$request->validate(['period'=>['required',\Illuminate\Validation\Rule::in(array_keys($calculator->periodOptions()))],'shop_channel_id'=>'required|integer|exists:shop_channels,id','vendor_id'=>'nullable|integer|exists:vendors,id','kind'=>'required|in:orders,shipping,payout,billing','settlement_role'=>'nullable|in:seller,shared_fixed_supplier,shared_fixed_reseller,shared_free_supplier,shared_free_reseller','payment_gateway_type'=>'nullable|in:me9_pg,own_pg']);
        $shop=\App\Models\ShopChannel::findOrFail($data['shop_channel_id']);
        $admin=Auth::guard('admin')->user();
        if(!in_array($admin->type,['superadmin','admin'],true) && (int)$admin->vendor_id!==(int)$shop->vendor_id)abort(404);
        $reportVendor=$request->integer('vendor_id') ?: $shop->vendor_id;
        $report=app(\App\Services\SettlementReport::class);
        if($data['kind']==='shipping')return $report->download('settlement_shipping_'.$period.'.xlsx',$report::SHIPPING_HEADERS,$report->shipping($period,$reportVendor,$shop->id));
        $items=$calculator->items($period,$reportVendor,$shop->id)
            ->when(!empty($data['settlement_role']),fn($rows)=>$rows->where('settlement_role',$data['settlement_role']))
            ->when(!empty($data['payment_gateway_type']),fn($rows)=>$rows->where('payment_gateway_type',$data['payment_gateway_type']))->values();
        $rows=$report->rows($items);
        if(in_array($data['kind'],['payout','billing'],true)){
            [$headers,$rows]=$report->amountRows($items,$data['kind']);
            if(!$request->boolean('download'))return view('admin.settlements.report_amount',compact('headers','rows','period','shop','data'));
        }else $headers=$report::HEADERS;
        return $report->download('settlement_'.$data['kind'].'_'.$period.'.xlsx',$headers,$rows);
    }

    private function normalizeShopChannelId($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function paginateRows($rows, Request $request, string $path): LengthAwarePaginator
    {
        $page = max((int) $request->query('page', 1), 1);
        $perPage = 30;
        $query = $request->query();
        unset($query['page']);

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $path, 'query' => $query]
        );
    }

    private function totalsFromRows($rows): array
    {
        return [
            'order_count' => $rows->pluck('order_id')->filter()->unique()->count(),
            'item_count' => $rows->count(),
            'quantity' => (int) $rows->sum('quantity'),
            'gross_sales_amount' => round((float) $rows->sum('gross_sales_amount'), 2),
            'supply_amount' => round((float) $rows->sum('supply_amount'), 2),
            'sales_profit_amount' => round((float) $rows->sum('sales_profit_amount'), 2),
            'invoice_sales_amount' => round((float) $rows->sum('invoice_sales_amount'), 2),
            'invoice_purchase_amount' => round((float) $rows->sum('invoice_purchase_amount'), 2),
            'point_deposit_amount' => round((float) $rows->sum('point_deposit_amount'), 2),
            'point_used_amount' => round((float) $rows->sum('point_used_amount'), 2),
            'sms_postpaid_amount' => round((float) $rows->sum('sms_postpaid_amount'), 2),
            'payout_amount' => round((float) $rows->sum('payout_amount'), 2),
            'settlement_amount' => round((float) $rows->sum('settlement_amount'), 2),
            'admin_amount' => round((float) $rows->sum('admin_amount'), 2),
        ];
    }

    private function totalsMatch($summary, array $totals): bool
    {
        foreach (['order_count', 'item_count', 'quantity'] as $key) {
            if ((int) data_get($summary, $key) !== (int) $totals[$key]) {
                return false;
            }
        }

        foreach (['gross_sales_amount', 'supply_amount', 'sales_profit_amount', 'invoice_sales_amount', 'invoice_purchase_amount', 'point_deposit_amount', 'point_used_amount', 'sms_postpaid_amount', 'payout_amount', 'settlement_amount', 'admin_amount'] as $key) {
            if (abs(round((float) data_get($summary, $key), 2) - round((float) $totals[$key], 2)) > 0.01) {
                return false;
            }
        }

        return true;
    }

    private function settlementTypeLabel($type): string
    {
        return (string) $type === '2' ? '매출이익' : '공급가';
    }

    private function settlementExcelRows(SettlementRun $settlement)
    {
        return $settlement->items->map(function ($item) {
            $orderItem = $item->orderItem;
            $lineTotal = (float) data_get($orderItem, 'line_total', 0);

            if ($lineTotal <= 0) {
                $lineTotal = (float) data_get($orderItem, 'product_price', 0) * max(1, (int) data_get($orderItem, 'product_qty', $item->quantity));
            }

            $shippingAmount = $this->allocatedOrderAmount($orderItem, 'shipping_charges');
            $discountAmount = $this->allocatedOrderAmount($orderItem, 'coupon_amount');
            $productAmount = $lineTotal;
            $pointPayment = (float) $item->point_used_amount;
            $pgPayment = max(0, (float) $item->invoice_sales_amount - $pointPayment);
            $smsFee = (float) data_get($orderItem, 'sms_fee', 0);
            $smsCount = (int) data_get($orderItem, 'sms_count', 0);

            return [
                optional($item->confirmed_at)->format('Y-m-d H:i'),
                $item->order_no,
                $this->orderTypeLabel($orderItem),
                $this->productTypeLabel(data_get($orderItem, 'settlement_policy_snapshot.product_type') ?? data_get($orderItem, 'shopChannelProduct.product_type')),
                $this->settlementRoleTypeLabel($item->settlement_role ?? 'seller'),
                $pgPayment,
                $pointPayment,
                $productAmount,
                $shippingAmount,
                $discountAmount,
                (float) $item->invoice_purchase_amount,
                0,
                $smsCount,
                $smsFee,
                (float) $item->point_deposit_amount,
                (float) $item->payout_amount,
            ];
        });
    }

    private function orderTypeLabel($orderItem): string
    {
        return data_get($orderItem, 'joint_purchase_id') ? '공동구매' : '일반';
    }

    private function orderItemLineTotal($orderItem, int $quantity = 1): float
    {
        $lineTotal = (float) data_get($orderItem, 'line_total', 0);

        if ($lineTotal > 0) {
            return $lineTotal;
        }

        return (float) data_get($orderItem, 'product_price', 0) * max(1, (int) data_get($orderItem, 'product_qty', $quantity));
    }

    private function allocatedOrderAmount($orderItem, string $field): float
    {
        if ($field === 'shipping_charges' && data_get($orderItem, 'shipping_amount_snapshot') !== null) {
            return (float) $orderItem->shipping_amount_snapshot;
        }

        $amount = (float) data_get($orderItem, 'order.'.$field, 0);
        if ($amount <= 0 || ! $orderItem) {
            return 0;
        }

        $lineTotal = (float) data_get($orderItem, 'line_total', 0);
        if ($lineTotal <= 0) {
            $lineTotal = (float) data_get($orderItem, 'product_price', 0) * max(1, (int) data_get($orderItem, 'product_qty', 1));
        }

        $orderTotal = (float) OrdersProduct::where('order_id', data_get($orderItem, 'order_id'))
            ->where('is_exchange_replacement', false)
            ->selectRaw('SUM(CASE WHEN line_total > 0 THEN line_total ELSE product_price * product_qty END) as total')
            ->value('total');

        if ($orderTotal <= 0) {
            return 0;
        }

        return round($amount * ($lineTotal / $orderTotal), 2);
    }

    private function productTypeLabel(?string $type): string
    {
        return [
            'own' => '자사',
            'public' => '공유',
            'partial' => '제휴',
        ][$type ?: 'own'] ?? '자사';
    }

    private function settlementRoleTypeLabel(?string $role): string
    {
        return in_array($role, ['shared_fixed_reseller', 'shared_free_reseller'], true)
            ? '위탁판매'
            : '상품판매';
    }

    private function extraShippingRows(SettlementRun $settlement)
    {
        return $settlement->items
            ->filter(function ($item) {
                $orderItem = $item->orderItem;
                $usesOwnPg = $this->usesOwnPg($item);

                return ! $usesOwnPg && $this->extraShippingTotal($orderItem) > 0;
            })
            ->map(function ($item) {
                $orderItem = $item->orderItem;
                $returnFee = (int) data_get($orderItem, 'return_shipping_fee', 0);
                $exchangeFee = (int) data_get($orderItem, 'exchange_shipping_fee', 0);
                $extraFee = (int) data_get($orderItem, 'extra_shipping_fee', 0);

                return [
                    $item->order_no,
                    $item->product_name,
                    OrderItemStatus::label(OrderItemStatus::normalize(data_get($orderItem, 'status_code') ?: data_get($orderItem, 'item_status'))),
                    $this->paymentGatewayLabel('me9_pg'),
                    $returnFee,
                    $exchangeFee,
                    $extraFee,
                    $returnFee + $exchangeFee + $extraFee,
                    data_get($orderItem, 'courier_name', ''),
                    data_get($orderItem, 'tracking_number', ''),
                    optional($item->confirmed_at)->format('Y-m-d H:i'),
                ];
            })
            ->values();
    }

    private function extraShippingTotal($orderItem): int
    {
        return (int) data_get($orderItem, 'return_shipping_fee', 0)
            + (int) data_get($orderItem, 'exchange_shipping_fee', 0)
            + (int) data_get($orderItem, 'extra_shipping_fee', 0);
    }

    private function amountDetail($id, string $mode)
    {
        $settlement = $this->settlementQuery()->with('items.orderItem.shopChannel')->findOrFail($id);
        $rows = $mode === 'billing' ? $this->billingRows($settlement) : $this->payoutRows($settlement);
        $title = $mode === 'billing' ? '채널 청구액 상세 목록' : '채널 지급액 상세 목록';
        $exportRoute = $mode === 'billing'
            ? route('admin.settlements.billing.export', $settlement->id)
            : route('admin.settlements.payout.export', $settlement->id);

        return view('admin.settlements.amount_detail', compact('settlement', 'rows', 'title', 'mode', 'exportRoute'));
    }

    private function payoutRows(SettlementRun $settlement)
    {
        return $settlement->items->map(function ($item) {
            $orderItem = $item->orderItem;
            $usesOwnPg = $this->usesOwnPg($item);
            $pgPayment = max(0, (float) $item->invoice_sales_amount - (float) $item->point_used_amount);
            $payoutAmount = (float) $item->payout_amount;
            $productAmount = $this->orderItemLineTotal($orderItem, (int) $item->quantity);
            $shippingAmount = $this->allocatedOrderAmount($orderItem, 'shipping_charges');
            $discountAmount = $this->allocatedOrderAmount($orderItem, 'coupon_amount');

            return [
                optional($item->confirmed_at)->format('Y-m-d H:i'),
                $this->channelIdentifier($item),
                $item->order_no,
                $this->paymentGatewayLabel($usesOwnPg ? 'own_pg' : 'me9_pg'),
                $usesOwnPg ? $pgPayment : 0,
                $usesOwnPg ? 0 : $pgPayment,
                0,
                (float) $item->point_used_amount,
                $productAmount,
                $shippingAmount,
                $discountAmount,
                (float) $item->invoice_sales_amount,
                $payoutAmount,
                $usesOwnPg
                    ? ($payoutAmount > 0 ? '자사PG 주문의 Me9 포인트 결제분 지급' : '자사PG 결제분 제외')
                    : '공용PG 수납 기준 지급',
            ];
        });
    }

    private function settlementQuery()
    {
        $admin = Auth::guard('admin')->user();

        return SettlementRun::query()->when(
            $admin->type === 'vendor',
            fn ($query) => $query->where('vendor_id', $admin->vendor_id)
        );
    }

    private function billingRows(SettlementRun $settlement)
    {
        return $settlement->items->map(function ($item) {
            $smsFee = (float) ($item->sms_postpaid_amount ?? data_get($item->orderItem, 'sms_fee', 0));
            $usesOwnPg = $this->usesOwnPg($item);
            $billingAmount = $usesOwnPg
                ? max(0, $smsFee - (float) $item->point_used_amount)
                : (float) $item->invoice_purchase_amount + $smsFee + (float) $item->point_deposit_amount;

            return [
                optional($item->confirmed_at)->format('Y-m-d H:i'),
                $this->channelIdentifier($item),
                $item->order_no,
                $this->paymentGatewayLabel($usesOwnPg ? 'own_pg' : 'me9_pg'),
                (float) $item->invoice_purchase_amount,
                0,
                $smsFee,
                (float) $item->point_deposit_amount,
                $billingAmount,
                $usesOwnPg ? '자사PG 결제건 수수료/부가비용 청구' : '공용PG 정산 차감/청구',
            ];
        });
    }

    private function usesOwnPg($item): bool
    {
        $gateway = $item->payment_gateway_type;
        if (! $gateway && $item->orderItem) {
            $gateway = app(OrderSettlementPolicy::class)->forItem($item->orderItem)['payment_gateway_type'];
        }

        return $gateway === 'own_pg';
    }

    private function paymentGatewayLabel(?string $type): string
    {
        return $type === 'own_pg' ? '자사PG' : '공용PG';
    }

    private function channelIdentifier($item): string
    {
        return (string) (
            data_get($item, 'orderItem.shopChannel.channel_code')
            ?: data_get($item, 'settlementRun.shopChannel.channel_code')
            ?: data_get($item, 'shop_channel_id')
            ?: '-'
        );
    }

    private function downloadCsv(string $filename, array $headers, $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn($value)=>is_string($value)&&preg_match('/^[=+@\-\t\r]/u',$value)?"'".$value:$value,$row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
