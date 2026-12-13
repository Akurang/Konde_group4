<?php
/**
 * includes/EnergyCalculator.php
 * The ONLY place the energy formula lives. Pure PHP: no database, easy to test.
 *
 *   E_devices = (sum P_i * n_i) / 1000 * t
 *   T_eff     = T_set - max(0, T_set - T_pref_avg) * w          (AC on, preferences exist)
 *   LF        = clamp(LF_ref + k * (T_ref - T_eff), LF_min, LF_max)
 *   E_ac      = P_rated_kW * LF * t                              (AC on, otherwise 0)
 *   E_total   = E_devices + E_ac                                 (0 during a power outage)
 *
 * These are modelled ESTIMATES, not electricity meter readings.
 */
declare(strict_types=1);

final class EnergyCalculator
{
    /** Fallback constants; rc_settings rows override them. */
    public static function defaults(): array
    {
        return [
            'period_hours'        => 1.0,
            'ref_temp_c'          => 24.0,
            'ref_load_factor'     => 0.50,
            'load_per_degree'     => 0.06,
            'min_load_factor'     => 0.20,
            'max_load_factor'     => 1.00,
            'pref_weight'         => 0.50,
            'default_ac_rated_kw' => 1.20,
            'ac_min_temp_c'       => 16.0,
            'ac_max_temp_c'       => 30.0,
            'max_device_qty'      => 200.0,
        ];
    }

    /**
     * @param array $in {
     *   devices:      [['name','power_watts','quantity'], ...],
     *   ac:           ['has_ac','ac_on','set_temp_c','rated_power_kw'],
     *   preferences:  [float temp, ...]   (checked-in users' preferred temps),
     *   power_status: 'available'|'outage'
     * }
     * @param array $settings constants (see defaults())
     */
    public static function calculate(array $in, array $settings = []): array
    {
        $s = array_merge(self::defaults(), array_map('floatval', $settings));
        $t = max(0.0, $s['period_hours']);

        // Step 1: devices
        $devices = [];
        $totalW  = 0.0;
        foreach (($in['devices'] ?? []) as $d) {
            $qty = max(0, (int) ($d['quantity'] ?? 0));
            if ($qty === 0) { continue; }
            $w    = (float) $d['power_watts'];
            $line = $w * $qty;
            $totalW += $line;
            $devices[] = [
                'name'        => (string) $d['name'],
                'power_watts' => $w,
                'quantity'    => $qty,
                'total_watts' => $line,
                'kwh'         => round($line / 1000 * $t, 3),
            ];
        }
        $eDevices = $totalW / 1000 * $t;

        // Steps 2-4: air conditioning
        $acIn  = $in['ac'] ?? [];
        $hasAc = !empty($acIn['has_ac']);
        $acOn  = $hasAc && !empty($acIn['ac_on']);
        $setT  = (float) ($acIn['set_temp_c'] ?? $s['ref_temp_c']);
        $rated = (float) ($acIn['rated_power_kw'] ?? 0);

        $prefs   = array_map('floatval', array_values($in['preferences'] ?? []));
        $avgPref = count($prefs) ? array_sum($prefs) / count($prefs) : null;

        $tEff = $setT;
        $lf = null;
        $eAc = 0.0;
        $prefApplied = false;
        if ($acOn) {
            if ($avgPref !== null && $avgPref < $setT) {
                $tEff = $setT - ($setT - $avgPref) * $s['pref_weight'];
                $prefApplied = true;
            }
            $lf  = $s['ref_load_factor'] + $s['load_per_degree'] * ($s['ref_temp_c'] - $tEff);
            $lf  = min($s['max_load_factor'], max($s['min_load_factor'], $lf));
            $eAc = $rated * $lf * $t;
        }

        // Step 5: total (power outage = nothing running)
        $outage  = (($in['power_status'] ?? 'available') === 'outage');
        $wouldBe = $eDevices + $eAc;
        $eDevicesOut = $outage ? 0.0 : $eDevices;
        $eAcOut      = $outage ? 0.0 : $eAc;

        // Human-readable working, with the real numbers
        $steps = [];
        $steps[] = sprintf('Devices: %s W ÷ 1000 × %s h = %.3f kWh', self::n($totalW), self::n($t), $eDevices);
        if ($acOn) {
            if ($prefApplied) {
                $steps[] = sprintf('Effective AC temperature: %.1f − max(0, %.1f − %.1f) × %.2f = %.1f °C',
                    $setT, $setT, $avgPref, $s['pref_weight'], $tEff);
            } else {
                $steps[] = sprintf('Effective AC temperature: no colder occupant preference, so it equals the set-point (%.1f °C)', $setT);
            }
            $steps[] = sprintf('AC load factor: clamp(%.2f + %.2f × (%.1f − %.1f), %.2f, %.2f) = %.2f',
                $s['ref_load_factor'], $s['load_per_degree'], $s['ref_temp_c'], $tEff,
                $s['min_load_factor'], $s['max_load_factor'], $lf);
            $steps[] = sprintf('AC energy: %.2f kW × %.2f × %s h = %.3f kWh', $rated, $lf, self::n($t), $eAc);
        } else {
            $steps[] = $hasAc ? 'Air conditioning is off: 0 kWh' : 'This room has no air conditioning: 0 kWh';
        }
        $steps[] = $outage
            ? sprintf('Power outage reported: total = 0 kWh (would be %.3f kWh with power)', $wouldBe)
            : sprintf('Total: %.3f + %.3f = %.3f kWh', $eDevices, $eAc, $eDevices + $eAc);

        return [
            'is_estimate'         => true,
            'power_outage'        => $outage,
            'period_hours'        => $t,
            'total_kwh'           => round($eDevicesOut + $eAcOut, 3),
            'devices_kwh'         => round($eDevicesOut, 3),
            'ac_kwh'              => round($eAcOut, 3),
            'would_be_kwh'        => round($wouldBe, 3),
            'devices'             => $devices,
            'devices_total_watts' => round($totalW, 1),
            'ac' => [
                'has_ac'             => $hasAc,
                'on'                 => $acOn,
                'set_temp_c'         => $setT,
                'rated_kw'           => $rated,
                'pref_count'         => count($prefs),
                'avg_pref_c'         => $avgPref === null ? null : round($avgPref, 1),
                'preference_applied' => $prefApplied,
                'effective_temp_c'   => $acOn ? round($tEff, 1) : null,
                'load_factor'        => $lf === null ? null : round($lf, 3),
            ],
            'constants' => [
                't_ref' => $s['ref_temp_c'], 'lf_ref' => $s['ref_load_factor'], 'k' => $s['load_per_degree'],
                'lf_min' => $s['min_load_factor'], 'lf_max' => $s['max_load_factor'], 'w' => $s['pref_weight'],
            ],
            'steps' => $steps,
        ];
    }

    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
