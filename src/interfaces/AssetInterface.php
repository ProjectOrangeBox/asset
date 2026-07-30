<?php

declare(strict_types=1);

namespace orange\asset\interfaces;

use orange\asset\Priority;

interface AssetInterface
{
    /** @param array<array-key, mixed> $arguments */
    public function __call(string $name, array $arguments): mixed;
    public function has(string $name): bool;
    public function get(string $name): string;
    public function linkHTML(string $file): string;
    public function scriptHTML(string $file): string;
    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed>|null $data
     */
    public function elementHTML(string $element, array $attributes, string $content = '', ?array $data = null): string;
    public function scriptFile(string $file = '', int $priority = Priority::NORMAL): self;
    /** @param array<array-key, mixed> $array */
    public function scriptFiles(array $array): self;
    public function linkFile(string $file = '', int $priority = Priority::NORMAL): self;
    /** @param array<array-key, mixed> $array */
    public function linkFiles(array $array): self;
    public function javascriptVariable(string $key, mixed $value, bool $raw = false, int $priority = Priority::NORMAL): self;
    /** @param array<array-key, mixed> $array */
    public function javascriptVariables(array $array): self;
    /** @param string|array<array-key, string> $class */
    public function bodyClass(string|array $class, int $priority = Priority::NORMAL): self;
}
