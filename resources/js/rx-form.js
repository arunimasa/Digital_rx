/**
 * Prescription writer.
 *
 * Used as x-data="rxForm(config)" on the prescription form.
 * config = {
 *   lang: 'bn' | 'en' (print language), locale: 'bn' | 'en' (screen language),
 *   rows: [...medicine rows], patient: {...} | null,
 *   complaints, diagnosis (notes), visitDate,
 *   vitals: { vital_id: value }, followUps: [{ visit_date, note }],
 *   hospitalId, clinicId, clinics: [{ id, hospital_id, name }],
 *   options: { diagnoses: [...], tests: [...], advices: [...] }  each { id, name_en, name_bn, icd10?, language? },
 *   chosen:  { diagnoses: [id…], tests: [id…], advices: [id…] }  (first diagnosis = main),
 *   urls: { medicines, patients, safety, suggest, quick: { diagnoses, tests, advices } },
 *   text: { ...translated UI strings }
 * }
 */
let uid = 0;

const KINDS = ['diagnoses', 'tests', 'advices'];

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
        remarks: data.remarks ?? '',
        results: [],
        open: false,
        active: 0,
    };
}

function isEmptyRow(r) {
    return !r.medicine_id && !String(r.query || '').trim();
}

function ymd(d) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

export default function rxForm(config) {
    const options = config.options || {};
    const chosen = config.chosen || {};

    return {
        lang: config.lang || 'bn',
        locale: config.locale || 'bn',
        rows: (config.rows || []).map(blankRow),
        patient: config.patient || null,
        patientQuery: '',
        patientResults: [],
        patientOpen: false,
        complaints: config.complaints || '',
        diagnosis: config.diagnosis || '',
        visitDate: config.visitDate || '',
        vitals: config.vitals || {},
        followUps: (config.followUps || []).map((f) => ({ key: ++uid, visit_date: f.visit_date || '', note: f.note || '' })),
        hospitalId: config.hospitalId ? String(config.hospitalId) : '',
        clinicId: config.clinicId ? String(config.clinicId) : '',
        clinics: config.clinics || [],
        vitalDefs: config.vitalDefs || [],
        warnings: [],
        urls: config.urls || {},
        text: config.text || {},
        timers: {},

        // lists picked from
        options: { diagnoses: options.diagnoses || [], tests: options.tests || [], advices: options.advices || [] },
        diagnoses: (chosen.diagnoses || []).map(Number),
        tests: (chosen.tests || []).map(Number),
        advices: (chosen.advices || []).map(Number),
        pick: Object.fromEntries(KINDS.map((k) => [k, { q: '', open: false, active: 0 }])),

        // the usual treatment for the main diagnosis
        suggestion: null,
        suggestionFor: null,
        suggestionHidden: false,
        suggestOpen: false,
        appliedNote: '',

        init() {
            while (this.rows.length < 3) this.rows.push(blankRow());
            if (!this.followUps.length) this.followUps.push({ key: ++uid, visit_date: '', note: '' });
            if (this.rows.some((r) => r.medicine_id)) this.checkSafety();
            this.$watch('diagnoses', () => this.fetchSuggestion());
        },

        /** Numbers in the screen language (Bangla digits for bn). */
        num(n) {
            const s = String(n ?? '');
            return this.locale === 'bn' ? s.replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : s;
        },

        // ---------- hospital / clinic ----------
        clinicsFor() {
            return this.clinics.filter((c) => !this.hospitalId || String(c.hospital_id) === this.hospitalId);
        },
        onClinic() {
            const c = this.clinics.find((x) => String(x.id) === this.clinicId);
            if (c && c.hospital_id) this.hospitalId = String(c.hospital_id);
        },
        onHospital() {
            const c = this.clinics.find((x) => String(x.id) === this.clinicId);
            if (c && String(c.hospital_id) !== this.hospitalId) this.clinicId = '';
        },

        // ---------- diagnoses, tests, advice pickers ----------
        option(kind, id) {
            return this.options[kind].find((x) => x.id === id);
        },
        nameOf(kind, id) {
            const o = this.option(kind, id);
            if (!o) return '';
            return this.locale === 'bn' && o.name_bn ? o.name_bn : o.name_en;
        },
        otherNameOf(kind, id) {
            const o = this.option(kind, id);
            if (!o) return '';
            const other = this.locale === 'bn' ? o.name_en : o.name_bn;
            return other && other !== this.nameOf(kind, id) ? other : '';
        },
        /** Advice in the print language only. */
        available(kind) {
            return this.options[kind].filter((o) => kind !== 'advices' || !o.language || o.language === this.lang);
        },
        results(kind) {
            const q = this.pick[kind].q.trim().toLowerCase();
            const chosen = this[kind];
            const list = this.available(kind).filter((o) => !chosen.includes(o.id));
            if (!q) return kind === 'diagnoses' ? [] : list.slice(0, 12);
            return list
                .map((o) => {
                    const names = [o.name_en, o.name_bn, o.icd10].filter(Boolean).map((s) => s.toLowerCase());
                    const starts = names.some((s) => s.startsWith(q));
                    const hit = starts || names.some((s) => s.includes(q));
                    return { o, rank: !hit ? -1 : starts ? 0 : 1 };
                })
                .filter((x) => x.rank >= 0)
                .sort((a, b) => a.rank - b.rank)
                .slice(0, 10)
                .map((x) => x.o);
        },
        canQuickAdd(kind) {
            const q = this.pick[kind].q.trim().toLowerCase();
            return q.length >= 2 && !this.available(kind).some((o) => [o.name_en, o.name_bn].filter(Boolean).some((s) => s.toLowerCase() === q));
        },
        onPickKey(e, kind) {
            const p = this.pick[kind];
            const list = this.results(kind);
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                p.open = true;
                p.active = list.length ? (p.active + 1) % list.length : 0;
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                p.active = list.length ? (p.active - 1 + list.length) % list.length : 0;
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (list[p.active] && p.q.trim()) this.choose(kind, list[p.active].id);
                else if (this.canQuickAdd(kind)) this.quickAdd(kind);
            } else if (e.key === 'Escape') {
                p.open = false;
            } else if (e.key === 'Backspace' && !p.q && this[kind].length) {
                this.unchoose(kind, this[kind][this[kind].length - 1]);
            }
        },
        choose(kind, id) {
            if (!this[kind].includes(id)) this[kind] = [...this[kind], id];
            Object.assign(this.pick[kind], { q: '', active: 0, open: kind !== 'diagnoses' && this.pick[kind].open });
        },
        unchoose(kind, id) {
            this[kind] = this[kind].filter((x) => x !== id);
        },
        makeMain(id) {
            this.diagnoses = [id, ...this.diagnoses.filter((x) => x !== id)];
        },
        async quickAdd(kind) {
            const name = this.pick[kind].q.trim();
            try {
                const { data } = await window.axios.post(this.urls.quick[kind], { name, language: this.lang });
                if (!this.option(kind, data.id)) this.options[kind].push(data);
                this.choose(kind, data.id);
            } catch (e) {
                alert(this.text.addFailed || 'Could not add it.');
            }
        },

        // ---------- the usual treatment for the main diagnosis ----------
        fetchSuggestion() {
            const main = this.diagnoses[0] ?? null;
            if (main === this.suggestionFor) return;
            this.suggestionFor = main;
            this.suggestion = null;
            this.suggestionHidden = false;
            this.suggestOpen = false;
            if (!main || !this.urls.suggest) return;
            clearTimeout(this.timers.suggest);
            this.timers.suggest = setTimeout(async () => {
                try {
                    const { data } = await window.axios.get(this.urls.suggest.replace('__ID__', main));
                    if (this.suggestionFor === main) this.suggestion = data.suggestion;
                } catch (e) {
                    this.suggestion = null;
                }
            }, 250);
        },
        /** Fill in from the suggestion: adds, never removes what the doctor already wrote. */
        applySuggestion() {
            const s = this.suggestion;
            if (!s) return;
            for (const m of s.medicines) {
                if (this.rows.some((r) => r.medicine_id === m.medicine_id)) continue;
                const empty = this.rows.findIndex(isEmptyRow);
                const row = blankRow(m);
                if (empty >= 0) this.rows.splice(empty, 1, row);
                else this.rows.push(row);
            }
            if (!this.rows.some(isEmptyRow)) this.addRow();

            for (const t of s.tests) {
                if (!this.option('tests', t.id)) this.options.tests.push({ id: t.id, name_en: t.name, name_bn: null });
                this.choose('tests', t.id);
            }
            for (const a of s.advices) {
                if (a.language && a.language !== this.lang) continue;
                if (!this.option('advices', a.id)) this.options.advices.push({ id: a.id, name_en: a.text, name_bn: null, language: a.language });
                this.choose('advices', a.id);
            }
            this.appliedNote = s.diagnosis.name;
            this.suggestionHidden = true;
            this.checkSafety();
        },

        // ---------- follow-up visits ----------
        addFollowUp(days = null) {
            let row = this.followUps.find((f) => !f.visit_date);
            if (!row) {
                row = { key: ++uid, visit_date: '', note: '' };
                this.followUps.push(row);
            }
            if (days !== null) {
                const base = this.visitDate ? new Date(this.visitDate + 'T00:00:00') : new Date();
                base.setDate(base.getDate() + days);
                row.visit_date = ymd(base);
            }
        },
        removeFollowUp(i) {
            this.followUps.splice(i, 1);
            if (!this.followUps.length) this.followUps.push({ key: ++uid, visit_date: '', note: '' });
        },

        // ---------- vitals ----------
        bmi() {
            const id = (code) => this.vitalDefs.find((d) => d.code === code)?.id;
            const w = parseFloat(this.vitals[id('weight')]);
            const h = parseFloat(this.vitals[id('height')]) / 100;
            return w && h ? (w / (h * h)).toFixed(1) : '';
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
        /** Typed but not picked from the list. */
        notPicked(row) {
            return !row.medicine_id && String(row.query || '').trim() !== '';
        },
        hasUnpicked() {
            return this.rows.some((r) => this.notPicked(r));
        },

        // ---------- safety warnings (RX-13) ----------
        checkSafety() {
            clearTimeout(this.timers.safety);
            this.timers.safety = setTimeout(async () => {
                const picked = this.rows.filter((r) => r.medicine_id);
                const medicines = picked.map((r) => ({ medicine_id: r.medicine_id, brand_name: r.brand_name }));
                if (!medicines.length) {
                    this.warnings = [];
                    return;
                }
                try {
                    const { data } = await window.axios.post(this.urls.safety, {
                        patient_id: this.patient?.id ?? null,
                        medicines,
                    });
                    const keys = picked.map((r) => r.key);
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
        hasAllergyWarning() {
            return this.warnings.some((w) => w.type === 'allergy');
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
    };
}
