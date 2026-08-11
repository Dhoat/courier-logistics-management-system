<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\LkpStatus;
use App\Enums\InvoiceStatus;

class UpdateOverdueInvoicesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:update-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update overdue invoices status';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $paidStatusId = LkpStatus::where('code', InvoiceStatus::PAID->value)->value('id');
        $cancelledStatusId = LkpStatus::where('code', InvoiceStatus::CANCELLED->value)->value('id');
        $overdueStatusId = LkpStatus::where('code', InvoiceStatus::OVERDUE->value)->value('id');

        $invoices = Invoice::where('due_date', '<', now()->startOfDay())
            ->whereNotIn('status_id', [$paidStatusId, $cancelledStatusId, $overdueStatusId])
            ->get();

        $count = 0;
        foreach ($invoices as $invoice) {
            $invoice->update(['status_id' => $overdueStatusId]);
            $count++;
        }

        $this->info("Updated {$count} invoices to OVERDUE.");
    }
}
