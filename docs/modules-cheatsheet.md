# Runtime cheat sheet

One short example for each small thing an app reaches for. Details are in [modules](modules.md),
[links](links.md) and [templates](templates.md). Everything runs on the UI thread, like a click
handler. Core classes (`RageKit\…`) need nothing in `project.yml`; `http` and `keyring` are modules
(`ragekit: { modules: [http, keyring] }`).

## Clipboard

```php
use RageKit\Clipboard;

public function copyLink(): void
{
    Clipboard::copy($this->url);          // Clipboard::paste() reads text back
}
```

Does nothing before the first window opens.

## Theme

```php
use RageKit\Theme;

public function toggleDark(): void
{
    Theme::set(Theme::isDark() ? Theme::LIGHT : Theme::DARK);   // or Theme::SYSTEM: follow the OS
}
```

Every window switches, open ones and later ones; state stays. `Theme::current()` is the choice.
To keep it across runs, save it yourself and call `Theme::set()` in `createStore()` (see
[templates](templates.md#remembering-the-users-choice)).

## Timer

```php
use RageKit\Timer;

public ?Timer $poll = null;

public function start(): void
{
    $this->poll = Timer::every(5.0, fn() => $this->refresh());   // seconds; until stop()
    Timer::after(0.5, fn() => $this->status = '');               // once
}

public function stop(): void
{
    $this->poll?->stop();
}
```

`$timer->active()` is false once stopped, and for `after()` once it ran.

## Keyring

```php
use RageKit\Keyring\Keyring;
use RageKit\Keyring\KeyringException;

try {
    Keyring::set('my-app', $user, $token);        // service, account, secret
    $token = Keyring::get('my-app', $user);       // ?string, null when none is stored
    Keyring::delete('my-app', $user);             // nothing happens when there is none
} catch (KeyringException $e) {
    $this->error = $e->getMessage();
}
```

`Keyring::available()` / `Keyring::why()` tell whether the store can be used here (no Secret Service
on a bare Linux session).

## Http

```php
use RageKit\Http\Http;
use RageKit\Http\Response;

Http::get('https://api.example.com/items')
    ->header('Accept', 'application/json')
    ->send(function (Response $r): void {
        $this->status = $r->ok() ? $r->body : ($r->error ?: "HTTP $r->status");
    });
```

The request runs on a worker thread; the callback runs when the answer is in. `Http::post($url, $body)`
and `Http::request('PUT', $url)` start other requests.

## Links

```php
use RageKit\Links;

public function openDocs(): void
{
    Links::openInBrowser('https://example.com/docs');   // http:// and https:// only
}
```

Throws `InvalidArgumentException` for other schemes and `RuntimeException` when no browser starts.

## LocalTime

```php
use RageKit\LocalTime;

$time = LocalTime::format('H:i', strtotime($message['created_at']));   // "14:00" in the user's timezone
```

PHP's own `date()` is UTC in a compiled app. `format()` takes `date()`'s letters except the ones that
name the timezone (`e I O P p T Z U`); `LocalTime::offset($at)` gives the seconds east of UTC.

## Emoji

```blade
<Emoji text="{{ $reaction }}" size="24" />
```

Draws each emoji of `text` as a colour image (`size` in pixels, default 20); other characters are
left out. `\RageKit\Emoji::only($text)` tells whether a text is only emoji, e.g. to show it big.
