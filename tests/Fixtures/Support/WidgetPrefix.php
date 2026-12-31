<?php

declare(strict_types=1);

namespace Konanyhin\ModularCommands\Tests\Fixtures\Support;

final readonly class WidgetPrefix
{
    public function __construct(
        public string $prefix = 'Injected',
    ) {}
}
