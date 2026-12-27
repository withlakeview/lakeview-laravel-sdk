---
paths:
    - 'src/**'
---

# Source

## One rule, one place

A wire rule, a mapping or a default is written once, and every other site calls it. The webhook check, for example, is the PHP SDK's `Webhook::verify`, and the middleware calls it.

## Code earns its place

Every class, method and parameter has a reader and owns behaviour its caller couldn't write in a line. A value object that only carries data between steps makes the code harder to read. Inline a wrapper that only passes through, a helper that serves one call site, and an override that only calls its parent.

## Delete what nothing reads

A constant, parameter, method, class or default that no caller reads is deleted, not kept for later. A constructor default kept so an old positional call still works is one of these: the parameter is required and every construction site passes it.

## Every line reads once

A reader understands each line on one read. One callback per line; name intent instead of arithmetic tricks; prefer `=== null` checks that state the wire rule. A choice between cases is `match ($value)` or plain `if` statements, never `match (true)`.

## Handle the states that can happen

Checks, catches and fallbacks exist only for a state that an app can produce: a missing config value, a delivery without a signature, a storage part a test did not fake.

## The public API is a contract

Every public class, config key, environment variable and middleware alias is used by apps outside this repo, except a class marked `@internal`. Removing, renaming, finalizing or narrowing one is a breaking change: it needs `feat!` and a major-version note, never `refactor:`.
