<?php
declare(strict_types=1);

namespace App\Integration\Ai\Dto\Response;

final readonly class GeneratedOptionDto
{
    public function __construct(
        public string $id,
        public string $text,
    ) {
    }

    /**
     * @return array{id: string, text: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'text' => $this->text,
        ];
    }
}
