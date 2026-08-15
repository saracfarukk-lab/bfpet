<?php

declare(strict_types=1);

namespace App\Services\CommonPanel;

use App\Enums\DispatchStatus;
use App\Models\CommonPanelDispatch;
use App\Models\IntegrationLog;
use App\Models\Order;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class CommonPanelDispatcher
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
        private readonly CommonPanelPayload $payloads,
    ) {}

    public function queue(Order $order, bool $force = false): ?CommonPanelDispatch
    {
        if (! (bool) config('kosar.common_panel.enabled')) {
            return null;
        }

        if (! $force && ! $order->isSendableToCommonPanel()) {
            $order->loadMissing('commonPanelDispatch');

            return $order->commonPanelDispatch;
        }

        $dispatch = CommonPanelDispatch::query()->firstOrCreate(
            ['order_id' => $order->id],
            ['status' => DispatchStatus::Pending],
        );

        if ($dispatch->status === DispatchStatus::Sent && ! $force) {
            return $dispatch;
        }

        if (! $force && ! $dispatch->canRetry()) {
            $dispatch->update(['status' => DispatchStatus::Failed]);

            return $dispatch->fresh() ?? $dispatch;
        }

        return $this->attempt($order, $dispatch, $force);
    }

    public function processDue(int $limit = 50): int
    {
        $sent = 0;

        $due = CommonPanelDispatch::query()
            ->due()
            ->with(['order.items'])
            ->limit($limit)
            ->get();

        foreach ($due as $dispatch) {
            if ($dispatch->order === null) {
                continue;
            }

            $this->queue($dispatch->order);
            $sent++;
        }

        return $sent;
    }

    private function attempt(Order $order, CommonPanelDispatch $dispatch, bool $force): CommonPanelDispatch
    {
        $payload = $this->payloads->for($order);
        $hash = $this->payloads->hash($payload);

        $dispatch->attempts = (int) $dispatch->attempts + 1;
        $dispatch->payload = $payload;
        $dispatch->payload_hash = $hash;
        $dispatch->status = DispatchStatus::Pending;
        $dispatch->save();

        try {
            $result = $this->guard->run(
                LiveWriteGuard::CHANNEL_COMMON_PANEL,
                'commonPanel.sendOrder',
                fn (): array => $this->postLive($payload),
                fn (): array => [
                    'ok' => true,
                    'was_dry_run' => true,
                    'panel_id' => 'dry-run-'.$dispatch->id,
                    'action' => 'dry-run',
                    'response' => ['status' => 'success', 'id' => 'dry-run-'.$dispatch->id, 'action' => 'dry-run'],
                ],
                ['order' => $order->number, 'attempt' => $dispatch->attempts],
            );
        } catch (Throwable $exception) {
            $result = [
                'ok' => false,
                'was_dry_run' => false,
                'error' => $exception->getMessage(),
                'response' => null,
            ];
        }

        return $this->record($order, $dispatch, $result, $force);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, was_dry_run: bool, panel_id?: mixed, action?: mixed, error?: string, response?: mixed}
     */
    private function postLive(array $payload): array
    {
        $key = $this->payloads->apiKey();

        if ($key === '') {
            return [
                'ok' => false,
                'was_dry_run' => false,
                'error' => 'Ortak Panel API anahtarı tanımsız.',
                'response' => null,
            ];
        }

        $payload['api_key'] = $key;

        $response = Http::timeout((int) config('kosar.common_panel.timeout', 15))
            ->acceptJson()
            ->asJson()
            ->post($this->payloads->endpoint(), $payload);

        return $this->interpret($response);
    }

    /**
     * @return array{ok: bool, was_dry_run: bool, panel_id?: mixed, action?: mixed, error?: string, response?: mixed}
     */
    private function interpret(Response $response): array
    {
        $json = $response->json();
        $body = is_array($json) ? $json : ['raw' => $response->body()];

        if ($response->successful() && is_array($json) && ($json['status'] ?? '') === 'success') {
            return [
                'ok' => true,
                'was_dry_run' => false,
                'panel_id' => $json['id'] ?? null,
                'action' => $json['action'] ?? 'created',
                'response' => $body,
            ];
        }

        $message = is_array($json) ? (string) ($json['message'] ?? $response->body()) : $response->body();

        return [
            'ok' => false,
            'was_dry_run' => false,
            'error' => 'HTTP '.$response->status().': '.$message,
            'response' => $body,
        ];
    }

    /**
     * @param  array{ok: bool, was_dry_run?: bool, panel_id?: mixed, action?: mixed, error?: string, response?: mixed}  $result
     */
    private function record(Order $order, CommonPanelDispatch $dispatch, array $result, bool $force): CommonPanelDispatch
    {
        $wasDryRun = (bool) ($result['was_dry_run'] ?? false);

        if ($result['ok']) {
            $dispatch->fill([
                'status' => DispatchStatus::Sent,
                'remote_id' => $result['panel_id'] !== null ? (string) $result['panel_id'] : $dispatch->remote_id,
                'response' => $result['response'] ?? null,
                'last_error' => null,
                'was_dry_run' => $wasDryRun,
                'sent_at' => now(),
                'next_attempt_at' => null,
            ])->save();

            $this->log($order, $dispatch, $wasDryRun, true);

            return $dispatch->fresh() ?? $dispatch;
        }

        $dispatch->last_error = (string) ($result['error'] ?? 'Bilinmeyen hata');
        $dispatch->response = $result['response'] ?? null;
        $dispatch->was_dry_run = $wasDryRun;

        if (! $force && $dispatch->canRetry()) {
            $dispatch->status = DispatchStatus::Pending;
            $dispatch->scheduleRetry();
        } else {
            $dispatch->status = DispatchStatus::Failed;
            $dispatch->next_attempt_at = null;
        }

        $dispatch->save();
        $this->log($order, $dispatch, $wasDryRun, false);

        return $dispatch->fresh() ?? $dispatch;
    }

    private function log(Order $order, CommonPanelDispatch $dispatch, bool $wasDryRun, bool $ok): void
    {
        IntegrationLog::query()->create([
            'channel' => 'common_panel',
            'level' => $ok ? 'info' : 'warning',
            'action' => $ok ? 'order.send' : 'order.send_failed',
            'message' => $ok
                ? ($wasDryRun
                    ? "Ortak Panel dry-run: sipariş {$order->number}"
                    : "Ortak Panel'e gönderildi: sipariş {$order->number}")
                : "Ortak Panel gönderilemedi: sipariş {$order->number}",
            'context' => [
                'remote_id' => $dispatch->remote_id,
                'attempts' => $dispatch->attempts,
                'error' => $dispatch->last_error,
            ],
            'subject_type' => $order->getMorphClass(),
            'subject_id' => $order->id,
            'was_dry_run' => $wasDryRun,
        ]);
    }
}
