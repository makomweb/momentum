<?php

declare(strict_types=1);

namespace App\AI\Tools;

use NeuronAI\Tools\PropertyType;
use NeuronAI\Tools\Tool;
use NeuronAI\Tools\ToolOutput;
use NeuronAI\Tools\ToolProperty;

class RelativeDateMapperTool extends Tool
{
    protected string $name = 'relative_date_mapper';

    protected ?string $description = 'Convert relative English date expressions (e.g., "yesterday", "last tuesday", "3 days ago") into a concrete ISO date (YYYY-MM-DD). Use this when you need to parse user-provided relative date inputs.';

    protected function properties(): array
    {
        return [
            ToolProperty::make(
                name: 'input',
                type: PropertyType::STRING,
                description: 'The user\'s relative date expression (e.g., "yesterday", "last friday", "3 days ago", "next monday")',
                required: true,
            ),
            ToolProperty::make(
                name: 'currentDate',
                type: PropertyType::STRING,
                description: 'The anchor/reference date (YYYY-MM-DD format). Defaults to today if not provided. Crucial for AI agent context to ensure consistency.',
                required: false,
            ),
        ];
    }

    public function __invoke(string $input, ?string $currentDate = null): ToolOutput
    {
        $input = trim(mb_strtolower($input, 'UTF-8'));

        try {
            $base = $currentDate ? new \DateTime($currentDate) : new \DateTime('now');
            $targetDate = clone $base;

            try {
                $targetDate->modify($input);
            } catch (\Exception) {
                return ToolOutput::error('Could not parse date expression: "'.$input.'" is not a valid relative date.');
            }

            return ToolOutput::text($targetDate->format('Y-m-d'));
        } catch (\Throwable $e) {
            return ToolOutput::error('Parsing error: '.$e->getMessage());
        }
    }
}
