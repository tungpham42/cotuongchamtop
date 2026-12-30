<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShareholderRequest;
use App\Models\Shareholder;
use App\Models\ShareholderPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminShareholderController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $shareholders = Shareholder::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('bank_account', 'like', "%{$search}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.shareholders.index', compact('shareholders', 'search'));
    }

    public function create()
    {
        return view('admin.shareholders.form', ['shareholder' => new Shareholder()]);
    }

    public function store(ShareholderRequest $request)
    {
        $shareholder = Shareholder::create($this->data($request));

        return redirect()->route('admin.shareholders.show', $shareholder)
            ->with('success', 'Đã thêm cổ đông.');
    }

    public function show(Shareholder $shareholder)
    {
        $payments = $shareholder->payments()->with('income')->withCount('incomes')->latest('id')->paginate(10);

        return view('admin.shareholders.show', compact('shareholder', 'payments'));
    }

    public function edit(Shareholder $shareholder)
    {
        return view('admin.shareholders.form', compact('shareholder'));
    }

    public function update(ShareholderRequest $request, Shareholder $shareholder)
    {
        DB::transaction(function () use ($request, $shareholder) {
            $shareholder->fill($this->data($request));

            // A pending QR with old bank details must not stay payable.
            if ($shareholder->isDirty(['bank_bin', 'bank_account'])) {
                $shareholder->payments()->where('status', ShareholderPayment::PENDING)->delete();
            }

            $shareholder->save();
        });

        return redirect()->route('admin.shareholders.show', $shareholder)
            ->with('success', 'Đã cập nhật cổ đông.');
    }

    public function destroy(Shareholder $shareholder)
    {
        DB::transaction(function () use ($shareholder) {
            $shareholder->payments()->where('status', ShareholderPayment::PENDING)->delete();
            $shareholder->delete();
        });

        return redirect()->route('admin.shareholders.index')
            ->with('success', 'Đã xóa cổ đông. Lịch sử thanh toán vẫn được giữ lại.');
    }

    private function data(ShareholderRequest $request): array
    {
        $data = $request->validated();
        $data['bank_name'] = config('shareholders.banks')[$data['bank_bin']];

        return $data;
    }
}
