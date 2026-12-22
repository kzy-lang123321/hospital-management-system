'use strict';

const storageKey = 'hms_live_demo_v1';
const roles = {
  admin: 'Super Admin', doctor: 'Doctor', reception: 'Receptionist', lab: 'Lab & Pharmacy'
};
const departments = ['OPD', 'Emergency (ER)', 'Cardiology', 'Pathology Lab', 'Pharmacy', 'Dental', 'Radiology', 'Accounts'];
const templates = [
  ['Sara Khan', 'admin', 'Accounts'], ['Dr. Ayesha Malik', 'doctor', 'OPD'],
  ['Sana Ahmed', 'reception', 'Emergency (ER)'], ['Kamran Ali', 'lab', 'Pharmacy']
];
const field = (name, label, type = 'text', options) => ({name, label, type, options});
const choice = (name, label, options) => field(name, label, 'select', options);
const patient = choice('patientId', 'Patient', 'patients');
const status = (...values) => choice('status', 'Status', values);
const pages = {
  departments: ['Departments', [], [field('name', 'Department')]],
  staff: ['Staff & Roles', [], [field('name', 'Staff member'), choice('role', 'Role', roles), choice('departmentId', 'Department', 'departments')]],
  patients: ['Patients', ['doctor', 'reception'], [field('name', 'Patient name'), field('age', 'Age', 'number'), field('vitals', 'Vitals'), field('history', 'Patient history', 'textarea')]],
  appointments: ['Appointments & OPD Queue', ['doctor', 'reception'], [patient, field('date', 'Date', 'date'), field('reason', 'Reason'), status('Queued', 'In consultation', 'Complete')]],
  prescriptions: ['Prescriptions', ['doctor', 'lab'], [patient, choice('medicineId', 'Medicine', 'inventory'), field('quantity', 'Quantity', 'quantity'), field('directions', 'Directions', 'textarea'), status('Pending', 'Dispensed')]],
  bills: ['Billing & Fee Collection', ['reception'], [patient, field('description', 'Service'), field('amount', 'Amount (PKR)', 'money'), status('Unpaid', 'Paid')]],
  lab: ['Lab Test Reports', ['doctor', 'lab'], [patient, field('test', 'Test'), field('result', 'Result'), status('Requested', 'Reported')]],
  inventory: ['Medicine Inventory', ['lab'], [field('name', 'Medicine'), field('stock', 'Stock', 'number')]],
  emergency: ['Emergency', ['doctor', 'reception'], [patient, field('reason', 'Reason'), status('Waiting', 'In care', 'Discharged')]],
  beds: ['Inpatient Beds', ['doctor'], [patient, field('bed', 'Ward and bed'), status('Admitted', 'Discharged')]],
  surgery: ['Operation Theatre', ['doctor'], [patient, field('procedure', 'Procedure'), field('date', 'Date', 'date'), status('Scheduled', 'Complete')]],
  radiology: ['Radiology', ['doctor', 'lab'], [patient, field('scan', 'Scan'), field('result', 'Result'), status('Requested', 'Reported')]],
  blood: ['Blood Bank', ['lab'], [field('group', 'Blood group'), field('units', 'Units', 'number')]],
  insurance: ['Insurance', ['reception'], [patient, field('provider', 'Provider'), field('amount', 'Amount (PKR)', 'money'), status('Pending', 'Approved', 'Rejected')]],
  reports: ['Reports', ['doctor', 'lab', 'reception'], []],
  settings: ['Settings', [], []],
  audit: ['Audit Log', [], [field('time', 'Time'), field('role', 'Role'), field('message', 'Activity')]]
};
const $ = id => document.getElementById(id);
const dialog = $('dialog');
const roleSelect = $('role');
const content = $('content');
const templateEntries = Object.entries(roles);
let role = 'admin';
let page = 'dashboard';
let toastTimer;

function seed() {
  const date = new Date().toLocaleDateString('sv-SE');
  const initialDepartments = departments.slice(0, 5).map((name, i) => ({id: 'd' + i, name}));
  const patients = [
    ['Zain Ahmed', 43, 'BP 136/86, HR 82', 'Hypertension follow-up'],
    ['Alina Shah', 28, 'BP 112/72, HR 75', 'Seasonal allergies'],
    ['Usman Raza', 61, 'BP 144/90, HR 88', 'Type 2 diabetes'],
    ['Mariam Ali', 35, 'BP 118/76, HR 78', 'Routine check-up'],
    ['Hamza Farooq', 19, 'BP 120/79, HR 92', 'Ankle injury'],
    ['Noor Hassan', 52, 'BP 129/81, HR 73', 'Cardiology review']
  ].map(([name, age, vitals, history], i) => ({id: 'p' + i, token: i + 1, name, age, vitals, history}));
  return {
    hospital: 'Hayat Medicare Teaching Hospital (Demo)',
    departments: initialDepartments,
    staff: templates.map(([name, role], i) => ({id: 's' + i, name, role, departmentId: ['d0', 'd0', 'd1', 'd4'][i]})),
    patients, nextToken: 7,
    appointments: patients.map(p => ({id: 'a' + p.id, patientId: p.id, date, reason: p.history, status: 'Queued'})),
    bills: patients.map((p, i) => ({id: 'b' + p.id, patientId: p.id, description: 'Consultation', amount: 900 + i * 150, status: i < 2 ? 'Paid' : 'Unpaid'})),
    inventory: [{id: 'm1', name: 'Paracetamol 500 mg', stock: 120}, {id: 'm2', name: 'Oral Rehydration Salts', stock: 60}],
    prescriptions: [{id: 'rx1', patientId: 'p0', medicineId: 'm1', quantity: 4, directions: 'Sample prescription', status: 'Pending'}],
    lab: [{id: 'l1', patientId: 'p2', test: 'Complete blood count', result: 'Sample result recorded', status: 'Reported'}],
    emergency: [], beds: [], surgery: [], radiology: [], blood: [], insurance: [], audit: [],
    tour: {department: false, staff: false, slip: false}, tourOpen: true
  };
}

function notify(message) {
  $('toast').textContent = message;
  $('toast').hidden = false;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { $('toast').hidden = true; }, 4200);
}

function load() {
  try {
    const saved = JSON.parse(localStorage.getItem(storageKey));
    if (saved && Number.isInteger(saved.nextToken) && saved.tour &&
        Object.keys(pages).filter(key => !['reports', 'settings'].includes(key)).every(key => Array.isArray(saved[key]))) return saved;
    const initial = seed();
    localStorage.setItem(storageKey, JSON.stringify(initial));
    return initial;
  } catch {
    notify('Browser storage is unavailable or invalid. Changes may be limited to this tab.');
    return seed();
  }
}

let state = load();
function save(next, message) {
  state = next;
  try {
    localStorage.setItem(storageKey, JSON.stringify(next));
    if (message) notify(message);
  } catch {
    notify('Browser storage is unavailable. Changes are only held in this tab.');
  }
  render();
}

function change(message, edit) {
  const next = JSON.parse(JSON.stringify(state));
  edit(next);
  next.audit.unshift({id: id(), time: new Date().toLocaleString(), role: roles[role], message});
  save(next, message);
}

function id() {
  return crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + Math.random().toString(36).slice(2);
}

function element(tag, text, className) {
  const result = document.createElement(tag);
  if (text !== undefined) result.textContent = text;
  if (className) result.className = className;
  return result;
}

function button(text, click, className) {
  const result = element('button', text, className);
  result.type = 'button';
  result.addEventListener('click', click);
  return result;
}

function allowed(key) {
  return key === 'dashboard' || role === 'admin' || Boolean(pages[key]?.[1].includes(role));
}

function canWrite(key) {
  if (!allowed(key) || key === 'audit') return false;
  if (role === 'doctor' && ['patients', 'lab', 'radiology'].includes(key)) return false;
  return !(role === 'lab' && key === 'prescriptions');
}

function openPage(key) {
  if (!allowed(key)) return;
  page = key;
  render();
}

function choices(spec) {
  const values = spec.options;
  if (typeof values === 'string') return state[values].map(record => [record.id, record.name]);
  if (Array.isArray(values)) return values.map(value => [value, value]);
  return Object.entries(values);
}

function format(spec, value) {
  if (spec.type === 'select') return choices(spec).find(([key]) => key === value)?.[1] ?? '';
  if (spec.type === 'money') return 'PKR ' + Number(value).toLocaleString();
  return value;
}

function table(headers, entries) {
  const wrap = element('div', undefined, 'panel table-wrap');
  if (!entries.length) {
    wrap.append(element('p', 'No records yet.'));
    return wrap;
  }
  const grid = element('table');
  const head = grid.createTHead().insertRow();
  headers.forEach(label => {
    const cell = element('th', label);
    cell.scope = 'col';
    head.append(cell);
  });
  const body = grid.createTBody();
  entries.forEach(entry => {
    const row = body.insertRow();
    entry.forEach(value => {
      const cell = row.insertCell();
      if (value instanceof Node) cell.append(value);
      else cell.textContent = value;
    });
  });
  wrap.append(grid);
  return wrap;
}

function dashboard() {
  const metrics = [
    ['Patients', state.patients.length, 'patients'],
    ['OPD queue', state.appointments.filter(a => a.status === 'Queued').length, 'appointments'],
    ['Outstanding fees', 'PKR ' + state.bills.filter(b => b.status === 'Unpaid').reduce((sum, b) => sum + b.amount, 0).toLocaleString(), 'bills'],
    ['Pending prescriptions', state.prescriptions.filter(p => p.status === 'Pending').length, 'prescriptions'],
    ['Departments', state.departments.length, 'departments'],
    ['Lab reports', state.lab.filter(r => r.status === 'Reported').length, 'lab']
  ];
  const container = element('div', undefined, 'metrics');
  metrics.filter(([, , key]) => allowed(key)).forEach(([label, value, key]) => {
    const tile = button(label, () => openPage(key), 'metric');
    tile.append(element('strong', value));
    container.append(tile);
  });
  return container;
}

function recordActions(key, record) {
  const actions = element('div', undefined, 'actions');
  actions.append(button('Print', () => preview(key, [record])));
  if (['patients', 'appointments'].includes(key) && canWrite('prescriptions')) {
    const patientId = key === 'patients' ? record.id : record.patientId;
    actions.append(button('Write Rx', () => editRecord('prescriptions', null, patientId)));
    actions.append(button('Blank pad', () => preview('prescriptions', [{patientId, ...doctorDefaults()}])));
  }
  if (canWrite(key)) {
    actions.append(button('Edit', () => editRecord(key, record)), button('Delete', () => removeRecord(key, record)));
  }
  if (key === 'patients' && ['admin', 'reception'].includes(role)) actions.append(button('Patient Slip', () => slip(record)));
  if (key === 'bills' && canWrite(key) && record.status === 'Unpaid') {
    actions.append(button('Collect Fee', () => change('Fee recorded.', next => {
      next.bills.find(bill => bill.id === record.id).status = 'Paid';
    })));
  }
  if (key === 'prescriptions' && ['admin', 'lab'].includes(role) && record.status === 'Pending') {
    actions.append(button('Dispense', () => dispense(record)));
  }
  return actions;
}

function render() {
  if (!allowed(page)) page = 'dashboard';
  roleSelect.value = role;
  const unread = demoAlerts().filter(item => !state.readAlerts?.[role]?.includes(item.id));
  $('alerts').textContent = unread.length ? 'Notifications (' + unread.length + ')' : 'Notifications';
  $('setup').hidden = role !== 'admin';
  $('hospital').textContent = state.hospital;
  const staff = state.staff.find(person => person.role === role);
  $('user').textContent = staff ? staff.name + ' · ' + roles[role] : roles[role];
  $('navigation').replaceChildren(...['dashboard', ...Object.keys(pages)].filter(allowed).map(key => {
    const link = button(pages[key]?.[0] ?? 'Dashboard', () => openPage(key));
    if (key === page) link.setAttribute('aria-current', 'page');
    return link;
  }));
  const heading = element('div', undefined, 'heading');
  heading.append(element('h1', pages[page]?.[0] ?? roles[role] + ' Dashboard'));
  content.replaceChildren(heading);
  if (page === 'reports') {
    content.append(reportCenter());
  } else if (page === 'dashboard') {
    content.append(dashboard());
  } else if (page === 'settings') {
    content.append(settings());
  } else {
    const key = page;
    heading.append(button('Print all', () => preview(key, state[key], true)));
    const fields = pages[key][2];
    if (canWrite(key)) heading.append(button('Add Record', () => editRecord(key), 'primary'));
    const headers = fields.map(spec => spec.label);
    if (key === 'patients') headers.unshift('Token');
    headers.push('Actions');
    content.append(table(headers, state[key].map(record => {
      const row = fields.map(spec => format(spec, record[spec.name]));
      if (key === 'patients') row.unshift(token(record));
      return [...row, recordActions(key, record)];
    })));
  }
  const steps = [
    ['department', 'Add or enable a new department'],
    ['staff', 'Assign a staff member to a role'],
    ['slip', 'Switch to Receptionist & generate a patient slip']
  ];
  $('steps').replaceChildren(...steps.map(([key, label]) => element('li', (state.tour[key] ? '✓ ' : '○ ') + label)));
  $('progress').textContent = steps.filter(([key]) => state.tour[key]).length + '/3';
}

function showDialog(title, contents, close = true) {
  const heading = element('h2', title);
  heading.id = 'dialog-title';
  dialog.replaceChildren(heading, contents);
  if (close) dialog.append(button('Close', () => dialog.close()));
  dialog.showModal();
}

function formActions(form, label, showCancel = true) {
  const actions = element('div', undefined, 'actions');
  const submit = element('button', label, 'primary');
  submit.type = 'submit';
  actions.append(submit);
  if (showCancel) actions.append(button('Cancel', () => dialog.close()));
  form.append(actions);
}

function control(spec, value) {
  const label = element('label', spec.label);
  let input;
  if (spec.type === 'select') {
    input = element('select');
    const placeholder = element('option', 'Select ' + spec.label.toLowerCase());
    placeholder.value = '';
    input.append(placeholder, ...choices(spec).map(([key, text]) => {
      const option = element('option', text);
      option.value = key;
      return option;
    }));
    input.value = value ?? '';
  } else {
    input = element(spec.type === 'textarea' ? 'textarea' : 'input');
    const numeric = ['number', 'quantity', 'money'].includes(spec.type);
    if (input.tagName === 'INPUT') input.type = numeric ? 'number' : spec.type;
    if (numeric) {
      input.min = spec.type === 'quantity' ? '1' : '0';
      input.step = spec.type === 'money' ? '0.01' : '1';
    } else if (spec.type !== 'date') input.maxLength = 250;
    input.value = value ?? '';
  }
  input.name = spec.name;
  input.required = true;
  label.append(input);
  return label;
}

function settings() {
  const form = element('form', undefined, 'panel');
  form.append(control(field('hospital', 'Hospital name'), state.hospital));
  for (const spec of clinicFields) {
    const label = control(spec, state[spec.name]);
    label.lastChild.required = false;
    form.append(label);
  }
  formActions(form, 'Save Settings', false);
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (role !== 'admin') return;
    const name = new FormData(form).get('hospital').trim();
    if (name) change('Hospital settings saved.', next => { next.hospital = name;
      for (const spec of clinicFields) next[spec.name] = form.elements[spec.name].value.trim(); });
  });
  return form;
}

function editRecord(key, record, patientId) {
  if (!canWrite(key)) return;
  const [title, , specs] = pages[key];
  // Dispensing is a distinct operation so changing a status cannot bypass stock accounting.
  const fields = key === 'prescriptions' ? specs.filter(spec => spec.name !== 'status') : specs;
  const form = element('form');
  const error = element('p', '', 'error');
  error.setAttribute('role', 'alert');
  const defaults = {patientId, date: today(), ...doctorDefaults(), ...record};
  fields.forEach(spec => form.append(control(spec, defaults[spec.name])));
  const extra = detailsFor(key);
  for (const spec of extra) {
    const label = control(spec, defaults[spec.name]);
    label.lastChild.required = false;
    form.append(label);
  }
  form.append(error);
  formActions(form, 'Save Record');
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (!canWrite(key)) return;
    const data = new FormData(form);
    const values = Object.fromEntries(fields.map(spec => {
      const value = data.get(spec.name).trim();
      return [spec.name, ['number', 'quantity', 'money'].includes(spec.type) ? Number(value) : value];
    }));
    if (Object.values(values).includes('')) {
      error.textContent = 'Complete every field.';
      return;
    }
    for (const spec of extra) values[spec.name] = data.get(spec.name).trim();
    let saved;
    if (key === 'departments' && state.departments.some(d => d.id !== record?.id && d.name.toLowerCase() === values.name.toLowerCase())) {
      error.textContent = 'That department already exists.';
      return;
    }
    if (key === 'prescriptions' && record?.status === 'Dispensed') {
      error.textContent = 'Dispensed prescriptions are locked.';
      return;
    }
    dialog.close();
    change(record ? 'Record updated.' : 'Record added.', next => {
      if (record) saved = Object.assign(next[key].find(row => row.id === record.id), values);
      else {
        const entry = {id: id(), ...values};
        if (key === 'patients') entry.token = next.nextToken++;
        if (key === 'prescriptions') entry.status = 'Pending';
        saved = entry;
        next[key].push(entry);
      }
      if (key === 'departments' && !record) next.tour.department = true;
      if (key === 'staff' && (!record || record.role !== values.role)) next.tour.staff = true;
    });
    if (key === 'prescriptions') preview(key, [saved]);
  });
  showDialog((record ? 'Edit record · ' : 'Add record · ') + title, form, false);
}

function confirm(title, message, label, callback) {
  const box = element('div');
  const actions = element('div', undefined, 'actions');
  actions.append(button(label, () => { dialog.close(); callback(); }, 'primary'), button('Cancel', () => dialog.close()));
  box.append(element('p', message), actions);
  showDialog(title, box, false);
}

function removeRecord(key, record) {
  if (!canWrite(key)) return;
  const reference = {patients: 'patientId', departments: 'departmentId', inventory: 'medicineId'}[key];
  if ((reference && Object.values(state).some(rows => Array.isArray(rows) && rows.some(row => row[reference] === record.id))) ||
      (key === 'prescriptions' && record.status === 'Dispensed')) {
    notify('This record is linked to another record or has been dispensed.');
    return;
  }
  confirm('Delete record', 'Delete this record from your demo?', 'Delete', () => {
    if (canWrite(key)) change('Record deleted.', next => { next[key] = next[key].filter(row => row.id !== record.id); });
  });
}

function dispense(record) {
  const medicine = state.inventory.find(item => item.id === record.medicineId);
  if (!medicine || medicine.stock < record.quantity) {
    notify('Insufficient medicine stock.');
    return;
  }
  change('Prescription dispensed and stock updated.', next => {
    next.inventory.find(item => item.id === medicine.id).stock -= record.quantity;
    next.prescriptions.find(item => item.id === record.id).status = 'Dispensed';
  });
}

function token(record) {
  return 'OPD-' + String(record.token).padStart(3, '0');
}

function slip(record) {
  if (!['admin', 'reception'].includes(role)) return;
  const box = element('div');
  box.append(element('p', state.hospital), element('p', record.name), element('p', 'Token ' + token(record)), element('p', new Date().toLocaleDateString()));
  const actions = element('div', undefined, 'actions');
  actions.append(button('Print Slip', () => window.print(), 'primary'), button('Close', () => dialog.close()));
  box.append(actions);
  if (role === 'reception') change('Patient slip generated.', next => { next.tour.slip = true; });
  else notify('Patient slip generated.');
  document.body.classList.add('print-slip');
  showDialog('Patient Slip', box, false);
}

function checklist(legend, name, entries) {
  const group = element('fieldset');
  group.append(element('legend', legend));
  entries.forEach(([value, text, disabled]) => {
    const label = element('label', undefined, 'check');
    const input = element('input');
    input.type = 'checkbox';
    input.name = name;
    input.value = value;
    input.checked = input.disabled = disabled;
    label.append(input, ' ' + text);
    group.append(label);
  });
  return group;
}

function quickSetup() {
  if (role !== 'admin') return;
  const form = element('form');
  form.append(
    checklist('Standard departments', 'departments', departments.map(name => [
      name, name, state.departments.some(d => d.name.toLowerCase() === name.toLowerCase())
    ])),
    checklist('Add sample staff by role', 'roles', templates.map(([, key]) => [key, roles[key], false]))
  );
  formActions(form, 'Apply Setup');
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (role !== 'admin') return;
    const data = new FormData(form);
    const selectedDepartments = data.getAll('departments');
    const selectedRoles = data.getAll('roles');
    if (!selectedDepartments.length && !selectedRoles.length) {
      notify('Select a department or staff template.');
      return;
    }
    dialog.close();
    change('Hospital setup updated.', next => {
      for (const name of selectedDepartments) next.departments.push({id: id(), name});
      for (const [name, role, department] of templates.filter(([, key]) => selectedRoles.includes(key))) {
        const target = next.departments.find(d => d.name.toLowerCase() === department.toLowerCase()) ?? next.departments[0];
        if (!target) {
          notify('Add a department before assigning staff.');
          continue;
        }
        next.staff.push({id: id(), name: name + ' (Template)', role, departmentId: target.id});
        next.tour.staff = true;
      }
      if (selectedDepartments.length) next.tour.department = true;
    });
  });
  showDialog('Quick Department & Role Setup', form, false);
}

function demoAlerts() {
  const alerts = [];
  for (const [key, status, label] of [
    ['appointments', 'Queued', 'Waiting for consultation'],
    ['lab', 'Requested', 'Lab request'],
    ['prescriptions', 'Pending', 'Pending prescription'],
    ['bills', 'Unpaid', 'Outstanding bill']
  ]) {
    if (!allowed(key)) continue;
    for (const row of state[key].filter(item => item.status === status)) {
      const person = state.patients.find(item => item.id === row.patientId);
      if (person) alerts.push({id: row.id, key, label: token(person) + ' · ' + label});
    }
  }
  return alerts;
}

$('alerts').addEventListener('click', () => {
  const items = demoAlerts();
  const panel = element('div', undefined, 'alert-list');
  if (!items.length) panel.append(element('p', 'No pending tasks.'));
  for (const item of items) {
    panel.append(button(item.label, () => {
      dialog.close();
      openPage(item.key);
    }));
  }
  state.readAlerts ??= {};
  state.readAlerts[role] = items.map(item => item.id);
  save(state);
  showDialog('Notifications', panel);
});

templateEntries.forEach(([key, label]) => {
  const option = element('option', label);
  option.value = key;
  roleSelect.append(option);
});
roleSelect.addEventListener('change', () => {
  role = roleSelect.value;
  if (!allowed(page)) page = 'dashboard';
  render();
});
$('setup').addEventListener('click', quickSetup);
$('reset').addEventListener('click', () => confirm('Reset Demo Data', 'Replace your changes with the original sample hospital?', 'Reset Demo Data', () => {
  try { localStorage.removeItem(storageKey); } catch { /* In-memory fallback also resets. */ }
  role = 'admin';
  page = 'dashboard';
  $('tour').open = true;
  save(seed(), 'Demo data restored.');
}));
$('tour').open = state.tourOpen;
$('tour').addEventListener('toggle', () => {
  if (state.tourOpen !== $('tour').open) {
    state.tourOpen = $('tour').open;
    try { localStorage.setItem(storageKey, JSON.stringify(state)); } catch { /* In-memory fallback. */ }
  }
});
dialog.addEventListener('close', () => {
  if (dialog.open) return;
  document.body.classList.remove('print-slip', 'printing');
  dialog.classList.remove('preview');
  $('print-copy')?.remove();
});
window.addEventListener('storage', event => {
  if (event.key !== storageKey) return;
  if (dialog.open) dialog.close();
  state = load();
  $('tour').open = state.tourOpen;
  render();
});
render();

const clinicFields = [field('address', 'Clinic address'), field('phone', 'Contact number')];

function today() {
  return new Date().toLocaleDateString('sv-SE');
}

function doctorDefaults() {
  return {doctor: state.staff.find(person => person.role === 'doctor')?.name ?? '', date: today()};
}

function detailsFor(key) {
  const date = field('date', 'Record date', 'date');
  const diagnosis = field('diagnosis', 'Diagnosis');
  const followUp = field('followUp', 'Follow-up', 'date');
  if (key === 'patients') return [field('gender', 'Gender'), field('weight', 'Weight (kg)'), date];
  if (key === 'prescriptions') return [
    date, field('doctor', 'Doctor'), field('qualification', 'Qualifications'), diagnosis,
    field('additional', 'Additional medicines and instructions', 'textarea'),
    field('notes', 'Advice / investigations', 'textarea'), followUp
  ];
  if (key === 'lab' || key === 'radiology') return [
    date, field('time', 'Collection time'), field('location', 'Location'), field('technician', 'Conducted by'),
    field('reported', 'Result date', 'date'), field('units', 'Units'), field('range', 'Reference interval'),
    diagnosis, field('notes', 'Interpretation / notes', 'textarea'), followUp
  ];
  return ['appointments', 'surgery', 'audit'].includes(key) ? [] : [date];
}

function recordPairs(key, row) {
  const fields = [...pages[key][2], ...detailsFor(key)];
  const pairs = fields.map(spec => [spec.label, format(spec, row[spec.name])]);
  if (key === 'patients') pairs.unshift(['Token', token(row)]);
  return pairs;
}

function facts(pairs) {
  const grid = element('div', undefined, 'facts');
  for (const [label, value] of pairs) {
    const item = element('div');
    item.append(element('small', label), element('div', value === 0 ? '0' : value || '____________'));
    grid.append(item);
  }
  return grid;
}

function paper(title, subtitle) {
  const sheet = element('article', undefined, 'sheet');
  const banner = element('header');
  banner.append(element('small', state.hospital), element('h2', title), element('div', subtitle));
  sheet.append(banner);
  return sheet;
}

function finishPaper(sheet) {
  const footer = element('footer');
  footer.append(element('strong', 'DEMO • Sample document'), element('span', [state.address, state.phone].filter(Boolean).join('  ·  ')));
  sheet.append(footer);
  return sheet;
}

function documentFor(key, row) {
  const rx = key === 'prescriptions';
  const lab = ['lab', 'radiology'].includes(key);
  const person = state.patients.find(item => item.id === row.patientId);
  const title = rx ? row.doctor || 'Doctor __________________' : pages[key][0];
  const sheet = paper(title, rx ? [row.qualification, 'Prescription'].filter(Boolean).join('  ·  ') : 'Record copy');
  if (person) sheet.append(facts([
    ['Patient', person.name], ['Token', token(person)], ['Date', row.date],
    ['Age', person.age], ['Gender', person.gender], ['Weight (kg)', person.weight]
  ]));
  if (rx) {
    sheet.append(facts([['Diagnosis', row.diagnosis], ['Follow-up', row.followUp]]));
    const writing = element('section', undefined, 'writing');
    writing.append(element('h2', '℞'));
    if (row.medicineId) {
      writing.append(element('h3', format(pages.prescriptions[2][1], row.medicineId) + '  ·  Qty ' + row.quantity),
        element('p', row.directions));
    }
    if (row.additional) writing.append(element('p', row.additional));
    if (row.notes) writing.append(element('strong', 'Advice & investigations'), element('p', row.notes));
    sheet.append(writing);
  } else if (lab) {
    sheet.append(facts([['Status', row.status], ['Location', row.location], ['Collection time', row.time],
      ['Conducted by', row.technician], ['Result date', row.reported], ['Follow-up', row.followUp]]));
    sheet.append(table(['Investigation', 'Result', 'Units', 'Reference interval'],
      [[row.test || row.scan, row.result, row.units || '—', row.range || '—']]));
    sheet.append(facts([['Diagnosis', row.diagnosis], ['Interpretation', row.notes]]));
  } else {
    sheet.append(facts(recordPairs(key, row).filter(([label]) => !person || !['Patient', 'Date', 'Record date'].includes(label))));
  }
  sheet.append(element('div', rx ? 'Doctor’s signature' : 'Authorized signature', 'signature'));
  return finishPaper(sheet);
}

function preview(key, rows, register = false, filters = '') {
  if (!allowed(key)) return;
  if (!rows.length) return notify('No records to print.');
  const box = element('div');
  const toolbar = element('div', undefined, 'actions');
  toolbar.append(button('Print / Save PDF', () => window.print(), 'primary'), button('Close', () => dialog.close()));
  const pagesBox = element('div');
  if (register) pagesBox.append(reportSheet(key, rows, filters));
  else rows.forEach(row => pagesBox.append(documentFor(key, row)));
  box.append(toolbar, pagesBox);
  dialog.classList.add('preview');
  document.body.classList.add('printing');
  const copy = pagesBox.cloneNode(true);
  copy.id = 'print-copy';
  document.body.append(copy);
  showDialog('Print preview', box, false);
}

function reportSheet(key, rows, filters) {
  const sheet = paper(pages[key][0], 'Generated ' + today() + '  ·  ' + rows.length + ' records');
  if (filters) sheet.append(element('p', filters));
  const totals = [];
  if (key === 'bills') {
    for (const status of ['Paid', 'Unpaid']) {
      const amount = rows.filter(row => row.status === status).reduce((sum, row) => sum + row.amount, 0);
      totals.push([status, 'PKR ' + amount.toLocaleString()]);
    }
  } else {
    for (const status of new Set(rows.map(row => row.status).filter(Boolean))) {
      totals.push([status, rows.filter(row => row.status === status).length]);
    }
  }
  if (totals.length) sheet.append(facts(totals));
  const entries = rows.map(row => {
    const pairs = recordPairs(key, row).filter(([, value]) => value || value === 0);
    const [first, ...rest] = pairs;
    return [first[1], rest.map(([label, value]) => label + ' — ' + value).join('\n')];
  });
  sheet.append(table([key === 'patients' ? 'Token' : pages[key][2][0].label, 'Details'], entries));
  return finishPaper(sheet);
}

function reportCenter() {
  const section = element('section');
  const filters = element('div', undefined, 'panel filters');
  const categories = Object.entries(pages).filter(([key, [, , fields]]) => fields.length && allowed(key));
  const category = element('select');
  category.setAttribute('aria-label', 'Report type');
  for (const [key, [title]] of categories) category.add(new Option(title, key));
  category.value = allowed('bills') ? 'bills' : categories[0][0];
  const search = element('input');
  search.placeholder = 'Search records';
  search.setAttribute('aria-label', 'Search records');
  const start = control(field('from', 'From', 'date'));
  const end = control(field('to', 'Through', 'date'));
  const result = element('div');
  const print = button('Print report', () => preview(category.value, matches, true, description), 'primary');
  let matches, description;
  function refresh() {
    const key = category.value;
    const from = start.lastChild.value;
    const to = end.lastChild.value;
    const query = search.value.trim().toLowerCase();
    start.hidden = end.hidden = key === 'audit';
    description = [query && 'Search — ' + query, !start.hidden && from && 'From ' + from,
      !end.hidden && to && 'Through ' + to].filter(Boolean).join('  ·  ');
    matches = state[key].filter(row => {
      if (!start.hidden && ((from && (!row.date || row.date < from)) || (to && (!row.date || row.date > to)))) return false;
      return recordPairs(key, row).some(([, value]) => String(value ?? '').toLowerCase().includes(query));
    });
    print.disabled = !matches.length;
    result.replaceChildren(matches.length ? reportSheet(key, matches, description) : element('p', 'No matching records.'));
  }
  filters.append(category, search, start, end, print);
  filters.addEventListener('input', refresh);
  section.append(filters, result);
  refresh();
  return section;
}
