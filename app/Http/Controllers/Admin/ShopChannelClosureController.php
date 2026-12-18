<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class ShopChannelClosureController extends Controller
{
    public function index(Request $request)
    {
        Session::put('page', 'shop-channel-closures');

        $status = $request->query('status', 'requested');
        $keyword = trim((string) $request->query('keyword', ''));

        $channels = ShopChannel::withTrashed()->with('vendor')
            ->when($status !== 'all', fn ($query) => $query->where('closure_status', $status))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($inner) use ($keyword) {
                    $inner->where('channel_name', 'like', '%' . $keyword . '%')
                        ->orWhere('channel_code', 'like', '%' . $keyword . '%')
                        ->orWhereHas('vendor', fn ($vendorQuery) => $vendorQuery->where('name', 'like', '%' . $keyword . '%'));
                });
            })
            ->orderByRaw("case when closure_status = 'requested' then 0 else 1 end")
            ->orderByDesc('closure_requested_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.shop_channel_closures.index', compact('channels', 'status', 'keyword'));
    }

    public function approve($id)
    {
        return $this->review($id, true);
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate(['closure_memo' => 'nullable|string|max:255']);

        return $this->review($id, false, $data['closure_memo'] ?? null);
    }

    private function review($id, bool $approve, ?string $memo = null)
    {
        return DB::transaction(function () use ($id, $approve, $memo) {
            $vendorId = ShopChannel::findOrFail($id)->vendor_id;
            $channels = ShopChannel::where('vendor_id', $vendorId)->orderBy('id')->lockForUpdate()->get();
            $channel = $channels->find($id);
            if (! $channel || $channel->closure_status !== 'requested') {
                return back()->with('error_message', '승인 대기 중인 요청만 처리할 수 있습니다.');
            }
            if ($approve && $channels->contains('status', 1)) {
                return back()->with('error_message', '운영 중인 Shop 채널이 있어 승인할 수 없습니다.');
            }
            $channel->forceFill([
                'closure_status' => $approve ? 'approved' : 'rejected',
                'closure_approved_at' => $approve ? now() : null,
                'closure_rejected_at' => $approve ? null : now(),
                'closure_reviewed_by' => Auth::guard('admin')->id(),
                'closure_memo' => $memo ?? $channel->closure_memo,
            ])->save();

            return back()->with('success_message', $approve ? 'Shop 채널 운영중지 요청을 승인했습니다.' : 'Shop 채널 운영중지 요청을 반려했습니다.');
        });
    }
}
