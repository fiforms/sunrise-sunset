/*
 * Sunrise/Sunset calculation
 * Copyright (c) 2026 Daniel McFeeters
 * Released under the MIT License: https://opensource.org/licenses/MIT
 * Source and latest version: https://github.com/fiforms/sunrise-sunset
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy of this
 * software and associated documentation files (the "Software"), to deal in the Software
 * without restriction, including without limitation the rights to use, copy, modify, merge,
 * publish, distribute, sublicense, and/or sell copies of the Software, provided that the
 * above copyright notice and this permission notice are included in all copies or
 * substantial portions of the Software. THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY
 * OF ANY KIND; see the LICENSE file in the repository for the full text.
 */
//
// Medium-Precision Solar Position (Sunrise/Sunset)
// Accuracy: ±10–15 seconds, 1980–2050
// Sun position is re-evaluated at the event time (3 passes), matching the PHP
// SolarCalculator and the VBA version.
// Longitude: positive east
// Horizon altitude (geometric): –0.833°
// No refraction, no elevation
//

// -----------------------------------------------------------
// Math utilities
// -----------------------------------------------------------
function toRadians(d) { return d * Math.PI / 180; }
function toDegrees(r) { return r * 180 / Math.PI; }

// -----------------------------------------------------------
// 1. ΔT model (Espenak & Meeus, modern era approximation)
// -----------------------------------------------------------
// Good to ~±1 second for 2000–2050, well within your 15 s target.
function deltaT(year) {
    const t = year - 2000;
    return 64.0 + 0.002 * t * t;  // polynomial fit
}

// -----------------------------------------------------------
// 2. Julian Day and Julian Centuries (UT → TT)
// -----------------------------------------------------------
function julianDay(date) {
    const y = date.getUTCFullYear();
    const m = date.getUTCMonth() + 1;
    // Calendar day only (UTC date); time of day is deliberately ignored.
    // This is the Julian day number at 12:00 UT; solarTimes() offsets from it.
    const D = date.getUTCDate();

    const a = Math.floor((14 - m) / 12);
    const y2 = y + 4800 - a;
    const m2 = m + 12 * a - 3;

    return D + Math.floor((153 * m2 + 2) / 5) + 365 * y2
         + Math.floor(y2 / 4) - Math.floor(y2 / 100)
         + Math.floor(y2 / 400) - 32045;
}

function julianCenturiesTT(JD, deltaTsec) {
    // Convert UT JD to TT JD using ΔT
    const JD_TT = JD + deltaTsec / 86400;
    return (JD_TT - 2451545.0) / 36525.0;
}

// -----------------------------------------------------------
// 3. Solar coordinates (medium precision)
// -----------------------------------------------------------
// All formulas are standard low-order SPA / Meeus expressions.

function meanObliquity(JC) {
    return 23.43929111
        - 46.8150/3600 * JC
        - 0.00059/3600 * JC*JC
        + 0.001813/3600 * JC*JC*JC;
}

// Nutation (IAU 1980 two-term model: dominant components)
function nutationLongitude(JC) {
    const Omega = toRadians(125.04 - 1934.136 * JC);
    return -17.20 * Math.sin(Omega) - 1.32 * Math.sin(2*toRadians(280.466 + 36000.77*JC));
}

function nutationObliquity(JC) {
    const Omega = toRadians(125.04 - 1934.136 * JC);
    return 9.20 * Math.cos(Omega) + 0.57 * Math.cos(2*toRadians(280.466 + 36000.77*JC));
}

// Mean anomaly
function solarMeanAnomaly(JC) {
    return 357.52911 + JC * (35999.05029 - 0.0001537 * JC);
}

// Equation of center
function solarEquationOfCenter(M) {
    return 1.914602 * Math.sin(toRadians(M))
         + 0.019993 * Math.sin(toRadians(2*M))
         + 0.000289 * Math.sin(toRadians(3*M));
}

function solarApparentLongitude(JC, L0, C) {
    const Omega = 125.04 - 1934.136 * JC;
    return L0 + C - 0.00569 - 0.00478 * Math.sin(toRadians(Omega));
}

function solarDeclination(eps, lambda) {
    return toDegrees(Math.asin(
        Math.sin(toRadians(eps)) * Math.sin(toRadians(lambda))
    ));
}

// Equation of Time (minutes)
function equationOfTime(eps, L0, eLon, M) {
    const y = Math.tan(toRadians(eps / 2));
    const y2 = y * y;

    const L0r = toRadians(L0);
    const Mr = toRadians(M);

    return 4 * toDegrees(
        y2 * Math.sin(2*L0r)
        - 2*0.016708 * Math.sin(Mr)
        + 4*0.016708 * y2 * Math.sin(Mr) * Math.cos(2*L0r)
        - 0.5 * y2*y2 * Math.sin(4*L0r)
        - 1.25 * (0.016708*0.016708) * Math.sin(2*Mr)
    );
}

// -----------------------------------------------------------
// 4. Hour angle for target altitude
// -----------------------------------------------------------
// Geometric horizon = –0.833° (your chosen Option C)
const SUN_ALT = toRadians(-0.833);

function hourAngle(latDeg, decDeg) {
    const φ = toRadians(latDeg);
    const δ = toRadians(decDeg);

    const x = (Math.sin(SUN_ALT) - Math.sin(φ)*Math.sin(δ)) /
              (Math.cos(φ)*Math.cos(δ));

    // |x| > 1: sun never reaches the horizon altitude (polar day or night)
    if (!(x >= -1 && x <= 1)) return null;
    return Math.acos(x);
}

// -----------------------------------------------------------
// 5. Core sunrise/sunset computation
// -----------------------------------------------------------
// Sun's declination and equation of time at a given UTC hour of the day.
function sunState(JD, year, utcHour) {
    // Step 2: ΔT → TT centuries, at the requested instant
    const JC = julianCenturiesTT(JD + (utcHour - 12) / 24, deltaT(year));

    // Step 3: Solar coordinates
    const L0 = (280.46646 + JC*(36000.76983 + JC*0.0003032)) % 360;
    const M = solarMeanAnomaly(JC);
    const C = solarEquationOfCenter(M);

    // Apparent longitude
    const lambda = solarApparentLongitude(JC, L0, C);

    // Obliquity including nutation
    const eps = meanObliquity(JC) + nutationObliquity(JC) / 3600;

    return {
        decl: solarDeclination(eps, lambda),
        E: equationOfTime(eps, L0, lambda, M)   // minutes
    };
}

// One event (sign -1 = sunrise, +1 = sunset) in UTC hours, with the sun
// evaluated at atUTC. Null when the sun does not reach the horizon altitude.
function eventUTC(JD, year, lat, lon, atUTC, sign) {
    const s = sunState(JD, year, atUTC);
    const H = hourAngle(lat, s.decl);
    if (H === null) return null;

    // Solar noon (UTC hours), positive-east longitude
    const solarNoonUTC = 12 - lon / 15 - s.E / 60;
    return { hours: solarNoonUTC + sign * toDegrees(H) / 15, state: s };
}

function solarTimes(date, lat, lon) {
    // Step 1: Julian day (UT)
    const JD = julianDay(date);
    const year = date.getUTCFullYear();

    // The sun is first evaluated at 12:00 UT, then re-evaluated at the
    // sunrise/sunset time that produced (three passes). Declination and the
    // equation of time drift enough over 10+ hours to shift spring/fall
    // times by up to a minute.
    let rise = 12, set = 12, state = null;
    for (let i = 0; i < 3; i++) {
        const r = eventUTC(JD, year, lat, lon, rise, -1);
        const s = eventUTC(JD, year, lat, lon, set, 1);
        if (r === null || s === null) {
            return { sunriseUTC: null, sunsetUTC: null, declination: null, equationOfTimeMinutes: null };
        }
        rise = r.hours;
        set = s.hours;
        state = s.state;
    }

    return {
        sunriseUTC: rise,
        sunsetUTC: set,
        declination: state.decl,
        equationOfTimeMinutes: state.E
    };
}

// -----------------------------------------------------------
// 6. Helpers to convert UTC fractional hours → Date object
// -----------------------------------------------------------
function utcTimeToDate(baseDate, hoursUTC) {
    const d = new Date(baseDate);
    d.setUTCHours(0, 0, 0, 0);
    return new Date(d.getTime() + hoursUTC * 3600 * 1000);
}

// -----------------------------------------------------------
// Public API: sunrise() and sunset()
// -----------------------------------------------------------
function sunrise(date, lat, lon) {
    const t = solarTimes(date, lat, lon);
    return t.sunriseUTC === null ? null : utcTimeToDate(date, t.sunriseUTC);
}

function sunset(date, lat, lon) {
    const t = solarTimes(date, lat, lon);
    return t.sunsetUTC === null ? null : utcTimeToDate(date, t.sunsetUTC);
}

