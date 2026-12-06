# Changelog

## [4.10.0](https://github.com/roadrunner-php/jobs/compare/4.9.1...4.10.0) (2026-12-06)


### Features

* **kafka:** add consumer-group options and consumer max_poll_interval ([#90](https://github.com/roadrunner-php/jobs/issues/90)) ([e2a6a7f](https://github.com/roadrunner-php/jobs/commit/e2a6a7fa36e4d00a2139abfe606bd4dd3c696f68))


### Bug Fixes

* **boltdb:** send pipeline file permissions as an octal string ([#103](https://github.com/roadrunner-php/jobs/issues/103)) ([5157d8c](https://github.com/roadrunner-php/jobs/commit/5157d8c491df0ab1332941f4eb1105da17f55956))
* **kafka:** serialize consumer-group balancers as a JSON list ([e2a6a7f](https://github.com/roadrunner-php/jobs/commit/e2a6a7fa36e4d00a2139abfe606bd4dd3c696f68))
* **kafka:** serialize producer timeouts with minutes, hours and fractions ([#100](https://github.com/roadrunner-php/jobs/issues/100)) ([58adf24](https://github.com/roadrunner-php/jobs/commit/58adf246f0d0a205dcd2ccc1b5fb88b197ef6c83))


### Documentation

* add tests and Codecov badges to README ([#93](https://github.com/roadrunner-php/jobs/issues/93)) ([15a31c3](https://github.com/roadrunner-php/jobs/commit/15a31c379baa6f8a0510849a4e764a999074c46e))
* note that runtime pipelines must be resumed ([#104](https://github.com/roadrunner-php/jobs/issues/104)) ([c2fbb8b](https://github.com/roadrunner-php/jobs/commit/c2fbb8ba12b8f6b87679c54324d731bd7b6b4540))


### Dependencies

* require ramsey/uuid 4 ([#101](https://github.com/roadrunner-php/jobs/issues/101)) ([0fea945](https://github.com/roadrunner-php/jobs/commit/0fea94567f93073cfe4e9dc2cfaa669e93978077))

## [4.9.1](https://github.com/roadrunner-php/jobs/compare/4.9.0...4.9.1) (2026-10-19)


### Bug Fixes

* require roadrunner/roadrunner instead of spiral/roadrunner ([fb06ad2](https://github.com/roadrunner-php/jobs/commit/fb06ad2e435900851ba755d171c85829ddbd8258))

## [4.9.0](https://github.com/roadrunner-php/jobs/compare/v4.8.0...4.9.0) (2026-10-10)


### Features

* support RoadRunner v3 ([#76](https://github.com/roadrunner-php/jobs/issues/76)) ([4a71bf4](https://github.com/roadrunner-php/jobs/commit/4a71bf40c04e6b28006d12cfbdbb5daee707b455))


### Code Refactoring

* deprecate consume_all option of AMQP and Beanstalk pipelines ([#70](https://github.com/roadrunner-php/jobs/issues/70)) ([64172b9](https://github.com/roadrunner-php/jobs/commit/64172b994c2694af1f009b19779ede2ac32e0fb7))

## [4.8.0](https://github.com/roadrunner-php/jobs/compare/v4.7.0...v4.8.0) (2026-10-10)


### Features

* migrate tests to Testo, require PHP 8.2 ([#83](https://github.com/roadrunner-php/jobs/issues/83)) ([0ddd392](https://github.com/roadrunner-php/jobs/commit/0ddd392fef0cc00a5d46a66a499e452e935c05a0))


### Documentation

* refresh README header, badges and examples ([#80](https://github.com/roadrunner-php/jobs/issues/80)) ([cca2688](https://github.com/roadrunner-php/jobs/commit/cca268874deb160a1c3cfe950a9b00e68d16adb7))


### Code Refactoring

* mark overriding methods with #[\Override] ([#86](https://github.com/roadrunner-php/jobs/issues/86)) ([e889d5b](https://github.com/roadrunner-php/jobs/commit/e889d5b6fdcc9083d11228a77922adf48d4b58f8))
