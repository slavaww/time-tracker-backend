<?php

declare(strict_types=1);

namespace App\Report;

final class ReportNode
{
    /** @var list<ReportNode> */
    public array $children = [];

    public ?string $amount = null;

    public ?string $currency = null;

    public ?string $clientId = null;

    public ?string $clientName = null;

    public ?string $projectId = null;

    public ?string $projectName = null;

    public function __construct(
        public readonly string $type,
        public readonly ?string $id,
        public readonly string $name,
        public int $seconds = 0,
        public int $billableSeconds = 0,
        public int $freeSeconds = 0,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(bool $withChildren): array
    {
        $data = [
            'type' => $this->type,
            'id' => $this->id,
            'name' => $this->name,
            'seconds' => $this->seconds,
            'billableSeconds' => $this->billableSeconds,
            'freeSeconds' => $this->freeSeconds,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'clientId' => $this->clientId,
            'clientName' => $this->clientName,
            'projectId' => $this->projectId,
            'projectName' => $this->projectName,
        ];
        if ($withChildren) {
            $data['children'] = array_map(static fn (self $child) => $child->toArray(true), $this->children);
        }

        return $data;
    }
}
