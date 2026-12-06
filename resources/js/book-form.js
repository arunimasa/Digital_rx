/** Booking a serial: patient search and the fee from the doctor's schedule. */
export default function bookForm(cfg) {
    const today = new Date().toISOString().slice(0, 10);

    return {
        q: '',
        results: [],
        open: false,
        patient: null,
        date: cfg.date < today ? today : cfg.date,
        type: 'new',
        clinic: cfg.clinic,
        fee: '',
        fromSchedule: false,

        init() {
            this.fill();
        },

        async find() {
            if (!this.q.trim()) {
                this.results = [];
                return;
            }
            const { data } = await window.axios.get(cfg.search, { params: { q: this.q } });
            this.results = data;
            this.open = true;
        },

        /** Fee for the chosen day, clinic and visit type. */
        fill() {
            const day = new Date(this.date + 'T00:00:00').getDay();
            const row =
                cfg.fees.find((f) => f.weekday === day && (!this.clinic || String(f.clinic_id) === this.clinic)) ||
                cfg.fees.find((f) => f.weekday === day);
            this.fromSchedule = !!row;
            if (row) {
                this.fee = String(Math.round(row[this.type]));
                if (!this.clinic && row.clinic_id) this.clinic = String(row.clinic_id);
            }
        },
    };
}
