# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## Unreleased

- With a project password, encrypted callbacks stay accepted on webtopay/libwebtopay 4.x. With an empty project password only callbacks signed by Paysera are accepted

## 0.2.7 - 2026-12-02

- Pass the callback signature `ss4` and its key id `ss4_kid` to webtopay/libwebtopay
- Allow webtopay/libwebtopay 4.x
- Require webtopay/libwebtopay 3.1.2 or newer on 3.x: older 3.1 releases do not check ss3
- With webtopay/libwebtopay 4.x, call setSs4() and setSs4Kid(): once Paysera publishes a callback signing key, the library refuses a callback without ss4

## 0.2.3 - 2024-11-21

- Specify file and string where ProviderException is thrown

## 0.2.2 - 2024-11-21

- Added 'KO' and 'XK' country codes for 'Kosovo'

## 0.2.1 - 2024-10-11

- Added possibility to get raw data from Payment Redirect Response

## 0.1.2 - 2024-02-05

- Added information about PHP and CMS versions to payment request.
