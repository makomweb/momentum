<?php

declare(strict_types=1);

namespace App\AI\Tools;

use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolProperty;

class RelativeDateMapperTool extends Tool
{
    protected string $name = 'relative_date_mapper';

    protected ?string $description = 'Convert relative English date expressions (e.g., "yesterday", "last tuesday", "3 days ago") into a concrete ISO date (YYYY-MM-DD). Use this when you need to parse user-provided relative date inputs.';

    protected function properties(): array
    {
        return [
            ToolProperty::make(
                name: 'relative_input',
                type: PropertyType::STRING,
                description: 'The user\'s relative date expression (e.g., "yesterday", "last friday", "3 days ago", "next monday")',
                required: true,
            ),
            ToolProperty::make(
                name: 'current_date',
                type: PropertyType::STRING,
                description: 'The anchor/reference date (YYYY-MM-DD format). Defaults to today if not provided. Crucial for AI agent context to ensure consistency.',
                required: false,
            ),
        ];
    }

    public function __invoke(string $relative_input, ?string $current_date = null): string
    {
        $input = trim(mb_strtolower($relative_input, 'UTF-8'));

        try {
            $base = $current_date ? new \DateTime($current_date) : new \DateTime('now');
            $targetDate = clone $base;

            try {
                $targetDate->modify($input);
            } catch (\Exception) {
                return 'Could not parse date expression: "'.$relative_input.'" is not a valid relative date.';
            }

            return $targetDate->format('Y-m-d');
        } catch (\Throwable $e) {
            return 'Parsing error: '.$e->getMessage();
        }
    }
}
