<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\DTOs;

/**
 * Response for a personalized bulk SMS request.
 */
final class BulkSmsResponse extends Response
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return $this->arrayValue('summary');
    }

    public function totalMessages(): ?int
    {
        return $this->summaryInteger('total_messages');
    }

    public function successfulCount(): ?int
    {
        return $this->summaryInteger('successful');
    }

    public function failedCount(): ?int
    {
        return $this->summaryInteger('failed');
    }

    public function totalContacts(): ?int
    {
        return $this->summaryInteger('total_contacts');
    }

    public function totalCost(): ?float
    {
        return $this->summaryNumber('total_cost');
    }

    public function currentBalance(): ?float
    {
        return $this->summaryNumber('current_balance');
    }

    public function apiVersion(): ?string
    {
        $version = $this->summary()['api_version'] ?? null;

        return is_string($version) && $version !== '' ? $version : null;
    }

    public function timestamp(): ?string
    {
        $timestamp = $this->summary()['timestamp'] ?? null;

        return is_string($timestamp) && $timestamp !== '' ? $timestamp : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function successfulMessages(): array
    {
        return $this->messageList('successful_messages');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function failedMessages(): array
    {
        return $this->messageList('failed_messages');
    }

    public function hasFailures(): bool
    {
        return $this->failedMessages() !== [];
    }

    private function summaryInteger(string $key): ?int
    {
        $value = $this->summary()[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    private function summaryNumber(string $key): ?float
    {
        $value = $this->summary()[$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function messageList(string $key): array
    {
        $messages = $this->data()[$key] ?? null;

        if (! is_array($messages)) {
            return [];
        }

        return array_values(array_filter($messages, 'is_array'));
    }
}
