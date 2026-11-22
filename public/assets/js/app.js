(() => {
  const sidebar = document.querySelector('#sidebar');
  const overlay = document.querySelector('#overlay');
  const toggle = document.querySelector('#sidebar-toggle');
  if (toggle && sidebar && overlay) {
    toggle.addEventListener('click', () => { sidebar.classList.add('open'); overlay.classList.add('show'); });
    overlay.addEventListener('click', () => { sidebar.classList.remove('open'); overlay.classList.remove('show'); });
  }
  document.querySelectorAll('[data-confirm]').forEach(el => el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm || 'Continue?')) e.preventDefault();
  }));
  document.querySelectorAll('[data-zoom-task]').forEach(el => el.addEventListener('click', () => {
    const target = document.querySelector(el.dataset.zoomTask);
    if (target) { target.open = true; target.scrollIntoView({behavior:'smooth',block:'center'}); }
  }));
  let moving = null;
  document.querySelectorAll('[data-task-id]').forEach(card => {
    card.addEventListener('dragstart', e => { moving = card.dataset.taskId; card.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', moving); });
    card.addEventListener('dragend', () => card.classList.remove('dragging'));
  });
  document.querySelectorAll('[data-drop-status]').forEach(col => {
    col.addEventListener('dragover', e => { e.preventDefault(); col.classList.add('dragover'); });
    col.addEventListener('dragleave', () => col.classList.remove('dragover'));
    col.addEventListener('drop', async e => {
      e.preventDefault(); col.classList.remove('dragover');
      const taskId = moving || e.dataTransfer.getData('text/plain');
      if (!taskId) return;
      const form = document.createElement('form'); form.method='post';form.action=window.location.pathname;
      const fields={csrf:document.querySelector('meta[name="csrf-token"]')?.content || '',action:'move_task',task_id:taskId,status:col.dataset.dropStatus};
      for (const [key,val] of Object.entries(fields)) { const input=document.createElement('input');input.type='hidden';input.name=key;input.value=val;form.appendChild(input); }
      document.body.appendChild(form);form.submit();
    });
  });
})();
