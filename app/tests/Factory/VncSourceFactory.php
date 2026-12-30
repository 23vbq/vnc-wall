<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Source\Entity\VncSource;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function Zenstruck\Foundry\force;

/**
 * @extends PersistentObjectFactory<VncSource>
 */
final class VncSourceFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return VncSource::class;
    }

    public function disabled(): static
    {
        return $this->with(['enabled' => force(false)]);
    }

    protected function defaults(): array
    {
        return [
            'name' => self::faker()->unique()->words(3, true),
            'host' => self::faker()->localIpv4(),
        ];
    }
}
