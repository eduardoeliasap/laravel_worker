<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ProcessNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Número de tentativas antes de descartar o job.
     */
    public int $tries = 3;

    /**
     * Timeout em segundos para cada tentativa.
     */
    public int $timeout = 60;

    /**
     * Criar uma nova instância do job.
     *
     * @param  array<string, mixed>  $payload  Dados da notificação a processar
     */
    public function __construct(public readonly array $payload) {}

    /**
     * Executar o job.
     *
     * Aqui fica a lógica real de processamento:
     * enviar e-mail, push notification, webhook, etc.
     */
    public function handle(): void
    {
        // Cria o registro no banco marcando como "em processamento"
        $log = NotificationLog::create([
            'job_uuid'   => $this->job->uuid(),
            'status'     => 'processing',
            'type'       => $this->payload['type'] ?? null,
            'recipient'  => $this->payload['recipient'] ?? null,
            'payload'    => $this->payload,
            'attempt'    => $this->attempts(),
            'started_at' => now(),
        ]);

        Log::info('[ProcessNotification] Processando notificação', [
            'payload' => $this->payload,
            'attempt' => $this->attempts(),
        ]);

        // Simula um trabalho real (ex.: 2 segundos de processamento)
        sleep(2);

        // Atualiza o registro como concluído
        $log->update([
            'status'      => 'done',
            'finished_at' => now(),
        ]);

        Log::info('[ProcessNotification] Notificação processada com sucesso', [
            'id' => $this->payload['id'] ?? null,
        ]);
    }

    /**
     * Tratamento de falha após esgotar todas as tentativas.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('[ProcessNotification] Job falhou definitivamente', [
            'payload' => $this->payload,
            'error'   => $exception->getMessage(),
        ]);

        // Atualiza o registro existente ou cria um novo em caso de falha
        NotificationLog::updateOrCreate(
            ['job_uuid' => $this->job->uuid()],
            [
                'status'        => 'failed',
                'type'          => $this->payload['type'] ?? null,
                'recipient'     => $this->payload['recipient'] ?? null,
                'payload'       => $this->payload,
                'attempt'       => $this->attempts(),
                'error_message' => $exception->getMessage(),
                'finished_at'   => now(),
            ]
        );
    }
}
