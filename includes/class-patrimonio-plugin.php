<?php
defined('ABSPATH') || exit;

class Patrimonio_Plugin {

    private static $status_labels = array(
        'pendente'  => 'Pendente',
        'aprovado'  => 'Aprovado',
        'recusado'  => 'Recusado',
    );

    public static function activate() {
        $admin = get_role('administrator');
        if ($admin) {
            $admin->add_cap('aprovar_transferencias');
        }
        self::register_cpt();
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }

    public function init() {
        add_action('init', array($this, 'register_cpt'));
        add_action('add_meta_boxes', array($this, 'remove_meta_boxes'), 999);
        add_action('admin_menu', array($this, 'admin_menu'));
        add_shortcode('patrimonio_form', array($this, 'shortcode_form'));
        add_shortcode('patrimonio_requests', array($this, 'shortcode_requests'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_front'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin'));
        add_action('admin_post_patrimonio_submit', array($this, 'handle_submit'));
        add_action('wp_ajax_patrimonio_approve', array($this, 'ajax_approve'));
        add_action('wp_ajax_patrimonio_deny', array($this, 'ajax_deny'));
        add_action('wp_ajax_patrimonio_revert', array($this, 'ajax_revert'));
        add_action('show_user_profile', array($this, 'user_profile_fields'));
        add_action('edit_user_profile', array($this, 'user_profile_fields'));
        add_action('personal_options_update', array($this, 'save_user_profile_fields'));
        add_action('edit_user_profile_update', array($this, 'save_user_profile_fields'));
        add_action('admin_post_patrimonio_approver_toggle', array($this, 'handle_approver_toggle'));
        add_filter('manage_transferencia_posts_columns', array($this, 'admin_columns'));
        add_action('manage_transferencia_posts_custom_column', array($this, 'admin_columns_content'), 10, 2);
        add_filter('post_row_actions', array($this, 'remove_row_actions'), 10, 2);
    }

    public static function register_cpt() {
        register_post_type('transferencia', array(
            'labels' => array(
                'name'          => 'Transferências',
                'singular_name' => 'Transferência',
                'menu_name'     => 'Transferências',
            ),
            'public'            => false,
            'show_ui'           => true,
            'show_in_menu'      => false,
            'supports'          => array('title'),
            'capability_type'   => 'post',
            'capabilities' => array(
                'create_posts'  => 'read',
                'edit_posts'    => 'read',
                'publish_posts' => 'read',
            ),
            'map_meta_cap' => true,
        ));
    }

    public function remove_meta_boxes() {
        remove_meta_box('slugdiv', 'transferencia', 'normal');
    }

    public function admin_menu() {
        add_menu_page(
            'Transferências',
            'Transferências',
            'aprovar_transferencias',
            'patrimonio-requests',
            array($this, 'admin_page_requests'),
            'dashicons-randomize',
            30
        );
        add_submenu_page(
            'patrimonio-requests',
            'Aprovadores',
            'Aprovadores',
            'manage_options',
            'patrimonio-approvers',
            array($this, 'admin_page_approvers')
        );
    }

    public function admin_columns($columns) {
        return array(
            'cb'                    => '<input type="checkbox" />',
            'title'                 => 'ID',
            'solicitante'           => 'Solicitante',
            'patrimonio_numero'     => 'Nº Patrimônio',
            'patrimonio_descricao'  => 'Descrição',
            'origem'                => 'Origem',
            'destino'               => 'Destino',
            'status'                => 'Status',
            'date'                  => 'Data',
        );
    }

    public function admin_columns_content($column, $post_id) {
        switch ($column) {
            case 'solicitante':
                $uid = get_post_meta($post_id, '_solicitante_id', true);
                $user = $uid ? get_userdata($uid) : null;
                echo $user ? esc_html($user->display_name) : '—';
                break;
            case 'patrimonio_numero':
                echo esc_html(get_post_meta($post_id, '_patrimonio_numero', true));
                break;
            case 'patrimonio_descricao':
                echo esc_html(get_post_meta($post_id, '_patrimonio_descricao', true));
                break;
            case 'origem':
                echo esc_html(get_post_meta($post_id, '_origem_departamento', true));
                break;
            case 'destino':
                echo esc_html(get_post_meta($post_id, '_destino_departamento', true));
                break;
            case 'status':
                $s = get_post_meta($post_id, '_status', true);
                $label = isset(self::$status_labels[$s]) ? self::$status_labels[$s] : $s;
                $class = $s === 'aprovado' ? 'pat-status-ok' : ($s === 'recusado' ? 'pat-status-no' : 'pat-status-pending');
                echo '<span class="pat-badge ' . esc_attr($class) . '">' . esc_html($label) . '</span>';
                break;
        }
    }

    public function remove_row_actions($actions, $post) {
        if ($post->post_type === 'transferencia') {
            return array();
        }
        return $actions;
    }

    public function enqueue_front() {
        global $post;
        if ($post && (has_shortcode($post->post_content, 'patrimonio_form') || has_shortcode($post->post_content, 'patrimonio_requests'))) {
            wp_enqueue_style('patrimonio-style', PATRIMONIO_URL . 'assets/style.css', array(), PATRIMONIO_VERSION);
            wp_enqueue_script('patrimonio-script', PATRIMONIO_URL . 'assets/script.js', array('jquery'), PATRIMONIO_VERSION, true);
            wp_localize_script('patrimonio-script', 'patrimonio_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('patrimonio_nonce'),
            ));
        }
    }

    public function enqueue_admin($hook) {
        if (strpos($hook, 'patrimonio') !== false) {
            wp_enqueue_style('patrimonio-admin', PATRIMONIO_URL . 'assets/style.css', array(), PATRIMONIO_VERSION);
            wp_enqueue_script('patrimonio-admin-script', PATRIMONIO_URL . 'assets/script.js', array('jquery'), PATRIMONIO_VERSION, true);
            wp_localize_script('patrimonio-admin-script', 'patrimonio_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce'    => wp_create_nonce('patrimonio_nonce'),
            ));
        }
    }

    public function shortcode_form() {
        if (!is_user_logged_in()) {
            return '<div class="pat-msg pat-msg-warning">Você precisa estar logado para solicitar uma transferência.</div>';
        }

        $current_user = wp_get_current_user();
        $submitted = get_transient('patrimonio_submitted_' . $current_user->ID);

        if ($submitted) {
            delete_transient('patrimonio_submitted_' . $current_user->ID);
            return '<div class="pat-msg pat-msg-success">Solicitação enviada com sucesso! Você pode acompanhar o status na página de minhas solicitações.</div>';
        }

        $error = get_transient('patrimonio_error_' . $current_user->ID);
        if ($error) {
            delete_transient('patrimonio_error_' . $current_user->ID);
            $error_html = '<div class="pat-msg pat-msg-error">' . esc_html($error) . '</div>';
        } else {
            $error_html = '';
        }

        $locais = patrimonio_get_locais();
        $secretarias = array_keys($locais);

        ob_start();
        ?>
        <div class="pat-container pat-container-wide">
            <div class="pat-card">
                <div class="pat-card-header">
                    <h2>Solicitar Transferência de Patrimônio</h2>
                    <p>Preencha os dados abaixo para solicitar a transferência de um bem patrimonial.</p>
                </div>
                <div class="pat-card-body">
                    <?php echo $error_html; ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="pat-form">
                        <input type="hidden" name="action" value="patrimonio_submit">
                        <?php wp_nonce_field('patrimonio_submit', 'patrimonio_nonce'); ?>

                        <div class="pat-field">
                            <label class="pat-label">Solicitante</label>
                            <input type="text" class="pat-input" value="<?php echo esc_attr($current_user->display_name); ?>" disabled>
                            <p class="pat-hint">Nome do usuário logado</p>
                        </div>

                        <div class="pat-field">
                            <label class="pat-label" for="pat_numero">Número do Patrimônio</label>
                            <input type="text" id="pat_numero" name="patrimonio_numero" class="pat-input" required maxlength="9" pattern="\d{5}-\d{3}" placeholder="00000-000" autocomplete="off">
                            <p class="pat-hint">Formato: 00000-000</p>
                        </div>

                        <div class="pat-field">
                            <label class="pat-label" for="pat_descricao">Descrição do Patrimônio</label>
                            <input type="text" id="pat_descricao" name="patrimonio_descricao" class="pat-input" required placeholder="Ex: Mesa de escritório, Computador, etc.">
                        </div>

                        <div class="pat-field">
                            <label class="pat-label">
                                Local de Origem
                                <button type="button" class="pat-pin-btn" data-group="origem" title="Fixar local de origem">
                                    <svg class="pat-pin-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                                    <svg class="pat-pin-filled" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                                </button>
                            </label>
                            <div class="pat-location-group">
                                <select name="origem_secretaria" class="pat-select pat-secretaria" data-group="origem" required>
                                    <option value="">Selecione a Secretaria</option>
                                    <?php foreach ($secretarias as $s): ?>
                                        <option value="<?php echo esc_attr($s); ?>"><?php echo esc_html($s); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="origem_departamento" class="pat-select pat-departamento" data-group="origem" required>
                                    <option value="">Selecione o Departamento</option>
                                </select>
                            </div>
                        </div>

                        <div class="pat-field">
                            <label class="pat-label">
                                Local de Destino
                                <button type="button" class="pat-pin-btn" data-group="destino" title="Fixar local de destino">
                                    <svg class="pat-pin-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                                    <svg class="pat-pin-filled" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                                </button>
                            </label>
                            <div class="pat-location-group">
                                <select name="destino_secretaria" class="pat-select pat-secretaria" data-group="destino" required>
                                    <option value="">Selecione a Secretaria</option>
                                    <?php foreach ($secretarias as $s): ?>
                                        <option value="<?php echo esc_attr($s); ?>"><?php echo esc_html($s); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="destino_departamento" class="pat-select pat-departamento" data-group="destino" required>
                                    <option value="">Selecione o Departamento</option>
                                </select>
                            </div>
                        </div>

                        <div class="pat-field pat-field-submit">
                            <button type="submit" class="pat-btn pat-btn-primary">Enviar Solicitação</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function shortcode_requests() {
        if (!is_user_logged_in()) {
            return '<div class="pat-msg pat-msg-warning">Você precisa estar logado para acompanhar suas solicitações.</div>';
        }

        $current_user = wp_get_current_user();
        $query = new WP_Query(array(
            'post_type'      => 'transferencia',
            'posts_per_page' => -1,
            'meta_key'       => '_solicitante_id',
            'meta_value'     => $current_user->ID,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ));

        ob_start();
        ?>
        <div class="pat-container pat-container-wide">
            <div class="pat-card">
                <div class="pat-card-header">
                    <h2>Minhas Solicitações</h2>
                    <p>Acompanhe o status das suas transferências de patrimônio.</p>
                </div>
                <div class="pat-card-body">
                    <?php if (!$query->have_posts()): ?>
                        <div class="pat-msg pat-msg-info">Você ainda não fez nenhuma solicitação.</div>
                    <?php else: ?>
                        <div class="pat-table-wrap">
                            <table class="pat-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Patrimônio</th>
                                        <th>Descrição</th>
                                        <th>Origem</th>
                                        <th>Destino</th>
                                        <th>Status</th>
                                        <th>Data</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($query->have_posts()): $query->the_post();
                                        $pid = get_the_ID();
                                        $numero   = get_post_meta($pid, '_patrimonio_numero', true);
                                        $desc     = get_post_meta($pid, '_patrimonio_descricao', true);
                                        $origem   = get_post_meta($pid, '_origem_departamento', true);
                                        $destino  = get_post_meta($pid, '_destino_departamento', true);
                                        $status   = get_post_meta($pid, '_status', true);
                                        $parecer  = get_post_meta($pid, '_parecer', true);
                                        $aprovador_id = get_post_meta($pid, '_aprovador_id', true);
                                        $aprovador = $aprovador_id ? get_userdata($aprovador_id) : null;
                                        $label = isset(self::$status_labels[$status]) ? self::$status_labels[$status] : $status;
                                        $class = $status === 'aprovado' ? 'pat-badge-ok' : ($status === 'recusado' ? 'pat-badge-no' : 'pat-badge-pending');
                                    ?>
                                    <tr>
                                        <td><?php echo $pid; ?></td>
                                        <td><strong><?php echo esc_html($numero); ?></strong></td>
                                        <td><?php echo esc_html($desc); ?></td>
                                        <td><?php echo esc_html($origem); ?></td>
                                        <td><?php echo esc_html($destino); ?></td>
                                        <td><span class="pat-badge <?php echo $class; ?>"><?php echo esc_html($label); ?></span></td>
                                        <td><?php echo get_the_date('d/m/Y H:i'); ?></td>
                                        <td>
                                            <button class="pat-btn pat-btn-sm pat-btn-outline pat-detail-toggle" data-target="pat-detail-<?php echo $pid; ?>">
                                                Detalhes
                                            </button>
                                        </td>
                                    </tr>
                                    <?php if ($parecer || $aprovador): ?>
                                    <tr id="pat-detail-<?php echo $pid; ?>" class="pat-detail-row" style="display:none;">
                                        <td colspan="8">
                                            <div class="pat-detail-box">
                                                <?php if ($aprovador): ?>
                                                    <p><strong>Aprovador:</strong> <?php echo esc_html($aprovador->display_name); ?></p>
                                                <?php endif; ?>
                                                <?php if ($parecer): ?>
                                                    <p><strong>Parecer:</strong> <?php echo esc_html($parecer); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php endwhile; wp_reset_postdata(); ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_submit() {
        if (!is_user_logged_in()) {
            wp_die('Você precisa estar logado.');
        }

        check_admin_referer('patrimonio_submit', 'patrimonio_nonce');

        $current_user = wp_get_current_user();
        $numero   = sanitize_text_field($_POST['patrimonio_numero']);
        $descricao = sanitize_text_field($_POST['patrimonio_descricao']);
        $origem_sec  = sanitize_text_field($_POST['origem_secretaria']);
        $origem_dep  = sanitize_text_field($_POST['origem_departamento']);
        $destino_sec = sanitize_text_field($_POST['destino_secretaria']);
        $destino_dep = sanitize_text_field($_POST['destino_departamento']);

        if (empty($numero) || empty($descricao) || empty($origem_dep) || empty($destino_dep)) {
            set_transient('patrimonio_error_' . $current_user->ID, 'Preencha todos os campos obrigatórios.', 60);
            wp_redirect(wp_get_referer() ? wp_get_referer() : home_url());
            exit;
        }

        if ($origem_sec === $destino_sec && $origem_dep === $destino_dep) {
            set_transient('patrimonio_error_' . $current_user->ID, 'A origem e o destino não podem ser iguais.', 60);
            wp_redirect(wp_get_referer() ? wp_get_referer() : home_url());
            exit;
        }

        $id = wp_insert_post(array(
            'post_type'   => 'transferencia',
            'post_title'  => 'Transferência #',
            'post_status' => 'publish',
        ));

        if (is_wp_error($id)) {
            set_transient('patrimonio_error_' . $current_user->ID, 'Erro ao criar solicitação.', 60);
            wp_redirect(wp_get_referer() ? wp_get_referer() : home_url());
            exit;
        }

        wp_update_post(array(
            'ID'         => $id,
            'post_title' => 'Transferência #' . $id,
        ));

        update_post_meta($id, '_patrimonio_numero', $numero);
        update_post_meta($id, '_patrimonio_descricao', $descricao);
        update_post_meta($id, '_origem_secretaria', $origem_sec);
        update_post_meta($id, '_origem_departamento', $origem_dep);
        update_post_meta($id, '_destino_secretaria', $destino_sec);
        update_post_meta($id, '_destino_departamento', $destino_dep);
        update_post_meta($id, '_solicitante_id', $current_user->ID);
        update_post_meta($id, '_status', 'pendente');

        set_transient('patrimonio_submitted_' . $current_user->ID, true, 60);
        wp_redirect(wp_get_referer() ? wp_get_referer() : home_url());
        exit;
    }

    public function ajax_approve() {
        $this->check_ajax_cap();
        $post_id = intval($_POST['id']);
        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'transferencia') {
            wp_send_json_error('Solicitação não encontrada.');
        }

        update_post_meta($post_id, '_status', 'aprovado');
        update_post_meta($post_id, '_aprovador_id', get_current_user_id());
        update_post_meta($post_id, '_data_aprovacao', current_time('mysql'));

        $this->notify_requester($post_id, 'aprovado');

        $aprovador = get_userdata(get_current_user_id());
        wp_send_json_success(array(
            'status_label' => 'Aprovado',
            'status_class' => 'pat-badge-ok',
            'aprovador'    => $aprovador ? $aprovador->display_name : '',
        ));
    }

    public function ajax_deny() {
        $this->check_ajax_cap();
        $post_id = intval($_POST['id']);
        $parecer = sanitize_textarea_field($_POST['parecer']);
        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'transferencia') {
            wp_send_json_error('Solicitação não encontrada.');
        }

        update_post_meta($post_id, '_status', 'recusado');
        update_post_meta($post_id, '_aprovador_id', get_current_user_id());
        update_post_meta($post_id, '_parecer', $parecer);
        update_post_meta($post_id, '_data_aprovacao', current_time('mysql'));

        $this->notify_requester($post_id, 'recusado', $parecer);

        $aprovador = get_userdata(get_current_user_id());
        wp_send_json_success(array(
            'status_label' => 'Recusado',
            'status_class' => 'pat-badge-no',
            'aprovador'    => $aprovador ? $aprovador->display_name : '',
            'parecer'      => $parecer,
        ));
    }

    public function ajax_revert() {
        $this->check_ajax_cap();
        $post_id = intval($_POST['id']);
        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'transferencia') {
            wp_send_json_error('Solicitação não encontrada.');
        }

        $status = get_post_meta($post_id, '_status', true);
        if ($status === 'pendente') {
            wp_send_json_error('Solicitação já está pendente.');
        }

        update_post_meta($post_id, '_status', 'pendente');
        delete_post_meta($post_id, '_aprovador_id');
        delete_post_meta($post_id, '_parecer');
        delete_post_meta($post_id, '_data_aprovacao');

        wp_send_json_success(array(
            'status_label' => 'Pendente',
            'status_class' => 'pat-badge-pending',
        ));
    }

    private function check_ajax_cap() {
        if (!is_user_logged_in() || !current_user_can('aprovar_transferencias')) {
            wp_send_json_error('Você não tem permissão para esta ação.');
        }
        check_ajax_referer('patrimonio_nonce', 'nonce');
    }

    private function notify_requester($post_id, $status, $parecer = '') {
        $requester_id = get_post_meta($post_id, '_solicitante_id', true);
        if (!$requester_id) return;

        $user = get_userdata($requester_id);
        if (!$user) return;

        $subject = 'Transferência de Patrimônio #' . $post_id . ' - ' . ($status === 'aprovado' ? 'Aprovada' : 'Recusada');
        $message = sprintf(
            "Olá %s,\n\nSua solicitação de transferência #%d foi %s.\n\n",
            $user->display_name,
            $post_id,
            $status === 'aprovado' ? 'APROVADA' : 'RECUSADA'
        );
        if ($parecer) {
            $message .= "Parecer: " . $parecer . "\n\n";
        }
        $message .= "Acesse o sistema para mais detalhes.";

        wp_mail($user->user_email, $subject, $message);
    }

    public function admin_page_requests() {
        if (!current_user_can('aprovar_transferencias')) {
            wp_die('Acesso negado.');
        }

        $tab = isset($_GET['tab']) ? $_GET['tab'] : 'pendente';
        $status_filter = $tab === 'todas' ? '' : $tab;

        $meta_query = $status_filter ? array(
            array('key' => '_status', 'value' => $status_filter),
        ) : array();

        $query = new WP_Query(array(
            'post_type'      => 'transferencia',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => $meta_query,
        ));

        $counts = array(
            'pendente' => patrimonio_count_posts_by_meta('transferencia', '_status', 'pendente'),
            'aprovado' => patrimonio_count_posts_by_meta('transferencia', '_status', 'aprovado'),
            'recusado' => patrimonio_count_posts_by_meta('transferencia', '_status', 'recusado'),
        );
        ?>
        <div class="wrap">
            <h1>Transferências de Patrimônio</h1>

            <nav class="nav-tab-wrapper">
                <a href="?page=patrimonio-requests&tab=pendente" class="nav-tab <?php echo $tab === 'pendente' ? 'nav-tab-active' : ''; ?>">
                    Pendentes <?php echo $counts['pendente'] ? '<span class="pat-count">' . $counts['pendente'] . '</span>' : ''; ?>
                </a>
                <a href="?page=patrimonio-requests&tab=aprovado" class="nav-tab <?php echo $tab === 'aprovado' ? 'nav-tab-active' : ''; ?>">
                    Aprovados
                </a>
                <a href="?page=patrimonio-requests&tab=recusado" class="nav-tab <?php echo $tab === 'recusado' ? 'nav-tab-active' : ''; ?>">
                    Recusados
                </a>
                <a href="?page=patrimonio-requests&tab=todas" class="nav-tab <?php echo $tab === 'todas' ? 'nav-tab-active' : ''; ?>">
                    Todas
                </a>
            </nav>

            <?php if (!$query->have_posts()): ?>
                <div class="pat-admin-msg">Nenhuma solicitação encontrada.</div>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped pat-admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Solicitante</th>
                            <th>Patrimônio</th>
                            <th>Descrição</th>
                            <th>Origem</th>
                            <th>Destino</th>
                            <th>Status</th>
                            <th>Data</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($query->have_posts()): $query->the_post();
                            $pid = get_the_ID();
                            $uid = get_post_meta($pid, '_solicitante_id', true);
                            $user = $uid ? get_userdata($uid) : null;
                            $numero  = get_post_meta($pid, '_patrimonio_numero', true);
                            $desc    = get_post_meta($pid, '_patrimonio_descricao', true);
                            $origem  = get_post_meta($pid, '_origem_departamento', true);
                            $destino = get_post_meta($pid, '_destino_departamento', true);
                            $status  = get_post_meta($pid, '_status', true);
                            $parecer = get_post_meta($pid, '_parecer', true);
                            $aprovador_id = get_post_meta($pid, '_aprovador_id', true);
                            $aprovador = $aprovador_id ? get_userdata($aprovador_id) : null;
                            $label = isset(self::$status_labels[$status]) ? self::$status_labels[$status] : $status;
                        ?>
                        <tr>
                            <td><?php echo $pid; ?></td>
                            <td><strong><?php echo $user ? esc_html($user->display_name) : '—'; ?></strong></td>
                            <td><code><?php echo esc_html($numero); ?></code></td>
                            <td><?php echo esc_html($desc); ?></td>
                            <td><?php echo esc_html($origem); ?></td>
                            <td><?php echo esc_html($destino); ?></td>
                            <td>
                                <span class="pat-badge pat-badge-<?php echo $status === 'aprovado' ? 'ok' : ($status === 'recusado' ? 'no' : 'pending'); ?>">
                                    <?php echo esc_html($label); ?>
                                </span>
                            </td>
                            <td><?php echo get_the_date('d/m/Y H:i'); ?></td>
                            <td class="pat-actions">
                                <?php if ($status === 'pendente'): ?>
                                    <button class="button button-primary pat-approve-btn" data-id="<?php echo $pid; ?>">Aprovar</button>
                                    <button class="button pat-deny-btn" data-id="<?php echo $pid; ?>">Recusar</button>
                                <?php else: ?>
                                    <?php if ($parecer): ?>
                                        <button class="button pat-view-parecer" data-parecer="<?php echo esc_attr($parecer); ?>" data-aprovador="<?php echo $aprovador ? esc_attr($aprovador->display_name) : ''; ?>">Ver Parecer</button>
                                    <?php endif; ?>
                                    <button class="button pat-revert-btn" data-id="<?php echo $pid; ?>">Reverter</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div id="pat-modal-deny" class="pat-modal" style="display:none;">
            <div class="pat-modal-backdrop"></div>
            <div class="pat-modal-content">
                <h3>Recusar Solicitação #<span id="pat-deny-id"></span></h3>
                <p>Informe o motivo da recusa:</p>
                <textarea id="pat-deny-parecer" class="large-text" rows="4" placeholder="Motivo da recusa..."></textarea>
                <div class="pat-modal-actions">
                    <button class="button" id="pat-deny-cancel">Cancelar</button>
                    <button class="button button-primary" id="pat-deny-confirm">Confirmar Recusa</button>
                </div>
            </div>
        </div>

        <div id="pat-modal-parecer" class="pat-modal" style="display:none;">
            <div class="pat-modal-backdrop"></div>
            <div class="pat-modal-content">
                <h3>Parecer da Solicitação</h3>
                <p><strong>Aprovador:</strong> <span id="pat-parecer-aprovador"></span></p>
                <p><strong>Motivo:</strong></p>
                <div id="pat-parecer-texto" class="pat-parecer-box"></div>
                <div class="pat-modal-actions">
                    <button class="button" id="pat-parecer-close">Fechar</button>
                </div>
            </div>
        </div>
        <?php
    }

    public function admin_page_approvers() {
        if (!current_user_can('manage_options')) {
            wp_die('Acesso negado.');
        }

        $message = '';
        if (isset($_GET['toggled'])) {
            $message = '<div class="notice notice-success"><p>Permissão atualizada.</p></div>';
        }

        $users = get_users(array('fields' => array('ID', 'display_name', 'user_email')));
        ?>
        <div class="wrap">
            <h1>Gerenciar Aprovadores</h1>
            <p>Marque quais usuários podem aprovar ou recusar transferências de patrimônio.</p>
            <?php echo $message; ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>Email</th>
                        <th>Pode Aprovar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u):
                        $can = user_can($u->ID, 'aprovar_transferencias');
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html($u->display_name); ?></strong></td>
                        <td><?php echo esc_html($u->user_email); ?></td>
                        <td>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <input type="hidden" name="action" value="patrimonio_approver_toggle">
                                <input type="hidden" name="user_id" value="<?php echo $u->ID; ?>">
                                <?php wp_nonce_field('patrimonio_approver_toggle'); ?>
                                <button type="submit" class="button <?php echo $can ? 'button-primary' : ''; ?>">
                                    <?php echo $can ? '✓ Aprovador' : '— Ativar'; ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function handle_approver_toggle() {
        if (!current_user_can('manage_options')) {
            wp_die('Acesso negado.');
        }
        check_admin_referer('patrimonio_approver_toggle');

        $user_id = intval($_POST['user_id']);
        $user = get_userdata($user_id);
        if (!$user) {
            wp_die('Usuário inválido.');
        }

        if (user_can($user_id, 'aprovar_transferencias')) {
            $user->remove_cap('aprovar_transferencias');
        } else {
            $user->add_cap('aprovar_transferencias');
        }

        wp_redirect(add_query_arg('toggled', '1', wp_get_referer()));
        exit;
    }

    public function user_profile_fields($user) {
        if (!current_user_can('manage_options')) return;
        $can = user_can($user, 'aprovar_transferencias');
        ?>
        <h2>Aprovação de Transferências</h2>
        <table class="form-table">
            <tr>
                <th><label for="pat_approver">Aprovador</label></th>
                <td>
                    <label>
                        <input type="checkbox" name="pat_approver" id="pat_approver" value="1" <?php checked($can); ?>>
                        Este usuário pode aprovar/recusar transferências de patrimônio
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    public function save_user_profile_fields($user_id) {
        if (!current_user_can('manage_options')) return;
        $user = get_userdata($user_id);
        if (!$user) return;

        $should = !empty($_POST['pat_approver']);
        $can = user_can($user_id, 'aprovar_transferencias');

        if ($should && !$can) {
            $user->add_cap('aprovar_transferencias');
        } elseif (!$should && $can) {
            $user->remove_cap('aprovar_transferencias');
        }
    }
}

if (!function_exists('patrimonio_count_posts_by_meta')) {
    function patrimonio_count_posts_by_meta($post_type, $meta_key, $meta_value) {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE p.post_type = %s AND p.post_status = 'publish'
            AND pm.meta_key = %s AND pm.meta_value = %s",
            $post_type, $meta_key, $meta_value
        ));
    }
}
