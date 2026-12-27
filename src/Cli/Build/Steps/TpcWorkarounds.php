<?php

declare(strict_types=1);

namespace RageKit\Cli\Build\Steps;

use RageKit\Cli\Build\BuildContext;
use RageKit\Cli\Build\Step;
use RageKit\Cli\Toolchain\Platform;

/**
 * Adjusts the config for what tpc doesn't handle itself (checked with 0.11.0).
 */
final class TpcWorkarounds implements Step
{
    public function name(): string
    {
        return 'tpc workarounds';
    }

    public function run(BuildContext $context): string
    {
        $applied = [];

        // Windows-only (Common Controls v6, DPI awareness): other platforms have no use for it.
        if (isset($context->config['manifest']) && Platform::os() !== 'windows') {
            unset($context->config['manifest']);
            $applied[] = 'manifest dropped (not Windows)';
        }
        return $applied === [] ? 'none needed' : implode(', ', $applied);
    }
}
