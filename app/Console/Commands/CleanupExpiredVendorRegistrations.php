<?php

namespace App\Console\Commands;

use App\Models\VendorRegistrationSession;
use Illuminate\Console\Command;

class CleanupExpiredVendorRegistrations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'vendor-registration:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired vendor registration sessions';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $this->info('Starting cleanup of expired vendor registration sessions...');

            $deletedCount = VendorRegistrationSession::expired()->delete();

            $this->info("Successfully deleted {$deletedCount} expired vendor registration sessions.");

            return 0;
        } catch (\Exception $e) {
            $this->error('Error during cleanup: ' . $e->getMessage());
            return 1;
        }
    }
}
