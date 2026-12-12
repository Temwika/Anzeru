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

/** Queues an SMS three days before each unpaid instalment falls due. Safe to run hourly. */
class SendDueRemindersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $target = Carbon::today()->addDays(3);

        LoanScheduleItem::withoutGlobalScopes()
            ->with(['loan' => fn ($q) => $q->withoutGlobalScopes()->with(['customer' => fn ($c) => $c->withoutGlobalScopes()])])
            ->whereRaw(PortfolioService::PAID_SQL . ' < ' . PortfolioService::DUE_SQL)
            ->whereDate('due_date', $target)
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
                        'due_reminder',
                        "Dear {$customer->first_name}, your loan {$item->loan->loan_number} instalment of " . OutboundMessage::kwacha($left)
                            . " is due on {$item->due_date->format('d M Y')}. Please pay on time to avoid penalties.",
                        $item,
                        "due_reminder:{$item->id}",
                    );
                }
            });
    }
}
