<?php
/**
 * CTS Safari Calculator Class (Final Logic)
 * 1. Calculates Net Cost for GROUP for all days.
 * 2. Divides by Pax to get Net PPS.
 * 3. Applies Markup to Net PPS.
 */

if (!defined('ABSPATH')) exit;

class CTS_Safari_Calculator {

    public static function generate_quote($params) {
        // 1. SANITIZE INPUTS
        $nationality = $params['nationality'] ?? 'non_resident';
        $adults      = isset($params['adults']) ? intval($params['adults']) : 2;
        $children    = isset($params['children']) ? intval($params['children']) : 0;
        $total_pax   = $adults + $children;
        $vehicle_id  = isset($params['vehicle_id']) ? intval($params['vehicle_id']) : 0;
        $tier_key    = $params['tier_key'] ?? 'hotel_mid_range';
        
        // Ensure Itinerary is valid array
        $itinerary = (isset($params['itinerary_daily_plan']) && is_array($params['itinerary_daily_plan'])) 
                        ? $params['itinerary_daily_plan'] 
                        : [];
        
        $total_net_cost = 0;
        $breakdown = [];

        // 2. VEHICLE COST
        // Rule: Max 8 per vehicle.
        $num_vehicles = ($total_pax > 0) ? ceil($total_pax / 8) : 1;
        if($num_vehicles < 1) $num_vehicles = 1;

        $vehicle_total = self::calculate_vehicle_cost($vehicle_id, $itinerary, $nationality, $num_vehicles);
        if ($vehicle_total > 0) {
            $breakdown['vehicle_total'] = $vehicle_total;
            $total_net_cost += $vehicle_total;
        }

        // 3. ACCOMMODATION COST
        $accom_total = self::calculate_accommodation_total($itinerary, $adults, $children, $nationality, $tier_key);
        if ($accom_total > 0) {
            $breakdown['accommodation_total'] = $accom_total;
            $total_net_cost += $accom_total;
        }

        // 4. PARK FEES
        $park_fees_total = self::calculate_park_fees($itinerary, $adults, $children, $nationality);
        if ($park_fees_total > 0) {
            $breakdown['park_fees_total'] = $park_fees_total;
            $total_net_cost += $park_fees_total;
        }

        // 5. CALCULATE PER PERSON COST & MARKUP
        $final_total = 0;
        $final_pps = 0;

        if ($total_pax > 0) {
            // A. Get Net Cost Per Person (Raw Cost)
            $net_cost_per_person = $total_net_cost / $total_pax;

            // B. Get Markup Percentage (e.g., 12%)
            $settings = get_option('cts_settings');
            $markup_percent = floatval($settings['comm'] ?? 12); 
            if($markup_percent <= 0) $markup_percent = 12;

            // C. Apply Markup to the Person's Cost
            $selling_price_per_person = $net_cost_per_person * (1 + ($markup_percent / 100));
            
            // D. Round to Next 5
            $final_pps = self::round_to_next_five($selling_price_per_person);
            
            // E. Final Invoice Total
            $final_total = $final_pps * $total_pax;
        }

        return [
            'total' => $final_total,
            'adult_pps' => $final_pps,
            'breakdown' => $breakdown
        ];
    }

    private static function round_to_next_five($amount) {
        $whole = ceil($amount);
        if ($whole % 5 != 0) $whole += (5 - ($whole % 5));
        return intval($whole);
    }

    /* ---------------------------------------------------------
       INTERNAL CALCULATION METHODS
       --------------------------------------------------------- */

    private static function calculate_vehicle_cost($vid, $itinerary, $nat, $num_vehicles) {
        if(!$vid || empty($itinerary)) return 0;
        $total = 0;
        $seasons_data = get_post_meta($vid, '_vehicle_season_data', true); 

        foreach($itinerary as $day) {
            $date = $day['date'] ?? date('Y-m-d');
            $rate = 0;
            
            if(is_array($seasons_data)) {
                foreach($seasons_data as $s_key => $data) {
                    $start = $data['start'] ?? ''; $end = $data['end'] ?? '';
                    if(self::is_date_in_range($date, $start, $end)) {
                        $rate = floatval($data['rate_usd'] ?? 0); 
                        break; 
                    }
                }
                // Fallback to 'low' if no date matched
                if($rate == 0 && isset($seasons_data['low'])) {
                    $rate = floatval($seasons_data['low']['rate_usd'] ?? 0);
                }
            }
            $total += ($rate * $num_vehicles);
        }
        return $total;
    }

    /**
     * ACCOMMODATION COST (Fixed: Uses Room Rates)
     */
    private static function calculate_accommodation_total($itinerary, $adults, $children, $nat, $tier_key) {
        $grand_total = 0;
        
        // ROOM CONFIGURATION
        $rooms = ['sgl'=>0, 'dbl'=>0, 'trp'=>0];
        if ($adults == 1) $rooms['sgl'] = 1;
        elseif ($adults == 2) $rooms['dbl'] = 1;
        elseif ($adults == 3) $rooms['trp'] = 1;
        elseif ($adults == 4) $rooms['dbl'] = 2;
        elseif ($adults == 5) { $rooms['dbl'] = 1; $rooms['trp'] = 1; }
        elseif ($adults == 6) { $rooms['dbl'] = 3; }
        elseif ($adults == 7) { $rooms['dbl'] = 2; $rooms['trp'] = 1; }
        elseif ($adults == 8) { $rooms['dbl'] = 4; }
        else { 
            // Fallback for groups > 8
            $rooms['dbl'] = floor($adults / 2); 
            if($adults % 2 != 0) $rooms['sgl'] = 1; 
        }

        foreach($itinerary as $day) {
            $hid = 0;
            // Get Hotel ID
            if (isset($day['raw']) && is_array($day['raw'])) {
                $keys = array_keys($day['raw']);
                $t = $keys[0] ?? $tier_key;
                $hid = $day['raw'][$t] ?? 0;
            } elseif (isset($day[$tier_key])) {
                $hotels = $day[$tier_key];
                $hid = is_array($hotels) ? ($hotels[0] ?? 0) : $hotels;
            }

            if($hid) {
                $rates_data = get_post_meta($hid, '_season_data', true);
                $date = $day['date'] ?? date('Y-m-d');
                
                $sgl_price = 0; $dbl_price = 0; $trp_price = 0;

                // Find Season Rate
                if(is_array($rates_data)) {
                    foreach($rates_data as $season => $r) {
                        $d1_s = $r['d1_start'] ?? ''; $d1_e = $r['d1_end'] ?? '';
                        $d2_s = $r['d2_start'] ?? ''; $d2_e = $r['d2_end'] ?? '';
                        
                        if(self::is_date_in_range($date, $d1_s, $d1_e) || (!empty($d2_s) && self::is_date_in_range($date, $d2_s, $d2_e))) {
                            $sgl_price = floatval($r['sgl'] ?? 0);
                            $dbl_price = floatval($r['pps'] ?? 0); // 'pps' key now holds DOUBLE ROOM RATE
                            $trp_price = floatval($r['trp'] ?? 0);
                            break; 
                        }
                    }
                }

                // If Triple Rate is empty/zero but Double exists, approximate it? 
                // Better to leave 0 if not set, or fallback logic:
                if($trp_price == 0 && $dbl_price > 0) {
                    // Approx: Double Room + (Double Room / 2)
                    $trp_price = $dbl_price * 1.5; 
                }

                // DAILY TOTAL (Whole Room Rates)
                $daily_total = 0;
                $daily_total += ($rooms['sgl'] * $sgl_price);
                
                // CORRECTED: Double Price is TOTAL for the room. Do NOT multiply by 2.
                $daily_total += ($rooms['dbl'] * $dbl_price); 
                
                $daily_total += ($rooms['trp'] * $trp_price);

                // CHILD CALCULATION (50% of PPS)
                // PPS = Double Room Rate / 2
                $calculated_pps = ($dbl_price > 0) ? ($dbl_price / 2) : 0;
                
                if($children > 0 && $calculated_pps > 0) {
                    $daily_total += ($children * ($calculated_pps * 0.5));
                }

                $grand_total += $daily_total;
            }
        }
        return $grand_total;
    }
    private static function calculate_park_fees($itinerary, $adults, $children, $nat) {
        $total = 0;
        foreach($itinerary as $day) {
            $did = $day['destination_id'] ?? 0;
            if($did) {
                $date = $day['date'] ?? date('Y-m-d');
                
                $high_s = get_term_meta($did, 'park_high_start', true);
                $high_e = get_term_meta($did, 'park_high_end', true);
                $mid_s  = get_term_meta($did, 'park_mid_start', true);
                $mid_e  = get_term_meta($did, 'park_mid_end', true);
                
                $is_high = self::is_date_in_range($date, $high_s, $high_e);
                $is_mid  = self::is_date_in_range($date, $mid_s, $mid_e);
                
                $a_fee = 0; $c_fee = 0;

                if($nat === 'non_resident') {
                    if ($is_high) {
                        $a_fee = get_term_meta($did, 'pf_high_adult', true);
                        $c_fee = get_term_meta($did, 'pf_high_child', true);
                    } elseif ($is_mid) {
                        $a_fee = get_term_meta($did, 'pf_mid_adult', true);
                        $c_fee = get_term_meta($did, 'pf_mid_child', true);
                    } else {
                        // Default Low
                        $a_fee = get_term_meta($did, 'pf_low_adult', true);
                        $c_fee = get_term_meta($did, 'pf_low_child', true);
                    }
                } else {
                    $a_fee = get_term_meta($did, 'pf_cit_adult', true);
                    $c_fee = get_term_meta($did, 'pf_cit_child', true);
                    $settings = get_option('cts_settings');
                    $exch = floatval($settings['exchange_rate'] ?? 100);
                    if($exch > 0) { $a_fee = floatval($a_fee)/$exch; $c_fee = floatval($c_fee)/$exch; }
                }

                $total += (floatval($a_fee) * $adults) + (floatval($c_fee) * $children);
            }
        }
        return $total;
    }

    private static function is_date_in_range($date, $start, $end) {
        if(empty($start) || empty($end)) return false;
        $d = strtotime($date);
        $s = strtotime($start);
        $e = strtotime($end);
        return ($d >= $s && $d <= $e);
    }
}
// Hook the AJAX actions
add_action('wp_ajax_cts_register_pesapal_ipn', 'cts_register_pesapal_ipn');

function cts_register_pesapal_ipn() {
    $opts = get_option('cts_settings');
    $key = $opts['pesapal_key'] ?? '';
    $secret = $opts['pesapal_secret'] ?? '';
    $env = $opts['pesapal_env'] ?? 'sandbox';
    $url = ($env === 'live') ? 'https://www.pesapal.com/api' : 'https://cyb3r.pesapal.com/api';

    if (!$key || !$secret) {
        wp_send_json_error(['message' => 'Key or Secret is missing in settings.']);
    }

    // STEP 1: Get Auth Token
    $auth_res = wp_remote_post("$url/Auth/RequestToken", [
        'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
        'body' => json_encode(['consumer_key' => $key, 'consumer_secret' => $secret])
    ]);

    $auth_data = json_decode(wp_remote_retrieve_body($auth_res));
    $token = $auth_data->token ?? '';

    if (!$token) {
        wp_send_json_error(['message' => 'Auth Failed. Check Key/Secret or Environment.']);
    }

    // STEP 2: Register IPN
    $ipn_res = wp_remote_post("$url/URLSetup/RegisterIPN", [
        'headers' => [
            'Authorization' => "Bearer $token",
            'Content-Type' => 'application/json',
            'Accept' => 'application/json'
        ],
        'body' => json_encode([
            'url' => home_url('/wp-json/cts/v1/pesapal-ipn'),
            'ipn_notification_type' => 'GET'
        ])
    ]);

    $ipn_data = json_decode(wp_remote_retrieve_body($ipn_res));
    
    if (isset($ipn_data->ipn_id)) {
        wp_send_json_success(['ipn_id' => $ipn_data->ipn_id]);
    } else {
        wp_send_json_error(['message' => $ipn_data->error->message ?? 'IPN Registration failed.']);
    }
}