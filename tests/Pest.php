<?php

declare(strict_types=1);

use Konanyhin\ModularCommands\Tests\Integration\IntegrationTestCase;
use Konanyhin\ModularCommands\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');
pest()->extend(IntegrationTestCase::class)->in('Integration');
