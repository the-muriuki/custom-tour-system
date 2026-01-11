<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class CTS_Destination_Importer {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_importer_menu' ] );
    }

    public function add_importer_menu() {
        // Add as a submenu under the "Destinations" menu
        // Note: 'edit-tags.php?taxonomy=destination' is the parent slug for custom taxonomies
        add_submenu_page(
            'edit-tags.php?taxonomy=destination&post_type=tours', 
            'Import Destinations', 
            'Import CSV', 
            'manage_options', 
            'cts-dest-import', 
            [ $this, 'render_page' ]
        );
    }

    public function render_page() {
        if ( isset($_POST['cts_import_dests']) && check_admin_referer('cts_dest_nonce') ) {
            $this->process_csv();
        }
        ?>
        <div class="wrap">
            <h1><span class="dashicons dashicons-location"></span> Import Destinations & Park Fees</h1>
            
            <div class="card" style="max-width: 800px; padding: 25px; margin-top: 20px;">
                <p>Upload a CSV file to bulk create Destinations and set their seasonal Park Fees instantly.</p>
                
                <div style="background:#f0f6fc; padding:15px; border-left:4px solid #72aee6; margin-bottom:25px;">
                    <h3 style="margin-top:0;">CSV Column Order (Strict)</h3>
                    <p style="font-size:12px; margin-bottom:10px;">Leave date fields empty if not applicable.</p>
                    <ol style="margin-left:20px; font-family:monospace; color:#444;">
                        <li><strong>Name</strong> (e.g., Masai Mara)</li>
                        <li><strong>Description</strong> (e.g., Famous for wildebeest...)</li>
                        <li><strong>High Season Start</strong> (YYYY-MM-DD)</li>
                        <li><strong>High Season End</strong> (YYYY-MM-DD)</li>
                        <li><strong>High Rate Adult</strong> (USD)</li>
                        <li><strong>High Rate Child</strong> (USD)</li>
                        <li><strong>Mid Season Start</strong> (YYYY-MM-DD)</li>
                        <li><strong>Mid Season End</strong> (YYYY-MM-DD)</li>
                        <li><strong>Mid Rate Adult</strong> (USD)</li>
                        <li><strong>Mid Rate Child</strong> (USD)</li>
                        <li><strong>Low Rate Adult</strong> (USD)</li>
                        <li><strong>Low Rate Child</strong> (USD)</li>
                        <li><strong>Citizen Adult</strong> (KES)</li>
                        <li><strong>Citizen Child</strong> (KES)</li>
                    </ol>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <?php wp_nonce_field('cts_dest_nonce'); ?>
                    <input type="file" name="csv_file" accept=".csv" required style="margin-bottom: 20px; border:1px solid #ddd; padding:10px; width:100%;">
                    <br>
                    <input type="submit" name="cts_import_dests" class="button button-primary" value="Run Importer">
                </form>
            </div>
        </div>
        <?php
    }

    private function process_csv() {
        if ( empty($_FILES['csv_file']['tmp_name']) ) return;

        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        if ( $handle === false ) return;

        $row = 0;
        $created = 0;
        $updated = 0;

        while ( ($data = fgetcsv($handle, 10000, ",")) !== FALSE ) {
            $row++;
            if ( $row === 1 ) continue; // Skip Header

            // 1. Map Data
            $name = sanitize_text_field( $data[0] ?? '' );
            $desc = wp_kses_post( $data[1] ?? '' );
            
            // High Season
            $h_start = sanitize_text_field( $data[2] ?? '' );
            $h_end   = sanitize_text_field( $data[3] ?? '' );
            $h_adult = floatval( $data[4] ?? 0 );
            $h_child = floatval( $data[5] ?? 0 );

            // Mid Season
            $m_start = sanitize_text_field( $data[6] ?? '' );
            $m_end   = sanitize_text_field( $data[7] ?? '' );
            $m_adult = floatval( $data[8] ?? 0 );
            $m_child = floatval( $data[9] ?? 0 );

            // Low Season (Rates Only)
            $l_adult = floatval( $data[10] ?? 0 );
            $l_child = floatval( $data[11] ?? 0 );

            // Citizen (KES)
            $c_adult = floatval( $data[12] ?? 0 );
            $c_child = floatval( $data[13] ?? 0 );

            if ( empty($name) ) continue;

            // 2. Check if Term Exists
            $term = get_term_by( 'name', $name, 'destination' );
            $term_id = 0;

            if ( $term ) {
                // Update Existing
                $term_id = $term->term_id;
                wp_update_term( $term_id, 'destination', [ 'description' => $desc ] );
                $updated++;
            } else {
                // Create New
                $new_term = wp_insert_term( $name, 'destination', [ 'description' => $desc ] );
                if ( !is_wp_error($new_term) ) {
                    $term_id = $new_term['term_id'];
                    $created++;
                }
            }

            // 3. Update Meta (The Park Fees)
            if ( $term_id ) {
                update_term_meta( $term_id, 'park_high_start', $h_start );
                update_term_meta( $term_id, 'park_high_end',   $h_end );
                update_term_meta( $term_id, 'pf_high_adult',   $h_adult );
                update_term_meta( $term_id, 'pf_high_child',   $h_child );

                update_term_meta( $term_id, 'park_mid_start',  $m_start );
                update_term_meta( $term_id, 'park_mid_end',    $m_end );
                update_term_meta( $term_id, 'pf_mid_adult',    $m_adult );
                update_term_meta( $term_id, 'pf_mid_child',    $m_child );

                update_term_meta( $term_id, 'pf_low_adult',    $l_adult );
                update_term_meta( $term_id, 'pf_low_child',    $l_child );

                update_term_meta( $term_id, 'pf_cit_adult',    $c_adult );
                update_term_meta( $term_id, 'pf_cit_child',    $c_child );
            }
        }
        fclose($handle);

        echo '<div class="notice notice-success is-dismissible"><p>Import Complete! <strong>' . $created . '</strong> New Destinations, <strong>' . $updated . '</strong> Updated.</p></div>';
    }
}

new CTS_Destination_Importer();