<?php

namespace App\Jobs;

use App\Models\LoanScheduleItem;
use App\Models\OutboundMessage;
use App\Services\PortfolioService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Queues an SMS the day after an instalment is missed. Safe to run hourly. */
class SendOverdueNoticesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        LoanScheduleItem::withoutGlobalScopes()
            ->with(['loan' => fn ($q) => $q->withoutGlobalScopes()->with(['customer' => fn ($c) => $c->withoutGlobalScopes()])])
            ->whereRaw(PortfolioService::PAID_SQL . ' < ' . PortfolioService::DUE_SQL)
            ->whereDate('due_date', Carbon::yesterday())
            ->whereHas('loan', fn ($q) => $q->withoutGlobalScopes()->where('status', 'active'))
            ->chunkById(200, function ($items) {
                foreach ($items as $item) {
                    $customer = $item->loan?->customer;
                    if (! $customer?->phone) {
                        continue;
                    }
                    $left = (float) $item->total_due - (float) $item->total_paid;
                    OutboundMessage::queue(
                        $item->tenant_id,
                        $customer->phone,
                        'overdue_notice',
                        "Dear {$customer->first_name}, your loan {$item->loan->loan_number} payment of " . OutboundMessage::kwacha($left)
                            . ' was due yesterday and is now overdue. Please pay today to avoid further penalties.',
                        $item,
                        "overdue_notice:{$item->id}",
                    );
                }
            });
    }
}
