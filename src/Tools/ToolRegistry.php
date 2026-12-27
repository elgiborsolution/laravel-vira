<?php

namespace ElgiborSolution\Vira\Tools;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * The allow-list of callable tools, built from config('vira.tools'). A tool name the registry
 * does not know is rejected before any work happens — the model can never reach an unlisted class.
 */
final class ToolRegistry
{
    /** @var array<string, ViraTool>|null resolved lazily */
    private ?array $tools = null;

    /** @param  Container  $app */
    public function __construct(private Container $app)
    {
    }

    public function has(string $name): bool
    {
        return isset($this->resolve()[$name]);
    }

    public function get(string $name): ?ViraTool
    {
        return $this->resolve()[$name] ?? null;
    }

    /** @return array<string, ViraTool> */
    public function all(): array
    {
        return $this->resolve();
    }

    /** @return array<string, ViraTool> */
    private function resolve(): array
    {
        if ($this->tools !== null) {
            return $this->tools;
        }

        $this->tools = [];
        /** @var array<int, class-string> $classes */
        $classes = (array) config('vira.tools', []);
        foreach ($classes as $class) {
            $tool = $this->app->make($class);
            if (! $tool instanceof ViraTool) {
                throw new InvalidArgumentException("vira.tools: {$class} must implement ".ViraTool::class);
            }
            $this->tools[$tool->name()] = $tool;
        }

        return $this->tools;
    }
}
