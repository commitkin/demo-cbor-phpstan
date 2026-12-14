# CBOR float analysis with PHPStan

[Commitkin](https://www.commitkin.com) checks downstream builds on library pull requests. This independent historical replay runs [CBOR #197](https://github.com/Spomky-Labs/cbor-php/pull/197) against the [PHPStan source demo](https://github.com/commitkin/demo-phpstan-infinite). The diagnostic concerns redundant comparisons. The existing infinity tests check that CBOR still encodes the expected values.

The src, tests, .ci-tools and castor.php files come from [4df779bc](https://github.com/Spomky-Labs/cbor-php/tree/4df779bcf91bafa20b3029bbf6b0868749220b49) on 3.4.x. The report also discusses 3.5.x, which received the fix by merge-up. Only the separate control applies demo/fix.patch, the two-file diff to [395cd556](https://github.com/Spomky-Labs/cbor-php/commit/395cd5560a07b9d755ff61d5c965bb18f67c092f).

## Replay

```
vendor/bin/phpunit tests/SinglePrecisionFloatTest.php tests/DoublePrecisionFloatTest.php tests/FloatRFC8949Test.php demo/StaticAnalysisTest.php
```

Run this through Commitkin's PHP runner. It installs the producer ZIP, compares it with the installed files and verifies all other locked packages. The demo adds one PHPUnit adapter to run the PHPStan analysis from `castor phpstan` directly against the two affected source files with the original configuration, baseline, extensions and GitHub output. The adapter verifies the source checksums, uses a fresh temp directory and adds --debug for uncached, serial analysis. It logs the loaded PHP files and asserts the analysis exit code. The three upstream PHPUnit classes run unchanged.

The historical CI image was ghcr.io/spomky-labs/phpqa:8.4. This reconstruction uses Linux amd64, PHP 8.5.13 and Composer 2.11.3. We use a demo root package name, add the tools to require-dev and generate a lock because the upstream tree has none. The workflow maps the separate PHPUnit scan directory to the locked vendor directory. The initial 2.3.5 PHAR lock entry is only for dependency discovery. The two source ZIPs declare their actual 2.3.x-dev line. The test rejects a PHAR and checks the source revision and executable.

A full src run here had two unmatched baseline entries about bcmul in BigFloatTag and DecimalFractionTag on both sides, including with BCMath installed. This replay focuses on the two float classes and makes no claim about the entire pipeline.
