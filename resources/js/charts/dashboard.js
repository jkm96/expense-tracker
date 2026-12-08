// ApexCharts is loaded on demand so other pages don't download it.
const loadApexCharts = () => import('apexcharts').then((m) => m.default);

// Dashboard charts (pie, bar, line), fed by the chart.data.* JSON routes.
// Usage: x-data="dashboardCharts({ routes: { monthly, yearly, pie }, colors: [...] })"
const STORAGE_KEY = 'expenseFilter';

const defaultFilters = () => ({
    type: 'monthly',
    month: new Date().toISOString().slice(0, 7),
    year: new Date().getFullYear(),
});

const loadFilters = () => {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));
        return saved?.type ? {...defaultFilters(), ...saved} : defaultFilters();
    } catch {
        return defaultFilters();
    }
};

const themeColors = () => {
    const dark = document.documentElement.classList.contains('dark');
    return {
        mode: dark ? 'dark' : 'light',
        text: dark ? '#e5e7eb' : '#374151',
        grid: dark ? '#374151' : '#e5e7eb',
    };
};

export default ({routes, colors}) => ({
    filters: loadFilters(),
    applied: null,
    loading: false,
    error: null,
    pieEmpty: false,
    charts: {},

    async init() {
        this.applied = {...this.filters};
        await this.renderCharts();
        this.fetch();

        window.addEventListener('theme-changed', () => this.applyTheme());
    },

    destroy() {
        Object.values(this.charts ?? {}).forEach((chart) => chart.destroy());
    },

    get isYearly() {
        return this.applied.type === 'yearly';
    },

    get periodLabel() {
        if (this.isYearly) return String(this.applied.year);
        const date = new Date(`${this.applied.month}-01T00:00:00`);
        return date.toLocaleString('default', {month: 'long', year: 'numeric'});
    },

    get pieTitle() {
        return this.isYearly ? 'Yearly expense per category' : 'Monthly expense per category';
    },

    get barTitle() {
        return this.isYearly ? `Monthly expenses in ${this.periodLabel}` : `Weekly expenses in ${this.periodLabel}`;
    },

    get lineTitle() {
        return `Expense trend for ${this.periodLabel}`;
    },

    apply() {
        this.applied = {...this.filters};
        localStorage.setItem(STORAGE_KEY, JSON.stringify(this.filters));
        this.fetch();
    },

    async fetch() {
        this.loading = true;
        this.error = null;

        const {type, month, year} = this.applied;
        const seriesRequest = type === 'yearly'
            ? window.axios.get(routes.yearly, {params: {year}})
            : window.axios.get(routes.monthly, {params: {month}});
        const pieRequest = window.axios.get(routes.pie, {params: {type, month, year}});

        try {
            const [series, pie] = await Promise.all([seriesRequest, pieRequest]);
            this.updateSeries(series.data);
            this.updatePie(pie.data);
        } catch (e) {
            console.error('Dashboard chart error:', e);
            this.error = 'Could not load chart data.';
        } finally {
            this.loading = false;
        }
    },

    updateSeries({labels = [], series = []}) {
        // Normalise every series to numbers and to the label count.
        const normalised = series.map((s) => ({
            ...s,
            data: labels.map((_, i) => Number(s.data?.[i]) || 0),
        }));

        ['bar', 'line'].forEach((key) => {
            this.charts[key].updateOptions({xaxis: {categories: labels}, series: normalised});
        });
    },

    updatePie({pieLabels = [], pieData = []}) {
        const data = pieData.map((value) => parseFloat(value) || 0);
        this.pieEmpty = data.every((value) => value === 0);
        this.charts.pie.updateOptions({labels: pieLabels, series: this.pieEmpty ? [] : data});
    },

    baseOptions() {
        const theme = themeColors();
        return {
            chart: {height: 320, background: 'transparent', foreColor: theme.text, toolbar: {show: false}, zoom: {enabled: false}},
            theme: {mode: theme.mode},
            grid: {borderColor: theme.grid},
            colors,
            dataLabels: {enabled: false},
            legend: {labels: {colors: theme.text}},
            tooltip: {theme: theme.mode},
            noData: {text: 'No data for this period', style: {color: theme.text}},
        };
    },

    async renderCharts() {
        const ApexCharts = await loadApexCharts();
        const base = this.baseOptions();

        this.charts.pie = new ApexCharts(this.$refs.pie, {
            ...base,
            chart: {...base.chart, type: 'pie'},
            series: [],
            labels: [],
        });

        this.charts.bar = new ApexCharts(this.$refs.bar, {
            ...base,
            chart: {...base.chart, type: 'bar'},
            series: [],
            xaxis: {categories: [], tickPlacement: 'on'},
            plotOptions: {bar: {columnWidth: '55%', borderRadius: 5}},
            stroke: {show: true, width: 2, colors: ['transparent']},
        });

        this.charts.line = new ApexCharts(this.$refs.line, {
            ...base,
            chart: {...base.chart, type: 'line'},
            series: [],
            xaxis: {categories: []},
            stroke: {curve: 'smooth', width: 3},
            markers: {size: 5},
        });

        Object.values(this.charts).forEach((chart) => chart.render());
    },

    applyTheme() {
        const base = this.baseOptions();
        Object.values(this.charts).forEach((chart) => chart.updateOptions({
            chart: {foreColor: base.chart.foreColor},
            theme: base.theme,
            grid: base.grid,
            legend: base.legend,
            tooltip: base.tooltip,
        }));
    },
});
