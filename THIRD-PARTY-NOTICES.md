# Fremde Bestandteile / Third-party notices

*Erst Deutsch, dann Englisch — German first, English below.*

CrewGate steht unter der [AGPL-3.0-or-later](LICENSE). Diese Datei nennt die
Bestandteile anderer Urheber, die im Repository oder im Docker-Image liegen, mit
ihren Lizenzen. Die vollständigen Lizenztexte der PHP-Pakete liegen im Image
unter `/var/www/html/vendor/<paket>/`.

CrewGate itself is licensed under the [AGPL-3.0-or-later](LICENSE). This file lists
the components by other authors that are part of the repository or the Docker
image, with their licences. The full licence texts of the PHP packages are in the
image under `/var/www/html/vendor/<package>/`.

## Im Repository / In the repository

| Bestandteil / Component | Urheber / Author | Lizenz / Licence | Wo / Where |
|---|---|---|---|
| [Inter](https://github.com/rsms/inter) 4, Schrift / typeface | © 2016 The Inter Project Authors | [SIL OFL 1.1](https://openfontlicense.org) | `public/fonts/` |

Der Lizenztext der Schrift liegt daneben in `public/fonts/OFL-Inter.txt`. Die Dateien
enthalten die lateinischen Zeichen (`inter-latin.woff2`, `inter-latin-ext.woff2`).
Alle Symbole der Oberfläche (`public/img/icons.svg`) sind für CrewGate gezeichnet und
stehen unter dessen Lizenz.

The licence text of the typeface is next to it in `public/fonts/OFL-Inter.txt`. The
files contain the Latin characters (`inter-latin.woff2`, `inter-latin-ext.woff2`).
All icons of the user interface (`public/img/icons.svg`) were drawn for CrewGate and
are covered by its licence.

## Im Docker-Image / In the Docker image

### PHP-Pakete / PHP packages

Welche Version im Image liegt, zeigt / the version in the image is shown by
`docker run --rm --entrypoint composer ghcr.io/steffenmai-maidigital/crewgate:latest licenses`.

#### MIT

| Paket / Package | Urheber / Copyright |
|---|---|
| [brick/math](https://packagist.org/packages/brick/math) | © 2013-present Benjamin Morel |
| [carbonphp/carbon-doctrine-types](https://packagist.org/packages/carbonphp/carbon-doctrine-types) | © 2023 Carbon |
| [dflydev/dot-access-data](https://packagist.org/packages/dflydev/dot-access-data) | © 2012 Dragonfly Development Inc |
| [doctrine/inflector](https://packagist.org/packages/doctrine/inflector) | © 2006-2015 Doctrine Project |
| [doctrine/lexer](https://packagist.org/packages/doctrine/lexer) | © 2006-2018 Doctrine Project |
| [dragonmantank/cron-expression](https://packagist.org/packages/dragonmantank/cron-expression) | © 2011 Michael Dowling, 2016 Chris Tankersley, and contributors |
| [egulias/email-validator](https://packagist.org/packages/egulias/email-validator) | © 2013-2023 Eduardo Gulias Davis |
| [fruitcake/php-cors](https://packagist.org/packages/fruitcake/php-cors) | © 2013-2017 Alexander; © 2017-2022 Barryvdh |
| [graham-campbell/result-type](https://packagist.org/packages/graham-campbell/result-type) | © 2020-2026 Graham Campbell |
| [guzzlehttp/guzzle](https://packagist.org/packages/guzzlehttp/guzzle) | © 2011 Michael Dowling; © 2012 Jeremy Lindblom; © 2014 Graham Campbell; © 2015 Márk Sági-Kazár; © 2015 Tobias Schultze; © 2016 Tobias Nyholm; © 2016 George Mponos |
| [guzzlehttp/promises](https://packagist.org/packages/guzzlehttp/promises) | © 2015 Michael Dowling; © 2015 Graham Campbell; © 2017 Tobias Schultze; © 2020 Tobias Nyholm |
| [guzzlehttp/psr7](https://packagist.org/packages/guzzlehttp/psr7) | © 2015 Michael Dowling; © 2015 Márk Sági-Kazár; © 2015 Graham Campbell; © 2016 Tobias Schultze; © 2016 George Mponos; © 2018 Tobias Nyholm |
| [guzzlehttp/uri-template](https://packagist.org/packages/guzzlehttp/uri-template) | © 2014 Michael Dowling; © 2020 George Mponos; © 2020 Graham Campbell |
| [laravel/framework](https://packagist.org/packages/laravel/framework) | © Taylor Otwell |
| [laravel/prompts](https://packagist.org/packages/laravel/prompts) | © Taylor Otwell |
| [laravel/serializable-closure](https://packagist.org/packages/laravel/serializable-closure) | © Taylor Otwell |
| [league/flysystem](https://packagist.org/packages/league/flysystem) | © 2013-2026 Frank de Jonge |
| [league/flysystem-local](https://packagist.org/packages/league/flysystem-local) | © 2013-2026 Frank de Jonge |
| [league/mime-type-detection](https://packagist.org/packages/league/mime-type-detection) | © 2013-2023 Frank de Jonge |
| [league/uri](https://packagist.org/packages/league/uri) | © 2015 ignace nyamagana butera |
| [league/uri-interfaces](https://packagist.org/packages/league/uri-interfaces) | © 2015 ignace nyamagana butera |
| [masterminds/html5](https://packagist.org/packages/masterminds/html5) | © 2013 The Authors of HTML5-PHP; © 2006-2009 The Authors |
| [monolog/monolog](https://packagist.org/packages/monolog/monolog) | © 2011-2020 Jordi Boggiano |
| [nesbot/carbon](https://packagist.org/packages/nesbot/carbon) | © Brian Nesbitt |
| [nunomaduro/termwind](https://packagist.org/packages/nunomaduro/termwind) | © Nuno Maduro |
| [psr/clock](https://packagist.org/packages/psr/clock) | © 2017 PHP Framework Interoperability Group |
| [psr/container](https://packagist.org/packages/psr/container) | © 2013-2016 container-interop; © 2016 PHP Framework Interoperability Group |
| [psr/event-dispatcher](https://packagist.org/packages/psr/event-dispatcher) | © 2018 PHP-FIG |
| [psr/http-client](https://packagist.org/packages/psr/http-client) | © 2017 PHP Framework Interoperability Group |
| [psr/http-factory](https://packagist.org/packages/psr/http-factory) | © 2018 PHP-FIG |
| [psr/http-message](https://packagist.org/packages/psr/http-message) | © 2014 PHP Framework Interoperability Group |
| [psr/log](https://packagist.org/packages/psr/log) | © 2012 PHP Framework Interoperability Group |
| [psr/simple-cache](https://packagist.org/packages/psr/simple-cache) | © 2016 PHP Framework Interoperability Group |
| [ramsey/collection](https://packagist.org/packages/ramsey/collection) | © 2015-2022 Ben Ramsey |
| [ramsey/uuid](https://packagist.org/packages/ramsey/uuid) | © 2012-2026 Ben Ramsey |
| [sabberworm/php-css-parser](https://packagist.org/packages/sabberworm/php-css-parser) | © 2011 Raphael Schweikert, https://www.sabberworm.com/ |
| [symfony/clock](https://packagist.org/packages/symfony/clock) | © 2022-present Fabien Potencier |
| [symfony/console](https://packagist.org/packages/symfony/console) | © 2004-present Fabien Potencier |
| [symfony/css-selector](https://packagist.org/packages/symfony/css-selector) | © 2004-present Fabien Potencier |
| [symfony/deprecation-contracts](https://packagist.org/packages/symfony/deprecation-contracts) | © 2020-present Fabien Potencier |
| [symfony/error-handler](https://packagist.org/packages/symfony/error-handler) | © 2019-present Fabien Potencier |
| [symfony/event-dispatcher](https://packagist.org/packages/symfony/event-dispatcher) | © 2004-present Fabien Potencier |
| [symfony/event-dispatcher-contracts](https://packagist.org/packages/symfony/event-dispatcher-contracts) | © 2018-present Fabien Potencier |
| [symfony/finder](https://packagist.org/packages/symfony/finder) | © 2004-present Fabien Potencier |
| [symfony/http-foundation](https://packagist.org/packages/symfony/http-foundation) | © 2004-present Fabien Potencier |
| [symfony/http-kernel](https://packagist.org/packages/symfony/http-kernel) | © 2004-present Fabien Potencier |
| [symfony/mailer](https://packagist.org/packages/symfony/mailer) | © 2019-present Fabien Potencier |
| [symfony/mime](https://packagist.org/packages/symfony/mime) | © 2010-present Fabien Potencier |
| [symfony/polyfill-ctype](https://packagist.org/packages/symfony/polyfill-ctype) | © 2018-present Fabien Potencier |
| [symfony/polyfill-intl-grapheme](https://packagist.org/packages/symfony/polyfill-intl-grapheme) | © 2015-present Fabien Potencier |
| [symfony/polyfill-intl-idn](https://packagist.org/packages/symfony/polyfill-intl-idn) | © 2018-present Fabien Potencier and Trevor Rowbotham |
| [symfony/polyfill-intl-normalizer](https://packagist.org/packages/symfony/polyfill-intl-normalizer) | © 2015-present Fabien Potencier |
| [symfony/polyfill-mbstring](https://packagist.org/packages/symfony/polyfill-mbstring) | © 2015-present Fabien Potencier |
| [symfony/polyfill-php80](https://packagist.org/packages/symfony/polyfill-php80) | © 2020-present Fabien Potencier |
| [symfony/polyfill-php82](https://packagist.org/packages/symfony/polyfill-php82) | © 2022-present Fabien Potencier |
| [symfony/polyfill-php84](https://packagist.org/packages/symfony/polyfill-php84) | © 2024-present Fabien Potencier |
| [symfony/polyfill-php85](https://packagist.org/packages/symfony/polyfill-php85) | © 2025-present Fabien Potencier |
| [symfony/polyfill-php86](https://packagist.org/packages/symfony/polyfill-php86) | © 2025-present Fabien Potencier |
| [symfony/polyfill-time](https://packagist.org/packages/symfony/polyfill-time) | © 2026-present Fabien Potencier |
| [symfony/polyfill-uuid](https://packagist.org/packages/symfony/polyfill-uuid) | © 2018-present Fabien Potencier |
| [symfony/process](https://packagist.org/packages/symfony/process) | © 2004-present Fabien Potencier |
| [symfony/routing](https://packagist.org/packages/symfony/routing) | © 2004-present Fabien Potencier |
| [symfony/service-contracts](https://packagist.org/packages/symfony/service-contracts) | © 2018-present Fabien Potencier |
| [symfony/string](https://packagist.org/packages/symfony/string) | © 2019-present Fabien Potencier |
| [symfony/translation](https://packagist.org/packages/symfony/translation) | © 2004-present Fabien Potencier |
| [symfony/translation-contracts](https://packagist.org/packages/symfony/translation-contracts) | © 2018-present Fabien Potencier |
| [symfony/uid](https://packagist.org/packages/symfony/uid) | © 2020-present Fabien Potencier |
| [symfony/var-dumper](https://packagist.org/packages/symfony/var-dumper) | © 2014-present Fabien Potencier |
| [voku/portable-ascii](https://packagist.org/packages/voku/portable-ascii) | © 2019 Lars Moelleken |

#### BSD-3-Clause

| Paket / Package | Urheber / Copyright |
|---|---|
| [league/commonmark](https://packagist.org/packages/league/commonmark) | © 2014-2022, Colin O'Dell |
| [league/config](https://packagist.org/packages/league/config) | © 2022, Colin O'Dell |
| [tijsverkoyen/css-to-inline-styles](https://packagist.org/packages/tijsverkoyen/css-to-inline-styles) | © Tijs Verkoyen |
| [vlucas/phpdotenv](https://packagist.org/packages/vlucas/phpdotenv) | © 2014, Graham Campbell; © 2013, Vance Lucas |

#### BSD-2-Clause

| Paket / Package | Urheber / Copyright |
|---|---|
| [bacon/bacon-qr-code](https://packagist.org/packages/bacon/bacon-qr-code) | © 2017-present, Ben Scholzen 'DASPRiD' |
| [dasprid/enum](https://packagist.org/packages/dasprid/enum) | © 2017, Ben Scholzen 'DASPRiD' |

#### BSD-3-Clause (gewählt aus / chosen from: BSD-3-Clause, GPL-2.0-only, GPL-3.0-only)

| Paket / Package | Urheber / Copyright |
|---|---|
| [nette/schema](https://packagist.org/packages/nette/schema) | © 2004, 2014 David Grudl (https://davidgrudl.com) |
| [nette/utils](https://packagist.org/packages/nette/utils) | © 2004, 2014 David Grudl (https://davidgrudl.com) |

#### Apache-2.0

| Paket / Package | Urheber / Copyright |
|---|---|
| [phpoption/phpoption](https://packagist.org/packages/phpoption/phpoption) | © Johannes M. Schmitt, Graham Campbell |

#### LGPL-2.1

| Paket / Package | Urheber / Copyright |
|---|---|
| [dompdf/dompdf](https://packagist.org/packages/dompdf/dompdf) | © The Dompdf Community |

#### LGPL-2.1-or-later

| Paket / Package | Urheber / Copyright |
|---|---|
| [dompdf/php-font-lib](https://packagist.org/packages/dompdf/php-font-lib) | © The FontLib Community |

#### LGPL-3.0-or-later

| Paket / Package | Urheber / Copyright |
|---|---|
| [dompdf/php-svg-lib](https://packagist.org/packages/dompdf/php-svg-lib) | © The SvgLib Community |

`dompdf/dompdf` bringt eigene Bestandteile mit / ships components of its own:

| Bestandteil / Component | Lizenz / Licence |
|---|---|
| [DejaVu Fonts](https://dejavu-fonts.github.io/) 2.34 (in erzeugten PDF-Dateien eingebettet / embedded in generated PDF files) | [Bitstream Vera / Arev Fonts licence](https://dejavu-fonts.github.io/License.html), Änderungen gemeinfrei / changes public domain |
| Adobe Core 14 AFM (nur Schriftmaße / metrics only) | © Adobe Systems Incorporated; freie Weitergabe mit beiliegendem Hinweis / free redistribution with the enclosed notice (`lib/fonts/mustRead.html`) |
| sRGB2014.icc | © International Color Consortium; `lib/res/sRGB2014.icc.LICENSE` |

### Grundlage / Base

Das Image baut auf [`php:8.4-apache`](https://hub.docker.com/_/php) auf und enthält
PHP (PHP License 3.01), Apache HTTP Server (Apache-2.0), SQLite (gemeinfrei) und
Pakete aus Debian; deren Lizenzen stehen im Image unter `/usr/share/doc/*/copyright`.
Zum Bauen liegt [Composer](https://getcomposer.org) (MIT) im Image.

The image is based on [`php:8.4-apache`](https://hub.docker.com/_/php) and contains
PHP (PHP License 3.01), the Apache HTTP Server (Apache-2.0), SQLite (public domain)
and packages from Debian; their licences are in the image under
`/usr/share/doc/*/copyright`. [Composer](https://getcomposer.org) (MIT) is included
for the build.
