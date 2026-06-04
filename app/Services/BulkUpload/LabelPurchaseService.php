<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadPurchaseStatus;
use App\Enums\BulkUploadRowRateStatus;
use App\Enums\BulkUploadStatus;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Models\BulkUpload;
use App\Models\BulkUploadPurchase;
use App\Models\BulkUploadRow;
use App\Models\Shipment;
use App\Jobs\SendOutboundWebhookJob;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LabelPurchaseService
{
    public function __construct(
        private readonly WalletService $walletService
    ) {}

    /**
     * @return array{purchase: BulkUploadPurchase, message: string}
     */
    public function purchase(BulkUpload $bulkUpload, string $idempotencyKey): array
    {
        $existing = BulkUploadPurchase::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $this->responseFromPurchase($existing);
        }

        if ($bulkUpload->status === BulkUploadStatus::Completed) {
            $completed = $bulkUpload->purchases()
                ->where('status', BulkUploadPurchaseStatus::Completed)
                ->latest()
                ->first();

            if ($completed) {
                return $this->responseFromPurchase($completed);
            }
        }

        if (! in_array($bulkUpload->status, [BulkUploadStatus::Rated, BulkUploadStatus::Validated], true)) {
            throw new \RuntimeException('Upload must have carrier rates before purchasing labels.');
        }

        $rows = $bulkUpload->rows()
            ->valid()
            ->whereHas('rate', fn ($q) => $q->where('status', BulkUploadRowRateStatus::Rated))
            ->with('rate')
            ->get();

        if ($rows->isEmpty()) {
            throw new \RuntimeException('No rated valid rows available for label purchase.');
        }

        $totalCents = $rows->sum(fn (BulkUploadRow $row) => (int) $row->rate->amount_cents);

        $purchase = BulkUploadPurchase::query()->create([
            'bulk_upload_id' => $bulkUpload->id,
            'merchant_id' => $bulkUpload->merchant_id,
            'idempotency_key' => $idempotencyKey,
            'status' => BulkUploadPurchaseStatus::Pending,
            'total_cents' => $totalCents,
        ]);

        try {
            return DB::transaction(function () use ($bulkUpload, $rows, $totalCents, $purchase, $idempotencyKey) {
                $bulkUpload->update(['status' => BulkUploadStatus::Purchasing]);

                $this->walletService->debit(
                    $bulkUpload->merchant,
                    $totalCents,
                    'purchase:'.$idempotencyKey,
                    BulkUploadPurchase::class,
                    $purchase->id,
                    ['bulk_upload_id' => $bulkUpload->id]
                );

                $labelsPurchased = 0;

                foreach ($rows as $row) {
                    if ($row->shipment) {
                        continue;
                    }

                    $parsed = $row->parsed_data_json ?? [];
                    $tracking = $this->generateTrackingNumber();

                    $shipment = Shipment::query()->create([
                        'merchant_id' => $bulkUpload->merchant_id,
                        'bulk_upload_row_id' => $row->id,
                        'recipient_name' => $parsed['recipient_name'],
                        'recipient_company' => $parsed['recipient_company'] ?? null,
                        'address1' => $parsed['address1'],
                        'address2' => $parsed['address2'] ?? null,
                        'city' => $parsed['city'],
                        'state' => $parsed['state'],
                        'zip' => $parsed['zip'],
                        'country' => $parsed['country'] ?? 'US',
                        'phone' => $parsed['phone'] ?? null,
                        'email' => $parsed['email'] ?? null,
                        'weight_oz' => $parsed['weight_oz'],
                        'length_in' => $parsed['length_in'],
                        'width_in' => $parsed['width_in'],
                        'height_in' => $parsed['height_in'],
                        'reference_number' => $parsed['reference_number'] ?? null,
                        'service_level' => $parsed['service_level'],
                        'is_international' => $row->is_international,
                        'status' => 'label_purchased',
                        'tracking_number' => $tracking,
                        'label_cost_cents' => $row->rate->amount_cents,
                    ]);

                    SendOutboundWebhookJob::dispatch($shipment->id, 'shipment.tracking_updated');

                    $labelsPurchased++;
                }

                $purchase->update([
                    'status' => BulkUploadPurchaseStatus::Completed,
                    'labels_purchased' => $labelsPurchased,
                    'completed_at' => now(),
                ]);

                $bulkUpload->update([
                    'status' => BulkUploadStatus::Completed,
                    'completed_at' => now(),
                ]);

                return $this->responseFromPurchase($purchase->fresh());
            });
        } catch (InsufficientWalletBalanceException $e) {
            $purchase->update([
                'status' => BulkUploadPurchaseStatus::Failed,
                'failure_details' => [
                    'error' => $e->getMessage(),
                    'required_cents' => $e->requiredCents,
                    'available_cents' => $e->availableCents,
                ],
            ]);

            $bulkUpload->update(['status' => BulkUploadStatus::Rated]);

            throw $e;
        } catch (\Throwable $e) {
            $purchase->update([
                'status' => BulkUploadPurchaseStatus::Failed,
                'failure_details' => ['error' => $e->getMessage()],
            ]);

            $bulkUpload->update(['status' => BulkUploadStatus::Rated]);

            throw $e;
        }
    }

    private function generateTrackingNumber(): string
    {
        return '1Z'.strtoupper(Str::random(16));
    }

    /**
     * @return array{purchase: BulkUploadPurchase, message: string}
     */
    private function responseFromPurchase(BulkUploadPurchase $purchase): array
    {
        $message = match ($purchase->status) {
            BulkUploadPurchaseStatus::Completed => sprintf(
                'Successfully purchased %d label(s) for $%s.',
                $purchase->labels_purchased,
                number_format($purchase->total_cents / 100, 2)
            ),
            BulkUploadPurchaseStatus::Failed => $purchase->failure_details['error'] ?? 'Purchase failed.',
            default => 'Purchase is being processed.',
        };

        return ['purchase' => $purchase, 'message' => $message];
    }
}
