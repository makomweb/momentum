<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\AI\Tools\RelativeDateMapperTool;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RelativeDateMapperToolTest extends TestCase
{
    private RelativeDateMapperTool $tool;

    protected function setUp(): void
    {
        $this->tool = new RelativeDateMapperTool();
    }

    #[Test]
    public function tool_has_correct_metadata(): void
    {
        self::assertEquals('relative_date_mapper', $this->tool->getName());
        self::assertNotNull($this->tool->getDescription());
        self::assertCount(2, $this->tool->getProperties());
    }

    #[Test]
    public function parse_yesterday_with_base_date(): void
    {
        $this->tool->setInputs([
            'relative_input' => 'yesterday',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-03', $this->tool->getResult());
    }

    #[Test]
    public function parse_last_tuesday_with_base_date(): void
    {
        $this->tool->setInputs([
            'relative_input' => 'last tuesday',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-10-29', $this->tool->getResult());
    }

    #[Test]
    public function parse_three_days_ago(): void
    {
        $this->tool->setInputs([
            'relative_input' => '3 days ago',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-01', $this->tool->getResult());
    }

    #[Test]
    public function parse_next_monday(): void
    {
        $this->tool->setInputs([
            'relative_input' => 'next monday',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-11', $this->tool->getResult());
    }

    #[Test]
    public function parse_plus_one_week(): void
    {
        $this->tool->setInputs([
            'relative_input' => '+1 week',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-11', $this->tool->getResult());
    }

    #[Test]
    public function parse_minus_two_weeks(): void
    {
        $this->tool->setInputs([
            'relative_input' => '-2 weeks',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-10-21', $this->tool->getResult());
    }

    #[Test]
    public function parse_case_insensitive(): void
    {
        $this->tool->setInputs([
            'relative_input' => 'YESTERDAY',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-03', $this->tool->getResult());
    }

    #[Test]
    public function parse_with_whitespace(): void
    {
        $this->tool->setInputs([
            'relative_input' => '  yesterday  ',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-03', $this->tool->getResult());
    }

    #[Test]
    public function invalid_expression_returns_error_message(): void
    {
        $this->tool->setInputs([
            'relative_input' => 'invalid-gibberish',
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        $result = $this->tool->getResult();
        self::assertIsString($result);
        self::assertStringContainsString('Could not parse date expression', $result);
    }

    #[Test]
    public function required_parameter_missing_returns_error(): void
    {
        $this->tool->setInputs([
            'current_date' => '2024-11-04',
        ]);
        $this->tool->execute();

        $result = $this->tool->getResult();
        // ToolOutput::error() wird zurückgegeben (kein String)
        $resultStr = (string) $result;
        self::assertStringContainsString('Parameter "relative_input" is required', $resultStr);
    }
}
