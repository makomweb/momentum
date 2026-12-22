<?php

namespace App\Tests\Unit;

use App\Strava\ActivityMetaData;
use App\Strava\API\Activity;
use App\Twig\FormatMovingTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ActivityMetaDataTest extends TestCase
{
    #[Test]
    public function unsupported_activity_type_is_renderable(): void
    {
        $data = self::create([
            'type' => 'Workout',
            'average_speed' => 2.5,
            'max_speed' => 3.5,
        ]);

        self::assertTrue($data->hasVelocity());
        self::assertFalse($data->hasSpeed());
        self::assertFalse($data->usesPaceZones());
        self::assertSame('activity.label_speed', $data->getLabel());
    }

    #[Test]
    #[DataProvider('provideTestData')]
    public function format_moving_time(ActivityMetaData $data, string $expected): void
    {
        $actual = FormatMovingTime::format($data->getMovingTime());

        self::assertSame($expected, $actual);
    }

    /**
     * @return array<string, array{ActivityMetaData, string}>
     */
    public static function provideTestData(): array
    {
        return [
            '22 s' => [self::create(['moving_time' => 22]), '22 s'],
            '2 min 3 s' => [self::create(['moving_time' => 123]), '2 min 3 s'],
            '2 min 55 s' => [self::create(['moving_time' => 175]), '2 min 55 s'],
            '1 h 30 s' => [self::create(['moving_time' => 3630]), '1 h 30 s'],
            '2 h 46 min 40 s' => [self::create(/* Rely on default value. */), '2 h 46 min 40 s'],
            '3 h 3 min 20 s' => [self::create(['moving_time' => 11000]), '3 h 3 min 20 s'],
        ];
    }

    /**
     * @param array<string, int|float|string|bool> $data
     */
    private static function create(array $data = []): ActivityMetaData
    {
        $prototTypeData = [
            'id' => 123,
            'device_name' => 'Test-Device',
            'name' => 'Test Activity',
            'start_date' => (new \DateTimeImmutable())->format('c'),
            'timezone' => 'Germany/Berlin',
            'elapsed_time' => 10000,
            'moving_time' => 10000,
            'distance' => 0.0,
            'max_speed' => 0.0,
            'average_speed' => 0.0,
            'type' => 'Hike',
        ];

        /**
         * @var array{
         *  id: int,
         *  device_name: string|bool,
         *  name: string,
         *  start_date: string,
         *  timezone: string,
         *  elapsed_time: int,
         *  moving_time: int,
         *  distance: float,
         *  max_speed: float,
         *  average_speed: float,
         *  type: string
         * } $mergedData */
        $mergedData = [...$prototTypeData, ...$data];

        return new ActivityMetaData(Activity::fromRawData($mergedData), new TranslatorStub());
    }
}
