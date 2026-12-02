<?php

namespace Tests\Unit\Helpers;

use App\Helpers\TextHelpers;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TextHelpersTest extends TestCase
{
    use WithFaker;

    private TextHelpers $textHelpers;

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->textHelpers = $this->app->make('App\Helpers\TextHelpers');
    }

    #[Test]
    public function itShouldReturnTwoAsEstimateReadingTimeInMinutes()
    {
        $content = $this->faker->words(400, true);
        $wpm = 200;
        $format = 'minutes';
        $estimateReadingTime = $this->textHelpers->estimateReadingTime($content, $wpm, $format);

        $this->assertEquals('2', $estimateReadingTime);
    }

    #[Test]
    public function itShouldCountAShortTextAsOneMinuteOfReading()
    {
        $content = $this->faker->words(100, true);
        $wpm = 200;
        $format = 'minutes';
        $estimateReadingTime = $this->textHelpers->estimateReadingTime($content, $wpm, $format);

        // Just the number: the views add the translated unit ("1 min di lettura").
        $this->assertEquals('1', $estimateReadingTime);
    }

    #[Test]
    public function itShouldReturnThirtySecondsAsEstimateReadingTimeInMinutesAndSeconds()
    {
        $content = $this->faker->words(100, true);
        $wpm = 200;
        $format = 'minutesAndSeconds';
        $estimateReadingTime = $this->textHelpers->estimateReadingTime($content, $wpm, $format);

        $this->assertEquals('30 seconds', $estimateReadingTime);
    }

    #[Test]
    public function itShouldReturnOneMinuteAndThirtySecondsAsEstimateReadingTimeInMinutesAndSeconds()
    {
        $content = $this->faker->words(300, true);
        $wpm = 200;
        $format = 'minutesAndSeconds';
        $estimateReadingTime = $this->textHelpers->estimateReadingTime($content, $wpm, $format);

        $this->assertEquals('1 minute, 30 seconds', $estimateReadingTime);
    }
}
