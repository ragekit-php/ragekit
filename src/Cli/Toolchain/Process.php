<?php

declare(strict_types=1);

namespace RageKit\Cli\Toolchain;

use RageKit\Cli\RageKitException;

/** Runs build tools with the toolchain's environment. */
final class Process
{
    /** @param array<string, string> $env */
    public function __construct(private readonly array $env)
    {
    }

    public function withEnv(string $name, string $value): self
    {
        return new self([...$this->env, $name => $value]);
    }

    public function env(string $name): ?string
    {
        return $this->env[$name] ?? null;
    }

    /** Streams the tool's output; returns its exit code. */
    public function run(array $command, string $cwd): int
    {
        $process = proc_open($this->resolve($command), [STDIN, STDOUT, STDERR], $pipes, $cwd, $this->env);
        if (!is_resource($process)) {
            throw new RageKitException('could not start ' . $command[0]);
        }
        return proc_close($process);
    }

    /**
     * Collects stdout + stderr. $tick, if given, is called with the whole seconds elapsed each
     * time another second passes.
     *
     * @param (callable(int): void)|null $tick
     * @return array{int, string} exit code, output
     */
    public function capture(array $command, string $cwd, ?callable $tick = null): array
    {
        return $this->captureAll([$command], $cwd, 1, $tick)[0];
    }

    /**
     * Runs the commands, up to $jobs at a time, each with stdout + stderr collected. Stops starting
     * new ones after one fails.
     *
     * Output goes to a temporary file per command, not a pipe, and the processes are polled:
     * Windows pipes can't be waited on (stream_select), so with pipes Windows got no seconds
     * counter and no parallel jobs, and a pipe nobody reads could also fill up and stall the tool.
     *
     * @param list<list<string>>         $commands
     * @param (callable(int): void)|null $tick
     * @return list<array{int, string}> exit code and output of each command that ran, in order
     */
    public function captureAll(array $commands, string $cwd, int $jobs, ?callable $tick = null): array
    {
        $jobs = max(1, $jobs);
        $results = [];
        /** @var array<int, array{resource, string}> $running index => process, its output file */
        $running = [];
        $next = 0;
        $failed = false;
        $start = hrtime(true);
        $reported = 0;
        try {
            while ((!$failed && $next < count($commands)) || $running !== []) {
                while (!$failed && $next < count($commands) && count($running) < $jobs) {
                    $file = (string) tempnam(sys_get_temp_dir(), 'rk-out-');
                    $process = proc_open($this->resolve($commands[$next]), [0 => STDIN, 1 => ['file', $file, 'w'], 2 => ['redirect', 1]], $pipes, $cwd, $this->env);
                    if (!is_resource($process)) {
                        @unlink($file);
                        throw new RageKitException('could not start ' . $commands[$next][0]);
                    }
                    $running[$next] = [$process, $file];
                    $next++;
                }
                foreach ($running as $index => [$process, $file]) {
                    $status = proc_get_status($process);
                    if ($status['running']) {
                        continue;
                    }
                    // proc_get_status() reports the exit code only once; proc_close() then says -1.
                    $code = (int) $status['exitcode'];
                    proc_close($process);
                    $results[$index] = [$code, (string) @file_get_contents($file)];
                    @unlink($file);
                    $failed = $failed || $code !== 0;
                    unset($running[$index]);
                }
                $seconds = intdiv(hrtime(true) - $start, 1_000_000_000);
                if ($tick !== null && $seconds > $reported) {
                    $reported = $seconds;
                    $tick($seconds);
                }
                if ($running !== []) {
                    usleep(50_000);
                }
            }
        } finally {
            foreach ($running as [$process, $file]) {
                proc_terminate($process);
                proc_close($process);
                @unlink($file);
            }
        }
        ksort($results);
        return array_values($results);
    }

    /**
     * Windows looks a bare program name (cl.exe) up on ragekit's own PATH, not on the PATH of the
     * environment passed to proc_open(), so find it on the toolchain's PATH first.
     */
    private function resolve(array $command): array
    {
        if (!Platform::isWindows() || strpbrk($command[0], '/\\') !== false) {
            return $command;
        }
        $path = $this->env['Path'] ?? $this->env['PATH'] ?? (string) getenv('PATH');
        $pathExt = $this->env['PATHEXT'] ?? (getenv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD');
        $command[0] = self::findOnWindowsPath($command[0], $path, $pathExt) ?? $command[0];
        return $command;
    }

    /**
     * Like cmd.exe: a name without an extension gets each PATHEXT extension in turn, so `composer`
     * finds composer.bat (CreateProcess itself only tries .exe), not the extensionless script for
     * Git Bash that Composer's installer puts next to it.
     *
     * @internal public for tests
     */
    public static function findOnWindowsPath(string $program, string $path, string $pathExt, string $separator = '\\'): ?string
    {
        $extensions = array_filter(explode(';', strtolower($pathExt)));
        $names = in_array(strtolower((string) strrchr($program, '.')), $extensions, true)
            ? [$program]
            : array_map(fn (string $extension): string => $program . $extension, $extensions);
        foreach (explode(';', $path) as $dir) {
            foreach ($dir === '' ? [] : $names as $name) {
                if (is_file($dir . $separator . $name)) {
                    return $dir . $separator . $name;
                }
            }
        }
        return null;
    }
}
