<?php

declare(strict_types=1);

namespace orange\asset;

use orange\asset\Priority;
use orange\framework\base\Singleton;
use orange\framework\traits\ConfigurationTrait;
use orange\asset\exceptions\AssetException;
use orange\asset\interfaces\AssetInterface;
use orange\asset\interfaces\PriorityInterface;
use orange\framework\interfaces\DataInterface;

/**
 * Singleton supplies the per-class instance cache and newInstance(). Its
 * getInstance() is declared getInstance(): mixed and forwards func_get_args(),
 * which PHP will not let a subclass narrow to a real signature - that is a
 * fatal, not a warning - so the types live in annotations instead.
 *
 * @method static static getInstance(array<string, mixed> $config, ?DataInterface $data = null)
 * @method static static newInstance(array<string, mixed> $config, ?DataInterface $data = null)
 */
class Asset extends Singleton implements AssetInterface
{
    use ConfigurationTrait;

    /** @var array<string, mixed> */
    protected array $config = [];

    protected PriorityInterface $priority;

    /**
     * @param array<string, mixed> $config
     */
    protected function __construct(array $config, protected ?DataInterface $data = null)
    {
        // orange provided function
        $this->config = $this->mergeConfigWith($config);

        $this->priority = new Priority();

        if (!defined('PAGE_MIN')) {
            define('PAGE_MIN', $this->config['page min']);
        }

        foreach ($this->config['inject'] as $function => $records) {
            $callback = [$this, $function];

            // a config-supplied method name is not a callable until it resolves
            if (!is_callable($callback)) {
                throw new AssetException('Asset inject target "' . $function . '" is not callable.');
            }

            foreach ($records as $args) {
                \call_user_func_array($callback, $args);
            }
        }
    }

    public function has(string $name): bool
    {
        return $this->priority->has($name);
    }

    /**
     * get a asset
     */
    public function get(string $name): string
    {
        $content = '';

        if ($this->priority->has($name)) {
            $content = $this->priority->get($name);
        }

        return in_array($name, $this->config['trim']) ? trim($content) : $content;
    }

    /* returns the HTML for a link */
    public function linkHTML(string $file): string
    {
        return $this->elementHTML('link', \array_replace($this->config['link attributes'], ['href' => $file]));
    }

    /* returns the HTML for a script */
    public function scriptHTML(string $file): string
    {
        return $this->elementHTML('script', \array_replace($this->config['script attributes'], ['src' => $file]));
    }

    /**
     * convert array into HTML html element or meta for example
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed>|null $data
     */
    public function elementHTML(string $element, array $attributes, string $content = '', ?array $data = null): string
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $attributes['data-' . $this->stripFromStart($key, 'data-')] = $value;
            }
        }

        return (in_array($element, ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'])) ?
            '<' . $element . $this->stringifyAttributes($attributes) . '/>' :
            '<' . $element . $this->stringifyAttributes($attributes) . '>' . $content . '</' . $element . '>';
    }

    /**
     * Add Wrapper
     * script, link, domready, title, foo, bar
     *
     * $asset->foo('this value');
     *
     * @param array<array-key, mixed> $arguments
     */
    public function __call(string $name, array $arguments): self
    {
        // value
        if (!is_string($arguments[0])) {
            throw new AssetException('Asset Error Argument 1 must be a string.');
        }

        // priority
        if (!isset($arguments[1]) || !\is_int($arguments[1])) {
            $arguments[1] = Priority::NORMAL;
        }

        $this->add($name, $arguments[0], $arguments[1]);

        return $this;
    }

    public function scriptFile(string $file = '', int $priority = Priority::NORMAL): self
    {
        $html = (!str_contains((string) $file, '//')) ? $this->scriptHTML($file) : $file;

        $this->add($this->config['data variable name']['script'], trim((string) $html) . PHP_EOL, $priority);

        return $this;
    }

    /**
     * @param array<array-key, mixed> $array
     */
    public function scriptFiles(array $array, int $priority = Priority::NORMAL): self
    {
        foreach ($array as $arg1 => $arg2) {
            if (is_int($arg1)) {
                $arg1 = $arg2;
                $arg2 = $priority;
            }

            $this->scriptFile($arg1, $arg2);
        }

        return $this;
    }

    public function linkFile(string $file = '', int $priority = Priority::NORMAL): self
    {
        $html = (!str_contains((string) $file, '//')) ? $this->linkHTML($file) : $file;

        $this->add($this->config['data variable name']['link'], trim((string) $html) . PHP_EOL, $priority);

        return $this;
    }

    /**
     * must be in filename & Priority format
     *
     * @param array<array-key, mixed> $array
     */
    public function linkFiles(array $array, int $priority = Priority::NORMAL): self
    {
        foreach ($array as $arg1 => $arg2) {
            if (is_int($arg1)) {
                $arg1 = $arg2;
                $arg2 = $priority;
            }

            $this->linkFile($arg1, $arg2);
        }

        return $this;
    }

    public function javascriptVariable(string $key, mixed $value, int|bool $raw = false, int $priority = Priority::NORMAL): self
    {
        // if they pass the priority in arg 3 then swap
        if (is_int($raw)) {
            $priority = $raw;
            $raw = false;
        }

        if ($raw) {
            $value = 'var ' . $key . '=' . $value . ';';
        } else {
            if (is_scalar($value)) {
                $encode = '"' . str_replace('"', '\"', (string) $value) . '"';
            } else {
                $encode =  json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
            }

            $value = 'var ' . $key . '=' . $encode . ';';
        }

        $this->add($this->config['data variable name']['js variables'], $value, $priority);

        return $this;
    }

    /**
     * @param array<array-key, mixed> $array
     */
    public function javascriptVariables(array $array): self
    {
        foreach ($array as $arg1 => $arg2) {
            $this->javascriptVariable($arg1, $arg2);
        }

        return $this;
    }

    /**
     * @param string|array<array-key, string> $class
     */
    public function bodyClass(string|array $class, int $priority = Priority::NORMAL): self
    {
        $classes = (is_string($class)) ? explode(' ', $class) : (array)$class;

        foreach ($classes as $class) {
            $this->add($this->config['data variable name']['body class'], ' ' . trim($class), $priority);
        }

        return $this;
    }

    /** protected */

    protected function add(string $name, string $content, int $priority = Priority::NORMAL): self
    {
        $this->priority->add($name, $content, $priority);

        // add it to the data object if it's not null
        if ($this->data) {
            $this->data[$name] = $this->get($name);
        }

        return $this;
    }

    protected function stripFromStart(string $string, string $strip): string
    {
        return (str_starts_with($string, $strip)) ? substr($string, strlen($strip)) : $string;
    }

    protected function stringifyAttributes(mixed $attributes, bool $js = false): ?string
    {
        if (empty($attributes)) {
            return null;
        }

        if (is_string($attributes)) {
            return ' ' . $attributes;
        }

        $attributes = (array) $attributes;

        $attributesString = '';

        foreach ($attributes as $key => $val) {
            $attributesString .= ($js) ? $key . '=' . $val . ',' : ' ' . $key . '="' . $val . '"';
        }

        return rtrim($attributesString, ',');
    }
}
