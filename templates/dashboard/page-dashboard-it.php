<?php
/**
 * Template Name: Dashboard IT Support
 * Deskripsi: Panel khusus IT Support Awor Coffee (Pengganti WP-Admin) + User Management Logistik.
 */

if ( ! is_user_logged_in() ) { wp_redirect( wp_login_url( get_permalink() ) ); exit; }

$user = wp_get_current_user();
if ( ! in_array( 'it_support', (array) $user->roles ) && ! current_user_can( 'administrator' ) ) {
    wp_die('Akses ditolak. Halaman khusus IT Support & System Administrator.');
}

$tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'overview';
$action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list';
$message = '';

// Alert Helper
function it_alert($type, $msg) {
    $icon = $type === 'success' ? 'check-circle' : 'exclamation-triangle';
    return "<div class='it-alert it-alert-{$type}'><i class='fas fa-{$icon}'></i> {$msg}</div>";
}

// ─── ACTION HANDLERS ──────────────────────────────────────────

// 1. Simpan Custom Code
if ( isset($_POST['save_custom_code']) && wp_verify_nonce($_POST['it_nonce']??'', 'it_save_code') ) {
    set_theme_mod('awor_custom_js_head', $_POST['custom_js_head']);
    set_theme_mod('awor_custom_js_body', $_POST['custom_js_body']);
    
    $custom_css = wp_strip_all_tags($_POST['custom_css']);
    wp_update_custom_css_post( $custom_css );
    
    $message = it_alert('success', 'Custom Script & CSS berhasil disuntikkan ke server.');
}

// 2. Clear Error Log / Debug Log
if ( isset($_POST['clear_debug_log']) && wp_verify_nonce($_POST['it_nonce']??'', 'it_clear_log') ) {
    $log_file = WP_CONTENT_DIR . '/debug.log';
    if ( file_exists($log_file) ) {
        file_put_contents($log_file, "--- Log Cleared by IT Support on " . current_time('mysql') . " ---\n");
        $message = it_alert('success', 'File debug.log berhasil dibersihkan.');
    }
}

// 3. Hapus Spam (Komentar/Review)
if ( isset($_POST['clear_spam']) && wp_verify_nonce($_POST['it_nonce']??'', 'it_clear_spam') ) {
    global $wpdb;
    $wpdb->query("DELETE FROM $wpdb->comments WHERE comment_approved = 'spam'");
    $message = it_alert('success', 'Semua komentar spam berhasil dihapus permanen.');
}

// 4. USER MANAGEMENT (CRUD)
if ( isset($_POST['submit_user']) && wp_verify_nonce($_POST['it_user_nonce']??'', 'it_save_user') ) {
    require_once(ABSPATH.'wp-admin/includes/user.php');
    
    $edit_user_id = isset($_POST['edit_user_id']) ? intval($_POST['edit_user_id']) : 0;
    
    // Data Karyawan Khusus
    $employee_id  = sanitize_text_field($_POST['employee_id']);
    $full_name    = sanitize_text_field($_POST['full_name']);
    $phone        = sanitize_text_field($_POST['phone']);
    $outlet_id    = intval($_POST['assigned_outlet']);
    
    // Default Username = Nomor Karyawan (jika diisi)
    $username     = !empty($employee_id) ? $employee_id : sanitize_user($_POST['user_login']);
    if ($edit_user_id > 0) { $username = sanitize_user($_POST['user_login']); /* Username statis jika edit */ }
    
    $email        = sanitize_email($_POST['user_email']);
    $password     = $_POST['user_pass'];
    $role         = sanitize_text_field($_POST['user_role']);

    if ( $edit_user_id > 0 ) {
        // UPDATE USER
        $userdata = [ 'ID' => $edit_user_id, 'user_email' => $email, 'first_name' => $full_name, 'display_name' => $full_name ];
        if ( !empty($password) ) { $userdata['user_pass'] = $password; }
        
        $updated_id = wp_update_user( $userdata );
        if ( !is_wp_error($updated_id) ) {
            $u = new WP_User($edit_user_id);
            $u->set_role($role);
            
            // Update Custom Meta Karyawan
            update_user_meta($edit_user_id, 'awor_employee_id', $employee_id);
            update_user_meta($edit_user_id, 'awor_phone', $phone);
            update_user_meta($edit_user_id, 'awor_assigned_outlet', $outlet_id);
            
            $message = it_alert('success', "Data pengguna <strong>$username</strong> berhasil diperbarui.");
            $action = 'list';
        } else {
            $message = it_alert('danger', $updated_id->get_error_message());
        }
    } else {
        // CREATE NEW USER
        if ( empty($username) || empty($email) ) {
            $message = it_alert('danger', 'Username/Nomor Karyawan dan Email wajib diisi.');
        } else {
            // Jika password kosong, jadikan Nomor Karyawan sbg password default
            if (empty($password)) { $password = $username; }
            
            $new_user_id = wp_create_user( $username, $password, $email );
            if ( !is_wp_error($new_user_id) ) {
                $u = new WP_User($new_user_id);
                $u->set_role($role);
                
                wp_update_user(['ID' => $new_user_id, 'first_name' => $full_name, 'display_name' => $full_name]);
                update_user_meta($new_user_id, 'awor_employee_id', $employee_id);
                update_user_meta($new_user_id, 'awor_phone', $phone);
                update_user_meta($new_user_id, 'awor_assigned_outlet', $outlet_id);
                
                $message = it_alert('success', "Pengguna baru <strong>$username</strong> berhasil ditambahkan. Password default diset ke: $password");
                $action = 'list';
            } else {
                $message = it_alert('danger', $new_user_id->get_error_message());
            }
        }
    }
}

// RESET PASSWORD
if ( isset($_GET['reset_pass']) && wp_verify_nonce($_GET['_wpnonce']??'', 'reset_pass_'.intval($_GET['reset_pass'])) ) {
    $u_id = intval($_GET['reset_pass']);
    if ($u_id !== get_current_user_id()) {
        $u_info = get_userdata($u_id);
        $emp_id = get_user_meta($u_id, 'awor_employee_id', true);
        $new_pass = !empty($emp_id) ? $emp_id : $u_info->user_login; // Fallback ke username jika no karyawan kosong
        
        wp_set_password($new_pass, $u_id);
        $message = it_alert('success', "Password untuk <strong>{$u_info->user_login}</strong> berhasil direset kembali ke default: <strong>{$new_pass}</strong>");
    }
}

// DELETE USER
if ( isset($_GET['del_user']) && wp_verify_nonce($_GET['_wpnonce']??'', 'del_user_'.intval($_GET['del_user'])) ) {
    require_once(ABSPATH.'wp-admin/includes/user.php');
    $del_id = intval($_GET['del_user']);
    if ( $del_id === get_current_user_id() ) {
        $message = it_alert('danger', 'Error: Anda tidak dapat menghapus akun Anda sendiri!');
    } else {
        wp_delete_user($del_id);
        $message = it_alert('success', 'Pengguna berhasil dihapus permanen.');
    }
}

// ─── DATA RETRIEVAL ──────────────────────────────────────────

// Server & WP Info
$server_info = [
    'PHP Version' => phpversion(),
    'WP Version'  => get_bloginfo('version'),
    'Memory Limit'=> ini_get('memory_limit'),
    'Max Upload'  => ini_get('upload_max_filesize'),
    'Server OS'   => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
];

// Read Debug Log
$debug_content = 'File debug.log tidak ditemukan atau kosong. Pastikan WP_DEBUG_LOG bernilai true di wp-config.php.';
$log_file = WP_CONTENT_DIR . '/debug.log';
if ( file_exists($log_file) && filesize($log_file) > 0 ) {
    $lines = file($log_file);
    if(is_array($lines)) {
        $lines = array_slice($lines, -50);
        $debug_content = implode("", $lines);
    }
}

get_header();
?>

<style>
/* CSS KHUSUS DASHBOARD IT (Dark/Tech Theme) */
.it-root { display:flex; min-height:100vh; background:#0f172a; font-family:'JetBrains Mono', 'Consolas', monospace; color:#cbd5e1; }
.it-sidebar { width:260px; background:#020617; border-right:1px solid #1e293b; padding:20px 0; display:flex; flex-direction:column; }
.it-brand { padding:0 20px 20px; border-bottom:1px solid #1e293b; margin-bottom:15px; }
.it-brand h2 { color:#38bdf8; font-size:1.1rem; font-weight:800; margin:0; letter-spacing:1px; }
.it-brand span { font-size:0.7rem; color:#64748b; }
.it-nav { list-style:none; padding:0; margin:0; }
.it-nav li a { display:flex; align-items:center; gap:12px; padding:12px 20px; color:#94a3b8; text-decoration:none; font-size:0.85rem; transition:0.2s; border-left:3px solid transparent; }
.it-nav li a:hover, .it-nav li a.active { background:#0f172a; color:#38bdf8; border-left-color:#38bdf8; }
.it-main { flex:1; display:flex; flex-direction:column; }
.it-header { background:#1e293b; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #334155; }
.it-header-title { margin:0; font-size:1.2rem; color:#f8fafc; }
.it-content { padding:30px; flex:1; overflow-y:auto; }
.it-card { background:#1e293b; border:1px solid #334155; border-radius:8px; padding:20px; margin-bottom:20px; box-shadow:0 4px 6px -1px rgba(0,0,0,0.1); }
.it-card h3 { color:#f1f5f9; font-size:1rem; margin-top:0; margin-bottom:15px; border-bottom:1px solid #334155; padding-bottom:10px; display:flex; align-items:center; gap:10px; }
.it-stat-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:15px; margin-bottom:20px; }
.it-stat-box { background:#0f172a; border:1px solid #334155; padding:15px; border-radius:6px; text-align:center; }
.it-stat-box .num { font-size:1.8rem; color:#38bdf8; font-weight:700; }
.it-stat-box .lbl { font-size:0.7rem; color:#64748b; text-transform:uppercase; margin-top:5px; }
.it-code-editor { width:100%; background:#020617; color:#10b981; font-family:monospace; padding:15px; border:1px solid #334155; border-radius:6px; font-size:0.85rem; line-height:1.5; resize:vertical; }
.it-code-editor:focus { outline:none; border-color:#38bdf8; }
.it-btn { background:#38bdf8; color:#0f172a; border:none; padding:8px 16px; border-radius:4px; font-weight:700; cursor:pointer; font-family:inherit; transition:0.2s; text-decoration:none; display:inline-flex; align-items:center; gap:6px;}
.it-btn:hover { background:#0ea5e9; color:#fff; }
.it-btn-danger { background:#ef4444; color:#fff; }
.it-btn-danger:hover { background:#dc2626; }
.it-btn-warning { background:#f59e0b; color:#0f172a; }
.it-btn-warning:hover { background:#d97706; color:#fff;}
.it-btn-success { background:#10b981; color:#0f172a; }
.it-btn-success:hover { background:#059669; color:#fff;}
.it-btn-outline { background:transparent; color:#38bdf8; border:1px solid #38bdf8; }
.it-btn-outline:hover { background:#38bdf8; color:#0f172a; }
.it-table { width:100%; border-collapse:collapse; font-size:0.85rem; }
.it-table th, .it-table td { padding:12px 10px; border-bottom:1px solid #334155; text-align:left; }
.it-table th { color:#94a3b8; font-weight:600; text-transform:uppercase; font-size:0.75rem; background:#0f172a; }
.it-table td { color:#cbd5e1; }
.it-alert { padding:12px 15px; border-radius:6px; margin-bottom:20px; font-size:0.85rem; display:flex; align-items:center; gap:10px; font-weight:600; }
.it-alert-success { background:rgba(16,185,129,0.1); border:1px solid #10b981; color:#34d399; }
.it-alert-danger { background:rgba(239,68,68,0.1); border:1px solid #ef4444; color:#f87171; }
.it-alert-warning { background:rgba(245,158,11,0.1); border:1px solid #f59e0b; color:#fbbf24; }
.terminal-window { background:#000; color:#0f0; padding:15px; border-radius:6px; font-size:0.8rem; height:300px; overflow-y:auto; border:1px solid #333; line-height:1.4; }
.terminal-window::-webkit-scrollbar { width: 8px; }
.terminal-window::-webkit-scrollbar-thumb { background: #333; border-radius:4px; }
.it-form-group { margin-bottom:15px; }
.it-form-group label { display:block; margin-bottom:5px; color:#94a3b8; font-size:0.85rem; }
.it-form-control { width:100%; background:#0f172a; border:1px solid #334155; color:#f1f5f9; padding:10px; border-radius:4px; font-family:inherit; }
.it-form-control:focus { border-color:#38bdf8; outline:none; }
.it-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
</style>

<div class="it-root">
    
    <aside class="it-sidebar">
        <div class="it-brand">
            <h2><i class="fas fa-terminal"></i> IT_C0RE</h2>
            <span>Awor System Admin</span>
        </div>
        <ul class="it-nav">
            <li><a href="?tab=overview" class="<?php echo $tab==='overview'?'active':''; ?>"><i class="fas fa-server"></i> System Overview</a></li>
            <li><a href="?tab=users" class="<?php echo $tab==='users'?'active':''; ?>"><i class="fas fa-users-cog"></i> User Management</a></li>
            <li><a href="?tab=code" class="<?php echo $tab==='code'?'active':''; ?>"><i class="fas fa-code"></i> Custom Scripts</a></li>
            <li><a href="?tab=logs" class="<?php echo $tab==='logs'?'active':''; ?>"><i class="fas fa-bug"></i> Error Logs (Debug)</a></li>
            <li><a href="?tab=security" class="<?php echo $tab==='security'?'active':''; ?>"><i class="fas fa-shield-alt"></i> Security & Auth</a></li>
            <li><a href="?tab=files" class="<?php echo $tab==='files'?'active':''; ?>"><i class="fas fa-folder-open"></i> File Explorer</a></li>
        </ul>
        <div style="margin-top:auto; padding:20px;">
            <a href="<?php echo wp_logout_url(home_url()); ?>" class="it-btn it-btn-danger" style="width:100%; justify-content:center;"><i class="fas fa-power-off"></i> LOGOUT</a>
        </div>
    </aside>

    <div class="it-main">
        <header class="it-header">
            <h1 class="it-header-title"><?php echo strtoupper($tab); ?>_MODULE</h1>
            <span style="font-size:0.8rem; color:#64748b;"><i class="fas fa-user-circle"></i> Active Session: <strong style="color:#38bdf8;"><?php echo esc_html($user->user_login); ?></strong></span>
        </header>

        <div class="it-content">
            <?php echo $message; ?>

            <?php if ( $tab === 'overview' ) : ?>
                <div class="it-stat-grid">
                    <div class="it-stat-box"><div class="num"><?php echo $server_info['PHP Version']; ?></div><div class="lbl">PHP Version</div></div>
                    <div class="it-stat-box"><div class="num"><?php echo $server_info['WP Version']; ?></div><div class="lbl">WP Core</div></div>
                    <div class="it-stat-box"><div class="num"><?php echo $server_info['Memory Limit']; ?></div><div class="lbl">Memory Limit</div></div>
                    <div class="it-stat-box"><div class="num"><?php echo count(get_option('active_plugins')); ?></div><div class="lbl">Active Plugins</div></div>
                </div>

                <div class="it-card">
                    <h3><i class="fas fa-microchip"></i> Server Environment Data</h3>
                    <table class="it-table">
                        <?php foreach($server_info as $key => $val): ?>
                        <tr><th width="200"><?php echo $key; ?></th><td><?php echo $val; ?></td></tr>
                        <?php endforeach; ?>
                        <tr><th>Database Name</th><td><?php echo DB_NAME; ?></td></tr>
                        <tr><th>Debug Display (Frontend)</th><td><?php echo WP_DEBUG_DISPLAY ? '<span style="color:#ef4444;">SHOWN (Bahaya)</span>' : '<span style="color:#10b981;">HIDDEN (Aman)</span>'; ?></td></tr>
                    </table>
                </div>

            <?php elseif ( $tab === 'users' ) : ?>
                <?php if ( $action === 'list' ) : ?>
                    <div class="it-card">
                        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #334155; padding-bottom:15px; margin-bottom:15px;">
                            <h3 style="border:none; margin:0; padding:0;"><i class="fas fa-users"></i> User & Staff Access Control</h3>
                            <a href="?tab=users&action=add" class="it-btn"><i class="fas fa-user-plus"></i> ADD NEW USER / STAFF</a>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="it-table">
                                <thead><tr><th>ID</th><th>Nama Lengkap</th><th>User / No. Karyawan</th><th>Role</th><th>Outlet Ditugaskan</th><th style="text-align:right;">Action</th></tr></thead>
                                <tbody>
                                    <?php
                                    $users = get_users(['orderby' => 'registered', 'order' => 'DESC']);
                                    foreach($users as $u):
                                        $uroles = implode(', ', $u->roles);
                                        $is_admin_row = in_array('administrator', $u->roles);
                                        
                                        // Custom Data Staff
                                        $emp_id = get_user_meta($u->ID, 'awor_employee_id', true);
                                        $phone  = get_user_meta($u->ID, 'awor_phone', true);
                                        $oid    = get_user_meta($u->ID, 'awor_assigned_outlet', true);
                                        $oname  = $oid ? get_the_title($oid) : '—';
                                        
                                        // WA Link Formatting
                                        $wa_link = '#';
                                        if (!empty($phone)) {
                                            $wa_phone = preg_replace('/^0/', '62', $phone);
                                            $wa_phone = preg_replace('/\D/', '', $wa_phone);
                                            $wa_text = rawurlencode("Halo {$u->first_name},\nBerikut adalah akses Portal Awor Coffee Anda:\n\nLink: " . wp_login_url() . "\nUsername: {$u->user_login}\nPassword: [Nomor Karyawan Anda]\n\nHarap simpan data ini baik-baik.");
                                            $wa_link = "https://wa.me/{$wa_phone}?text={$wa_text}";
                                        }
                                    ?>
                                    <tr>
                                        <td>#<?php echo $u->ID; ?></td>
                                        <td><?php echo esc_html($u->first_name ?: $u->display_name); ?></td>
                                        <td>
                                            <strong style="color:<?php echo $is_admin_row ? '#ef4444' : '#38bdf8'; ?>;"><?php echo esc_html($u->user_login); ?></strong>
                                            <?php if($emp_id && $emp_id !== $u->user_login): ?><br><span style="font-size:0.7rem;color:#94a3b8;">ID: <?php echo $emp_id; ?></span><?php endif; ?>
                                        </td>
                                        <td><span style="background:#0f172a; padding:3px 8px; border-radius:4px; font-size:0.75rem; border:1px solid #334155;"><?php echo str_replace('_', ' ', strtoupper($uroles)); ?></span></td>
                                        <td><?php echo esc_html($oname); ?></td>
                                        <td style="text-align:right;">
                                            <?php if(!empty($phone)): ?>
                                                <a href="<?php echo $wa_link; ?>" target="_blank" class="it-btn it-btn-success" style="padding:4px 8px; font-size:0.75rem;" title="Kirim Akses ke WA"><i class="fab fa-whatsapp"></i> WA</a>
                                            <?php endif; ?>
                                            
                                            <?php if( $u->ID !== get_current_user_id() && !$is_admin_row ): ?>
                                                <a href="?tab=users&reset_pass=<?php echo $u->ID; ?>&_wpnonce=<?php echo wp_create_nonce('reset_pass_'.$u->ID); ?>" class="it-btn it-btn-warning" style="padding:4px 8px; font-size:0.75rem;" onclick="return confirm('Reset password kembali ke default (Nomor Karyawan / Username)?');" title="Reset Password"><i class="fas fa-key"></i></a>
                                            <?php endif; ?>
                                            
                                            <a href="?tab=users&action=edit&user_id=<?php echo $u->ID; ?>" class="it-btn it-btn-outline" style="padding:4px 8px; font-size:0.75rem;" title="Edit"><i class="fas fa-edit"></i></a>
                                            
                                            <?php if( $u->ID !== get_current_user_id() ): ?>
                                                <a href="?tab=users&del_user=<?php echo $u->ID; ?>&_wpnonce=<?php echo wp_create_nonce('del_user_'.$u->ID); ?>" class="it-btn it-btn-danger" style="padding:4px 8px; font-size:0.75rem;" onclick="return confirm('Hapus User ini PERMANEN?');" title="Hapus"><i class="fas fa-trash"></i></a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ( $action === 'add' || $action === 'edit' ) : 
                    $edit_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
                    $u_login = ''; $u_email = ''; $u_role = 'manager_outlet';
                    $u_full = ''; $u_phone = ''; $u_emp = ''; $u_oid = 0;
                    
                    if ( $edit_id > 0 ) {
                        $edit_obj = get_userdata($edit_id);
                        if($edit_obj) {
                            $u_login = $edit_obj->user_login;
                            $u_email = $edit_obj->user_email;
                            $u_role  = $edit_obj->roles[0] ?? 'manager_outlet';
                            $u_full  = $edit_obj->first_name ?: $edit_obj->display_name;
                            $u_emp   = get_user_meta($edit_id, 'awor_employee_id', true);
                            $u_phone = get_user_meta($edit_id, 'awor_phone', true);
                            $u_oid   = get_user_meta($edit_id, 'awor_assigned_outlet', true);
                        }
                    }
                    
                    $available_roles = [
                        'manager_outlet'  => 'Store Manager (Outlet)',
                        'barista'         => 'Barista / Frontline',
                        'staff_gudang'    => 'Staff Gudang / Supply',
                        'operasional_manager' => 'Operasional Manager',
                        'finance_awor'    => 'Finance / Keuangan',
                        'hrd'             => 'HRD / Rekrutmen',
                        'it_support'      => 'IT Support (System Admin)',
                        'administrator'   => 'Administrator (Full Access)'
                    ];
                ?>
                    <div class="it-card" style="max-width: 800px;">
                        <h3><i class="fas <?php echo $edit_id ? 'fa-user-edit' : 'fa-user-plus'; ?>"></i> <?php echo $edit_id ? 'Edit Staff Configuration' : 'Pendaftaran Staff / Manager Baru'; ?></h3>
                        <form method="post">
                            <?php wp_nonce_field('it_save_user', 'it_user_nonce'); ?>
                            <?php if($edit_id): ?><input type="hidden" name="edit_user_id" value="<?php echo $edit_id; ?>"><?php endif; ?>
                            
                            <div class="it-form-row">
                                <div class="it-form-group">
                                    <label>Nama Lengkap Staff *</label>
                                    <input type="text" name="full_name" class="it-form-control" value="<?php echo esc_attr($u_full); ?>" required>
                                </div>
                                <div class="it-form-group">
                                    <label>Nomor HP / WhatsApp *</label>
                                    <input type="text" name="phone" class="it-form-control" value="<?php echo esc_attr($u_phone); ?>" placeholder="08xxxx" required>
                                </div>
                            </div>
                            
                            <div class="it-form-row">
                                <div class="it-form-group">
                                    <label>Nomor Karyawan / ID Staff *</label>
                                    <input type="text" name="employee_id" class="it-form-control" value="<?php echo esc_attr($u_emp); ?>" placeholder="Contoh: AWOR-001" required>
                                    <?php if(!$edit_id): ?><p style="font-size:0.75rem; color:#64748b; margin-top:5px;">Ini akan otomatis dijadikan Username.</p><?php endif; ?>
                                </div>
                                <div class="it-form-group">
                                    <label>Email Address *</label>
                                    <input type="email" name="user_email" class="it-form-control" value="<?php echo esc_attr($u_email); ?>" required>
                                </div>
                            </div>
                            
                            <?php if($edit_id): ?>
                            <div class="it-form-group">
                                <label>Username (Statis)</label>
                                <input type="text" name="user_login" class="it-form-control" value="<?php echo esc_attr($u_login); ?>" readonly style="opacity:0.6;">
                            </div>
                            <?php else: ?>
                                <input type="hidden" name="user_login" value="">
                            <?php endif; ?>
                            
                            <div class="it-form-row">
                                <div class="it-form-group">
                                    <label>Assign Role (Jabatan) *</label>
                                    <select name="user_role" class="it-form-control">
                                        <?php foreach($available_roles as $r_key => $r_name): ?>
                                            <option value="<?php echo esc_attr($r_key); ?>" <?php selected($u_role, $r_key); ?>><?php echo esc_html($r_name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="it-form-group">
                                    <label>Lokasi Outlet (Penting untuk Request Supply)</label>
                                    <select name="assigned_outlet" class="it-form-control">
                                        <option value="0">-- Kantor Pusat / Gudang --</option>
                                        <?php 
                                        $outlets = get_posts(['post_type'=>'outlet', 'posts_per_page'=>-1]);
                                        foreach($outlets as $o): ?>
                                            <option value="<?php echo $o->ID; ?>" <?php selected($u_oid, $o->ID); ?>><?php echo esc_html($o->post_title); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="it-form-group" style="background:#020617; padding:15px; border-radius:6px; border:1px dashed #334155; margin-top:10px;">
                                <label>Password Override <?php echo $edit_id ? '<span style="color:#f59e0b;">(Kosongkan jika tidak ingin mengubah password)</span>' : ''; ?></label>
                                <input type="password" name="user_pass" class="it-form-control" placeholder="Isi untuk menimpa password default...">
                                <?php if(!$edit_id): ?>
                                <p style="font-size:0.75rem; color:#10b981; margin-top:5px; margin-bottom:0;"><i class="fas fa-info-circle"></i> Jika dikosongkan, password otomatis menggunakan <strong>Nomor Karyawan</strong>.</p>
                                <?php endif; ?>
                            </div>
                            
                            <div style="margin-top:25px; display:flex; gap:10px;">
                                <button type="submit" name="submit_user" class="it-btn"><i class="fas fa-save"></i> <?php echo $edit_id ? 'UPDATE STAFF' : 'DAFTARKAN STAFF'; ?></button>
                                <a href="?tab=users" class="it-btn it-btn-outline">CANCEL</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

            <?php elseif ( $tab === 'code' ) : ?>
                <div class="it-card">
                    <h3><i class="fas fa-laptop-code"></i> Inject Custom Scripts & CSS</h3>
                    <form method="post">
                        <?php wp_nonce_field('it_save_code', 'it_nonce'); ?>
                        
                        <label style="display:block; margin-bottom:8px; color:#94a3b8; font-size:0.85rem;">Global CSS (Overrides Theme Styles)</label>
                        <textarea name="custom_css" class="it-code-editor" rows="6" placeholder="/* Masukkan CSS di sini */"><?php echo esc_textarea(wp_get_custom_css()); ?></textarea>
                        
                        <label style="display:block; margin:20px 0 8px; color:#94a3b8; font-size:0.85rem;">Header Scripts (&lt;head&gt;)</label>
                        <textarea name="custom_js_head" class="it-code-editor" rows="4" placeholder=""><?php echo esc_textarea(get_theme_mod('awor_custom_js_head')); ?></textarea>
                        
                        <label style="display:block; margin:20px 0 8px; color:#94a3b8; font-size:0.85rem;">Footer Scripts (before &lt;/body&gt;)</label>
                        <textarea name="custom_js_body" class="it-code-editor" rows="4" placeholder=""><?php echo esc_textarea(get_theme_mod('awor_custom_js_body')); ?></textarea>
                        
                        <button type="submit" name="save_custom_code" class="it-btn" style="margin-top:20px;"><i class="fas fa-save"></i> DEPLOY CODE</button>
                    </form>
                </div>

            <?php elseif ( $tab === 'logs' ) : ?>
                <div class="it-alert it-alert-warning">
                    <i class="fas fa-info-circle" style="font-size:1.5rem;"></i>
                    <div>
                        <strong style="display:block; margin-bottom:5px;">Setup Isolasi Error (Best Practice)</strong>
                        Agar error/bug hanya masuk ke dashboard ini dan <strong>tidak terlihat oleh pelanggan di website</strong>, pastikan Anda mengubah file <code style="background:#0f172a; padding:2px 6px; border-radius:4px;">wp-config.php</code> di hosting Anda menggunakan Acode, dan tambahkan kode ini:<br>
                        <code style="display:block; background:#0f172a; padding:8px; border-radius:4px; margin-top:8px; color:#38bdf8;">define( 'WP_DEBUG', true );<br>define( 'WP_DEBUG_LOG', true );<br>define( 'WP_DEBUG_DISPLAY', false );</code>
                    </div>
                </div>

                <div class="it-card">
                    <h3 style="justify-content:space-between;">
                        <span><i class="fas fa-bug"></i> wp-content/debug.log (Last 50 lines)</span>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('it_clear_log', 'it_nonce'); ?>
                            <button type="submit" name="clear_debug_log" class="it-btn it-btn-danger" style="padding:4px 10px; font-size:0.75rem;"><i class="fas fa-trash"></i> CLEAR LOG</button>
                        </form>
                    </h3>
                    <div class="terminal-window">
                        <?php echo nl2br(esc_html($debug_content)); ?>
                    </div>
                </div>

            <?php elseif ( $tab === 'security' ) : ?>
                <div class="it-card">
                    <h3><i class="fas fa-sign-in-alt"></i> Recent Staff Logins</h3>
                    <table class="it-table">
                        <thead><tr><th>Timestamp</th><th>Username</th><th>Role</th><th>IP Address</th></tr></thead>
                        <tbody>
                            <?php 
                            $logs = get_option('awor_login_logs', []);
                            if(!empty($logs)):
                                foreach(array_slice($logs, 0, 15) as $l): ?>
                                <tr>
                                    <td><?php echo $l['time']; ?></td>
                                    <td><strong style="color:#38bdf8;"><?php echo esc_html($l['user']); ?></strong></td>
                                    <td><span style="background:#0f172a; padding:3px 8px; border-radius:4px; font-size:0.7rem; border:1px solid #334155;"><?php echo esc_html($l['role']); ?></span></td>
                                    <td><?php echo esc_html($l['ip']); ?></td>
                                </tr>
                                <?php endforeach;
                            else: ?>
                                <tr><td colspan="4">Belum ada data log login.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="it-card" style="max-width:500px;">
                    <h3 style="justify-content:space-between;">
                        <span><i class="fas fa-shield-virus"></i> Spam Controller</span>
                        <form method="post" style="margin:0;">
                            <?php wp_nonce_field('it_clear_spam', 'it_nonce'); ?>
                            <button type="submit" name="clear_spam" class="it-btn it-btn-danger" style="padding:4px 10px; font-size:0.75rem;"><i class="fas fa-broom"></i> EMPTY SPAM BIN</button>
                        </form>
                    </h3>
                    <?php $spam_count = get_comments(['status' => 'spam', 'count' => true]); ?>
                    <p style="color:#94a3b8; margin:0;">Terdapat <strong style="color:#ef4444; font-size:1.5rem; margin:0 5px;"><?php echo $spam_count; ?></strong> item di dalam kotak Spam.</p>
                </div>

            <?php elseif ( $tab === 'files' ) : ?>
                <div class="it-card">
                    <h3><i class="fas fa-folder-tree"></i> Theme Directory Viewer (Read-Only)</h3>
                    <div class="it-alert it-alert-danger" style="margin-bottom:15px;">
                        <strong>PENTING:</strong> Edit file PHP secara langsung di browser sangat berbahaya. Gunakan aplikasi <strong>Acode (SFTP)</strong> di tablet Anda untuk mengedit file tema untuk mencegah Critical Error.
                    </div>
                    <div class="terminal-window" style="height:400px;">
                        <span style="color:#38bdf8;">root@awor-server:~/wp-content/themes/awor-coffee$ ls -la</span><br><br>
                        <?php
                        $theme_dir = get_template_directory();
                        $files = scandir($theme_dir);
                        foreach($files as $f) {
                            if($f === '.' || $f === '..') continue;
                            $path = $theme_dir . '/' . $f;
                            $size = is_file($path) ? number_format(filesize($path)/1024, 2) . ' KB' : 'DIR';
                            $type = is_dir($path) ? '<span style="color:#3b82f6;font-weight:bold;">[DIR]</span>' : '<span style="color:#cbd5e1;">[FILE]</span>';
                            echo "{$type}  " . str_pad($size, 10) . "  " . esc_html($f) . "<br>";
                        }
                        ?>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>

<?php wp_footer(); ?>