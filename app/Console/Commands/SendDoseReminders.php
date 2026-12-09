<?php

namespace App\Console\Commands;

use App\Services\DoseReminderService;
use Illuminate\Console\Command;

class SendDoseReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Create an alert for every medicine dose that is due now';

    public function handle(): int
    {
        $count = DoseReminderService::sendDue();

        $this->info($count . ' reminder(s) sent.');

        return self::SUCCESS;
    }
}
