# Lunar model and validation

Astronomy calculates geocentric values locally. There is no ephemeris service call
during plugin use. Local time zones determine how event times are displayed and
which Gregorian calendar month contains each event, not the event itself.

## Methods and meaning

- **Principal event instants.** Original PHP implementation of the numerical
  method and coefficients in Jean Meeus, *Astronomical Algorithms*, 2nd edition,
  chapter 49 (Willmann-Bell, 1998, ISBN 0-943396-61-1); new Moon, first
  quarter, full Moon and last quarter use the published short series and
  planetary terms. Conversion from dynamical time uses [NASA GSFC's
  Espenak–Meeus ΔT polynomials](https://eclipse.gsfc.nasa.gov/SEhelp/deltatpoly2004.html).
  The model estimates UT1; our civil display treats it as UTC rather than
  promising time service precision.
- **Illuminated fraction.** An independently written implementation of the
  published [short orbital element and lunar perturbation formulas by Paul
  Schlyter](https://stjarnhimlen.se/comp/ppcomp.html) estimates the geometry and
  Sun–Moon–Earth angle. The output is an area fraction expressed as a
  percentage. It is not an estimate of the Moon's brightness, visibility,
  altitude or observable local orientation. Principal phases are longitude
  events; they do not imply that the illumination is exactly 0/50/100%.
- **Named phase.** Eight labels are discrete 45-degree sectors of the
  approximate geocentric longitude difference, rounded to the nearest named
  phase. A label such as “Full Moon” can therefore appear for more than one
  civil day. The “next” instants are the principal events after the current
  instant, not the start of a label's sector.
- **Age and direction.** Age in 24-hour days since the latest modelled new
  Moon. Waxing is conventionally from new Moon to full Moon; waning from full
  Moon to new Moon. Near the two extrema the direction label is not a
  derivative of precise brightness. The SVG is an illustrative projection:
  right-lit waxing in the north-up convention, optionally mirrored for a
  southern orientation. It is not rotated for the horizon, place or moment.
- **Supported scope.** Calendar requests are limited to 1970–2050 inclusive
  on 64-bit PHP. Daily calculations are designed for contemporary dates, not
  historical reconstruction or navigational use. A root near civil midnight
  can appear on either date if the model and a different ephemeris disagree by
  seconds. Atmospheric, topocentric, libration, eclipse and topographic
  effects are not modelled.

No third-party runtime code, graphics or ephemeris database is bundled. The
implementation follows the repository licence; cited works are provenance
for the numerical method, not copied source code.

## Reproducible tests

`php tests/moon.php` uses checked-in numeric fixtures from the Astronomical
Applications Department of the U.S. Naval Observatory:

- [Principal phase times](https://aa.usno.navy.mil/data/MoonPhases), via
  `/api/moon/phases/year?year=YEAR`. The complete UTC civil years 1984, 2000,
  2024, 2026, 2028 and 2037 test all four kinds of events. The tolerance is
  two minutes relative to reference times published to the nearest minute.
- [Complete one-day data](https://aa.usno.navy.mil/data/RS_OneDay)
  via `/api/rstt/oneday`; the geocentric fraction at 12:00 UT1 for selected
  days including two leap days, near principal transitions and an eclipse
  date. The tolerance is 1.5 percentage points relative to the integer
  reference percentage. This is an acceptance threshold for the samples,
  not a guaranteed error bound for every date.

Tests also cover local month reassignment, a DST month, the eight names,
strictly future next events, age rollover, waxing/waning, and progressive
SVG orientation. Model accuracy should not be used for safety-critical,
observational or scientific decisions.
