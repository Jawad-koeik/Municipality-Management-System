<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\SmsSender;
use App\Models\Bill;
use App\Models\Document;
use App\Models\Event;
use App\Models\LeaveRequest;
use App\Models\Payment;
use App\Models\Permit;
use App\Models\Project;
use App\Models\ServiceRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\Payments\MockPaymentGateway;
use App\Services\Sms\LogSmsSender;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PC-04: SMS is mocked in the MVP (SMS_DRIVER=mock).
        $this->app->singleton(SmsSender::class, LogSmsSender::class);

        // PC-04: payments are mocked in the MVP (PAYMENT_DRIVER=mock).
        $this->app->singleton(PaymentGateway::class, MockPaymentGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Short, stable names stored in *_type columns (documents, status_histories, bills, notifications).
        Relation::morphMap([
            'user' => User::class,
            'request' => ServiceRequest::class,
            'permit' => Permit::class,
            'payment' => Payment::class,
            'bill' => Bill::class,
            'project' => Project::class,
            'task' => Task::class,
            'leave_request' => LeaveRequest::class,
            'event' => Event::class,
            'document' => Document::class,
        ]);

        // Admin / Mayor has full access (TDD 6.1). Inactive users get nothing.
        Gate::before(function (User $user, string $ability, array $arguments) {
            if ($user->status !== 'active') {
                return false;
            }

            // DocumentPolicy must also check the parent of project documents for admins.
            if ($ability === 'view' && ($arguments[0] ?? null) instanceof Document) {
                return null;
            }

            return $user->isAdmin() ? true : null;
        });
    }
}
