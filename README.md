# Asset

Queues page assets — CSS/JS files, inline JS variables, `<body>` classes, or any other named HTML fragment — by priority, and renders each queue as a single string. Optionally mirrors every queue into a shared `DataInterface` object so templates can read the current state directly.

## Example

```php
use orange\asset\Asset;
use orange\asset\Priority;

$asset = Asset::getInstance([
    // config is merged over asset/src/config/asset.php
]);

$asset->linkFile('/css/site.css')
      ->scriptFile('/js/vendor/jquery.js', Priority::HIGH)
      ->scriptFile('/js/app.js')
      ->bodyClass('dashboard');

echo $asset->get('link');        // <link href="/css/site.css" .../>
echo $asset->get('script');      // jquery.js before app.js (higher priority first)
echo $asset->get('body_class');  // " dashboard"
```

Arbitrary named queues work too, via `__call`:

```php
$asset->foo('some value', Priority::LOW); // queues under the "foo" bucket
echo $asset->get('foo');
```

## Priority levels

`orange\asset\Interfaces\PriorityInterface` defines the available weights: `FIRST`, `EARLIEST`/`LOW`, `EARLY`, `NORMAL` (default), `LATE`, `HIGH`/`LATEST`, `LAST`.
