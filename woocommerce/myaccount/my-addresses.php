<?php
/**
 * My Addresses (v4 - Simplified Layout)
 *
 * @package AworCoffeeTheme
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$user_id = get_current_user_id();
$custom_addresses = get_user_meta( $user_id, 'shipping_addresses', true );
$custom_addresses = is_array( $custom_addresses ) ? $custom_addresses : [];
$default_address_id = get_user_meta( $user_id, '_default_shipping_address_id', true );
$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : '';
$address_id = isset( $_GET['address_id'] ) ? sanitize_key( $_GET['address_id'] ) : '';

if ( $action === 'add' || ( $action === 'edit' && array_key_exists( $address_id, $custom_addresses ) ) ) {
    wc_get_template( 'myaccount/form-add-edit-address.php', [ 'address_id' => $address_id, 'address' => $action === 'edit' ? $custom_addresses[$address_id] : [] ] );
} else {
    ?>
    <div class="awor-address-book">
        <div class="address-book-header">
            <h3>Buku Alamat</h3>
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'my-addresses', '?action=add' ) ); ?>" class="button btn--primary">Tambah Alamat Baru</a>
        </div>
        <p>Centang beberapa alamat untuk dihapus, atau langsung jadikan alamat sebagai alamat utama.</p>
        
        <form method="post" id="address-management-form">
            <div class="address-list">
                <?php if ( empty( $custom_addresses ) ) : ?>
                    <div class="woocommerce-info" style="grid-column: 1 / -1;">
                        Anda belum menambahkan alamat pengiriman.
                    </div>
                <?php else : ?>
                    <?php foreach ( $custom_addresses as $id => $address ) : 
                        $is_default = ( $id === $default_address_id );
                    ?>
                        <div class="address-card <?php if ( $is_default ) echo 'is-default'; ?>">
                            <div class="address-card-main-content">
                                <div class="address-selector">
                                    <input type="checkbox" name="selected_addresses[]" value="<?php echo esc_attr( $id ); ?>" id="delete_<?php echo esc_attr( $id ); ?>" class="address-bulk-checkbox" aria-label="Pilih untuk hapus">
                                </div>
                                <div class="address-details">
                                    <address>
                                        <?php echo WC()->countries->get_formatted_address( $address ); ?>
                                    </address>
                                </div>
                            </div>

                            <?php if ( $is_default ) : ?>
                                <span class="default-badge">Alamat Utama</span>
                            <?php else: ?>
                                <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( ['action' => 'set_default', 'address_id' => $id], wc_get_endpoint_url('my-addresses') ), 'awor_set_default_nonce' ) ); ?>" class="default-badge-action">Jadikan Utama</a>
                            <?php endif; ?>
                            
                            <div class="address-actions">
                                <a href="<?php echo esc_url( wc_get_endpoint_url( 'my-addresses', '?action=edit&address_id=' . $id ) ); ?>" class="button edit">Ubah</a>
                                <a href="#" class="button delete" onclick="event.preventDefault(); document.getElementById('delete_form_<?php echo esc_attr($id); ?>').submit();">Hapus</a>
                            </div>
                        </div>
                        
                        <form id="delete_form_<?php echo esc_attr($id); ?>" method="post" style="display:none;">
                            <?php wp_nonce_field( 'awor_save_address_nonce' ); ?>
                            <input type="hidden" name="action" value="awor_save_address">
                            <input type="hidden" name="address_id" value="<?php echo esc_attr( $id ); ?>">
                            <input type="hidden" name="delete_address" value="1">
                        </form>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ( ! empty( $custom_addresses ) ) : ?>
                <div class="address-bulk-actions">
                    <?php wp_nonce_field( 'awor_bulk_delete_nonce' ); ?>
                    <button type="submit" name="bulk_delete_action" value="1" class="button delete" onclick="return confirm('Anda yakin ingin menghapus alamat yang dipilih?');">Hapus yang Dipilih</button>
                </div>
            <?php endif; ?>
        </form>

        <hr>
        
        <h3>Alamat Penagihan (Billing)</h3>
        <p>Alamat ini akan digunakan untuk keperluan penagihan.</p>
        <div class="default-addresses">
             <div class="woocommerce-Address">
                <header class="woocommerce-Address-title title">
                    <a href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', 'billing' ) ); ?>" class="edit"><?php esc_html_e( 'Edit', 'woocommerce' ); ?></a>
                </header>
                <address>
                    <?php
                    $customer = new WC_Customer( get_current_user_id() );
                    $billing_address = $customer->get_billing();
                    if ( empty( array_filter( $billing_address ) ) ) {
                        echo 'Anda belum mengatur alamat penagihan.';
                    } else {
                        echo WC()->countries->get_formatted_address( $billing_address );
                    }
                    ?>
                </address>
            </div>
        </div>
    </div>
    <?php
}
?>