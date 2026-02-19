<?php

namespace Database\Factories;

use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory para NotificationLog.
 *
 * Gera registros falsos mas coerentes para testes e seeds.
 * O método define() descreve o "estado padrão" do Model.
 * Os States (done, failed, processing) permitem criar variações.
 */
class NotificationLogFactory extends Factory
{
    protected $model = NotificationLog::class;

    /**
     * Estado padrão: job concluído com sucesso.
     * Todos os campos são preenchidos com dados realistas via Faker.
     */
    public function definition(): array
    {
        $type      = $this->faker->randomElement(['email', 'push', 'sms', 'webhook']);
        $startedAt = $this->faker->dateTimeBetween('-7 days', 'now');
        // Simula entre 1 e 5 segundos de processamento
        $finishedAt = (clone $startedAt)->modify('+' . $this->faker->numberBetween(1, 5) . ' seconds');

        return [
            'job_uuid'      => Str::uuid(),
            'status'        => 'done',
            'type'          => $type,
            'recipient'     => $this->resolveRecipient($type),
            'payload'       => [
                'id'        => $this->faker->uuid(),
                'type'      => $type,
                'recipient' => $this->resolveRecipient($type),
                'message'   => $this->faker->sentence(),
            ],
            'attempt'       => 1,
            'error_message' => null,
            'started_at'    => $startedAt,
            'finished_at'   => $finishedAt,
        ];
    }

    // ─── States ─────────────────────────────────────────────────────────────
    // States sobrescrevem apenas os campos necessários para cada cenário.

    /**
     * State: job concluído com sucesso (explícito).
     */
    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'        => 'done',
            'error_message' => null,
            'finished_at'   => now(),
        ]);
    }

    /**
     * State: job ainda em processamento (worker não terminou).
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'        => 'processing',
            'error_message' => null,
            'started_at'    => now(),
            'finished_at'   => null,
        ]);
    }

    /**
     * State: job que falhou após esgotar as tentativas.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'        => 'failed',
            'attempt'       => $this->faker->numberBetween(2, 3),
            'error_message' => $this->faker->randomElement([
                'Connection refused: could not connect to mail server',
                'HTTP 500: webhook endpoint returned an error',
                'Timeout: push notification gateway took too long',
                'Invalid recipient address format',
            ]),
            'finished_at' => now(),
        ]);
    }

    /**
     * State: job que precisou de mais de uma tentativa para concluir.
     */
    public function retried(): static
    {
        return $this->state(fn (array $attributes) => [
            'status'  => 'done',
            'attempt' => $this->faker->numberBetween(2, 3),
        ]);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function resolveRecipient(string $type): string
    {
        return match ($type) {
            'email'   => $this->faker->safeEmail(),
            'push'    => 'user_' . $this->faker->numerify('######'),
            'sms'     => $this->faker->e164PhoneNumber(),
            'webhook' => $this->faker->url(),
            default   => $this->faker->safeEmail(),
        };
    }
}
