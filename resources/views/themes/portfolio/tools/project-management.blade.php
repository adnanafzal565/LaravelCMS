@extends('theme::layouts.app')

@section('content')

  @php
    $pm_user = auth()->user();
    $pm_is_admin = $pm_user != null && $pm_user->is_super_admin();
  @endphp

  @if (!$pm_is_admin)

    <div class="alert alert-warning">
      This tool is available to administrators only.
      @guest
        <a href="{{ route('login') }}">Login</a> to continue.
      @endguest
    </div>

  @else

    <div class="container" style="margin-top: 30px;
      margin-bottom: 30px;">
      <div class="row">
        <div class="col-12">
          <div id="pm-root">
            <p class="text-muted">Loading…</p>
          </div>
        </div>
      </div>
    </div>

    @php
      $config = [
        "mode" => "admin",
        "apiBase" => url("/tools/project-management/api"),
        "csrf" => csrf_token(),
        "currencies" => \App\Http\Controllers\ProjectManagementController::CURRENCIES,
      ];
    @endphp

    <input type="hidden" id="pm-config" value="{{ json_encode($config) }}" />

    <script>
      window.PM_CONFIG = JSON.parse(document.getElementById("pm-config").value);
    </script>

    <script type="text/babel">
      /* public/js/tools/project-management.jsx
       * One React app, two modes (set by window.PM_CONFIG.mode):
       *   "admin"  - full CRUD + comments + share links (super admin only, enforced by the server)
       *   "shared" - read-only view of one project's tasks and comments (client link)
       *
       * Styling: every style comes from the single `style` object below. It uses the CSS variables
       * defined in public/css/home.css, so that stylesheet must be loaded on the page.
       */

      const CFG = window.PM_CONFIG;
      const IS_ADMIN = CFG.mode === 'admin';

      /* ------------------------------- styles ------------------------------- */

      const style = {
        // buttons (combine with cx: base + one variant [+ small] [+ disabled])
        btn: { display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: 8, padding: '10px 18px', borderRadius: 'var(--radius-sm)', border: '1px solid transparent', fontFamily: 'var(--font-body)', fontSize: '.92rem', fontWeight: 600, lineHeight: 1, cursor: 'pointer', textDecoration: 'none', whiteSpace: 'nowrap' },
        btnSm: { padding: '7px 12px', fontSize: '.85rem' },
        btnPrimary: { background: 'var(--accent)', color: '#fff', borderColor: 'var(--accent)' },
        btnGhost: { background: '#fff', color: 'var(--ink)', borderColor: '#c9d0da' },
        btnOutline: { background: '#fff', color: 'var(--accent-ink)', borderColor: 'var(--accent)' },
        btnDanger: { background: '#fff', color: '#b3261e', borderColor: '#e3b4b0' },
        disabled: { opacity: 0.55, cursor: 'not-allowed' },
        mrAuto: { marginRight: 'auto' },
        mr: { marginRight: 6 },

        // badges
        badge: { display: 'inline-block', padding: '3px 12px', borderRadius: 999, fontSize: '.78rem', fontWeight: 600, whiteSpace: 'nowrap' },
        badgePending: { background: 'var(--bg-tint)', color: 'var(--muted)', border: '1px solid var(--line)' },
        badgeProgress: { background: 'var(--accent-wash)', color: 'var(--accent-ink)', border: '1px solid #d9ddf7' },
        badgeDone: { background: '#dff3e9', color: '#146b45', border: '1px solid #bfe3d0' },
        countBadge: { display: 'inline-block', marginLeft: 8, padding: '2px 10px', borderRadius: 999, fontSize: '.78rem', background: 'var(--bg-tint)', color: 'var(--ink-soft)', border: '1px solid var(--line)' },

        // alerts
        alert: { display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: 12, padding: '12px 16px', marginBottom: 16, borderRadius: 'var(--radius-sm)', border: '1px solid', fontSize: '.95rem' },
        alert_success: { background: '#e6f5ed', borderColor: '#bfe3d0', color: '#146b45' },
        alert_info: { background: 'var(--accent-wash)', borderColor: '#d9ddf7', color: 'var(--accent-ink)' },
        alert_warning: { background: '#fdf0d5', borderColor: '#f0d9a0', color: '#8a5a00' },
        alert_danger: { background: '#fdecea', borderColor: '#f3c4bf', color: '#b3261e' },
        close: { background: 'transparent', border: 0, padding: '0 4px', fontSize: '1.4rem', lineHeight: 1, color: 'inherit', cursor: 'pointer' },

        // text
        muted: { color: 'var(--muted)' },
        small: { fontSize: '.88rem' },
        preWrap: { whiteSpace: 'pre-wrap' },
        heading: { margin: 0, fontFamily: 'var(--font-display)', fontWeight: 600, letterSpacing: '-.015em', lineHeight: 1.15, color: 'var(--ink)' },
        pageTitle: { fontSize: 'clamp(1.7rem, 3vw, 2.3rem)', marginBottom: 8 },
        link: { color: 'var(--accent-ink)', fontWeight: 600, textDecoration: 'none' },
        empty: { textAlign: 'center', color: 'var(--muted)', padding: '32px 16px' },
        mb4: { marginBottom: 28 },

        // modal
        overlay: { position: 'fixed', inset: 0, zIndex: 1000, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 16, background: 'rgba(22, 27, 38, .45)' },
        dialog: { display: 'flex', flexDirection: 'column', width: '100%', maxWidth: 820, maxHeight: 'calc(100vh - 32px)', background: '#fff', border: '1px solid var(--line)', borderRadius: 'var(--radius)', boxShadow: 'var(--shadow)' },
        modalHeader: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 16, padding: '18px 24px', borderBottom: '1px solid var(--line)' },
        modalTitle: { fontSize: '1.35rem' },
        modalBody: { flex: '1 1 auto', overflowY: 'auto', padding: 24 },
        modalFooter: { display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'flex-end', gap: 10, padding: '16px 24px', borderTop: '1px solid var(--line)', background: 'var(--bg-tint)', borderRadius: '0 0 var(--radius) var(--radius)' },

        // forms
        formGrid: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 16 },
        formGridWide: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(260px, 1fr))', gap: 16 },
        fullRow: { gridColumn: '1 / -1' },
        field: { display: 'grid', gap: 6, alignContent: 'start' },
        label: { fontSize: '.9rem', fontWeight: 600, color: 'var(--ink)' },
        input: { width: '100%', padding: '11px 14px', fontFamily: 'var(--font-body)', fontSize: '.95rem', color: 'var(--ink)', background: '#fff', border: '1px solid #c9d0da', borderRadius: 'var(--radius-sm)' },
        inputSm: { padding: '7px 10px', fontSize: '.88rem' },
        textarea: { resize: 'vertical' },
        mt: { marginTop: 8 },
        help: { fontSize: '.85rem', color: 'var(--muted)' },

        // detail list (task view)
        dl: { display: 'grid', gridTemplateColumns: 'minmax(110px, 160px) 1fr', gap: '12px 16px', margin: '0 0 28px' },
        dt: { margin: 0, fontSize: '.9rem', fontWeight: 600, color: 'var(--muted)' },
        dd: { margin: 0, color: 'var(--ink)' },

        // comments
        subheading: { fontSize: '1.15rem', paddingTop: 20, marginBottom: 16, borderTop: '1px solid var(--line)' },
        commentForm: { marginBottom: 20 },
        commentActions: { display: 'flex', alignItems: 'center', flexWrap: 'wrap', gap: 14, marginTop: 10 },
        comment: { padding: '12px 16px', marginBottom: 10, background: 'var(--bg-tint)', border: '1px solid var(--line)', borderRadius: 'var(--radius-sm)' },
        commentMeta: { marginBottom: 4, fontSize: '.85rem', color: 'var(--muted)' },

        // share manager card
        card: { marginBottom: 28, background: '#fff', border: '1px solid var(--line)', borderRadius: 'var(--radius)' },
        cardHeader: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12, padding: '14px 20px', fontWeight: 600 },
        cardBody: { padding: '4px 20px 20px' },
        shareRow: { display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 12, marginBottom: 12 },
        shareName: { flex: '1 1 200px' },
        shareLink: { flex: '2 1 260px' },
        shareActions: { display: 'flex', gap: 8 },

        // filters
        filters: { display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 12, marginBottom: 20 },
        filterSearch: { flex: '2 1 220px' },
        filterSelect: { flex: '1 1 160px' },
        filterAction: { marginLeft: 'auto' },

        // table
        tableWrap: { overflowX: 'auto', background: '#fff', border: '1px solid var(--line)', borderRadius: 'var(--radius)' },
        table: { width: '100%', borderCollapse: 'collapse', fontSize: '.95rem' },
        th: { padding: '12px 14px', textAlign: 'left', fontSize: '.82rem', fontWeight: 600, color: 'var(--muted)', background: 'var(--bg-tint)', borderBottom: '1px solid var(--line)', whiteSpace: 'nowrap' },
        td: { padding: '14px', borderTop: '1px solid var(--line)', verticalAlign: 'middle', color: 'var(--ink-soft)' },
        tdFirst: { borderTop: 0 },
        right: { textAlign: 'right' },
        nowrap: { whiteSpace: 'nowrap' },
        overdue: { color: '#b3261e', fontWeight: 600 },
      };

      // Merge style pieces; falsy parts (e.g. `disabled && style.disabled`) are skipped.
      const cx = (...parts) => Object.assign({}, ...parts);

      const STATUSES = {
        pending: { label: 'Pending', badge: style.badgePending },
        in_progress: { label: 'In Progress', badge: style.badgeProgress },
        done: { label: 'Done', badge: style.badgeDone },
      };

      /* ------------------------------ helpers ------------------------------ */

      function todayStr() {
        const d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
      }

      function fmtDate(v) {
        if (!v) return '—';
        const d = new Date(String(v).slice(0, 10) + 'T00:00:00');
        return isNaN(d) ? '—' : d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
      }

      // Timestamps are stored in UTC ("YYYY-MM-DD HH:MM:SS"); show them in the viewer's timezone
      function fmtDateTime(v) {
        if (!v) return '';
        const d = new Date(String(v).replace(' ', 'T') + 'Z');
        return isNaN(d) ? String(v) : d.toLocaleString();
      }

      function fmtMoney(price, currency) {
        if (price === null || price === undefined || price === '') return '—';
        try {
          return new Intl.NumberFormat(undefined, { style: 'currency', currency: currency }).format(Number(price));
        } catch (e) {
          return currency + ' ' + price;
        }
      }

      async function request(method, url, body) {
        const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (IS_ADMIN) headers['X-CSRF-TOKEN'] = CFG.csrf;
        if (body !== undefined) headers['Content-Type'] = 'application/json';

        const res = await fetch(url, {
          method: method,
          headers: headers,
          credentials: 'same-origin',
          body: body !== undefined ? JSON.stringify(body) : undefined,
        });

        let json = null;
        try { json = await res.json(); } catch (e) { /* not JSON */ }

        if (!json) throw new Error('Unexpected server response (' + res.status + ').');
        if (!res.ok || json.status !== 'success') throw new Error(json.message || 'Request failed.');

        return json;
      }

      const api = (method, path, body) => request(method, CFG.apiBase + path, body);

      /* ---------------------------- small pieces ---------------------------- */

      function StatusBadge({ status }) {
        const s = STATUSES[status] || STATUSES.pending;
        return <span style={cx(style.badge, s.badge)}>{s.label}</span>;
      }

      function Alert({ type, onClose, children }) {
        return (
          <div style={cx(style.alert, style['alert_' + type])} role="alert">
            <span>{children}</span>
            {onClose && <button type="button" style={style.close} aria-label="Close" onClick={onClose}>×</button>}
          </div>
        );
      }

      function Modal({ title, onClose, footer, children, closeOnBackdrop = true }) {
        React.useEffect(() => {
          const onKey = (e) => { if (e.key === 'Escape') onClose(); };
          const previousOverflow = document.body.style.overflow;
          document.addEventListener('keydown', onKey);
          document.body.style.overflow = 'hidden';
          return () => {
            document.removeEventListener('keydown', onKey);
            document.body.style.overflow = previousOverflow;
          };
        }, []);

        return (
          <div
            style={style.overlay}
            role="dialog"
            aria-modal="true"
            onMouseDown={(e) => { if (closeOnBackdrop && e.target === e.currentTarget) onClose(); }}
          >
            <div style={style.dialog}>
              <div style={style.modalHeader}>
                <h2 style={cx(style.heading, style.modalTitle)}>{title}</h2>
                <button type="button" style={style.close} aria-label="Close" onClick={onClose}>×</button>
              </div>
              <div style={style.modalBody}>{children}</div>
              {footer && <div style={style.modalFooter}>{footer}</div>}
            </div>
          </div>
        );
      }

      /* ------------------------------ task form ------------------------------ */

      function TaskForm({ task, clients, projects, onSaved, onCancel }) {
        const editing = !!task;

        const [f, setF] = React.useState(() => ({
          title: task ? task.title : '',
          description: task && task.description ? task.description : '',
          client_id: task ? String(task.client_id) : '',
          new_client_name: '',
          client_email: task && task.client_email ? task.client_email : '',
          project_id: task ? String(task.project_id) : '',
          new_project_name: '',
          status: task ? task.status : 'pending',
          start_date: task && task.start_date ? String(task.start_date).slice(0, 10) : '',
          end_date: task && task.end_date ? String(task.end_date).slice(0, 10) : '',
          deadline: task && task.deadline ? String(task.deadline).slice(0, 10) : '',
          price: task && task.price !== null ? task.price : '',
          currency: task ? task.currency : CFG.currencies[0],
        }));
        const [saving, setSaving] = React.useState(false);
        const [error, setError] = React.useState('');

        const set = (key) => (e) => {
          const value = e.target.value;
          setF((prev) => ({ ...prev, [key]: value }));
        };

        const emailOf = (clientId) => {
          const c = clients.find((x) => String(x.id) === String(clientId));
          return c && c.email ? c.email : '';
        };

        // Picking an existing client loads that client's saved email
        const onClientSelect = (e) => {
          const id = e.target.value;
          setF((prev) => ({ ...prev, client_id: id, client_email: emailOf(id) }));
        };

        // Typing a new client name clears the email field (it would belong to the previously
        // selected client); clearing the name again restores the selected client's email.
        const onNewClientName = (e) => {
          const value = e.target.value;

          setF((prev) => {
            const had = prev.new_client_name.trim() !== '';
            const has = value.trim() !== '';
            let email = prev.client_email;

            if (!had && has) email = '';
            if (had && !has) email = emailOf(prev.client_id);

            return { ...prev, new_client_name: value, client_email: email };
          });
        };

        const hasNewClient = f.new_client_name.trim() !== '';
        const hasNewProject = f.new_project_name.trim() !== '';

        const submit = async (e) => {
          e.preventDefault();
          setSaving(true);
          setError('');

          try {
            const json = editing
              ? await api('PUT', '/tasks/' + task.id, f)
              : await api('POST', '/tasks', f);
            onSaved(json.data, json);
          } catch (err) {
            setError(err.message);
            setSaving(false);
          }
        };

        return (
          <Modal
            title={editing ? 'Edit Task' : 'New Task'}
            onClose={onCancel}
            closeOnBackdrop={false}
            footer={
              <>
                <button type="button" style={cx(style.btn, style.btnGhost, saving && style.disabled)} onClick={onCancel} disabled={saving}>Cancel</button>
                <button type="submit" form="pm-task-form" style={cx(style.btn, style.btnPrimary, saving && style.disabled)} disabled={saving}>
                  {saving ? 'Saving…' : 'Save Task'}
                </button>
              </>
            }
          >
            <form id="pm-task-form" onSubmit={submit}>
              {error && <Alert type="danger">{error}</Alert>}

              <div style={style.formGrid}>
                <div style={cx(style.field, style.fullRow)}>
                  <label style={style.label}>Title</label>
                  <input type="text" style={style.input} value={f.title} onChange={set('title')} required />
                </div>

                <div style={cx(style.field, style.fullRow)}>
                  <label style={style.label}>Description</label>
                  <textarea style={cx(style.input, style.textarea)} rows="3" value={f.description} onChange={set('description')}></textarea>
                </div>

                <div style={cx(style.formGridWide, style.fullRow)}>
                  <div style={style.field}>
                    <label style={style.label}>Client</label>
                    <select style={style.input} value={f.client_id} onChange={onClientSelect} disabled={hasNewClient}>
                      <option value="">Select client…</option>
                      {clients.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </select>
                    <input
                      type="text"
                      style={cx(style.input, style.mt)}
                      placeholder="Or add a new client (name)"
                      value={f.new_client_name}
                      onChange={onNewClientName}
                    />
                    <input
                      type="email"
                      style={cx(style.input, style.mt)}
                      placeholder="Client email address"
                      value={f.client_email}
                      onChange={set('client_email')}
                    />
                    <div style={style.help}>
                      Saved on the client (all of their tasks). They are emailed whenever you post a comment on a task.
                    </div>
                  </div>

                  <div style={style.field}>
                    <label style={style.label}>Project</label>
                    <select style={style.input} value={f.project_id} onChange={set('project_id')} disabled={hasNewProject}>
                      <option value="">Select project…</option>
                      {projects.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                    </select>
                    <input
                      type="text"
                      style={cx(style.input, style.mt)}
                      placeholder="Or add a new project (name)"
                      value={f.new_project_name}
                      onChange={set('new_project_name')}
                    />
                  </div>
                </div>

                <div style={style.field}>
                  <label style={style.label}>Status</label>
                  <select style={style.input} value={f.status} onChange={set('status')}>
                    {Object.keys(STATUSES).map((k) => <option key={k} value={k}>{STATUSES[k].label}</option>)}
                  </select>
                </div>

                <div style={style.field}>
                  <label style={style.label}>Price</label>
                  <input type="number" step="0.01" min="0" style={style.input} value={f.price} onChange={set('price')} />
                </div>

                <div style={style.field}>
                  <label style={style.label}>Currency</label>
                  <select style={style.input} value={f.currency} onChange={set('currency')}>
                    {CFG.currencies.map((c) => <option key={c} value={c}>{c}</option>)}
                  </select>
                </div>

                <div style={style.field}>
                  <label style={style.label}>Start date</label>
                  <input type="date" style={style.input} value={f.start_date} onChange={set('start_date')} />
                </div>

                <div style={style.field}>
                  <label style={style.label}>End date</label>
                  <input type="date" style={style.input} value={f.end_date} onChange={set('end_date')} />
                </div>

                <div style={style.field}>
                  <label style={style.label}>Deadline</label>
                  <input type="date" style={style.input} value={f.deadline} onChange={set('deadline')} />
                </div>
              </div>
            </form>
          </Modal>
        );
      }

      /* ------------------------------ task view ------------------------------ */

      function TaskView({ task, onClose, onEdit, onDelete, onData }) {
        // Shared mode: comments come embedded in the task. Admin mode: fetched on open.
        const [comments, setComments] = React.useState(task.comments || null);
        const [body, setBody] = React.useState('');
        const [posting, setPosting] = React.useState(false);
        const [error, setError] = React.useState('');
        const [notice, setNotice] = React.useState(null); // { type: 'success' | 'info' | 'warning', text }

        React.useEffect(() => {
          if (!IS_ADMIN) return;

          api('GET', '/tasks/' + task.id + '/comments')
            .then((json) => setComments(json.comments))
            .catch((e) => setError(e.message));
        }, [task.id]);

        const postComment = async (e) => {
          e.preventDefault();
          if (body.trim() === '') return;

          setPosting(true);
          setError('');
          setNotice(null);

          try {
            const json = await api('POST', '/tasks/' + task.id + '/comments', { body: body });
            setComments(json.comments);
            onData(json.data);
            setBody('');

            if (json.email_status === 'sent') {
              setNotice({ type: 'success', text: 'Comment posted and emailed to ' + json.email_to + '.' });
            } else if (json.email_status === 'no_email') {
              setNotice({ type: 'info', text: 'Comment posted. No email was sent because this client has no email address.' });
            } else {
              setNotice({ type: 'warning', text: 'Comment posted, but the email to ' + json.email_to + ' could not be sent. Check your mail settings.' });
            }
          } catch (err) {
            setError(err.message);
          } finally {
            setPosting(false);
          }
        };

        const postDisabled = posting || body.trim() === '';

        return (
          <Modal
            title={task.title}
            onClose={onClose}
            footer={
              <>
                {IS_ADMIN && <button type="button" style={cx(style.btn, style.btnDanger, style.mrAuto)} onClick={() => onDelete(task)}>Delete</button>}
                {IS_ADMIN && <button type="button" style={cx(style.btn, style.btnOutline)} onClick={() => onEdit(task)}>Edit</button>}
                <button type="button" style={cx(style.btn, style.btnGhost)} onClick={onClose}>Close</button>
              </>
            }
          >
            <dl style={style.dl}>
              <dt style={style.dt}>Status</dt>
              <dd style={style.dd}><StatusBadge status={task.status} /></dd>

              <dt style={style.dt}>Client</dt>
              <dd style={style.dd}>{task.client_name}</dd>

              {IS_ADMIN && (
                <>
                  <dt style={style.dt}>Client email</dt>
                  <dd style={style.dd}>{task.client_email || '—'}</dd>

                  <dt style={style.dt}>Project</dt>
                  <dd style={style.dd}>{task.project_name}</dd>
                </>
              )}

              <dt style={style.dt}>Start date</dt>
              <dd style={style.dd}>{fmtDate(task.start_date)}</dd>

              <dt style={style.dt}>End date</dt>
              <dd style={style.dd}>{fmtDate(task.end_date)}</dd>

              <dt style={style.dt}>Deadline</dt>
              <dd style={style.dd}>{fmtDate(task.deadline)}</dd>

              {task.price !== null && task.price !== undefined && (
                <>
                  <dt style={style.dt}>Price</dt>
                  <dd style={style.dd}>{fmtMoney(task.price, task.currency)}</dd>
                </>
              )}

              <dt style={style.dt}>Description</dt>
              <dd style={cx(style.dd, style.preWrap)}>{HTMLReactParser(task.description || '—')}</dd>
            </dl>

            <h3 style={cx(style.heading, style.subheading)}>Progress updates</h3>

            {IS_ADMIN && (
              <form onSubmit={postComment} style={style.commentForm}>
                <textarea
                  style={cx(style.input, style.textarea)}
                  rows="2"
                  placeholder="Write a progress update…"
                  value={body}
                  onChange={(e) => setBody(e.target.value)}
                ></textarea>

                <div style={style.commentActions}>
                  <button type="submit" style={cx(style.btn, style.btnSm, style.btnPrimary, postDisabled && style.disabled)} disabled={postDisabled}>
                    {posting ? 'Posting…' : 'Post comment'}
                  </button>

                  <span style={cx(style.muted, style.small)}>
                    {task.client_email
                      ? 'The client will be emailed at ' + task.client_email + '.'
                      : 'No client email on file, so no email will be sent. Add one by editing the task.'}
                  </span>
                </div>
              </form>
            )}

            {notice && <Alert type={notice.type}>{notice.text}</Alert>}
            {error && <Alert type="danger">{error}</Alert>}

            {comments === null && !error && <p style={style.muted}>Loading…</p>}
            {comments !== null && comments.length === 0 && <p style={style.muted}>No updates yet.</p>}

            {(comments || []).map((c) => (
              <div key={c.id} style={style.comment}>
                <div style={style.commentMeta}>
                  <strong>{c.author_name || 'Admin'}</strong> · {fmtDateTime(c.created_at)}
                </div>
                <div style={style.preWrap}>{HTMLReactParser(c.body || "")}</div>
              </div>
            ))}
          </Modal>
        );
      }

      /* ----------------------------- share manager ----------------------------- */

      function ShareManager({ projects, tasks, onData }) {
        const [open, setOpen] = React.useState(false);
        const [busy, setBusy] = React.useState(null);
        const [copied, setCopied] = React.useState(null);
        const [error, setError] = React.useState('');

        const run = async (project, method) => {
          if (method === 'DELETE' && !window.confirm('Revoke this link? Anyone who has it will lose access.')) return;

          setBusy(project.id);
          setError('');

          try {
            const json = await api(method, '/projects/' + project.id + '/share');
            onData(json.data);
          } catch (e) {
            setError(e.message);
          } finally {
            setBusy(null);
          }
        };

        const copy = async (project) => {
          try {
            await navigator.clipboard.writeText(project.share_url);
            setCopied(project.id);
            setTimeout(() => setCopied(null), 1500);
          } catch (e) {
            window.prompt('Copy this link:', project.share_url);
          }
        };

        if (projects.length === 0) return null;

        return (
          <div style={style.card}>
            <div style={style.cardHeader}>
              <span>Share a project with a client</span>
              <button type="button" style={cx(style.btn, style.btnSm, style.btnGhost)} onClick={() => setOpen(!open)}>
                {open ? 'Hide' : 'Show'}
              </button>
            </div>

            {open && (
              <div style={style.cardBody}>
                <p style={cx(style.muted, style.small)}>
                  Anyone with a project's link can view that project's tasks and progress updates (read-only).
                  Revoke the link to stop access.
                </p>

                {error && <Alert type="danger">{error}</Alert>}

                {projects.map((p) => (
                  <div key={p.id} style={style.shareRow}>
                    <div style={style.shareName}>
                      <strong>{p.name}</strong>
                      <span style={cx(style.muted, style.small)}> ({tasks.filter((t) => t.project_id === p.id).length} tasks)</span>
                    </div>

                    {p.share_url ? (
                      <>
                        <div style={style.shareLink}>
                          <input type="text" style={cx(style.input, style.inputSm)} value={p.share_url} readOnly onFocus={(e) => e.target.select()} />
                        </div>
                        <div style={style.shareActions}>
                          <button type="button" style={cx(style.btn, style.btnSm, style.btnOutline)} onClick={() => copy(p)}>
                            {copied === p.id ? 'Copied!' : 'Copy'}
                          </button>
                          <button type="button" style={cx(style.btn, style.btnSm, style.btnDanger, busy === p.id && style.disabled)} disabled={busy === p.id} onClick={() => run(p, 'DELETE')}>
                            Revoke
                          </button>
                        </div>
                      </>
                    ) : (
                      <div>
                        <button type="button" style={cx(style.btn, style.btnSm, style.btnOutline, busy === p.id && style.disabled)} disabled={busy === p.id} onClick={() => run(p, 'POST')}>
                          {busy === p.id ? 'Creating…' : 'Create share link'}
                        </button>
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        );
      }

      /* ---------------------------------- app ---------------------------------- */

      function ProjectManagement() {
        const [data, setData] = React.useState({ clients: [], projects: [], tasks: [] });
        const [sharedProject, setSharedProject] = React.useState(null);
        const [loading, setLoading] = React.useState(true);
        const [error, setError] = React.useState('');
        const [modal, setModal] = React.useState(null); // { type: 'form' | 'view', id: taskId | null }
        const [filters, setFilters] = React.useState({ q: '', status: '', project_id: '', client_id: '' });

        const [notice, setNotice] = React.useState(null);

        const onTaskSaved = (newData, json) => {
          setData(newData);
          setModal(null);

          if (json.status_email === 'sent') {
            setNotice({ type: 'success', text: 'Task saved. The client was emailed about the status change (' + json.status_email_to + ').' });
          } else if (json.status_email === 'no_email') {
            setNotice({ type: 'info', text: 'Task saved. The status changed, but no email was sent because this client has no email address.' });
          } else if (json.status_email === 'failed') {
            setNotice({ type: 'warning', text: 'Task saved, but the status-change email to ' + json.status_email_to + ' could not be sent. Check your mail settings.' });
          } else {
            setNotice(null);
          }
        };

        React.useEffect(() => {
          (async () => {
            try {
              if (IS_ADMIN) {
                const json = await api('GET', '/data');
                setData(json.data);
              } else {
                const json = await request('GET', CFG.dataUrl);
                setSharedProject(json.project);
                setData({ clients: [], projects: [], tasks: json.tasks });
              }
            } catch (e) {
              setError(e.message);
            } finally {
              setLoading(false);
            }
          })();
        }, []);

        const today = todayStr();

        const tasks = React.useMemo(() => {
          const q = filters.q.trim().toLowerCase();

          return data.tasks.filter((t) => {
            if (filters.status && t.status !== filters.status) return false;
            if (filters.project_id && String(t.project_id) !== filters.project_id) return false;
            if (filters.client_id && String(t.client_id) !== filters.client_id) return false;
            if (q && !(t.title.toLowerCase().includes(q) || (t.description || '').toLowerCase().includes(q))) return false;
            return true;
          });
        }, [data.tasks, filters]);

        const setFilter = (key) => (e) => {
          const value = e.target.value;
          setFilters((prev) => ({ ...prev, [key]: value }));
        };

        const remove = async (task) => {
          if (!window.confirm('Delete "' + task.title + '"? Its comments will be deleted too.')) return;

          try {
            const json = await api('DELETE', '/tasks/' + task.id);
            setData(json.data);
            setModal(null);
          } catch (e) {
            setError(e.message);
          }
        };

        const activeTask = modal && modal.id ? data.tasks.find((t) => t.id === modal.id) : null;

        if (loading) return <p style={style.muted}>Loading…</p>;

        return (
          <div>
            {!IS_ADMIN && sharedProject && (
              <div style={style.mb4}>
                <h2 style={cx(style.heading, style.pageTitle)}>{sharedProject.name}</h2>
                <p style={style.muted}>Task progress for this project (read-only).</p>
              </div>
            )}

            {error && <Alert type="danger">{error}</Alert>}

            {notice && <Alert type={notice.type} onClose={() => setNotice(null)}>{notice.text}</Alert>}

            {IS_ADMIN && <ShareManager projects={data.projects} tasks={data.tasks} onData={setData} />}

            <div style={style.filters}>
              <div style={style.filterSearch}>
                <input type="search" style={style.input} placeholder="Search tasks…" value={filters.q} onChange={setFilter('q')} />
              </div>

              <div style={style.filterSelect}>
                <select style={style.input} value={filters.status} onChange={setFilter('status')}>
                  <option value="">All statuses</option>
                  {Object.keys(STATUSES).map((k) => <option key={k} value={k}>{STATUSES[k].label}</option>)}
                </select>
              </div>

              {IS_ADMIN && (
                <>
                  <div style={style.filterSelect}>
                    <select style={style.input} value={filters.project_id} onChange={setFilter('project_id')}>
                      <option value="">All projects</option>
                      {data.projects.map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                    </select>
                  </div>

                  <div style={style.filterSelect}>
                    <select style={style.input} value={filters.client_id} onChange={setFilter('client_id')}>
                      <option value="">All clients</option>
                      {data.clients.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                    </select>
                  </div>

                  <div style={style.filterAction}>
                    <button type="button" style={cx(style.btn, style.btnPrimary)} onClick={() => setModal({ type: 'form', id: null })}>
                      + New Task
                    </button>
                  </div>
                </>
              )}
            </div>

            <div style={style.tableWrap}>
              <table style={style.table}>
                <thead>
                  <tr>
                    <th style={style.th}>Task</th>
                    <th style={style.th}>Client</th>
                    {IS_ADMIN && <th style={style.th}>Project</th>}
                    <th style={style.th}>Status</th>
                    <th style={style.th}>Start</th>
                    <th style={style.th}>End</th>
                    <th style={style.th}>Deadline</th>
                    <th style={style.th}>Price</th>
                    <th style={cx(style.th, style.right)}>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {tasks.length === 0 && (
                    <tr>
                      <td colSpan={IS_ADMIN ? 9 : 8} style={cx(style.td, style.empty)}>
                        {data.tasks.length === 0 ? 'No tasks yet.' : 'No tasks match your filters.'}
                      </td>
                    </tr>
                  )}

                  {tasks.map((t) => {
                    const overdue = t.deadline && t.status !== 'done' && String(t.deadline).slice(0, 10) < today;

                    return (
                      <tr key={t.id}>
                        <td style={style.td}>
                          <a href="#" style={style.link} onClick={(e) => { e.preventDefault(); setModal({ type: 'view', id: t.id }); }}>{t.title}</a>
                          {IS_ADMIN && t.comments_count > 0 && <span style={style.countBadge}>{t.comments_count} 💬</span>}
                          {!IS_ADMIN && t.comments && t.comments.length > 0 && <span style={style.countBadge}>{t.comments.length} 💬</span>}
                        </td>
                        <td style={style.td}>{t.client_name}</td>
                        {IS_ADMIN && <td style={style.td}>{t.project_name}</td>}
                        <td style={style.td}><StatusBadge status={t.status} /></td>
                        <td style={cx(style.td, style.nowrap)}>{fmtDate(t.start_date)}</td>
                        <td style={cx(style.td, style.nowrap)}>{fmtDate(t.end_date)}</td>
                        <td style={cx(style.td, style.nowrap, overdue && style.overdue)}>{fmtDate(t.deadline)}</td>
                        <td style={cx(style.td, style.nowrap)}>{fmtMoney(t.price, t.currency)}</td>
                        <td style={cx(style.td, style.right, style.nowrap)}>
                          <button type="button" style={cx(style.btn, style.btnSm, style.btnGhost, style.mr)} onClick={() => setModal({ type: 'view', id: t.id })}>View</button>
                          {IS_ADMIN && (
                            <>
                              <button type="button" style={cx(style.btn, style.btnSm, style.btnOutline, style.mr)} onClick={() => setModal({ type: 'form', id: t.id })}>Edit</button>
                              <button type="button" style={cx(style.btn, style.btnSm, style.btnDanger)} onClick={() => remove(t)}>Delete</button>
                            </>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            {modal && modal.type === 'form' && (
              <TaskForm
                task={activeTask}
                clients={data.clients}
                projects={data.projects}
                onCancel={() => setModal(null)}
                onSaved={onTaskSaved}
              />
            )}

            {modal && modal.type === 'view' && activeTask && (
              <TaskView
                task={activeTask}
                onClose={() => setModal(null)}
                onEdit={(t) => setModal({ type: 'form', id: t.id })}
                onDelete={remove}
                onData={setData}
              />
            )}
          </div>
        );
      }

      ReactDOM.createRoot(document.getElementById('pm-root')).render(<ProjectManagement />);
    </script>

  @endif

@endsection