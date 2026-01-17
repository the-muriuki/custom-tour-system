<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Calculator {

    public static function calculate( $args ) {
        $defaults = [
            'adults'     => 1,
            'children'   => 0,
            'days'       => 1,
            'start_date' => date('Y-m-d'),
            'vehicle_id' => 0,
            'markup'     => 12,
            'itinerary'  => [],
            'child_ages' => [] 
        ];
        $args = wp_parse_args( $args, $defaults );

        $adult_count = max(1, intval($args['adults']));
        $child_count = intval($args['children']);
        $total_bodies = $adult_count + $child_count;
        $days = intval($args['days']);
        $markup_percent = floatval($args['markup']);

        // --- 1. VEHICLE COST ---
        $vehicle_id = intval($args['vehicle_id']);
        $num_vehicles = 0;
        $vehicle_cost_total = 0;

        if ( $vehicle_id > 0 ) {
            $v_cap = intval(get_post_meta($vehicle_id, '_capacity', true));
            if ($v_cap < 1) $v_cap = 7;
            // Calculate vehicles needed based on TOTAL bodies (Adults + Kids)
            $num_vehicles = ceil( $total_bodies / $v_cap );

            foreach ( $args['itinerary'] as $index => $day ) {
                if( ($index + 1) == $days ) continue; 
                
                $current_date = date('Y-m-d', strtotime($args['start_date'] . " + $index days"));
                $daily_season = self::get_season_type_for_date($current_date);
                
                $daily_rate = floatval(get_post_meta($vehicle_id, '_cts_price_' . $daily_season, true));
                if(!$daily_rate) $daily_rate = floatval(get_post_meta($vehicle_id, '_cts_price_high', true)); 

                $vehicle_cost_total += ($daily_rate * $num_vehicles);
            }
        }
        
        // Adults pay for the vehicle
        $vehicle_cost_per_adult = ($adult_count > 0) ? ($vehicle_cost_total / $adult_count) : 0;

        // --- 2. ACCOMMODATION COST ---
        $accomm_cost_adult_total = 0;
        $accomm_cost_child_total = 0;
        $rooming_log = ""; // This string holds "1 Double, 1 Triple" etc.

        foreach ( $args['itinerary'] as $index => $day ) {
            $is_departure_day = ($index + 1) == $days;
            if ( $is_departure_day ) continue;

            $hotel_id = intval($day['hotel'] ?? 0);
            if ( $hotel_id > 0 ) {
                $current_date = date('Y-m-d', strtotime($args['start_date'] . " + $index days"));
                $daily_season = self::get_season_type_for_date($current_date);

                // Get Rates
                $r_pps = floatval(get_post_meta($hotel_id, '_cts_price_' . $daily_season, true));
                if(!$r_pps) $r_pps = floatval(get_post_meta($hotel_id, '_cts_price_high', true)); 
                
                $srs_db_val = floatval(get_post_meta($hotel_id, '_cts_srs_price', true));
                // Determine if SRS is Full Rate or Supplement
                if ($srs_db_val > $r_pps) $r_sgl = $srs_db_val;
                else {
                    if($srs_db_val == 0) $srs_db_val = ($r_pps * 0.2); 
                    $r_sgl = $r_pps + $srs_db_val;
                }
                $r_trp = $r_pps; 

                // Calculate Room Configuration for this night
                $daily_rooms = self::calculate_smart_rooming($adult_count, $child_count, $r_sgl, $r_pps, $r_trp);
                
                $accomm_cost_adult_total += $daily_rooms['adult_cost'];
                $accomm_cost_child_total += $daily_rooms['child_cost'];
                
                // FIX: Capture the description from the FIRST night that has a hotel
                if(empty($rooming_log)) {
                    $rooming_log = $daily_rooms['desc'];
                }
            }
        }

        // --- 3. TOTALS ---
        $markup_multiplier = 1 + ($markup_percent / 100);

        $net_total_adults = ($vehicle_cost_per_adult * $adult_count) + $accomm_cost_adult_total;
        $net_pp_adult = ($adult_count > 0) ? ($net_total_adults / $adult_count) : 0;

        $net_total_kids = $accomm_cost_child_total;
        $net_pp_child = ($child_count > 0) ? ($net_total_kids / $child_count) : 0;

        $selling_adult = self::round_up_to_ten( $net_pp_adult * $markup_multiplier );
        $selling_child = self::round_up_to_ten( $net_pp_child * $markup_multiplier );
        
        $grand_total = ($selling_adult * $adult_count) + ($selling_child * $child_count);

        return [
            'total'           => $grand_total,
            'pp_adult'        => $selling_adult,
            'pp_child'        => $selling_child,
            'vehicles_used'   => $num_vehicles,
            'rooming_summary' => $rooming_log, // This passes "1 Triple" to the frontend
            'debug'           => []
        ];
    }

    /**
     * SMART ROOMING LOGIC
     * Returns cost + human readable string (e.g. "1 Double, 1 Triple")
     */
    private static function calculate_smart_rooming($adults, $kids, $sgl, $pps, $trp) {
        $a_cost = 0; $k_cost = 0; 
        $doubles = 0; $triples = 0; $singles = 0;

        // --- Adult Allocation ---
        if ($adults == 1) $singles = 1;
        elseif ($adults == 2) $doubles = 1;
        elseif ($adults == 3) $triples = 1;
        else {
            if ($adults % 2 == 0) {
                $doubles = $adults / 2;
            } else {
                if ($adults == 9) { $triples = 3; } 
                else { $triples = 1; $remaining = $adults - 3; $doubles = $remaining / 2; }
            }
        }

        // --- Child Allocation ---
        $k_rem = $kids;
        $kids_sharing = 0;
        if ($adults > 0) {
            $kids_sharing = min($k_rem, $adults); 
            $k_rem -= $kids_sharing;
        }
        $kids_own_room = $k_rem;

        // --- Costs ---
        $a_cost += ($singles * $sgl) + ($doubles * 2 * $pps) + ($triples * 3 * $trp);
        $k_cost += ($kids_sharing * ($pps * 0.5)); 

        $kid_room_desc = "";
        if ($kids_own_room == 1) { 
            $k_cost += $sgl; $kid_room_desc = "1 Child(Sgl)"; 
        } elseif ($kids_own_room == 2) { 
            $k_cost += (2 * $pps * 0.75); $kid_room_desc = "2 Children(Own Room)"; 
        } elseif ($kids_own_room == 3) { 
            $k_cost += (3 * $trp * 0.75); $kid_room_desc = "3 Children(Own Room)"; 
        } elseif ($kids_own_room > 3) {
            $pairs = floor($kids_own_room / 2); $leftover = $kids_own_room % 2;
            $k_cost += ($pairs * (2 * $pps * 0.75));
            if ($leftover) $k_cost += $sgl;
            $kid_room_desc = "$kids_own_room Children(Own Rooms)";
        }

        // --- Description String ---
        $d_str = [];
        if($singles) $d_str[] = "$singles Single";
        if($doubles) $d_str[] = "$doubles Double";
        if($triples) $d_str[] = "$triples Triple";
        
        $final_desc = implode(', ', $d_str);
        if($kids_sharing) $final_desc .= " + $kids_sharing Chd(Share)";
        if($kid_room_desc) $final_desc .= " + $kid_room_desc";
        
        return [
            'adult_cost' => $a_cost,
            'child_cost' => $k_cost,
            'desc'       => $final_desc
        ];
    }

    private static function round_up_to_ten($number) { return ceil($number / 10) * 10; }

    private static function get_season_type_for_date($date) {
        $m = intval(date('n', strtotime($date)));
        if (in_array($m, [7, 8, 9, 10, 12, 1, 2])) return 'high';
        if (in_array($m, [4, 5])) return 'low';
        return 'mid';
    }
}
