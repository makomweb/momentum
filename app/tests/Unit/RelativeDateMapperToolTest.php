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
            'input' => 'yesterday',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-03', $this->tool->getResult());
    }

    #[Test]
    public function parse_last_tuesday_with_base_date(): void
    {
        $this->tool->setInputs([
            'input' => 'last tuesday',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-10-29', $this->tool->getResult());
    }

    #[Test]
    public function parse_three_days_ago(): void
    {
        $this->tool->setInputs([
            'input' => '3 days ago',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-01', $this->tool->getResult());
    }

    #[Test]
    public function parse_next_monday(): void
    {
        $this->tool->setInputs([
            'input' => 'next monday',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-11', $this->tool->getResult());
    }

    #[Test]
    public function parse_plus_one_week(): void
    {
        $this->tool->setInputs([
            'input' => '+1 week',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-11', $this->tool->getResult());
    }

    #[Test]
    public function parse_minus_two_weeks(): void
    {
        $this->tool->setInputs([
            'input' => '-2 weeks',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-10-21', $this->tool->getResult());
    }

    #[Test]
    public function parse_case_insensitive(): void
    {
        $this->tool->setInputs([
            'input' => 'YESTERDAY',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-03', $this->tool->getResult());
    }

    #[Test]
    public function parse_with_whitespace(): void
    {
        $this->tool->setInputs([
            'input' => '  yesterday  ',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        self::assertEquals('2024-11-03', $this->tool->getResult());
    }

    #[Test]
    public function invalid_expression_returns_error_message(): void
    {
        $this->tool->setInputs([
            'input' => 'invalid-gibberish',
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        $result = $this->tool->getResult();
        self::assertInstanceOf(\Stringable::class, $result);
        self::assertStringContainsString('Could not parse date expression', (string) $result);
    }

    #[Test]
    public function required_parameter_missing_returns_error(): void
    {
        $this->tool->setInputs([
            'currentDate' => '2024-11-04',
        ]);
        $this->tool->execute();

        $result = $this->tool->getResult();
        self::assertStringContainsString('Parameter "input" is required', (string) $result);
    }
}
