(function() {
  const timerEl = document.getElementById('examTimer');
  const displayEl = document.getElementById('timerDisplay');
  if (!timerEl || !displayEl) return;

  const durationMinutes = parseInt(timerEl.dataset.duration) || 30;
  const examId = document.querySelector('input[name="exam_id"]');
  const storageKey = examId ? 'exam_timer_' + examId.value : 'exam_timer_default';

  let remaining = durationMinutes * 60;

  const saved = sessionStorage.getItem(storageKey);
  if (saved) {
    const parsed = JSON.parse(saved);
    if (parsed.remaining > 0 && parsed.timestamp) {
      const elapsed = Math.floor((Date.now() - parsed.timestamp) / 1000);
      remaining = Math.max(0, parsed.remaining - elapsed);
    }
  }

  let warningShown5 = false;
  let warningShown1 = false;

  function updateDisplay() {
    const mins = Math.floor(remaining / 60);
    const secs = remaining % 60;
    displayEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');

    if (remaining <= 60 && !warningShown1) {
      warningShown1 = true;
      timerEl.classList.remove('bg-warning');
      timerEl.classList.add('bg-danger');
      if (typeof toastr !== 'undefined') {
        toastr.warning('1 minute remaining!');
      }
    } else if (remaining <= 300 && !warningShown5) {
      warningShown5 = true;
      timerEl.classList.remove('bg-danger');
      timerEl.classList.add('bg-warning');
      if (typeof toastr !== 'undefined') {
        toastr.warning('5 minutes remaining!');
      }
    }
  }

  function saveState() {
    sessionStorage.setItem(storageKey, JSON.stringify({
      remaining: remaining,
      timestamp: Date.now()
    }));
  }

  function tick() {
    remaining--;
    if (remaining <= 0) {
      remaining = 0;
      updateDisplay();
      clearInterval(interval);
      sessionStorage.removeItem(storageKey);
      if (typeof toastr !== 'undefined') {
        toastr.error('Time is up! Submitting exam...');
      }
      setTimeout(function() {
        if (typeof submitExam === 'function') {
          submitExam();
        }
      }, 1000);
      return;
    }
    updateDisplay();
    saveState();
  }

  updateDisplay();
  saveState();
  const interval = setInterval(tick, 1000);
})();
