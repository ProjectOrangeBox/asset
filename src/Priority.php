<?php

declare(strict_types=1);

namespace orange\asset;

use orange\framework\traits\ConfigurationTrait;
use orange\asset\interfaces\PriorityInterface;

class Priority implements PriorityInterface
{
    use ConfigurationTrait;

    /** @var array<string, array<int, list<string>>> name => priority => values */
    protected array $data = [];
    protected bool $sorted = false;

    public function has(string $name): bool
    {
        return isset($this->data[$this->normalize($name)]);
    }

    public function get(string $name): string
    {
        $name = $this->normalize($name);

        $outputText = '';

        if ($this->has($name)) {
            if (!$this->sorted) {
                /* sort priority */
                ksort($this->data[$name]);

                $this->sorted = true;
            }

            /* now build our output - each priority holds the values added at
               that priority, in the order they were added */
            foreach ($this->data[$name] as $bucket) {
                foreach ($bucket as $value) {
                    $outputText .= $value;
                }
            }
        }

        return $outputText;
    }

    /* add something with priority */
    public function add(string $name, string $value, bool|int $append = true, int $priority = self::NORMAL): self
    {
        // if they pass the priority in arg 3 then swap
        if (is_int($append)) {
            $priority = $append;
            $append = true;
        }

        $name = $this->normalize($name);

        if (!$append) {
            $this->data[$name] = [];
        }

        // one bucket per priority, appended to in call order. The key used to be
        // floatval($priority . hrtime(true)), which is a float used as an array
        // key: PHP casts it to int, and a value that large saturates - so two
        // entries added in the same run could land on the same key and the
        // second would overwrite the first.
        $this->data[$name][$priority][] = $value;

        $this->sorted = false;

        return $this;
    }

    /**
     * @param array<array-key, mixed> $array validated per entry below, so this
     *     deliberately does not promise string keys and values
     */
    public function addMultiple(array $array, bool|int $append = true, int $priority = self::NORMAL): self
    {
        foreach ($array as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                throw new \InvalidArgumentException("Invalid name or value type.");
            } else {
                $this->add($name, $value, $append, $priority);
            }
        }

        return $this;
    }
}
