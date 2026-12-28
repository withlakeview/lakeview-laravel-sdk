---
paths:
    - 'tests/**'
---

# Tests

## Test our rules, not the PHP SDK's

A test covers what this package adds: the config that reaches the client, the middleware, how the client works with Laravel's own fakes, and what Telescope may see. The calls, the answers, the upload and the signature check have their tests in `lakeview/php-sdk`. Laravel's container, Saloon's sending and PHP's type checks get no test.

## One behaviour, one test

Before adding a test, grep for one that already covers the behaviour. Tests that differ only in their arrangement become one test with a dataset.

## Shared setup lives in tests/Pest.php

A helper two test files use lives in `tests/Pest.php` or `tests/Support/`, not copied into each file. A constant two files need is declared once.

## A test must be able to fail

Arrange nothing the code under test is meant to do. Break the line the test is about and the test goes red.

## Assert the thing the test is about

Assert the record the test is about: its id, the field the code read, the body the request sent. A count (`toHaveCount(1)`) passes when the wrong row comes back, so it is never the only assertion. A test that compares a constant with its own literal proves nothing.

## Delete what nothing calls

A test helper, fixture builder or dataset no test calls is deleted with the test that used it.
