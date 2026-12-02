Rem Attribute VBA_ModuleType=VBAModule
Option VBASupport 1

' ------------------------------------------------------------
' Sunrise/Sunset calculation
' Copyright (c) 2026 Daniel McFeeters
' Released under the MIT License: https://opensource.org/licenses/MIT
' Source and latest version: https://github.com/fiforms/sunrise-sunset
'
' Permission is hereby granted, free of charge, to any person obtaining a copy of this
' software and associated documentation files (the "Software"), to deal in the Software
' without restriction, including without limitation the rights to use, copy, modify, merge,
' publish, distribute, sublicense, and/or sell copies of the Software, provided that the
' above copyright notice and this permission notice are included in all copies or
' substantial portions of the Software. THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY
' OF ANY KIND; see the LICENSE file in the repository for the full text.
' ------------------------------------------------------------

' ============================================================
' Medium-Precision Solar Sunrise/Sunset for Excel (UTC)
' Accuracy: ±10–15 seconds for 1980–2050
' Horizon altitude: -0.833 degrees (standard sunrise/sunset)
' Latitude: north positive
' Longitude: east positive
' Returns Excel date/time serial in UTC
' ============================================================

Option Explicit

Private Const PI As Double = 3.14159265358979
Private Const SUN_ALT As Double = -0.833 * PI / 180

' --------------------------
' Math helpers
' --------------------------
Private Function ToRadians(d As Double) As Double
    ToRadians = d * PI / 180#
End Function

Private Function ToDegrees(r As Double) As Double
    ToDegrees = r * 180# / PI
End Function

' Robust trig (avoid WorksheetFunction domain issues)
Private Function Acos(x As Double) As Double
    If x <= -1# Then
        Acos = PI
    ElseIf x >= 1# Then
        Acos = 0#
    Else
        Acos = Atn(-x / Sqr(1 - x * x)) + 2 * Atn(1)
    End If
End Function

Private Function Asin(x As Double) As Double
    If x <= -1# Then
        Asin = -PI / 2#
    ElseIf x >= 1# Then
        Asin = PI / 2#
    Else
        Asin = Atn(x / Sqr(1 - x * x))
    End If
End Function

' --------------------------
'  ?T model (Espenak & Meeus)
' --------------------------
Private Function DeltaT(year As Double) As Double
    Dim t As Double
    t = year - 2000#
    DeltaT = 64# + 0.002 * t * t
End Function

' --------------------------
' Julian Day (UT)
' --------------------------
Public Function JulianDate(dtLocal As Date) As Double
    Dim dtUTC As Date
    Dim yy As Long, mm As Long
    Dim fracDay As Double
    Dim A As Long, y2 As Long, M2 As Long

    yy = year(dtLocal)
    mm = month(dtLocal)
    fracDay = day(dtLocal)

    A = Int((14 - mm) / 12)
    y2 = yy + 4800 - A
    M2 = mm + 12 * A - 3

    JulianDate = fracDay + _
                   Int((153 * M2 + 2) / 5) + _
                   365 * y2 + _
                   Int(y2 / 4) - _
                   Int(y2 / 100) + _
                   Int(y2 / 400) - _
                   32045
End Function

' --------------------------
' Julian centuries (TT)
' --------------------------
Private Function JulianCenturiesTT(JD As Double, deltaTsec As Double) As Double
    Dim JD_TT As Double
    JD_TT = JD + deltaTsec / 86400#
    JulianCenturiesTT = (JD_TT - 2451545#) / 36525#
End Function

' --------------------------
' Solar coordinate functions
' --------------------------
Private Function MeanObliquity(JC As Double) As Double
    MeanObliquity = 23.43929111 - (46.815 / 3600#) * JC _
                    - (0.00059 / 3600#) * JC * JC _
                    + (0.001813 / 3600#) * JC * JC * JC
End Function

Private Function SolarMeanAnomaly(JC As Double) As Double
    SolarMeanAnomaly = 357.52911 + JC * (35999.05029 - 0.0001537 * JC)
End Function

Private Function SolarEquationOfCenter(m As Double) As Double
    Dim Mr As Double
    Mr = ToRadians(m)
    SolarEquationOfCenter = 1.914602 * Sin(Mr) _
                          + 0.019993 * Sin(2 * Mr) _
                          + 0.000289 * Sin(3 * Mr)
End Function

Private Function SolarApparentLongitude(JC As Double, L0 As Double, C As Double) As Double
    Dim Omega As Double
    Dim ALRaw As Double
    Omega = 125.04 - 1934.136 * JC
    ALRaw = L0 + C - 0.00569 - 0.00478 * Sin(ToRadians(Omega))
    SolarApparentLongitude = Mod360(ALRaw)
End Function

Private Function SolarDeclination(eps As Double, lambda As Double) As Double
    SolarDeclination = ToDegrees(Asin( _
        Sin(ToRadians(eps)) * Sin(ToRadians(lambda)) _
    ))
End Function

Private Function EquationOfTime(eps As Double, L0 As Double, lambda As Double, m As Double) As Double
    Dim y As Double
    Dim y2 As Double
    Dim L0r As Double
    Dim Mr As Double
    Const ecc As Double = 0.016708

    y = Tan(ToRadians(eps / 2))
    y2 = y * y
    L0r = ToRadians(L0)
    Mr = ToRadians(m)

    EquationOfTime = 4# * ToDegrees( _
          (y2 * Sin(2 * L0r)) _
        - (2# * ecc * Sin(Mr)) _
        + (4# * ecc * y2 * Sin(Mr) * Cos(2 * L0r)) _
        - (0.5 * y2 * y2 * Sin(4 * L0r)) _
        - (1.25 * ecc * ecc * Sin(2 * Mr)) _
    )
End Function

' --------------------------
' Hour angle
' --------------------------
Private Function HourAngle(latDeg As Double, decDeg As Double) As Double
    Dim phi As Double, delta As Double
    phi = ToRadians(latDeg)
    delta = ToRadians(decDeg)

    HourAngle = Acos( _
        (Sin(SUN_ALT) - Sin(phi) * Sin(delta)) / _
        (Cos(phi) * Cos(delta)) _
    )
End Function

' --------------------------
' Core calculation
' --------------------------
' One event (Sign = -1 sunrise, +1 sunset) in UTC hours of the day, with the
' sun evaluated at AtUTC (UTC hours). Also returns the intermediate values
' as a string for the debug helpers.
Private Function EventUTC(JD As Double, yr As Double, lat As Double, lon As Double, _
                          AtUTC As Double, Sign As Double, ByRef DebugInfo As String) As Double

    Dim JC As Double
    Dim L0 As Double, m As Double, M_raw As Double, C As Double
    Dim lambda As Double, eps As Double
    Dim decl As Double, E As Double
    Dim H As Double, Hhours As Double
    Dim solarNoonUTC As Double

    JC = JulianCenturiesTT(JD + (AtUTC - 12#) / 24#, DeltaT(yr))

    L0 = Mod360(280.46646 + JC * (36000.76983 + 0.0003032 * JC))

    M_raw = SolarMeanAnomaly(JC)
    C = SolarEquationOfCenter(M_raw)
    m = Mod360(M_raw)

    lambda = SolarApparentLongitude(JC, L0, C)

    eps = MeanObliquity(JC) + (NutationObliquity_JS(JC) / 3600#)

    decl = SolarDeclination(eps, lambda)
    E = EquationOfTime(eps, L0, lambda, m)

    H = HourAngle(lat, decl)
    Hhours = ToDegrees(H) / 15#

    solarNoonUTC = 12# - (lon / 15#) - (E / 60#)

    EventUTC = solarNoonUTC + Sign * Hhours

    DebugInfo = _
        "L0=" & L0 & _
        " M=" & m & _
        " C=" & C & _
        " lambda=" & lambda & _
        " eps=" & eps & _
        " decl=" & decl & _
        " EOT=" & E & _
        " H=" & H & _
        " solarNoonUTC=" & solarNoonUTC & _
        " eventUTC=" & EventUTC
End Function

' The sun is first evaluated at 12:00 UT, then re-evaluated at the
' sunrise/sunset time that produced (three passes). Declination and the
' equation of time drift enough over 10+ hours to shift spring/fall times
' by up to a minute. Matches the PHP SolarCalculator and the JS version.
Private Sub SolarTimes(d As Date, lat As Double, lon As Double, _
                       ByRef SunriseUTC As Double, ByRef SunsetUTC As Double, ByRef DebugInfo As String)

    Dim JD As Double, yr As Double
    Dim i As Long
    Dim dbgRise As String

    JD = JulianDate(d)
    yr = year(d)

    SunriseUTC = 12#
    SunsetUTC = 12#

    For i = 1 To 3
        SunriseUTC = EventUTC(JD, yr, lat, lon, SunriseUTC, -1#, dbgRise)
        SunsetUTC = EventUTC(JD, yr, lat, lon, SunsetUTC, 1#, DebugInfo)
    Next i
End Sub

Private Function Mod360(x As Double) As Double
    Mod360 = x - 360# * Int(x / 360#)
    If Mod360 < 0# Then Mod360 = Mod360 + 360#
End Function

Private Function NutationObliquity_JS(JC As Double) As Double
    Dim Omega As Double
    Dim L0 As Double
   
    Omega = ToRadians(125.04 - 1934.136 * JC)
    L0 = ToRadians(280.466 + 36000.77 * JC)

    NutationObliquity_JS = 9.2 * Cos(Omega) + 0.57 * Cos(2 * L0)
End Function


' --------------------------
' Convert UTC fractional hours to Excel serial
' --------------------------
Private Function UTC_Hours_To_ExcelDate(baseDate As Date, hoursUTC As Double) As Double
    UTC_Hours_To_ExcelDate = DateSerial(year(baseDate), month(baseDate), day(baseDate)) _
                           + hoursUTC / 24#
End Function

' --------------------------
' Public functions
' --------------------------
Public Function SunriseUTC(d As Date, lat As Double, lon As Double) As Double
    Dim rise As Double, setTime As Double
    Dim DebugInfo As String
    SolarTimes d, lat, lon, rise, setTime, DebugInfo
    SunriseUTC = UTC_Hours_To_ExcelDate(d, rise)
End Function

Public Function SunsetUTC(d As Date, lat As Double, lon As Double) As Double
    Dim rise As Double, setTime As Double
    Dim DebugInfo As String
    SolarTimes d, lat, lon, rise, setTime, DebugInfo
    SunsetUTC = UTC_Hours_To_ExcelDate(d, setTime)
End Function

Public Function DebugSunset(d As Date, lat As Double, lon As Double) As String
    Dim rise As Double, setTime As Double
    Dim DebugInfo As String
    SolarTimes d, lat, lon, rise, setTime, DebugInfo
   DebugSunset = DebugInfo
End Function

Public Function DebugCore(d As Date) As String
    Dim JD As Double, dt As Double, JC As Double
   
    JD = JulianDate(d)
    dt = DeltaT(year(d))
    JC = JulianCenturiesTT(JD, dt)   ' at 12:00 UT; SolarTimes re-evaluates at the event time

    DebugCore = _
        "JD=" & JD & _
        " dt=" & dt & _
        " JC=" & JC
End Function

Private Function Normalize360(x As Double) As Double
    Do While x < 0: x = x + 360: Loop
    Do While x >= 360: x = x - 360: Loop
    Normalize360 = x
End Function

Private Function Normalize24(x As Double) As Double
    Do While x < 0: x = x + 24: Loop
    Do While x >= 24: x = x - 24: Loop
    Normalize24 = x
End Function

Public Function ToLocal(d As Date, zone As String) As Date
    Dim offset As Double
    offset = US_TimeOffset(d, zone)
    ToLocal = d + offset / 24
End Function

Private Function IsDST_US(d As Date) As Boolean
    Dim y As Long: y = year(d)

    Dim dstStart As Date
    Dim dstEnd As Date

    ' Second Sunday in March
    dstStart = NthSunday(y, 3, 2)

    ' First Sunday in November
    dstEnd = NthSunday(y, 11, 1)

    IsDST_US = (d >= dstStart And d < dstEnd)
End Function

Private Function NthSunday(year As Long, month As Long, n As Long) As Date
    Dim firstDay As Date
    firstDay = DateSerial(year, month, 1)

    NthSunday = firstDay + ((8 - Weekday(firstDay, vbSunday)) Mod 7) + (7 * (n - 1))
End Function

Function RoundedTime(ByVal t As Date) As Date
    Dim secs As Long
    Dim rounded As Date
   
    ' total seconds from midnight
    secs = Hour(t) * 3600# + Minute(t) * 60# + Second(t)
   
    ' round to nearest minute
    secs = ((secs + 30) \ 60) * 60   'integer division; 30 s rounds up (nearest minute)
   
    ' rebuild rounded time
    rounded = TimeSerial(secs \ 3600, (secs Mod 3600) \ 60, 0)
   
    RoundedTime = rounded
End Function

Public Function US_TimeOffset(d As Date, zone As String) As Double
    ' Returns UTC offset in hours for given date and US zone abbreviation
    ' Example: US_TimeOffset(#10/2/2026#, "EST")

    Dim baseOffset As Double
    Dim usesDST As Boolean
    Dim z As String

    z = UCase(Trim(zone))

    Select Case z
        Case "EST"
            baseOffset = -5: usesDST = True
        Case "CST"
            baseOffset = -6: usesDST = True
        Case "MST"
            baseOffset = -7: usesDST = True   ' except Arizona handled below
        Case "PST"
            baseOffset = -8: usesDST = True
        Case "AKST"
            baseOffset = -9: usesDST = True
        Case "HST"
            baseOffset = -10: usesDST = False   ' Hawaii never DST
        Case "AST"
            baseOffset = -4: usesDST = False    ' Puerto Rico, USVI, etc.
        Case "AZ"
            baseOffset = -7: usesDST = False    ' Arizona (non-Navajo)
        Case "NN"
            baseOffset = -7: usesDST = True     ' Navajo Nation DOES observe DST
        Case Else
            baseOffset = 0: usesDST = False    ' Default to UTC
    End Select

    If usesDST Then
        If IsDST_US(d) Then
            US_TimeOffset = baseOffset + 1
        Else
            US_TimeOffset = baseOffset
        End If
    Else
        US_TimeOffset = baseOffset
    End If
End Function


