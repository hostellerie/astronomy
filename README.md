# Astronomy for Geeklog

Astronomy adds four native Geeklog blocks and a themed public overview. It
computes its results locally: no API key, network access, Composer, scheduler,
or astronomy database is required. The current ZIP is a development candidate,
not a stable release.

| Module | What it shows |
| --- | --- |
| **Moon today** | Eight phase names, a progressively lit SVG, illumination, synodic age, waxing or waning, next full and new Moon |
| **Sun today** | Local sunrise, sunset, solar noon and estimated daylight, including high-latitude states |
| **Lunar calendar** | The local calendar month and the dates and times of the four principal phases, with month navigation in the public overview |
| **Seasons** | The next four solstices/equinoxes in the configured local time zone, with hemisphere-specific season names |

## Install and configure

1. Upload the development ZIP from the workflow artifact in Geeklog's
   **Plugins** panel, then install **Astronomy**. Apply the native Update action
   if Geeklog offers it for an existing installation.
2. Open **Astronomy → Help** under the native administrative menu. The plugin
   starts with **Moon today** enabled. The **Configuration** button leads to
   native Geeklog settings, where you choose the sidebar and overview modules independently.
   Select the left or right column and, optionally, restrict native sidebar
   blocks to the first homepage. Geeklog’s Blocks panel lists the dynamically registered blocks.
3. For the solar card, enter a decimal latitude and longitude. East and north
   are positive. Set the observatory's time zone if it differs from the site's
   IANA time zone. Blank coordinates do not affect the other three modules.
4. Choose the size, spacing, palette, detail level and lunar orientation.
   Visit the site's `/astronomy/` page to see enabled cards without changing
   home-page placement. The public calendar can be browsed by month. Optional
   overview promotion consists of a translated link in each sidebar card, a
   compact first-homepage center block, and a native plugin menu entry. Each
   placement can be switched off; a theme must render the native plugin menu
   entry for it to be visible. Upgrading from 0.3.0 copies the earlier module
   choices to the overview and leaves promotion off.
5. To stop showing the cards without losing the settings, disable Astronomy.
   Native uninstall discards plugin settings; there is no dedicated astronomy
   database table.

## Compatibility tested

The native ZIP, administration and public blocks were tested with Geeklog
2.2.2/PHP 5.6.40 and Geeklog 2.2.3 Beta 2/PHP 8.4.27 on Debian ARM64. The
Chromium look-and-feel check covered Denim and Eclipse at 320, 390 and
1280 px. PHP-only CI results are separate from this Geeklog/browser matrix.

## Limits and provenance

The engines estimate apparent phenomena and are not navigation tools.
The lunar picture represents illumination and a conventional hemisphere
orientation, not the Moon's actual tilt, visibility or position in the sky.
The standard-horizon solar calculation does not model mountains, buildings,
altitude or actual weather. The lunar calendar covers 1970–2050 inclusive.
See [lunar algorithms and fixtures](docs/moon.md) and [solar/seasonal algorithms
and fixtures](docs/sun.md) for measured errors and supported intervals. Event
instants are calculated in UTC and converted for display.

Astronomy shares the numerical results between sidebar and overview, with
request-local reuse and persistent native Geeklog caching when enabled.
Maximum lifetimes are 15 minutes (Moon), 24 hours (Sun and Seasons), and 30
days (calendar). Relevant local-day, month, configuration and event boundaries
can expire a result earlier. At most five native slots are used per site, with
separate slots for the current and last browsed month. No rendered HTML is
cached. Clearing the Geeklog cache only causes the next request to recalculate.

## Develop

```sh
for test in tests/*.php; do php "$test" || exit 1; done
sh tools/build-zip.sh
```

See [ROADMAP.md](ROADMAP.md), [CHANGELOG.md](CHANGELOG.md) and the
[development workflows](https://github.com/hostellerie/astronomy/actions).
This project uses [GNU GPL version 2](LICENSE). See the algorithm notes for
source references; no external library or proprietary datasets are needed at runtime.
