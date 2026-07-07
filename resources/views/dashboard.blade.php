@extends('ai-ledger::layout')

@section('title', 'Dashboard')

@section('content')
<div x-data="dashboard()" x-init="init()">
    <div class="mb-6 flex items-center justify-between">
        <h2 class="text-2xl font-bold text-gray-900">Dashboard</h2>
        <select x-model="period" @change="changePeriod()" class="border border-gray-300 rounded px-3 py-1.5 text-sm">
            <option value="1h">Last hour</option>
            <option value="24h" selected>Last 24 hours</option>
            <option value="7d">Last 7 days</option>
            <option value="30d">Last 30 days</option>
        </select>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <p class="text-sm font-medium text-gray-500">Invocations</p>
            <p class="text-3xl font-bold text-gray-900 mt-2" x-text="summary.total_invocations ?? '—'"></p>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <p class="text-sm font-medium text-gray-500">Total Cost (USD)</p>
            <p class="text-3xl font-bold text-gray-900 mt-2" x-text="summary.total_cost_usd != null ? '$' + Number(summary.total_cost_usd).toFixed(4) : '—'"></p>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <p class="text-sm font-medium text-gray-500">Avg Duration</p>
            <p class="text-3xl font-bold text-gray-900 mt-2" x-text="summary.avg_duration_ms != null ? summary.avg_duration_ms + ' ms' : '—'"></p>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <p class="text-sm font-medium text-gray-500">Total Tokens</p>
            <p class="text-3xl font-bold text-gray-900 mt-2" x-text="summary.total_tokens != null ? Number(summary.total_tokens).toLocaleString() : '—'"></p>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold text-gray-700 mb-4">Calls per day</h3>
            <canvas id="callsChart" height="120"></canvas>
        </div>
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold text-gray-700 mb-4">Cost per day (USD)</h3>
            <canvas id="costChart" height="120"></canvas>
        </div>
    </div>

    <!-- Recent Invocations -->
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-700">Recent Invocations</h3>
            <a href="{{ route('ai-ledger.invocations.index') }}" class="text-sm text-blue-600 hover:underline">View all</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Agent</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cost</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <template x-if="recentInvocations.length === 0">
                        <tr><td colspan="7" class="px-6 py-8 text-center text-gray-400 text-sm">No invocations recorded yet.</td></tr>
                    </template>
                    <template x-for="inv in recentInvocations" :key="inv.invocation_id">
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <span :title="inv.agent_class" class="truncate-tooltip" x-text="inv.agent_class ? inv.agent_class.split('\\').pop() : '—'"></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500" x-text="inv.model || '—'"></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full"
                                      :class="{
                                          'bg-green-100 text-green-800': inv.status === 'completed',
                                          'bg-red-100 text-red-800': inv.status === 'failed',
                                          'bg-yellow-100 text-yellow-800': inv.status === 'started',
                                      }"
                                      x-text="inv.status"></span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500" x-text="inv.estimated_cost_usd != null ? '$' + Number(inv.estimated_cost_usd).toFixed(6) : '—'"></td>
                            <td class="px-6 py-4 text-sm text-gray-500" x-text="inv.duration_ms != null ? inv.duration_ms + ' ms' : '—'"></td>
                            <td class="px-6 py-4 text-sm text-gray-500" x-text="inv.created_at ? new Date(inv.created_at).toLocaleString() : '—'"></td>
                            <td class="px-6 py-4 text-right">
                                <a :href="'{{ url(config('ai-ledger.dashboard.path', 'ai-ledger').'/invocations') }}/' + inv.invocation_id" class="text-blue-600 text-sm hover:underline">View</a>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function dashboard() {
    return {
        period: '24h',
        summary: {},
        recentInvocations: [],
        charts: {},

        async init() {
            await Promise.all([this.loadSummary(), this.loadRecent()]);
            await this.$nextTick();
            await this.loadCharts();
        },

        async changePeriod() {
            await this.loadSummary();
            await this.$nextTick();
            await this.loadCharts();
        },

        async loadSummary() {
            const res = await fetch(`{{ route('ai-ledger.api.summary') }}?period=${this.period}`);
            this.summary = await res.json();
        },

        async loadRecent() {
            const res = await fetch(`{{ route('ai-ledger.api.invocations') }}?per_page=10`);
            const data = await res.json();
            this.recentInvocations = data.data || [];
        },

        async loadCharts() {
            await Promise.all([
                this.loadChart('calls', 'callsChart'),
                this.loadChart('cost', 'costChart'),
            ]);
        },

        async loadChart(metric, canvasId) {
            const days = { '1h': 1, '24h': 1, '7d': 7, '30d': 30 }[this.period] || 14;
            const res = await fetch(`{{ url(config('ai-ledger.dashboard.path', 'ai-ledger').'/api/chart') }}/${metric}?days=${days}`);
            const data = await res.json();

            const canvas = document.getElementById(canvasId);
            if (!canvas) return;

            const existing = Chart.getChart(canvas);
            if (existing) existing.destroy();

            this.charts[canvasId] = new Chart(canvas, {
                type: metric === 'cost' ? 'bar' : 'line',
                data: {
                    labels: data.map(d => d.date),
                    datasets: [{
                        data: data.map(d => d.value),
                        borderColor: '#3B82F6',
                        backgroundColor: metric === 'cost' ? '#93C5FD' : 'rgba(59,130,246,0.1)',
                        tension: 0.3,
                        fill: metric !== 'cost',
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    };
}
</script>
@endsection
