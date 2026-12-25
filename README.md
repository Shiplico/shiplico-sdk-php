# Shiplico PHP library

[![CI](https://github.com/Shiplico/shiplico-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-php/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-php)](LICENSE)

The Shiplico PHP library calls the API of Shiplico from an application written in PHP. It sends the orders of a shop, then reads their problems, their parcels and their tracking numbers. It also checks the signature of the webhooks.

The API cannot create a label: a person confirms each batch in Shiplico.
