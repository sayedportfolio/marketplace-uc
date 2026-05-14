<?php

namespace App\Console\Commands;

use App\Models\EProvider;
use App\Models\ProviderDocument;
use App\Services\DocumentService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Cleanup documents for rejected vendors older than 90 days.
 * 
 * This command implements Requirement 19.9:
 * "THE Backend SHALL automatically delete rejected vendor documents after 90 days"
 */
class CleanupRejectedDocuments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:cleanup-rejected';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete documents older than 90 days for rejected vendors';

    /**
     * The document service instance.
     *
     * @var DocumentService
     */
    protected $documentService;

    /**
     * Create a new command instance.
     *
     * @param DocumentService $documentService
     */
    public function __construct(DocumentService $documentService)
    {
        parent::__construct();
        $this->documentService = $documentService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting cleanup of rejected vendor documents...');

        // Calculate the cutoff date (90 days ago)
        $cutoffDate = Carbon::now()->subDays(90);

        // Find rejected vendors
        $rejectedVendors = EProvider::where('verification_status', 'rejected')->get();

        $totalDeleted = 0;
        $vendorsProcessed = 0;

        foreach ($rejectedVendors as $vendor) {
            // Find documents older than 90 days for this rejected vendor
            $oldDocuments = ProviderDocument::where('provider_id', $vendor->id)
                ->where('created_at', '<', $cutoffDate)
                ->get();

            if ($oldDocuments->isEmpty()) {
                continue;
            }

            $documentCount = 0;
            $vendorsProcessed++;

            // Delete each document using DocumentService
            foreach ($oldDocuments as $document) {
                if ($this->documentService->deleteDocument($document)) {
                    $documentCount++;
                    $totalDeleted++;
                }
            }

            // Log cleanup action for this vendor
            Log::info('Cleaned up documents for rejected vendor', [
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->name,
                'document_count' => $documentCount,
                'cutoff_date' => $cutoffDate->toDateString(),
            ]);

            $this->info("Deleted {$documentCount} documents for vendor ID: {$vendor->id}");
        }

        // Log summary
        Log::info('Document cleanup completed', [
            'total_documents_deleted' => $totalDeleted,
            'vendors_processed' => $vendorsProcessed,
            'cutoff_date' => $cutoffDate->toDateString(),
        ]);

        $this->info("Cleanup completed: {$totalDeleted} documents deleted from {$vendorsProcessed} rejected vendors.");

        return Command::SUCCESS;
    }
}

