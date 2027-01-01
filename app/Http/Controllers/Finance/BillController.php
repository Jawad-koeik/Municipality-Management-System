<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreBillRequest;
use App\Http\Requests\Finance\UpdateBillRequest;
use App\Models\Bill;
use App\Models\Citizen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bill::class);

        $query = Bill::with('citizen.user')->latest();

        if (auth()->user()->hasRole(['citizen'])) {
            $query->where('citizen_id', auth()->user()->citizen?->id ?? 0);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('bill_type')) {
            $query->where('bill_type', $request->string('bill_type'));
        }
        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->whereHas('citizen', function ($c) use ($term) {
                $c->where('national_id', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%"));
            });
        }

        return view('finance.bills.index', [
            'bills' => $query->paginate(15)->withQueryString(),
            'filters' => $request->only('status', 'bill_type', 'q'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Bill::class);

        return view('finance.bills.create', [
            'citizens' => Citizen::with('user')->orderBy('id')->get(),
        ]);
    }

    public function store(StoreBillRequest $request): RedirectResponse
    {
        Bill::create([
            ...$request->validated(),
            'status' => 'unpaid',
            'issued_by' => auth()->id(),
        ]);

        return redirect()
            ->route('finance.bills.index')
            ->with('status', __('Bill created.'));
    }

    public function edit(Bill $bill): View
    {
        $this->authorize('update', $bill);

        return view('finance.bills.edit', [
            'bill' => $bill->load('citizen.user'),
            'citizens' => Citizen::with('user')->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateBillRequest $request, Bill $bill): RedirectResponse
    {
        // authorize() already ran in UpdateBillRequest
        $bill->fill($request->validated());
        $bill->save();

        return redirect()
            ->route('finance.bills.index')
            ->with('status', __('Bill updated.'));
    }

    public function cancel(Bill $bill): RedirectResponse
    {
        $this->authorize('cancel', $bill);

        $bill->status = 'cancelled';
        $bill->save();

        return redirect()
            ->route('finance.bills.index')
            ->with('status', __('Bill cancelled.'));
    }
}
