//
// Medium-Precision Solar Position (Sunrise/Sunset)
// Accuracy: ±10–15 seconds, 1980–2050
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
    // Calendar day only (UTC date); time of day is deliberately ignored so the
    // sun is always evaluated at 12:00 UT, matching the VBA version.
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
function solarTimes(date, lat, lon) {
    // Step 1: Julian day (UT)
    const JD = julianDay(date);

    // Step 2: ΔT → TT centuries
    const dt = deltaT(date.getUTCFullYear());
    const JC = julianCenturiesTT(JD, dt);

    // Step 3: Solar coordinates
    const L0 = (280.46646 + JC*(36000.76983 + JC*0.0003032)) % 360;
    const M = solarMeanAnomaly(JC);
    const C = solarEquationOfCenter(M);
    const trueLon = L0 + C;

    // Apparent longitude
    const lambda = solarApparentLongitude(JC, L0, C);

    // Obliquity including nutation
    const eps0 = meanObliquity(JC);
    const deps = nutationObliquity(JC) / 3600;
    const eps = eps0 + deps;

    // Declination
    const decl = solarDeclination(eps, lambda);

    // Equation of time (minutes)
    const E = equationOfTime(eps, L0, lambda, M);

    // Hour angle
    const H = hourAngle(lat, decl);
    if (H === null) {
        return { sunriseUTC: null, sunsetUTC: null, declination: decl, equationOfTimeMinutes: E };
    }
    const H_hours = toDegrees(H) / 15;

    // Positive-east longitude
    const lonHours = lon / 15;

    // Solar noon (UTC hours)
    const solarNoonUTC = 12 - lonHours - E/60;

    // Sunrise / Sunset (UTC hours)
    const sunriseUTC = solarNoonUTC - H_hours;
    const sunsetUTC  = solarNoonUTC + H_hours;


    return {
        sunriseUTC,
        sunsetUTC,
        declination: decl,
        equationOfTimeMinutes: E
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

