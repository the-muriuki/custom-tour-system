<?php
/**
 * UNIVERSAL PRINT TEMPLATE (Final Version)
 * - LOGIC: Handles Quotes, Invoices, Receipts, and Vouchers.
 * - FEATURES: 
 * 1. Balance Calculation (Total - Paid).
 * 2. Dynamic Stamps (Partially Paid / Fully Paid).
 * 3. Hides Comparative Table if status is NOT pending (Finalized).
 * 4. Correctly maps Custom Selected Hotels to itinerary days.
 * 5. Added Inclusions & Exclusions section.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

// 1. GET PARAMETERS
$id = 0;
if (isset($_GET['id'])) $id = intval($_GET['id']);
elseif (isset($_GET['tour_id'])) $id = intval($_GET['tour_id']);

$doc_type = isset($_GET['doc_type']) ? sanitize_text_field($_GET['doc_type']) : 'quote';
$post = get_post($id);

if (!$post) wp_die('Document not found. ID: ' . $id);

// --- SOURCE CHECK ---
$is_manual_invoice = ($post->post_type === 'manual_invoice');

// 2. SETTINGS
$opts = get_option('cts_settings');
$logo = $opts['logo'] ?? '';
$company_name = $opts['company_name'] ?? get_bloginfo('name');
$brand_color = $opts['primary_color'] ?? '#846429'; 
$sec_color   = $opts['secondary_color'] ?? '#2c3e50'; 

$bank_details = $opts['pay_details'] ?? '';
$pay_terms = $opts['pay_terms'] ?? '';
$cancel_policy = $opts['cancel_policy'] ?? '';

// 3. INITIALIZE VARIABLES
$data = [];
$data['ref'] = 'REF-' . $id . date('y');
$data['pesapal_tracking_id'] = '';

// Default Financials
$grand_total = 0;
$amount_paid = 0;
$balance_due = 0;
$quote_status = 'pending'; // Default to negotiation stage

// Variables for custom hotels and tier
$tier = 'hotel_mid_range'; 
$tier_label = 'Mid Range';
$custom_hotels = [];
$quote_id = '';

// Helper Functions
function cts_get_meal_name($code) {
    $map = ['FB'=>'Full Board', 'HB'=>'Half Board', 'BB'=>'Bed & Breakfast', 'AI'=>'All Inclusive', 'RO'=>'Room Only'];
    return $map[$code] ?? 'Full Board';
}
function cts_get_tier_label($slug) {
    return ucwords(str_replace(['hotel_', '_'], ['', ' '], $slug));
}
function cts_get_hotel_names($hotel_data) {
    if (empty($hotel_data)) return "Pending Assignment";
    if (!is_array($hotel_data)) $hotel_data = [$hotel_data];
    $names = [];
    foreach ($hotel_data as $hid) { if ($hid) $names[] = get_the_title($hid); }
    return !empty($names) ? implode(' / ', $names) : "Pending Assignment";
}
// Helper to find specific hotel for a day from range keys (e.g., "1_2")
function cts_find_custom_hotel($day, $custom_hotels_array) {
    if (!is_array($custom_hotels_array)) return false;
    foreach ($custom_hotels_array as $range => $hid) {
        $parts = explode('_', $range);
        if (count($parts) == 2) {
            $start = intval($parts[0]);
            $end   = intval($parts[1]);
            if ($day >= $start && $day <= $end) {
                return intval($hid);
            }
        }
    }
    return false;
}

// 4. PREPARE DATA
if ($is_manual_invoice) {
    // ... (Manual Invoice Logic) ...
    $meta = get_post_meta($id);
    $data['client_name']  = $meta['_cts_client_name'][0] ?? '';
    $data['client_phone'] = $meta['_cts_client_phone'][0] ?? '';
    $data['client_email'] = $meta['_cts_client_email'][0] ?? '';
    $data['invoice_no']   = $meta['_cts_invoice_no'][0] ?? 'INV-'.$id;
    $data['date']         = $meta['_cts_inv_date'][0] ?? date('Y-m-d');
    
    // Manual Status Check
    $man_status = $meta['_cts_payment_status'][0] ?? 'unpaid';
    $quote_status = ($man_status === 'paid') ? 'paid_full' : 'confirmed';
    
    $data['items'] = [];
    $descs = maybe_unserialize($meta['_cts_items_desc'][0] ?? []);
    $qtys  = maybe_unserialize($meta['_cts_items_qty'][0] ?? []);
    $rates = maybe_unserialize($meta['_cts_items_rate'][0] ?? []);
    
    if(is_array($descs)) {
        foreach($descs as $k => $desc) {
            $data['items'][] = [
                'desc' => $desc,
                'qty'  => floatval($qtys[$k] ?? 1),
                'rate' => floatval($rates[$k] ?? 0),
                'total'=> floatval($qtys[$k] ?? 1) * floatval($rates[$k] ?? 0)
            ];
        }
    }
    $grand_total = array_sum(array_column($data['items'], 'total'));
    // Manual invoices don't track partial payments in this system version, assumes full or nothing usually
    $amount_paid = ($man_status === 'paid') ? $grand_total : 0;
} 
else {
    // --- AUTOMATED SAFARI QUOTE DATA ---
    $quote_id = isset($_GET['qid']) ? sanitize_text_field($_GET['qid']) : '';
    $uid = get_current_user_id();
    $u = get_userdata($uid);
    $data['client_name'] = $u ? $u->display_name : 'Guest';
    $data['client_email'] = $u ? $u->user_email : '';
    $data['client_phone'] = get_user_meta($uid, 'phone_number', true) ?: '';

    // Initialize Pax Defaults
    $param_adults = isset($_GET['adults']) ? intval($_GET['adults']) : null;
    $param_children = isset($_GET['children']) ? intval($_GET['children']) : null;

    // 1. RECOVER DATA FROM SAVED QUOTE (Database)
    if ($quote_id) {
        $users = get_users(['meta_key' => '_cts_saved_quotes']);
        foreach ($users as $user) {
            $quotes = get_user_meta($user->ID, '_cts_saved_quotes', true);
            if (is_array($quotes)) {
                foreach ($quotes as $q) {
                    if ($q['id'] === $quote_id) { 
                        // CORE FINANCIALS
                        $grand_total = floatval($q['total']); // This retrieves the Negotiated Total if set
                        $amount_paid = floatval($q['paid_amount'] ?? 0);
                        $quote_status = $q['status'] ?? 'pending';

                        $data['travel_date'] = $q['date'] ?? '';
                        $data['pesapal_tracking_id'] = $q['pesapal_transaction_tracking_id'] ?? ($q['payment_ref'] ?? '');
                        
                        if(isset($q['client_name'])) $data['client_name'] = $q['client_name'];
                        if(isset($q['client_email'])) $data['client_email'] = $q['client_email'];

                        if(isset($q['adults'])) $param_adults = intval($q['adults']);
                        if(isset($q['children'])) $param_children = intval($q['children']);
                        
                        // RECOVER TIER AND CUSTOM HOTELS
                        if(isset($q['tier_key'])) $tier = $q['tier_key'];
                        if(isset($q['custom_hotels']) && is_array($q['custom_hotels'])) {
                            $custom_hotels = $q['custom_hotels'];
                        }
                        
                        break 2; 
                    }
                }
            }
        }
    }
    
    // 2. IF NO ID, USE URL PARAMS (Preview Mode)
    if (!$quote_id) {
        $tier = isset($_GET['tier']) ? sanitize_text_field($_GET['tier']) : 'hotel_mid_range';
        $grand_total = floatval($_GET['total_price'] ?? 0);
        
        // Try to get custom hotels from GET
        if(isset($_GET['custom_hotels'])) {
            $custom_hotels_raw = json_decode(stripslashes($_GET['custom_hotels']), true);
            if(is_array($custom_hotels_raw)) {
                $custom_hotels = $custom_hotels_raw;
            }
        }
    }
    
    // 3. Setup Display Variables
    $tier_label = cts_get_tier_label($tier);
    $data['adults'] = $param_adults !== null ? $param_adults : 2;
    $data['children'] = $param_children !== null ? $param_children : 0;
    
    // Load Itinerary Content
    $data['days']        = intval(get_post_meta($id, '_tour_days', true));
    $data['itinerary']   = get_post_meta($id, '_tour_itinerary_data', true);
    $data['inclusions']  = get_post_meta($id, '_tour_inclusions', true);
    $data['exclusions']  = get_post_meta($id, '_tour_exclusions', true);
    
    // 4. Build Line Items
    $data['items'] = [];
    
    // We reverse engineer PPS for display purposes
    $total_pax = $data['adults'] + $data['children'];
    $pps_rate = floatval(str_replace(',', '', $_GET['adult_pps'] ?? 0));
    
    if (($pps_rate <= 0) && ($grand_total > 0) && ($total_pax > 0)) {
        // Weighted Average for display
        $divisor = $data['adults'] + ($data['children'] * 0.6);
        $pps_rate = $grand_total / $divisor;
        $child_rate = $pps_rate * 0.6;
    } else {
        $child_rate = floatval(str_replace(',', '', $_GET['child_pps'] ?? 0));
    }

    if ($data['adults'] > 0) {
        $data['items'][] = ['desc' => "Adults - " . get_the_title($id), 'qty' => $data['adults'], 'rate' => $pps_rate, 'total'=> $data['adults'] * $pps_rate];
    }
    if($data['children'] > 0) {
        $data['items'][] = ['desc' => "Children - " . get_the_title($id), 'qty' => $data['children'], 'rate' => $child_rate, 'total'=> $data['children'] * $child_rate];
    }
}

// 5. CALCULATE FINANCIALS & STAMPS
$balance_due = $grand_total - $amount_paid;
if($balance_due < 0) $balance_due = 0; // Prevent negative balance

$badge_text = "SAFARI QUOTATION";
$badge_color = $brand_color;
$status_stamp = "VERIFIED QUOTE";
$stamp_color = $brand_color;

if ($doc_type == 'invoice') {
    $badge_text = "TAX INVOICE";
    $badge_color = "#2c3e50";
    
    if ($amount_paid > 0 && $balance_due > 0) {
        $status_stamp = "PARTIALLY PAID";
        $stamp_color = "#f39c12"; // Orange
    } elseif ($balance_due <= 0 && $grand_total > 0) {
        $status_stamp = "PAID IN FULL";
        $stamp_color = "#27ae60"; // Green
    } else {
        $status_stamp = "PAYMENT DUE";
        $stamp_color = "#c0392b"; // Red
    }
}
if ($doc_type == 'receipt') {
    $badge_text = "OFFICIAL RECEIPT";
    $badge_color = "#27ae60";
    $status_stamp = "PAYMENT RECEIVED";
}
if ($doc_type == 'voucher') {
    $badge_text = "";
    $status_stamp = "CONFIRMED";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo ucfirst($doc_type); ?> - <?php echo esc_html($post->post_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { font-family: 'Lato', sans-serif; color: #333; margin: 0; padding: 40px; background: #fff; font-size: 13px; line-height: 1.5; }
        .page { max-width: 900px; margin: 0 auto; }
        
        /* HEADER */
        .header-wrap { border-bottom: 3px solid <?php echo $brand_color; ?>; padding-bottom: 15px; margin-bottom: 30px; overflow: hidden; }
        .logo img { max-height: 80px; max-width: 250px; object-fit: contain; }
        .company-info { float: right; text-align: right; font-size: 12px; color: #555; line-height: 1.4; }
        .company-name { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: bold; display:block; margin-bottom: 5px; color: #000; }

        /* BADGES */
        .doc-badge { background: <?php echo $badge_color; ?>; color: #fff; padding: 5px 10px; font-size: 11px; font-weight: bold; text-transform: uppercase; display: inline-block; margin-bottom: 10px; }
        .main-title { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: bold; color: <?php echo $brand_color; ?>; margin: 0 0 10px 0; line-height: 1.2; }
        .voucher-title { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: bold; color: #846429; text-transform: uppercase; margin: 0; }
        .voucher-ref { font-size: 12px; color: #777; font-weight: bold; text-transform: uppercase; margin-bottom: 20px; border-bottom: 3px solid #846429; padding-bottom: 10px; }
        
        .stamp-box { 
            float: right; 
            border: 3px solid <?php echo $stamp_color; ?>; 
            color: <?php echo $stamp_color; ?>; 
            padding: 8px 15px; 
            font-weight: 900; 
            text-transform: uppercase; 
            font-size: 16px; 
            transform: rotate(-4deg); 
            margin-top: -50px; 
            opacity: 0.8; 
        }

        /* FINANCIAL SUMMARY BOX */
        .financial-box { 
            float: right; 
            width: 300px; 
            background: #f8f9fa; 
            border: 1px solid #e2e4e7; 
            padding: 15px; 
            margin-bottom: 30px; 
            border-radius: 4px; 
        }
        .fin-row { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 12px; }
        .fin-total { border-top: 2px solid #333; padding-top: 5px; font-weight: bold; font-size: 14px; margin-top: 5px; }

        /* CLIENT INFO */
        .bill-to { background: #f9f9f9; border-left: 4px solid <?php echo $brand_color; ?>; padding: 15px; margin: 20px 0; page-break-inside: avoid; }
        
        /* TABLES */
        .inv-table, .comp-table, .voucher-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; page-break-inside: avoid; }
        .inv-table th, .comp-table th, .voucher-table th { background: #2c3e50; color: #fff; padding: 10px; text-align: left; font-size: 11px; text-transform: uppercase; }
        .inv-table td, .comp-table td, .voucher-table td { padding: 12px 10px; border-bottom: 1px solid #eee; vertical-align: top; }
        .inv-table .total-row td { font-size: 14px; font-weight: bold; color: #000; border-top: 2px solid #000; background: #fff; }
        .status-btn { border: 1px solid #27ae60; color: #27ae60; padding: 3px 8px; font-size: 10px; font-weight: bold; text-transform: uppercase; border-radius: 4px; }

        /* ITINERARY */
        .day-row { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px dashed #eee; page-break-inside: auto; }
        .day-title { font-family: 'Playfair Display', serif; font-size: 16px; font-weight: bold; color: <?php echo $brand_color; ?>; margin-bottom: 5px; page-break-after: avoid; }
        .day-loc { font-size: 12px; color: #777; margin-bottom: 10px; font-weight: bold; text-transform: uppercase; page-break-after: avoid; }
        .day-img { width: 100%; height: 200px; object-fit: cover; border-radius: 4px; display: block; margin-bottom: 15px; page-break-inside: avoid; }
        .day-content p { margin: 0 0 15px 0; line-height: 1.8; text-align: justify; font-size: 13px; color: #444; }
        .day-meta { display: flex; gap: 20px; margin-top: 10px; padding: 10px; background: #f8f9fa; border-radius: 4px; font-size: 11px; color: #555; border-left: 3px solid <?php echo $brand_color; ?>; page-break-inside: avoid; }

        /* INC/EXC STYLES */
        .inc-exc-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px; margin-bottom: 40px; page-break-inside: avoid; }
        .inc-box h4 { margin: 0 0 10px 0; padding-bottom: 5px; border-bottom: 2px solid #eee; text-transform: uppercase; font-size: 12px; }
        .inc-box ul { margin: 0; padding: 0; list-style: none; font-size: 12px; color: #555; }
        .inc-box li { margin-bottom: 6px; padding-left: 20px; position: relative; }
        .inc-col h4 { color: #27ae60; border-color: #27ae60; }
        .exc-col h4 { color: #c0392b; border-color: #c0392b; }
        .inc-col li:before { content: '✓'; color: #27ae60; position: absolute; left: 0; font-weight: bold; }
        .exc-col li:before { content: '✗'; color: #c0392b; position: absolute; left: 0; font-weight: bold; }

        /* FOOTER */
        .oval-stamp-wrap { text-align: center; margin-top: 50px; margin-bottom: 20px; page-break-inside: avoid; display: flex; justify-content: center; }
        .oval-stamp-svg { transform: rotate(-3deg); opacity: 0.9; }
        .footer { margin-top: 40px; border-top: 1px solid #eee; padding-top: 20px; text-align: center; font-size: 10px; color: #999; page-break-inside: avoid; }
        .bank-details { background: #fcfcfc; padding: 15px; border: 1px solid #eee; margin-top: 20px; font-size: 11px; page-break-inside: avoid; }
        
        .no-print { position: fixed; bottom: 20px; right: 20px; z-index: 9999; }
        .btn { background: <?php echo $brand_color; ?>; color: #fff; padding: 12px 25px; text-decoration: none; border-radius: 50px; font-weight: bold; }
        @media print { .no-print { display: none; } body { padding: 0; background: #fff; } .page { width: 100%; box-shadow: none; margin: 0; } @page { margin: 1.5cm; size: auto; } }
    </style>
</head>
<body>

<div class="no-print"><a href="#" onclick="window.print()" class="btn">Print Document</a></div>

<div class="page">
    <div class="header-wrap">
        <div class="logo" style="float:left;"><?php if($logo) echo '<img src="'.esc_url($logo).'">'; ?></div>
        <div class="company-info">
            <span class="company-name"><?php echo esc_html($company_name); ?></span>
            <?php echo esc_html($opts['address'] ?? ''); ?><br>
            <?php echo esc_html($opts['email'] ?? ''); ?><br>
            <?php echo esc_html($opts['phone'] ?? ''); ?>
        </div>
    </div>

    <?php if ($doc_type === 'confirmation' || $doc_type === 'voucher'): ?>
        
        <h1 class="voucher-title">CONFIRMATION VOUCHER</h1>
        <div class="voucher-ref">REF: <?php echo $id . date('md'); ?></div>
        
        <div class="guest-info-box" style="background:#f9f9f9; padding:20px; border-radius:4px; display:grid; grid-template-columns:1fr 1fr; gap:20px;">
            <div>
                <div class="info-label" style="font-size:10px; color:#888;">Guest Name</div>
                <div style="font-weight:bold;"><?php echo esc_html($data['client_name']); ?></div>
                <div class="info-label" style="font-size:10px; color:#888; margin-top:10px;">Safari Package</div>
                <div style="font-weight:bold;"><?php echo esc_html($post->post_title); ?></div>
            </div>
            <div style="text-align:right;">
                <div class="info-label" style="font-size:10px; color:#888;">Travel Date</div>
                <div style="font-weight:bold;"><?php echo esc_html($data['travel_date'] ?? $data['start_date']); ?></div>
                <div class="info-label" style="font-size:10px; color:#888; margin-top:10px;">Guests</div>
                <div style="font-weight:bold;"><?php echo $data['adults']; ?> Adults, <?php echo $data['children']; ?> Children</div>
            </div>
        </div>

        <h3 style="color:<?php echo $sec_color; ?>; font-family:'Playfair Display', serif; margin-bottom:10px;">Itinerary & Accommodation Routing</h3>
        <table class="voucher-table">
            <thead>
                <tr>
                    <th width="10%">Day</th>
                    <th width="20%">Destination</th>
                    <th width="30%">Accommodation</th>
                    <th width="20%">Meal Plan</th>
                    <th width="20%">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if($data['itinerary']): foreach($data['itinerary'] as $i => $day): 
                    $dest_id = $day['destination_id'] ?? 0;
                    $dest_name = $dest_id ? get_term($dest_id)->name : 'Transit';
                    
                    // FIXED: Check Custom Hotel Range First
                    $custom_hid = cts_find_custom_hotel($i, $custom_hotels);
                    if ($custom_hid) {
                        $acc_name = get_the_title($custom_hid);
                    } elseif (isset($day[$tier])) {
                         $hid = is_array($day[$tier]) ? $day[$tier][0] : $day[$tier];
                         $acc_name = get_the_title($hid);
                    } else {
                        $acc_name = "Lodge / Camp";
                    }

                    if($i == $data['days']) $acc_name = "End of Tour / Drop-off";
                    $mp_name = cts_get_meal_name($day['meal_plan'] ?? 'FB');
                ?>
                <tr>
                    <td>Day <?php echo $i; ?></td>
                    <td><?php echo esc_html($dest_name); ?></td>
                    <td><?php echo esc_html($acc_name); ?></td>
                    <td><?php echo esc_html($mp_name); ?></td>
                    <td><span class="status-btn">CONFIRMED</span></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>

        <div style="background:#f0f7ff; padding:15px; border-left:4px solid #2c3e50; font-size:11px; color:#555;">
            <strong>Note:</strong> Please present this voucher upon check-in at lodges and to your driver guide.
        </div>

    <?php else: ?>
        
        <?php if($badge_text): ?><span class="doc-badge"><?php echo $badge_text; ?></span><?php endif; ?>
        <h1 class="main-title"><?php echo esc_html($post->post_title); ?></h1>
        
        <div style="overflow:hidden; margin-bottom:20px; font-size:12px; color:#666;">
            <div style="float:left;">
                <strong>Date:</strong> <?php echo date('d M Y'); ?><br>
                <?php if(!empty($data['travel_date'])): ?><strong>Travel Date:</strong> <?php echo esc_html($data['travel_date']); ?><?php endif; ?>
            </div>
            <?php if($status_stamp): ?><div class="stamp-box"><?php echo $status_stamp; ?></div><?php endif; ?>
        </div>

        <?php if($is_manual_invoice && !empty($data['client_name'])): ?>
            <div class="bill-to">
                <strong>Billed To:</strong><br>
                <?php echo esc_html($data['client_name']); ?><br>
                <?php echo esc_html($data['client_phone']); ?><br>
                <?php echo esc_html($data['client_email']); ?>
            </div>
        <?php endif; ?>

        <div class="financial-box">
            <div class="fin-row"><span>Safari Cost:</span> <span>$<?php echo number_format($grand_total, 2); ?></span></div>
            <div class="fin-row" style="color:green;"><span>Amount Paid:</span> <span>$<?php echo number_format($amount_paid, 2); ?></span></div>
            <div class="fin-row fin-total" style="color:<?php echo $balance_due > 0 ? '#c0392b' : '#27ae60'; ?>">
                <span>Balance Due:</span> <span>$<?php echo number_format($balance_due, 2); ?></span>
            </div>
        </div>
        <div style="clear:both;"></div>

        <table class="inv-table">
            <thead><tr><th width="50%">DESCRIPTION</th><th width="15%">QTY</th><th width="15%" style="text-align:right;">RATE</th><th width="20%" style="text-align:right;">TOTAL</th></tr></thead>
            <tbody>
                <?php foreach($data['items'] as $item): ?>
                <tr><td><?php echo esc_html($item['desc']); ?></td><td style="text-align:center;"><?php echo $item['qty']; ?></td><td style="text-align:right;">$<?php echo number_format($item['rate'], 2); ?></td><td style="text-align:right;">$<?php echo number_format($item['total'], 2); ?></td></tr>
                <?php endforeach; ?>
                
                <?php if (!$is_manual_invoice && $doc_type === 'quote'): 
                    $total_pax = $data['adults'] + $data['children'];
                ?>
                    <tr><td><strong>Park Fees (<?php echo $total_pax; ?> Pax)</strong></td><td style="text-align:center;"><?php echo $total_pax; ?></td><td style="text-align:right;">-</td><td style="text-align:right;">Included</td></tr>
                    <tr><td><strong>Safari Vehicle</strong></td><td style="text-align:center;"><?php echo ceil($total_pax/7); ?></td><td style="text-align:right;">-</td><td style="text-align:right;">Included</td></tr>
                <?php endif; ?>
                
                <tr class="total-row"><td colspan="3" style="text-align:right;">GRAND TOTAL (USD)</td><td style="text-align:right;">$<?php echo number_format($grand_total, 2); ?></td></tr>
            </tbody>
        </table>

        <?php if($doc_type === 'quote' && $quote_status === 'pending' && !$is_manual_invoice): ?>
            <?php if(class_exists('CTS_Pricing_Engine')): ?>
            <h3 style="color:#846429; border-bottom:1px solid #ddd; margin-top:40px;">Comparative Rates</h3>
            <table class="comp-table">
                <thead><tr><th>Tier</th><th style="width:20%">Per Person</th><th style="width:20%">Total</th><th style="width:30%">Hotels</th></tr></thead>
                <tbody>
                    <?php 
                    $tiers = get_terms(['taxonomy' => 'accommodation_tier', 'hide_empty' => false]);
                    foreach($tiers as $t):
                        $t_slug = 'hotel_' . str_replace(['-', ' '], '_', strtolower(sanitize_title($t->slug)));
                        $temp_plan = []; $hotel_list = [];
                        if($data['itinerary']) {
                            $day_count = 0;
                            foreach($data['itinerary'] as $d) {
                                $day_count++; if($day_count == $data['days']) continue;
                                $hid = isset($d[$t_slug]) ? (is_array($d[$t_slug]) ? $d[$t_slug][0] : $d[$t_slug]) : 0;
                                if($hid) $hotel_list[] = get_the_title($hid);
                                $temp_plan[] = ['date' => $data['start_date'], 'destination_id' => $d['destination_id'] ?? 0, 'raw' => [$t_slug => $hid, 'activities' => $d['activities'] ?? []]];
                            }
                        }
                        $res = CTS_Pricing_Engine::generate_quote(['nationality' => $data['nationality'], 'adults' => $data['adults'], 'children' => $data['children'], 'vehicle_id' => 0, 'itinerary_daily_plan' => $temp_plan, 'tier_key' => $t_slug, 'tour_id' => $id]);
                        $hotels_str = implode(', ', array_unique($hotel_list));
                        if(strlen($hotels_str) > 40) $hotels_str = substr($hotels_str, 0, 40) . '...';
                        if($res['total'] > 0): ?>
                        <tr><td><?php echo esc_html($t->name); ?></td><td>$<?php echo number_format($res['adult_pps']); ?></td><td style="font-weight:bold;">$<?php echo number_format($res['total']); ?></td><td style="font-size:11px;"><?php echo esc_html($hotels_str); ?></td></tr>
                        <?php endif; endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        <?php endif; ?>

        <?php if(!$is_manual_invoice): ?>
        <h3 style="color:#846429; border-bottom:1px solid #ddd; margin-top:40px;">Detailed Itinerary</h3>
        <?php if($data['itinerary']): foreach($data['itinerary'] as $i => $day): 
            $day_img_id = $day['day_image_id'] ?? 0;
            $day_img = $day_img_id ? wp_get_attachment_image_url($day_img_id, 'medium_large') : '';
            $dest_id = $day['destination_id'] ?? 0;
            $dest_name = $dest_id ? (get_term($dest_id)->name ?? '') : '';
            
            // FIXED: Custom Hotel Display in Itinerary
            $custom_hid = cts_find_custom_hotel($i, $custom_hotels);
            if ($custom_hid) {
                $acc_name = get_the_title($custom_hid);
            } elseif (isset($day[$tier])) {
                $hid = is_array($day[$tier]) ? $day[$tier][0] : $day[$tier];
                $acc_name = get_the_title($hid);
            } else { $acc_name = "Lodge / Camp"; }
            
            if($i == $data['days']) $acc_name = "End of Tour / Drop-off";
            $mp_name = cts_get_meal_name($day['meal_plan'] ?? 'FB');
            
            $act_names = [];
            if(!empty($day['activities'])) { foreach($day['activities'] as $aid) $act_names[] = get_the_title($aid); }
        ?>
        <div class="day-row">
            <div class="day-title">DAY <?php echo $i; ?>: <?php echo esc_html($day['title']); ?></div>
            <?php if($dest_name): ?><div class="day-loc">📍 <?php echo esc_html($dest_name); ?></div><?php endif; ?>
            <?php if($day_img): ?><img src="<?php echo esc_url($day_img); ?>" class="day-img"><?php endif; ?>
            <div class="day-content"><p><?php echo wp_strip_all_tags($day['desc']); ?></p></div>
            <div class="day-meta">
                <span><strong>Accommodation:</strong> <?php echo esc_html($acc_name); ?></span><br>
                <span><strong>Meal Plan:</strong> <?php echo esc_html($mp_name); ?></span>
                <?php if(!empty($act_names)): ?><br><span><strong>Activities:</strong> <?php echo implode(', ', $act_names); ?></span><?php endif; ?>
            </div>
        </div>
        <?php endforeach; endif; ?>
        
        <div class="inc-exc-grid">
            <div class="inc-box inc-col">
                <h4>✓ Included</h4>
                <?php echo wpautop(wp_kses_post($data['inclusions'])); ?>
            </div>
            <div class="inc-box exc-col">
                <h4>✗ Excluded</h4>
                <?php echo wpautop(wp_kses_post($data['exclusions'])); ?>
            </div>
        </div>

        <?php endif; ?>

        <div class="bank-details"><strong style="text-transform:uppercase; font-size:10px; display:block; margin-bottom:5px;">BANK DETAILS</strong><?php echo nl2br(esc_html($bank_details)); ?></div>
        <?php if($cancel_policy): ?><div style="margin-top:20px; font-size:11px; color:#666;"><strong>TERMS & POLICIES</strong><br><?php echo nl2br(esc_html($cancel_policy)); ?></div><?php endif; ?>

    <?php endif; ?>

    <div class="oval-stamp-wrap">
        <svg class="oval-stamp-svg" width="220" height="130" viewBox="0 0 220 130">
            <defs><path id="topCurve" d="M 30,65 A 80,45 0 0,1 190,65" fill="none" /><path id="botCurve" d="M 30,75 A 80,45 0 0,0 190,75" fill="none" /></defs>
            <ellipse cx="110" cy="65" rx="100" ry="60" stroke="<?php echo $brand_color; ?>" stroke-width="3" fill="none" />
            <ellipse cx="110" cy="65" rx="94" ry="54" stroke="<?php echo $brand_color; ?>" stroke-width="1" fill="none" />
            <text width="220" font-family="'Playfair Display', serif" font-weight="bold" font-size="14" fill="<?php echo $brand_color; ?>" letter-spacing="1px"><textPath href="#topCurve" startOffset="50%" text-anchor="middle"><?php echo strtoupper(esc_html($company_name)); ?></textPath></text>
            <text x="110" y="70" font-family="'Lato', sans-serif" font-weight="bold" font-size="16" fill="#d63638" text-anchor="middle"><?php echo date('d M Y'); ?></text>
            <text width="220" font-family="'Lato', sans-serif" font-size="10" fill="<?php echo $brand_color; ?>" letter-spacing="1px"><textPath href="#botCurve" startOffset="50%" text-anchor="middle"><?php echo strtolower(esc_html($opts['email'])); ?></textPath></text>
        </svg>
    </div>
    <div class="footer">Generated by <?php echo esc_html($company_name); ?></div>
</div>
</body>
</html>