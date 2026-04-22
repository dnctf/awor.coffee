<?php
/**
 * Form Add/Edit Address (v2 with Billing Address option)
 *
 * @package AworCoffeeTheme
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$form_title = $address_id ? 'Ubah Alamat' : 'Tambah Alamat Baru';
?>

<form method="post">
    <h3><?php echo esc_html( $form_title ); ?></h3>
    <div class="woocommerce-address-fields">
        <div class="woocommerce-address-fields__field-wrapper">
            <?php
            $countries = WC()->countries;
            // Kita akan menampilkan field pengiriman (shipping)
            $address_fields = $countries->get_address_fields( $countries->get_base_country(), 'shipping_' );
            
            foreach ( $address_fields as $key => $field ) {
                $field['return'] = true;
                $field_key = str_replace( 'shipping_', '', $key );
                // Isi value dari data alamat yang ada jika sedang mode edit
                $field['value'] = isset( $address[ $field_key ] ) ? $address[ $field_key ] : '';
                echo woocommerce_form_field( $key, $field );
            }
            ?>
        </div>
        
        <p class="form-row form-row-wide">
            <label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
                <input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="ship_to_different_address_false" id="ship_to_different_address_false" value="1" checked="checked">
                <span>Gunakan alamat yang sama untuk penagihan?</span>
            </label>
        </p>

        <p>
            <?php wp_nonce_field( 'awor_save_address_nonce' ); ?>
            <input type="hidden" name="action" value="awor_save_address">
            <?php if ( $address_id ) : ?>
                <input type="hidden" name="address_id" value="<?php echo esc_attr( $address_id ); ?>">
            <?php endif; ?>
            <button type="submit" class="button" name="save_address" value="<?php echo esc_attr( $form_title ); ?>">Simpan Alamat</button>
            <a href="<?php echo esc_url( wc_get_endpoint_url( 'my-addresses' ) ); ?>" class="button" style="margin-left: 10px;">Batal</a>
        </p>
    </div>
</form>