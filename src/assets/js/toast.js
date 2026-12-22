class Toast {
  static _containers = {};

  static _getContainer(position = 'bottom-right') {
    if (Toast._containers[position]) return Toast._containers[position];

    const [v, h] = position.split('-');
    const el = document.createElement('div');
    const isTop = v === 'top';
    const isCenter = h === 'center';

    el.style.cssText = `
      position: fixed;
      ${isTop ? 'top: 24px' : 'bottom: 24px'};
      ${isCenter ? 'left: 50%; transform: translateX(-50%)' : h === 'left' ? 'left: 24px' : 'right: 24px'};
      display: flex;
      flex-direction: ${isTop ? 'column' : 'column-reverse'};
      align-items: ${isCenter ? 'center' : h === 'left' ? 'flex-start' : 'flex-end'};
      gap: 10px;
      z-index: 9999;
      pointer-events: none;
    `;
    document.body.appendChild(el);
    Toast._containers[position] = el;
    return el;
  }

  static _injectStyles() {
    if (document.getElementById('__toast-styles')) return;
    const style = document.createElement('style');
    style.id = '__toast-styles';
    style.textContent = `
      @keyframes __toast-in-up {
        from { opacity: 0; transform: translateY(12px) scale(0.97); }
        to   { opacity: 1; transform: translateY(0)    scale(1);    }
      }
      @keyframes __toast-in-down {
        from { opacity: 0; transform: translateY(-12px) scale(0.97); }
        to   { opacity: 1; transform: translateY(0)     scale(1);    }
      }
      @keyframes __toast-out {
        from { opacity: 1; transform: translateY(0)   scale(1);    max-height: 120px; }
        to   { opacity: 0; transform: translateY(8px) scale(0.97); max-height: 0;     }
      }
      .__toast {
        pointer-events: all;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #ebebeb;
        color: #12121b;
        border-radius: 10px;
        padding: 12px 14px;
        min-width: 280px;
        max-width: 360px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.35);
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        font-size: 13px;
        line-height: 1.45;
        overflow: hidden;
      }
      .__toast.--anim-up   { animation: __toast-in-up   0.22s cubic-bezier(.22,.61,.36,1) forwards; }
      .__toast.--anim-down { animation: __toast-in-down 0.22s cubic-bezier(.22,.61,.36,1) forwards; }
      .__toast.--closing   { animation: __toast-out 0.25s ease forwards; }
      .__toast-icon {
        flex-shrink: 0;
        width: 18px;
        height: 18px;
        margin-top: 1px;
      }
      .__toast-body { flex: 1; }
      .__toast-title {
        font-weight: 600;
        font-size: 13px;
        color: #080808;
        margin-bottom: 2px;
      }
      .__toast-message {
        color: #2b2b2b;
        font-size: 12.5px;
      }
      .__toast-close {
        background: none;
        border: none;
        cursor: pointer;
        padding: 0;
        color: #6b6c7a;
        line-height: 1;
        font-size: 16px;
        flex-shrink: 0;
        transition: color 0.15s;
        align-self: flex-start;
      }
      .__toast-close:hover { color: #1a1a1a; }
      .__toast.--info    { border-left: 3px solid #4a7fff; }
      .__toast.--success { border-left: 3px solid #3ecf8e; }
      .__toast.--warning { border-left: 3px solid #f5a623; }
      .__toast.--error   { border-left: 3px solid #f56565; }
      .__toast.--update  { border-left: 3px solid #7b61ff; }
    `;
    document.head.appendChild(style);
  }

  static _icons = {
    info: `<svg class="__toast-icon" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="8.5" stroke="#4a7fff" stroke-width="1.5"/><line x1="10" y1="9" x2="10" y2="14" stroke="#4a7fff" stroke-width="1.5" stroke-linecap="round"/><circle cx="10" cy="6.5" r="0.75" fill="#4a7fff"/></svg>`,
    success: `<svg class="__toast-icon" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="8.5" stroke="#3ecf8e" stroke-width="1.5"/><polyline points="6.5,10.5 9,13 13.5,8" stroke="#3ecf8e" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>`,
    warning: `<svg class="__toast-icon" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10 3L18 17H2L10 3Z" stroke="#f5a623" stroke-width="1.5" stroke-linejoin="round"/><line x1="10" y1="9" x2="10" y2="13" stroke="#f5a623" stroke-width="1.5" stroke-linecap="round"/><circle cx="10" cy="15" r="0.75" fill="#f5a623"/></svg>`,
    error: `<svg class="__toast-icon" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="8.5" stroke="#f56565" stroke-width="1.5"/><line x1="7.5" y1="7.5" x2="12.5" y2="12.5" stroke="#f56565" stroke-width="1.5" stroke-linecap="round"/><line x1="12.5" y1="7.5" x2="7.5" y2="12.5" stroke="#f56565" stroke-width="1.5" stroke-linecap="round"/></svg>`,
    update: `<svg class="__toast-icon" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="8.5" stroke="#7b61ff" stroke-width="1.5"/><line x1="10" y1="9" x2="10" y2="14" stroke="#7b61ff" stroke-width="1.5" stroke-linecap="round"/><circle cx="10" cy="6.5" r="0.75" fill="#7b61ff"/></svg>`,
  };

  /**
   * Show a toast notification.
   *
   * @param {Object} options
   * @param {string} options.title      - Bold heading line
   * @param {string} options.message    - Subtitle / description
   * @param {'info'|'success'|'warning'|'error'|'update'} [options.type='info']
   * @param {number}  [options.duration=4000]  - Auto-dismiss ms. 0 = never
   * @param {boolean} [options.closable=true]  - Show ✕ button
   * @param {'top-left'|'top-center'|'top-right'|'bottom-left'|'bottom-center'|'bottom-right'} [options.position='bottom-right']
   */
  static show({ title = '', message = '', type = 'info', duration = 4000, closable = true, position = 'bottom-right' } = {}) {
    Toast._injectStyles();
    const container = Toast._getContainer(position);
    const isTop = position.startsWith('top');

    const el = document.createElement('div');
    el.className = `__toast --${type} ${isTop ? '--anim-down' : '--anim-up'}`;
    el.innerHTML = `
      ${Toast._icons[type] ?? Toast._icons.info}
      <div class="__toast-body">
        ${title ? `<div class="__toast-title">${title}</div>` : ''}
        ${message ? `<div class="__toast-message">${message}</div>` : ''}
      </div>
      ${closable ? `<button class="__toast-close" aria-label="Cerrar">✕</button>` : ''}
    `;

    const dismiss = () => {
      el.classList.add('--closing');
      el.addEventListener('animationend', () => el.remove(), { once: true });
    };

    if (closable) el.querySelector('.__toast-close').addEventListener('click', dismiss);
    if (duration > 0) setTimeout(dismiss, duration);

    container.appendChild(el);
    return { dismiss };
  }

  // ── Shortcuts ──────────────────────────────────────────────────────────────
  static info(title, message, opts = {}) { return Toast.show({ title, message, type: 'info', ...opts }); }
  static success(title, message, opts = {}) { return Toast.show({ title, message, type: 'success', ...opts }); }
  static warning(title, message, opts = {}) { return Toast.show({ title, message, type: 'warning', ...opts }); }
  static error(title, message, opts = {}) { return Toast.show({ title, message, type: 'error', ...opts }); }
  static update(title, message, opts = {}) { return Toast.show({ title, message, type: 'update', ...opts }); }
}