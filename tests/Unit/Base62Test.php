<?php

namespace Tests\Unit;

use App\Helpers\Base62;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base62Test extends TestCase
{
    #[DataProvider('knownValues')]
    public function test_it_encodes_known_values(int $number, string $expected): void
    {
        $this->assertSame($expected, Base62::encode($number));
    }

    public static function knownValues(): array
    {
        return [
            'zero' => [0, 'a'],
            'last single char' => [61, '9'],
            'first two chars' => [62, 'ba'],
            'larger' => [125, 'cb'],
        ];
    }

    public function test_codes_are_unique_and_url_safe_for_a_range_of_ids(): void
    {
        $codes = array_map([Base62::class, 'encode'], range(1, 5000));

        $this->assertCount(5000, array_unique($codes));
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $code);
        }
    }
}
