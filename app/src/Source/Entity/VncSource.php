<?php

declare(strict_types=1);

namespace App\Source\Entity;

use App\Source\Enum\SourceType;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class VncSource extends Source
{
    public const int DEFAULT_PORT = 5900;

    #[ORM\Column(length: 255)]
    private string $host;

    #[ORM\Column]
    private int $port;

    public function __construct(string $name, string $host, int $port = self::DEFAULT_PORT)
    {
        parent::__construct($name);

        $this->host = $host;
        $this->port = $port;
    }

    public function getType(): SourceType
    {
        return SourceType::Vnc;
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): int
    {
        return $this->port;
    }
}
