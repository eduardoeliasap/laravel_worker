<?php

namespace Database\Seeders;

use App\Models\NotificationLog;
use Illuminate\Database\Seeder;

class NotificationLogSeeder extends Seeder
{
    /**
     * Popula o banco com uma massa de dados representativa.
     *
     * Usa os States da Factory para criar registros em cada cenário:
     *  - 40 jobs concluídos com sucesso
     *  - 15 jobs que precisaram de retry mas concluíram
     *  - 10 jobs que falharam definitivamente
     *   - 5 jobs ainda em processamento (simulando workers lentos)
     */
    public function run(): void
    {
        $this->command->info('Criando notification_logs...');

        // Estado padrão: done em primeira tentativa
        NotificationLog::factory()
            ->count(40)
            ->done()
            ->create();

        // Jobs que concluíram mas precisaram de retentativas
        NotificationLog::factory()
            ->count(15)
            ->retried()
            ->create();

        // Jobs que falharam definitivamente
        NotificationLog::factory()
            ->count(10)
            ->failed()
            ->create();

        // Jobs ainda em processamento
        NotificationLog::factory()
            ->count(5)
            ->processing()
            ->create();

        $total = NotificationLog::count();
        $this->command->info("✓ {$total} registros criados em notification_logs.");
        $this->command->table(
            ['Status', 'Total'],
            NotificationLog::selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->get()
                ->map(fn ($r) => [$r->status, $r->total])
                ->toArray()
        );
    }
}
