# Shiplico PHP library

[![CI](https://github.com/Shiplico/shiplico-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-php/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-php)](LICENSE)

The Shiplico PHP library calls the API of Shiplico from an application written in PHP. It sends the orders of a shop, then reads their problems, their parcels and their tracking numbers. It also checks the signature of the webhooks.

The API cannot create a label: a person confirms each batch in Shiplico.

## Requirements

- PHP 8.1 or later, with the `json` extension.
- A [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client, such as Guzzle or Symfony HttpClient. Most frameworks have one.
- A Shiplico plan that includes the API: Pro, Business or Scale.

## Installation

The library is not on Packagist yet, so give its address to [Composer](https://getcomposer.org/) first:

```bash
composer config repositories.shiplico vcs https://github.com/Shiplico/shiplico-php
composer require shiplico/shiplico-php
```

If your project has no HTTP client, add one:

```bash
composer require symfony/http-client nyholm/psr7
```
