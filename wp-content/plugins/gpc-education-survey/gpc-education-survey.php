<?php
/**
 * Plugin Name: 가평교회 교육사업 설문
 * Description: 누구나 참여하는 익명 교육사업 설문, 서버 저장 및 관리자 응답 관리.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) { exit; }
final class GPC_Education_Survey {
    const VERSION = '1.0.0';
    const PATH = 'education-survey';
    static function schema() { return json_decode(file_get_contents(__DIR__ . '/schema.json'), true); }
    static function table() { global $wpdb; return $wpdb->prefix . 'gpc_education_responses'; }
    static function url() { return home_url('/' . self::PATH . '/'); }
    static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table(); $collate = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            submission_id varchar(36) NOT NULL,
            schema_version varchar(32) NOT NULL,
            submitted_at datetime NOT NULL,
            answers longtext NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY submission_id (submission_id)
        ) $collate;");
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
            update_option('gpc_education_survey_version', self::VERSION, false);
        }
    }
    static function init() {
        add_action('template_redirect', array(__CLASS__, 'page'), 1);
        add_action('admin_menu', function () { add_menu_page('교육사업 설문 응답', '교육사업 설문', 'manage_options', 'gpc-education-survey', array(__CLASS__, 'admin'), 'dashicons-feedback', 26); });
        add_action('admin_post_gpc_survey_export', array(__CLASS__, 'export'));
        add_action('admin_post_gpc_survey_delete', array(__CLASS__, 'delete'));
        add_action('admin_post_gpc_survey_settings', array(__CLASS__, 'settings'));
    }
    static function challenge($id, $time) { return hash_hmac('sha256', $id . '|' . $time, wp_salt('nonce')); }
    static function text($value, $label, &$errors) {
        if (!is_string($value)) { $errors[] = $label . ': 올바른 내용을 입력해 주세요.'; return ''; }
        if (strlen($value) > 8000 || mb_strlen($value) > 2000) { $errors[] = $label . ': 2,000자 이하로 입력해 주세요.'; }
        return sanitize_textarea_field($value);
    }
    static function validate($raw) {
        $answers = array(); $errors = array(); $answered = false;
        foreach (self::schema()['fields'] as $field) {
            $id = $field['id']; $label = $field['number'] . '번';
            $values = isset($raw[$id]) ? $raw[$id] : array();
            if (!is_array($values) || count(array_filter($values, 'is_string')) !== count($values)) {
                $errors[] = $label . ': 선택 형식을 확인해 주세요.'; $values = array();
            }
            $values = array_values(array_unique($values));
            if (array_diff($values, $field['options'])) { $errors[] = $label . ': 허용되지 않은 선택입니다.'; }
            if ($field['max'] && count($values) > $field['max']) { $errors[] = $label . ': 최대 ' . $field['max'] . '개까지 선택해 주세요.'; }
            if (array_intersect($values, $field['exclusive']) && count($values) > 1) { $errors[] = $label . ': 단독 선택 항목은 다른 항목과 함께 고를 수 없습니다.'; }
            $other = in_array('기타', $values, true) ? self::text(isset($raw[$id . '_other']) ? $raw[$id . '_other'] : '', $label . ' 기타', $errors) : '';
            $note = $field['note'] ? self::text(isset($raw[$id . '_note']) ? $raw[$id . '_note'] : '', $label, $errors) : '';
            if ($id === 'q3' && $values && $note !== '') { $errors[] = '3번: 사례를 적거나 ‘특별히 아는 사례 없음’ 중 하나만 선택해 주세요.'; }
            $answers[$id] = array('selected' => $values, 'other' => $other, 'note' => $note);
            if ($values || $note !== '' || $other !== '') { $answered = true; }
        }
        if (!$answered) { $errors[] = '한 문항 이상 응답한 후 제출해 주세요. 나머지 문항은 건너뛰어도 됩니다.'; }
        return array($answers, $errors);
    }
    static function submit($raw) {
        global $wpdb;
        if (get_option('gpc_education_survey_closed')) { return array(false, array('현재 설문 응답이 마감되었습니다.')); }
        $id = isset($raw['submission_id']) && is_string($raw['submission_id']) ? $raw['submission_id'] : '';
        $time = isset($raw['issued']) && is_scalar($raw['issued']) ? (int) $raw['issued'] : 0;
        $signature = isset($raw['signature']) && is_string($raw['signature']) ? $raw['signature'] : '';
        if (!preg_match('/^[a-f0-9-]{36}$/D', $id) || $time > time() || time() - $time > DAY_IN_SECONDS || !hash_equals(self::challenge($id, $time), $signature)) {
            return array(false, array('설문 화면의 유효 시간이 지났습니다. 페이지를 새로고침한 후 다시 제출해 주세요.'));
        }
        if (!empty($raw['website'])) { return array(false, array('제출을 확인할 수 없습니다. 다시 시도해 주세요.')); }
        list($answers, $errors) = self::validate($raw);
        if ($errors) { return array(false, $errors); }
        $table = self::table();
        if ($wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE submission_id = %s", $id))) { return array(true, array()); }
        $saved = $wpdb->insert($table, array('submission_id' => $id, 'schema_version' => self::schema()['version'], 'submitted_at' => current_time('mysql', true), 'answers' => wp_json_encode($answers, JSON_UNESCAPED_UNICODE)), array('%s', '%s', '%s', '%s'));
        if (!$saved && !$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE submission_id = %s", $id))) { return array(false, array('응답을 저장하지 못했습니다. 입력 내용은 유지됩니다. 잠시 후 다시 제출해 주세요.')); }
        return array(true, array());
    }
    static function page() {
        $path = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
        $expected = trim((string) wp_parse_url(self::url(), PHP_URL_PATH), '/');
        if ($path !== $expected) { return; }
        if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
        nocache_headers(); header('Cache-Control: no-store, private, max-age=0'); header('X-Robots-Tag: noindex, nofollow');
        global $wp_query; $wp_query->is_404 = false; status_header(200);
        $raw = array(); $errors = array(); $success = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $raw = wp_unslash($_POST); list($success, $errors) = self::submit($raw);
            if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                wp_send_json(array('success' => $success, 'errors' => $errors), $success ? 200 : 422);
            }
        }
        add_filter('pre_get_document_title', function () { return '지역사회 교육사업 설문 | 가평교회'; });
        wp_enqueue_style('gpc-survey', plugins_url('assets/survey.css', __FILE__), array(), self::VERSION);
        wp_enqueue_script('gpc-survey', plugins_url('assets/survey.js', __FILE__), array(), self::VERSION, true);
        $schema = self::schema();
        $issued = time(); $submission_id = wp_generate_uuid4();
        // A failed request reuses its signed ID so retrying can never insert twice.
        if (isset($raw['submission_id'], $raw['issued'], $raw['signature']) && is_string($raw['submission_id']) && is_scalar($raw['issued']) && is_string($raw['signature']) && hash_equals(self::challenge($raw['submission_id'], (int) $raw['issued']), $raw['signature'])) {
            $submission_id = $raw['submission_id'];
        }
        get_header(); include __DIR__ . '/view.php'; get_footer(); exit;
    }
    static function guard() { if (!current_user_can('manage_options')) { wp_die('관리자만 접근할 수 있습니다.', '', array('response' => 403)); } }
    static function flatten($answer) {
        $parts = isset($answer['selected']) ? $answer['selected'] : array();
        if (!empty($answer['other'])) { $parts[] = '기타: ' . $answer['other']; }
        if (!empty($answer['note'])) { $parts[] = $answer['note']; }
        return implode(' / ', $parts);
    }
    static function admin() {
        self::guard(); global $wpdb;
        $table = self::table(); $schema = self::schema();
        $page = max(1, isset($_GET['paged']) ? absint($_GET['paged']) : 1); $offset = ($page - 1) * 20;
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
        echo '<div class="wrap"><h1>교육사업 설문 응답</h1><p>총 <strong>' . esc_html($count) . '</strong>건 · 로그인 없이 참여하는 익명 설문</p><p>참여 의향·시간·자원은 확정된 인력·제공 약속으로 해석하지 않습니다. 공개 결과에는 자유 의견의 식별 단서를 제거해 주세요.</p>';
        echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url(self::url()) . '">설문 페이지 열기</a> <a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=gpc_survey_export'), 'gpc_survey_export')) . '">전체 응답 CSV 다운로드</a></p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="gpc_survey_settings">'; wp_nonce_field('gpc_survey_settings');
        echo '<label><input type="checkbox" name="closed" value="1" ' . checked((bool) get_option('gpc_education_survey_closed'), true, false) . '> 응답 마감</label> '; submit_button('설정 저장', 'secondary', 'submit', false); echo '</form>';
        echo '<p>이름·이메일·연락처·IP 주소는 설문 응답에 저장하지 않습니다. 응답은 관리자만 열람합니다. 검토가 끝난 응답은 아래에서 삭제할 수 있습니다.</p>';
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table ORDER BY id DESC LIMIT 20 OFFSET %d", $offset));
        foreach ($rows as $row) {
            $answers = json_decode($row->answers, true);
            echo '<details style="background:#fff;padding:18px;margin:12px 0;border:1px solid #ddd"><summary style="cursor:pointer">응답 #' . esc_html($row->id) . ' · ' . esc_html(self::local_time($row->submitted_at)) . '</summary><dl>';
            foreach ($schema['fields'] as $field) { echo '<dt><strong>' . esc_html($field['number'] . '. ' . $field['title']) . '</strong></dt><dd style="white-space:pre-wrap;margin:6px 0 18px">' . esc_html(isset($answers[$field['id']]) ? self::flatten($answers[$field['id']]) : '—') . '</dd>'; }
            echo '</dl><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'이 응답을 영구 삭제할까요?\')"><input type="hidden" name="action" value="gpc_survey_delete"><input type="hidden" name="response_id" value="' . esc_attr($row->id) . '">'; wp_nonce_field('gpc_survey_delete_' . $row->id); submit_button('이 응답 삭제', 'delete', 'submit', false); echo '</form></details>';
        }
        if (!$rows) { echo '<p>아직 응답이 없습니다.</p>'; }
        echo wp_kses_post(paginate_links(array('base' => add_query_arg('paged', '%#%'), 'current' => $page, 'total' => (int) ceil($count / 20))));
        echo '</div>';
    }
    static function settings() { self::guard(); check_admin_referer('gpc_survey_settings'); update_option('gpc_education_survey_closed', !empty($_POST['closed'])); wp_safe_redirect(admin_url('admin.php?page=gpc-education-survey')); exit; }
    static function delete() {
        self::guard(); $id = isset($_POST['response_id']) ? absint($_POST['response_id']) : 0; check_admin_referer('gpc_survey_delete_' . $id);
        global $wpdb; $wpdb->delete(self::table(), array('id' => $id), array('%d')); wp_safe_redirect(admin_url('admin.php?page=gpc-education-survey')); exit;
    }
    static function local_time($date, $format = 'Y-m-d H:i') { return wp_date($format, strtotime($date . ' UTC'), new DateTimeZone('Asia/Seoul')); }
    static function csv_cell($value) { return preg_match('/^[\s\x{FEFF}]*[=+@\-]/u', $value) ? "'" . $value : $value; }
    static function export() {
        self::guard(); check_admin_referer('gpc_survey_export'); global $wpdb; nocache_headers();
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="gapyeong-education-survey.csv"');
        $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); $fields = self::schema()['fields'];
        $head = array('응답 번호', '제출 시각 (한국 시간)', '설문 버전'); foreach ($fields as $field) { $head[] = $field['number'] . '. ' . $field['title']; } fputcsv($out, $head);
        $last = 0; $table = self::table();
        do {
            $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE id > %d ORDER BY id ASC LIMIT 200", $last));
            foreach ($rows as $row) {
                $answers = json_decode($row->answers, true); $line = array((string) $row->id, self::local_time($row->submitted_at, 'Y-m-d H:i:s'), $row->schema_version);
                foreach ($fields as $field) { $line[] = self::csv_cell(isset($answers[$field['id']]) ? self::flatten($answers[$field['id']]) : ''); } fputcsv($out, $line); $last = (int) $row->id;
            }
        } while (count($rows) === 200);
        fclose($out); exit;
    }
}
register_activation_hook(__FILE__, array('GPC_Education_Survey', 'install'));
GPC_Education_Survey::init();
