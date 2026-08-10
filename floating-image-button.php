<?php
/**
 * Plugin Name: Floating Image Button
 * Description: Floating button global berbasis gambar sendiri, dengan pengaturan link, posisi, ukuran desktop/mobile, tooltip, animasi, dan visibilitas mobile.
 * Version: 1.0.0
 * Author: Custom
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

final class FIB_Floating_Image_Button {
    const OPTION = 'fib_settings';

    public function __construct() {
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'frontend_assets']);
        add_action('wp_footer', [$this, 'render_button']);
    }

    public function admin_menu() {
        add_options_page(
            'Floating Image Button',
            'Floating Button',
            'manage_options',
            'floating-image-button',
            [$this, 'settings_page']
        );
    }

    public function register_settings() {
        register_setting(
            'fib_settings_group',
            self::OPTION,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => $this->defaults(),
            ]
        );
    }

    private function defaults() {
        return [
            'enabled' => 1,
            'image_url' => '',
            'link_url' => '#',
            'target_blank' => 0,
            'position' => 'right-bottom',
            'desktop_size' => 80,
            'mobile_size' => 64,
            'right' => 24,
            'bottom' => 24,
            'tooltip' => '',
            'animation' => 'none',
            'hide_mobile' => 0,
            'hide_desktop' => 0,
        ];
    }

    private function settings() {
        return wp_parse_args(get_option(self::OPTION, []), $this->defaults());
    }

    public function sanitize_settings($input) {
        $d = $this->defaults();
        $out = [];

        $out['enabled'] = empty($input['enabled']) ? 0 : 1;
        $out['image_url'] = isset($input['image_url']) ? esc_url_raw($input['image_url']) : '';
        $out['link_url'] = isset($input['link_url']) ? esc_url_raw($input['link_url']) : '#';
        $out['target_blank'] = empty($input['target_blank']) ? 0 : 1;

        $positions = ['right-bottom', 'left-bottom', 'right-top', 'left-top'];
        $out['position'] = in_array(($input['position'] ?? ''), $positions, true)
            ? $input['position']
            : $d['position'];

        $out['desktop_size'] = max(30, min(300, absint($input['desktop_size'] ?? $d['desktop_size'])));
        $out['mobile_size'] = max(30, min(200, absint($input['mobile_size'] ?? $d['mobile_size'])));
        $out['right'] = max(0, min(200, absint($input['right'] ?? $d['right'])));
        $out['bottom'] = max(0, min(200, absint($input['bottom'] ?? $d['bottom'])));
        $out['tooltip'] = isset($input['tooltip']) ? sanitize_text_field($input['tooltip']) : '';

        $animations = ['none', 'pulse', 'bounce', 'float'];
        $out['animation'] = in_array(($input['animation'] ?? ''), $animations, true)
            ? $input['animation']
            : 'none';

        $out['hide_mobile'] = empty($input['hide_mobile']) ? 0 : 1;
        $out['hide_desktop'] = empty($input['hide_desktop']) ? 0 : 1;

        return $out;
    }

    public function admin_assets($hook) {
        if ($hook !== 'settings_page_floating-image-button') {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style(
            'fib-admin',
            plugin_dir_url(__FILE__) . 'assets/admin.css',
            [],
            '1.0.0'
        );
        wp_enqueue_script(
            'fib-admin',
            plugin_dir_url(__FILE__) . 'assets/admin.js',
            ['jquery'],
            '1.0.0',
            true
        );
    }

    public function frontend_assets() {
        $s = $this->settings();

        if (empty($s['enabled']) || empty($s['image_url'])) {
            return;
        }

        wp_enqueue_style(
            'fib-frontend',
            plugin_dir_url(__FILE__) . 'assets/frontend.css',
            [],
            '1.0.0'
        );

        wp_add_inline_style('fib-frontend', $this->frontend_css($s));
    }

    private function frontend_css($s) {
        $size = (int) $s['desktop_size'];
        $mobile = (int) $s['mobile_size'];
        $right = (int) $s['right'];
        $bottom = (int) $s['bottom'];

        $css = "
        .fib-floating-button {
            position: fixed;
            z-index: 999999;
            display: block;
            width: {$size}px;
            height: {$size}px;
            right: {$right}px;
            bottom: {$bottom}px;
            line-height: 0;
            text-decoration: none !important;
            border: 0;
            background: transparent;
            padding: 0;
            margin: 0;
            cursor: pointer;
            transition: transform .25s ease, filter .25s ease;
        }

        .fib-floating-button img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            border: 0;
            outline: none;
        }

        .fib-floating-button:hover {
            transform: scale(1.08);
            filter: brightness(1.04);
        }

        .fib-floating-button.fib-left {
            left: {$right}px;
            right: auto;
        }

        .fib-floating-button.fib-top {
            top: {$bottom}px;
            bottom: auto;
        }

        .fib-floating-button.fib-pulse {
            animation: fib-pulse 2s infinite;
        }

        .fib-floating-button.fib-bounce {
            animation: fib-bounce 2s infinite;
        }

        .fib-floating-button.fib-float {
            animation: fib-float 3s ease-in-out infinite;
        }

        @keyframes fib-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }

        @keyframes fib-bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-9px); }
            60% { transform: translateY(-4px); }
        }

        @keyframes fib-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        .fib-floating-button:hover.fib-pulse,
        .fib-floating-button:hover.fib-bounce,
        .fib-floating-button:hover.fib-float {
            animation-play-state: paused;
        }

        @media (max-width: 767px) {
            .fib-floating-button {
                width: {$mobile}px;
                height: {$mobile}px;
            }
        }
        ";

        if (!empty($s['hide_mobile'])) {
            $css .= "@media (max-width: 767px) { .fib-floating-button { display:none !important; } }";
        }

        if (!empty($s['hide_desktop'])) {
            $css .= "@media (min-width: 768px) { .fib-floating-button { display:none !important; } }";
        }

        return $css;
    }

    public function render_button() {
        $s = $this->settings();

        if (empty($s['enabled']) || empty($s['image_url'])) {
            return;
        }

        $classes = ['fib-floating-button'];

        if (strpos($s['position'], 'left') === 0) {
            $classes[] = 'fib-left';
        }

        if (strpos($s['position'], 'top') !== false) {
            $classes[] = 'fib-top';
        }

        if ($s['animation'] !== 'none') {
            $classes[] = 'fib-' . sanitize_html_class($s['animation']);
        }

        $target = !empty($s['target_blank']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        $aria = $s['tooltip'] !== '' ? $s['tooltip'] : 'Floating button';

        printf(
            '<a class="%1$s" href="%2$s"%3$s aria-label="%4$s"%5$s><img src="%6$s" alt="%7$s" loading="lazy"></a>',
            esc_attr(implode(' ', $classes)),
            esc_url($s['link_url']),
            $target,
            esc_attr($aria),
            $s['tooltip'] !== '' ? ' title="' . esc_attr($s['tooltip']) . '"' : '',
            esc_url($s['image_url']),
            esc_attr($aria)
        );
    }

    public function settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $s = $this->settings();
        ?>
        <div class="wrap fib-admin-wrap">
            <h1>Floating Image Button</h1>
            <p class="description">
                Buat tombol floating global menggunakan gambar sendiri. Berfungsi di Elementor maupun halaman WordPress biasa.
            </p>

            <form method="post" action="options.php">
                <?php settings_fields('fib_settings_group'); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Aktif</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>[enabled]" value="1" <?php checked($s['enabled'], 1); ?>>
                                Tampilkan floating button
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Gambar</th>
                        <td>
                            <div class="fib-image-picker">
                                <input
                                    type="text"
                                    class="regular-text"
                                    id="fib_image_url"
                                    name="<?php echo esc_attr(self::OPTION); ?>[image_url]"
                                    value="<?php echo esc_attr($s['image_url']); ?>"
                                    placeholder="Pilih gambar..."
                                >
                                <button type="button" class="button" id="fib_select_image">Pilih / Upload Gambar</button>
                            </div>
                            <div id="fib_preview" class="fib-preview">
                                <?php if ($s['image_url']) : ?>
                                    <img src="<?php echo esc_url($s['image_url']); ?>" alt="">
                                <?php endif; ?>
                            </div>
                            <p class="description">PNG transparan atau SVG sangat cocok untuk mascot/icon.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Link</th>
                        <td>
                            <input
                                type="url"
                                class="regular-text"
                                name="<?php echo esc_attr(self::OPTION); ?>[link_url]"
                                value="<?php echo esc_attr($s['link_url']); ?>"
                                placeholder="https://..."
                            >
                            <p class="description">URL yang dibuka ketika gambar diklik.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Buka di tab baru</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>[target_blank]" value="1" <?php checked($s['target_blank'], 1); ?>>
                                Ya
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Posisi</th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION); ?>[position]">
                                <option value="right-bottom" <?php selected($s['position'], 'right-bottom'); ?>>Kanan bawah</option>
                                <option value="left-bottom" <?php selected($s['position'], 'left-bottom'); ?>>Kiri bawah</option>
                                <option value="right-top" <?php selected($s['position'], 'right-top'); ?>>Kanan atas</option>
                                <option value="left-top" <?php selected($s['position'], 'left-top'); ?>>Kiri atas</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Ukuran desktop</th>
                        <td>
                            <input type="number" min="30" max="300" name="<?php echo esc_attr(self::OPTION); ?>[desktop_size]" value="<?php echo esc_attr($s['desktop_size']); ?>"> px
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Ukuran mobile</th>
                        <td>
                            <input type="number" min="30" max="200" name="<?php echo esc_attr(self::OPTION); ?>[mobile_size]" value="<?php echo esc_attr($s['mobile_size']); ?>"> px
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Jarak dari tepi</th>
                        <td>
                            <label>Horizontal:
                                <input type="number" min="0" max="200" name="<?php echo esc_attr(self::OPTION); ?>[right]" value="<?php echo esc_attr($s['right']); ?>"> px
                            </label>
                            &nbsp;&nbsp;
                            <label>Vertikal:
                                <input type="number" min="0" max="200" name="<?php echo esc_attr(self::OPTION); ?>[bottom]" value="<?php echo esc_attr($s['bottom']); ?>"> px
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Tooltip</th>
                        <td>
                            <input
                                type="text"
                                class="regular-text"
                                name="<?php echo esc_attr(self::OPTION); ?>[tooltip]"
                                value="<?php echo esc_attr($s['tooltip']); ?>"
                                placeholder="Contoh: Daftar Pemeriksaan"
                            >
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Animasi</th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPTION); ?>[animation]">
                                <option value="none" <?php selected($s['animation'], 'none'); ?>>Tidak ada</option>
                                <option value="pulse" <?php selected($s['animation'], 'pulse'); ?>>Pulse</option>
                                <option value="bounce" <?php selected($s['animation'], 'bounce'); ?>>Bounce</option>
                                <option value="float" <?php selected($s['animation'], 'float'); ?>>Float</option>
                            </select>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Visibilitas</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>[hide_mobile]" value="1" <?php checked($s['hide_mobile'], 1); ?>>
                                Sembunyikan di mobile
                            </label>
                            <br>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>[hide_desktop]" value="1" <?php checked($s['hide_desktop'], 1); ?>>
                                Sembunyikan di desktop
                            </label>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Simpan Pengaturan'); ?>
            </form>
        </div>
        <?php
    }
}

new FIB_Floating_Image_Button();
