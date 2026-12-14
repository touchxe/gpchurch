(() => {
  'use strict';
  const form = document.querySelector('#gpc-survey-form');
  if (!form) return;
  const questions = [...form.querySelectorAll('.gpc-question')];
  const errorBox = form.querySelector('#gpc-form-errors');
  const button = form.querySelector('#gpc-submit');
  const status = form.querySelector('#gpc-submit-status');
  const showErrors = (messages) => {
    errorBox.replaceChildren(...messages.map(message => {
      const p = document.createElement('p'); p.textContent = message; return p;
    }));
    errorBox.hidden = !messages.length;
    if (messages.length) { errorBox.focus(); errorBox.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
  };
  const update = () => {
    const answered = new Set();
    questions.forEach(question => {
      const selected = [...question.querySelectorAll('.gpc-option input:checked')];
      const note = question.querySelector('textarea');
      if (selected.length || (note && note.value.trim())) answered.add(question.dataset.question);
      const other = question.querySelector('.gpc-other');
      if (other) {
        const enabled = selected.some(input => input.value === '기타');
        other.hidden = !enabled;
        other.querySelector('input').disabled = !enabled;
      }
      const clear = question.querySelector('.gpc-clear');
      if (clear) clear.hidden = !selected.length;
    });
    document.querySelector('#gpc-answered').textContent = String(answered.size);
    document.querySelector('#gpc-progress').value = answered.size;
  };
  document.querySelector('.gpc-progress-wrap').hidden = false;
  questions.forEach(question => {
    const inputs = [...question.querySelectorAll('.gpc-option input')];
    const max = Number(question.dataset.max);
    const fieldStatus = question.querySelector('.gpc-field-status');
    inputs.forEach(input => input.addEventListener('change', () => {
      fieldStatus.textContent = '';
      if (input.checked) {
        if (input.dataset.exclusive === '1') {
          inputs.forEach(other => { if (other !== input) other.checked = false; });
        } else {
          inputs.forEach(other => { if (other.dataset.exclusive === '1') other.checked = false; });
        }
        if (max && inputs.filter(other => other.checked).length > max) {
          input.checked = false;
          fieldStatus.textContent = `최대 ${max}개까지 선택할 수 있습니다. 기존 선택을 해제한 후 골라 주세요.`;
        }
        if (question.dataset.id === 'q3') question.querySelector('textarea').value = '';
      }
      update();
    }));
    const clear = question.querySelector('.gpc-clear');
    if (clear) clear.addEventListener('click', () => { inputs.forEach(input => { input.checked = false; }); update(); });
    const note = question.querySelector('textarea');
    if (note) note.addEventListener('input', () => {
      if (question.dataset.id === 'q3' && note.value.trim()) inputs.forEach(input => { input.checked = false; });
      update();
    });
  });
  update();
  let submitting = false;
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submitting) return;
    const data = new FormData(form);
    if (!questions.some(q => q.querySelector('.gpc-option input:checked') || (q.querySelector('textarea')?.value.trim()))) {
      showErrors(['한 문항 이상 응답한 후 제출해 주세요. 나머지 문항은 건너뛰어도 됩니다.']); return;
    }
    submitting = true; button.disabled = true; button.textContent = '응답을 저장하고 있습니다…'; status.textContent = ''; showErrors([]);
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 30000);
    try {
      const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' }, credentials: 'omit', signal: controller.signal });
      const result = await response.json();
      if (!response.ok || !result.success) { showErrors(result.errors || ['저장하지 못했습니다. 잠시 후 다시 제출해 주세요.']); return; }
      form.hidden = true;
      document.querySelector('.gpc-survey-guide').hidden = true;
      const complete = document.querySelector('#gpc-js-complete');
      complete.hidden = false; complete.focus(); complete.scrollIntoView({ block: 'center', behavior: 'smooth' });
    } catch (error) {
      showErrors(['서버의 저장 결과를 확인하지 못했습니다. 입력 내용은 유지됩니다. 연결을 확인하고 다시 제출해 주세요. 같은 응답은 중복 저장되지 않습니다.']);
    } finally {
      clearTimeout(timer); submitting = false; button.disabled = false; button.textContent = '설문 응답 제출하기 →';
    }
  });
})();
