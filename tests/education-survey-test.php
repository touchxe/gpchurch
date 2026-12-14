<?php
// Run outside WordPress: php tests/education-survey-test.php
const ABSPATH = '/test/'; const DAY_IN_SECONDS = 86400;
function add_action(...$args) {}
function register_activation_hook(...$args) {}
function get_option($key) { return false; }
function wp_salt($key) { return 'test-only-salt'; }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function wp_json_encode($value, $flags = 0) { return json_encode($value, $flags); }
function current_time($type, $gmt = false) { return gmdate('Y-m-d H:i:s'); }
require dirname(__DIR__) . '/wp-content/plugins/gpc-education-survey/gpc-education-survey.php';
function verify($condition, $message) { if (!$condition) { throw new RuntimeException($message); } echo "PASS: $message\n"; }
function valid($raw) { return count(GPC_Education_Survey::validate($raw)[1]) === 0; }
verify(!valid(array()), 'An empty survey cannot create a blank response');
verify(valid(array('q1' => array('매우 필요함'))), 'Unanswered questions are optional');
verify(!valid(array('q1' => array('매우 필요함', '보통임'))), 'Radio max is enforced on server');
verify(!valid(array('q2' => array('어린이 교육: 무료 영어·독서·기초학습', '외국인 주민 교육: 생활 한국어·지역 적응', '어르신 교육: 스마트폰·키오스크 등 생활 디지털 교육'))), 'Multi choice max is enforced on server');
verify(!valid(array('q2' => array('잘 모르겠음', '기타'))), 'Exclusive options cannot accompany another option');
verify(!valid(array('q1' => array('injected-value'))), 'Unknown options are rejected');
verify(!valid(array('q1' => '보통임')), 'Malformed scalar selection is rejected');
verify(!valid(array('q1' => array(array('보통임')))), 'Nested input is rejected without a PHP error');
verify(!valid(array('q17_note' => array('bad'))), 'Malformed free text is rejected');
verify(!valid(array('q3' => array('특별히 아는 사례 없음'), 'q3_note' => '직접 본 사례')), 'No case and a narrative cannot coexist');
verify(!valid(array('q17_note' => str_repeat('가', 2001))), 'Unicode character limit is enforced');
verify(valid(array('q17_note' => str_repeat('가', 2000))), '2000 Korean characters are accepted');
$answers = GPC_Education_Survey::validate(array('q2'=>array('기타'),'q2_other'=>'독서 모임','q17_note'=>'<script>alert(1)</script>교육'))[0];
verify($answers['q2']['other']==='독서 모임' && strpos($answers['q17']['note'], '<script>') === false, 'Other text is retained and HTML is stripped');
verify(GPC_Education_Survey::validate(array('q1'=>array('보통임'), 'q2_other'=>'unselected'))[0]['q2']['other'] === '', 'Unselected other text is ignored');
verify(GPC_Education_Survey::csv_cell(" \t=1+1") === "' \t=1+1", 'CSV spreadsheet formulas are neutralized');
verify(GPC_Education_Survey::csv_cell('평범한 의견') === '평범한 의견', 'Korean export text is preserved');
class SurveyDB {
    public $prefix = 'wp_'; public $rows = array(); public $fail = false;
    function prepare($sql, $id) { return $id; }
    function get_var($id) { return isset($this->rows[$id]) ? 1 : null; }
    function insert($table, $data, $formats) { if ($this->fail) { return false; } $this->rows[$data['submission_id']] = $data; return 1; }
}
$wpdb = new SurveyDB();
$id = '12345678-1234-4234-8234-123456789abc'; $issued = time();
$raw = array('submission_id'=>$id, 'issued'=>$issued, 'signature'=>GPC_Education_Survey::challenge($id,$issued), 'q17_note'=>'검증 응답');
verify(GPC_Education_Survey::submit($raw)[0], 'Valid anonymous response reaches durable insert');
verify(GPC_Education_Survey::submit($raw)[0] && count($wpdb->rows) === 1, 'Retry of the same signed form is idempotent');
$bad = $raw; $bad['signature'] = 'tampered'; verify(!GPC_Education_Survey::submit($bad)[0], 'A tampered signature cannot save');
$bad = $raw; $bad['issued'] = time()-DAY_IN_SECONDS-1; $bad['signature']=GPC_Education_Survey::challenge($id,$bad['issued']); verify(!GPC_Education_Survey::submit($bad)[0], 'Expired forms cannot save');
$bad = $raw; $bad['website']='spam'; verify(!GPC_Education_Survey::submit($bad)[0], 'Honeypot submissions cannot save');
$wpdb->rows=array(); $wpdb->fail=true; verify(!GPC_Education_Survey::submit($raw)[0], 'Failed database writes cannot display success');
echo "All survey tests passed.\n";
