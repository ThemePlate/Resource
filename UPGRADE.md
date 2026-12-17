# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- For maintainers only (require-dev): `themeplate/tester` `^3`.

### Breaking changes

#### `Handler::init()` is removed

- Affects: code that calls `init()` on a `ThemePlate\Resource\Handler`, including subclasses
  that call `parent::init()`.
- If not migrated: a fatal `Error`, "Call to undefined method
  ThemePlate\Resource\Handler::init()".
- Migrate: delete the call. Since 2.1.0 it performs no setup and only raises a deprecation
  notice: `action()` reads the script and style sources itself.

  ```php
  // 2.x
  $handler = new Handler();
  $handler->init();
  // 3.0
  $handler = new Handler();
  ```

### Deprecations

#### `Resource` static calls

- Affects: callers of `Resource::hint()` and `Resource::action()`, including code that hooks
  `Resource::action()` on `wp_head`.
- If not migrated: nothing fails. These keep working through 3.x and are removed in 4.0.
  Their docblocks mark them `@deprecated` for IDEs and static analysis.
- Migrate: call `hint()` on `Resource::instance()`, and replace the `wp_head` hook with
  `Resource::instance()->register()`, which hooks the same output on `wp_head` at priority 2.
  Code that calls `Resource::action()` directly calls `Resource::instance()->action()`
  instead. `Resource::instance()` returns the manager the static calls use, so migrated and
  unmigrated code share one queue and can move over one call at a time.

  ```php
  // 2.x
  add_action( 'wp_head', array( Resource::class, 'action' ), 2 );
  Resource::hint( 'preconnect', '//ajax.cloudflare.com' );
  // 3.0
  Resource::instance()->register();
  Resource::instance()->hint( 'preconnect', '//ajax.cloudflare.com' );
  ```

  Remove the `add_action()` line in the same edit that adds `register()`: with both in
  place, every hint prints twice. For another priority, pass it to the first `register()`
  call, as in `register( 5 )`; later calls add nothing. Call `register()` directly, not as a
  hook callback: WordPress passes an empty string to a callback when the action passes no
  arguments, and `register()` rejects it with a `TypeError`.
