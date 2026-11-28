/**
 * Prescription / template writer (RX-10 … RX-16).
 *
 * Used as x-data="rxForm(config)" on the prescription form and the template form.
 * config = {
 *   mode: 'rx' | 'template',
 *   lang: 'bn' | 'en',
 *   rows: [...], tests: [...], patient: {...} | null,
 *   complaints, diagnosis, advice, visitDate, nextVisitDate,
 *   urls: { medicines, patients, safety, templates, templateStore },
 *   text: { ...translated UI strings }
 * }
 */
let uid = 0;

function blankRow(data = {}) {
    return {
        key: ++uid,
        medicine_id: data.medicine_id ?? null,
        brand_name: data.brand_name ?? '',
        generic_name: data.generic_name ?? '',
        strength: data.strength ?? '',
        dosage_form: data.dosage_form ?? '',
        company: data.company ?? '',
        query: data.label ?? data.brand_name ?? '',
        dose: data.dose ?? '',
        timing: data.timing ?? '',
        duration: data.duration ?? '',
        instruction: data.instruction ?? '',
        results: [],
        open: false,
        active: 0,
    };
}

function isEmptyRow(r) {
    return !r.medicine_id && !String(r.query || '').trim();
}

export default function rxForm(config) {
    return {
        mode: config.mode || 'rx',
        lang: config.lang || 'bn',
        rows: (config.rows || []).map(blankRow),
        tests: (config.tests || []).map((t) => ({ key: ++uid, name: t })),
        patient: config.patient || null,
        patientQuery: '',
        patientResults: [],
        patientOpen: false,
        complaints: config.complaints || '',
        diagnosis: config.diagnosis || '',
        advice: config.advice || '',
        visitDate: config.visitDate || '',
        nextVisitDate: config.nextVisitDate || '',
        warnings: [],
        templateId: '',
        templateName: '',
        templateShared: false,
        templateMsg: '',
        busy: false,
        urls: config.urls || {},
        text: config.text || {},
        timers: {},

        init() {
            while (this.rows.length < 3) this.rows.push(blankRow());
            if (this.rows.some((r) => r.medicine_id || r.query)) this.checkSafety();
        },

        // ---------- medicine rows ----------
        addRow(data = {}) {
            this.rows.push(blankRow(data));
        },
        removeRow(i) {
            this.rows.splice(i, 1);
            if (!this.rows.length) this.addRow();
            this.checkSafety();
        },
        moveRow(i, dir) {
            const j = i + dir;
            if (j < 0 || j >= this.rows.length) return;
            const [r] = this.rows.splice(i, 1);
            this.rows.splice(j, 0, r);
        },
        onMedInput(row) {
            row.medicine_id = null;
            row.generic_name = '';
            row.brand_name = row.query;
            row.active = 0;
            clearTimeout(this.timers[row.key]);
            const q = row.query.trim();
            if (!q) {
                row.results = [];
                row.open = false;
                this.checkSafety();
                return;
            }
            this.timers[row.key] = setTimeout(async () => {
                try {
                    const { data } = await window.axios.get(this.urls.medicines, { params: { q } });
                    if (row.query.trim() !== q) return; // user kept typing
                    row.results = data;
                    row.open = true;
                } catch (e) {
                    row.results = [];
                }
            }, 200);
        },
        onMedKey(e, row, i) {
            if (!row.open || !row.results.length) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                row.active = (row.active + 1) % row.results.length;
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                row.active = (row.active - 1 + row.results.length) % row.results.length;
            } else if (e.key === 'Enter') {
                e.preventDefault();
                this.pickMed(row, row.results[row.active], i);
            } else if (e.key === 'Escape') {
                row.open = false;
            }
        },
        pickMed(row, item, i) {
            Object.assign(row, {
                medicine_id: item.medicine_id,
                brand_name: item.brand_name,
                generic_name: item.generic_name || '',
                strength: item.strength || '',
                dosage_form: item.dosage_form || '',
                company: item.company || '',
                query: item.label,
                open: false,
                results: [],
            });
            if (i === this.rows.length - 1) this.addRow();
            this.checkSafety();
            this.$nextTick(() => document.getElementById(`dose-${row.key}`)?.focus());
        },
        closeLater(row) {
            setTimeout(() => (row.open = false), 150);
        },

        // ---------- safety warnings (RX-13) ----------
        checkSafety() {
            clearTimeout(this.timers.safety);
            this.timers.safety = setTimeout(async () => {
                const medicines = this.rows
                    .filter((r) => !isEmptyRow(r))
                    .map((r) => ({ medicine_id: r.medicine_id, brand_name: r.medicine_id ? r.brand_name : r.query }));
                if (!medicines.length) {
                    this.warnings = [];
                    return;
                }
                try {
                    const { data } = await window.axios.post(this.urls.safety, {
                        patient_id: this.patient?.id ?? null,
                        medicines,
                    });
                    // map server row indexes (filtered list) back to row keys
                    const keys = this.rows.filter((r) => !isEmptyRow(r)).map((r) => r.key);
                    this.warnings = data.warnings.map((w) => ({ ...w, keys: w.rows.map((ix) => keys[ix]) }));
                } catch (e) {
                    /* the server checks again on save */
                }
            }, 250);
        },
        rowWarning(row) {
            const w = this.warnings.filter((w) => w.keys?.includes(row.key));
            if (w.some((x) => x.type === 'allergy')) return 'allergy';
            return w.length ? 'duplicate' : null;
        },

        // ---------- patient picker ----------
        searchPatients() {
            clearTimeout(this.timers.patient);
            const q = this.patientQuery.trim();
            if (!q) {
                this.patientResults = [];
                return;
            }
            this.timers.patient = setTimeout(async () => {
                const { data } = await window.axios.get(this.urls.patients, { params: { q } });
                this.patientResults = data;
                this.patientOpen = true;
            }, 200);
        },
        pickPatient(p) {
            this.patient = p;
            this.patientOpen = false;
            this.patientQuery = '';
            this.checkSafety();
        },

        // ---------- tests ----------
        addTest(name = '') {
            if (name && this.tests.some((t) => t.name.toLowerCase() === name.toLowerCase())) return;
            const empty = this.tests.find((t) => !t.name.trim());
            if (name && empty) empty.name = name;
            else this.tests.push({ key: ++uid, name });
        },
        removeTest(i) {
            this.tests.splice(i, 1);
        },

        // ---------- advice & follow-up (RX-12) ----------
        addAdvice(line) {
            const lines = this.advice.split('\n').map((l) => l.trim()).filter(Boolean);
            if (lines.includes(line)) return;
            lines.push(line);
            this.advice = lines.join('\n');
        },
        followUpIn(days) {
            const base = this.visitDate ? new Date(this.visitDate + 'T00:00:00') : new Date();
            base.setDate(base.getDate() + days);
            const pad = (n) => String(n).padStart(2, '0');
            this.nextVisitDate = `${base.getFullYear()}-${pad(base.getMonth() + 1)}-${pad(base.getDate())}`;
        },

        // ---------- templates (RX-15) ----------
        async applyTemplate() {
            if (!this.templateId) return;
            const { data } = await window.axios.get(this.urls.templates.replace('__ID__', this.templateId));
            const append = (current, extra) => (current && extra ? `${current}\n${extra}` : current || extra || '');
            this.complaints = append(this.complaints, data.complaints);
            this.diagnosis = append(this.diagnosis, data.diagnosis);
            this.advice = append(this.advice, data.advice);

            this.rows = this.rows.filter((r) => !isEmptyRow(r));
            data.medicines.forEach((m) => this.rows.push(blankRow(m)));
            this.rows.push(blankRow());

            (data.tests || []).forEach((t) => this.addTest(t));
            this.templateId = '';
            this.checkSafety();
        },
        async saveAsTemplate() {
            if (!this.templateName.trim()) {
                this.templateMsg = this.text.templateNameRequired || 'Name required';
                return;
            }
            try {
                const { data } = await window.axios.post(this.urls.templateStore, {
                    name: this.templateName,
                    is_shared: this.templateShared ? 1 : 0,
                    complaints: this.complaints,
                    diagnosis: this.diagnosis,
                    advice: this.advice,
                    medicines: this.rows.filter((r) => r.medicine_id).map((r) => ({
                        medicine_id: r.medicine_id, dose: r.dose, timing: r.timing, duration: r.duration, instruction: r.instruction,
                    })),
                    tests: this.tests.map((t) => t.name).filter(Boolean),
                }, { headers: { Accept: 'application/json' } });
                this.templateMsg = data.message;
                this.templateName = '';
            } catch (e) {
                this.templateMsg = e.response?.data?.message || 'Error';
            }
        },

        hasAllergyWarning() {
            return this.warnings.some((w) => w.type === 'allergy');
        },
    };
}
