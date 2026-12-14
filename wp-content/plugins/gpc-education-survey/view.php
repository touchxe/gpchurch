<?php if (!defined('ABSPATH')) { exit; } ?>
<main id="gpc-survey" class="gpc-survey">
    <div class="gpc-survey-shell">
        <a class="gpc-back" href="<?php echo esc_url(home_url('/')); ?>">← 가평교회 홈</a>
        <header class="gpc-survey-intro">
            <p class="gpc-eyebrow">가평교회 · 지역사회 교육사업</p>
            <h1>우리 이웃에게 필요한 배움,<br>함께 생각해 주세요.</h1>
            <p class="gpc-lead">어린이 무료 영어교육부터 외국인 주민, 어르신, 청년과 지역주민을 위한 교육까지.<br>가평교회가 지역사회를 위해 할 수 있는 일을 여러분의 의견에서 시작합니다.</p>
            <div class="gpc-facts"><span>누구나 참여</span><span>이름·연락처 없이</span><span>17문항 · 모든 응답 선택</span></div>
        </header>
        <?php if ($success): ?>
        <section class="gpc-complete" tabindex="-1"><span class="gpc-check" aria-hidden="true">✓</span><h2>의견이 잘 전달되었습니다.</h2><p>응답이 교회 서버에 저장되었습니다.<br>이웃을 위한 배움을 준비하는 데 소중히 참고하겠습니다.</p><a href="<?php echo esc_url(home_url('/')); ?>" class="gpc-primary">교회 홈으로</a></section>
        <?php elseif (get_option('gpc_education_survey_closed')): ?>
        <section class="gpc-complete"><h2>설문 응답이 마감되었습니다.</h2><p>의견을 나누어 주신 모든 분께 감사드립니다.</p></section>
        <?php else: ?>
        <div class="gpc-survey-layout">
            <aside class="gpc-survey-guide" aria-label="설문 안내">
                <p class="gpc-guide-title">여러분의 생각을 들려주세요</p>
                <ol><?php foreach ($schema['sections'] as $index => $section): ?><li><a href="#gpc-section-<?php echo esc_attr($index); ?>"><span>0<?php echo esc_html($index + 1); ?></span><?php echo esc_html($section); ?></a></li><?php endforeach; ?></ol>
                <div class="gpc-progress-wrap" hidden><p><strong id="gpc-answered">0</strong> / 17문항 응답</p><progress id="gpc-progress" value="0" max="17" aria-label="응답한 문항 수"></progress></div>
                <p class="gpc-guide-note">답하기 어려운 문항은 건너뛰어도 괜찮습니다. 참여 의향은 신청이나 후원 약속으로 간주하지 않습니다.</p>
            </aside>
            <form id="gpc-survey-form" class="gpc-survey-form" method="post" action="<?php echo esc_url(self::url()); ?>" autocomplete="off">
                <input type="hidden" name="submission_id" value="<?php echo esc_attr($submission_id); ?>">
                <input type="hidden" name="issued" value="<?php echo esc_attr($issued); ?>">
                <input type="hidden" name="signature" value="<?php echo esc_attr(self::challenge($submission_id, $issued)); ?>">
                <div class="gpc-trap" aria-hidden="true"><label>이 칸은 비워 두세요<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="gpc-notice"><strong>편하게 답해 주세요.</strong><p>이름과 연락처는 묻지 않습니다. 자유 의견에도 본인이나 다른 사람을 알아볼 수 있는 이름, 연락처, 구체적인 개인정보를 적지 말아 주세요. 응답 내용은 교회 관리자만 열람할 수 있습니다.</p><p>‘잘 모르겠음’, ‘참여 어려움’ 등 단독 선택 항목은 다른 선택지와 함께 고를 수 없습니다.</p></div>
                <div id="gpc-form-errors" class="gpc-errors" role="alert" tabindex="-1" <?php if (!$errors) { echo 'hidden'; } ?>><?php foreach ($errors as $error) { echo '<p>' . esc_html($error) . '</p>'; } ?></div>
                <?php foreach ($schema['sections'] as $index => $section): ?>
                <section id="gpc-section-<?php echo esc_attr($index); ?>" class="gpc-survey-section" aria-labelledby="gpc-title-<?php echo esc_attr($index); ?>">
                    <header class="gpc-section-heading"><p>0<?php echo esc_html($index + 1); ?> / 04</p><h2 id="gpc-title-<?php echo esc_attr($index); ?>"><?php echo esc_html($section); ?></h2></header>
                    <?php foreach ($schema['fields'] as $field): if ($field['section'] !== $index) { continue; } $id = $field['id']; $selected = isset($raw[$id]) && is_array($raw[$id]) ? $raw[$id] : array(); ?>
                    <fieldset class="gpc-question" data-question="<?php echo esc_attr($field['number']); ?>" data-id="<?php echo esc_attr($id); ?>" data-max="<?php echo esc_attr($field['max']); ?>">
                        <legend><span class="gpc-number"><?php echo esc_html($field['number']); ?><?php if ($id === 'q4_age') { echo '-2'; } ?></span><span><?php echo esc_html($field['title']); ?></span></legend>
                        <div class="gpc-question-meta"><?php echo $field['options'] ? ($field['max'] === 1 ? '1개 선택' : ($field['max'] ? '최대 ' . esc_html($field['max']) . '개 선택' : '해당 항목 모두 선택')) : '자유 응답'; ?> · 선택 사항<?php if ($field['max'] === 1): ?><button type="button" class="gpc-clear" hidden>선택 해제</button><?php endif; ?></div>
                        <?php if ($field['help']): ?><p class="gpc-question-help"><?php echo esc_html($field['help']); ?></p><?php endif; ?>
                        <div class="gpc-options">
                        <?php foreach ($field['options'] as $option_index => $option): $input_id = 'gpc-' . $id . '-' . $option_index; ?>
                            <label class="gpc-option" for="<?php echo esc_attr($input_id); ?>"><input id="<?php echo esc_attr($input_id); ?>" type="<?php echo $field['max'] === 1 ? 'radio' : 'checkbox'; ?>" name="<?php echo esc_attr($id); ?>[]" value="<?php echo esc_attr($option); ?>" <?php checked(in_array($option, $selected, true)); ?> data-exclusive="<?php echo in_array($option, $field['exclusive'], true) ? '1' : '0'; ?>"><span><?php echo esc_html($option); ?></span></label>
                        <?php endforeach; ?>
                        </div>
                        <?php if (in_array('기타', $field['options'], true)): ?><div class="gpc-other"><label for="gpc-<?php echo esc_attr($id); ?>-other">기타 의견 <span>(선택)</span></label><input id="gpc-<?php echo esc_attr($id); ?>-other" name="<?php echo esc_attr($id); ?>_other" type="text" maxlength="2000" value="<?php echo esc_attr(isset($raw[$id . '_other']) && is_string($raw[$id . '_other']) ? $raw[$id . '_other'] : ''); ?>" placeholder="‘기타’를 선택한 경우 적어 주세요"></div><?php endif; ?>
                        <?php if ($field['note']): ?><div class="gpc-note"><label for="gpc-<?php echo esc_attr($id); ?>-note"><?php echo esc_html($field['note']); ?> <span>(선택 · 최대 2,000자)</span></label><textarea id="gpc-<?php echo esc_attr($id); ?>-note" name="<?php echo esc_attr($id); ?>_note" rows="<?php echo $id === 'q17' || $id === 'q3' ? '4' : '2'; ?>" maxlength="2000" placeholder="개인정보를 제외하고 자유롭게 적어 주세요"><?php echo esc_textarea(isset($raw[$id . '_note']) && is_string($raw[$id . '_note']) ? $raw[$id . '_note'] : ''); ?></textarea></div><?php endif; ?>
                        <p class="gpc-field-status" role="status"></p>
                    </fieldset>
                    <?php endforeach; ?>
                </section>
                <?php endforeach; ?>
                <footer class="gpc-submit-area"><h2>함께 생각해 주셔서 감사합니다.</h2><p>응답은 교육사업 검토에 참고합니다.<br>제출 버튼을 누르면 응답이 저장됩니다.</p><button class="gpc-primary" id="gpc-submit" type="submit">설문 응답 제출하기 <span aria-hidden="true">→</span></button><p id="gpc-submit-status" role="status"></p><small>모든 문항은 선택 사항입니다. 한 문항 이상 응답해 주세요.</small></footer>
            </form>
            <section id="gpc-js-complete" class="gpc-complete" hidden tabindex="-1"><span class="gpc-check" aria-hidden="true">✓</span><h2>의견이 잘 전달되었습니다.</h2><p>응답이 교회 서버에 저장되었습니다.<br>이웃을 위한 배움을 준비하는 데 소중히 참고하겠습니다.</p><a class="gpc-primary" href="<?php echo esc_url(home_url('/')); ?>">교회 홈으로</a></section>
        </div>
        <?php endif; ?>
    </div>
</main>
