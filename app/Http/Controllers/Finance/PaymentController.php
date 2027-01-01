<?php

namespace App\Http\Controllers\Finance;

use App\Contracts\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Role;
use App\Services\Payments\MockPaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private PaymentGateway $gateway) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $user = $request->user();
        $citizenId = $user->citizen?->id;

        // Unpaid bills for this citizen
        $unpaidBills = Bill::query()
            ->where('citizen_id', $citizenId)
            ->where('status', 'unpaid')
            ->latest()
            ->get();

        // Payment history for this citizen
        $payments = Payment::query()
            ->with('bill')
            ->where('citizen_id', $citizenId)
            ->latest()
            ->paginate(10);

        return view('finance.payments.index', [
            'unpaidBills' => $unpaidBills,
            'payments' => $payments,
        ]);
    }

    public function store(Request $request, Bill $bill): RedirectResponse
    {
        $user = $request->user();

        // Must be a citizen who owns this bill (finance officers can also pay? per policy they can create payments)
        $this->authorize('create', Payment::class);

        if (! $user->hasRole(Role::FINANCE_OFFICER)
            && $bill->citizen_id !== $user->citizen?->id) {
            abort(403);
        }

        // Amount & type always come from the bill; never trust form input
        $token = $request->boolean('simulate_decline')
            ? MockPaymentGateway::DECLINE
            : null;

        try {
            $result = DB::transaction(function () use ($bill, $user, $token) {
                // Lock the bill row so two simultaneous clicks can't double-pay
                $lockedBill = Bill::whereKey($bill->id)->lockForUpdate()->firstOrFail();

                if ($lockedBill->status !== 'unpaid') {
                    throw new \RuntimeException(__('This bill is no longer unpaid.'));
                }

                // Create pending payment using values from the bill
                $payment = Payment::create([
                    'citizen_id' => $lockedBill->citizen_id,
                    'bill_id' => $lockedBill->id,
                    'amount' => $lockedBill->amount,
                    'payment_type' => $lockedBill->bill_type,
                    'method' => 'online_mock',
                    'date' => now(),
                ]);

                // Charge through the gateway
                $result = $this->gateway->charge($payment, $token);

                if ($result->approved) {
                    $payment->transitionTo('paid', $user, null, [
                        'receipt_number' => $result->receiptNumber,
                    ]);

                    // Mark the bill paid directly (no transitionTo on Bill — Bill has no STATUS_TRANSITIONS)
                    $lockedBill->status = 'paid';
                    $lockedBill->save();
                } else {
                    $payment->transitionTo('failed', $user, $result->reason);
                    // bill stays unpaid
                }

                return $result;
            });
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('payments.index')
                ->with('error', $e->getMessage());
        }

        if ($result->approved) {
            return redirect()
                ->route('payments.index')
                ->with('status', __('Payment successful. Receipt: :receipt', ['receipt' => $result->receiptNumber]));
        }

        return redirect()
            ->route('payments.index')
            ->with('error', $result->reason ?? __('The payment was declined. Please try again.'));
    }
}
