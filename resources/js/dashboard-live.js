function escapeXml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[character]);
}

export default function dashboardLive(initial) {
    return {
        snapshot: initial,
        liveUrl: initial.live_url,
        missedUrl: initial.missed_url,
        cardModal: null,
        missedDate: initial.today,
        missedLoadedDate: initial.today,
        missedCustomItems: [],
        missedLoading: false,
        missedError: null,
        isRefreshing: false,
        liveError: null,
        pollTimer: null,
        onlineHandler: null,
        visibilityHandler: null,

        init() {
            this.visibilityHandler = () => {
                if (document.hidden) {
                    this.clearPollTimer();
                    return;
                }

                this.refresh().finally(() => this.schedulePoll());
            };

            this.onlineHandler = () => {
                this.refresh();
            };

            document.addEventListener('visibilitychange', this.visibilityHandler);
            window.addEventListener('online', this.onlineHandler);
            this.schedulePoll();
        },

        destroy() {
            this.clearPollTimer();

            if (this.visibilityHandler) {
                document.removeEventListener('visibilitychange', this.visibilityHandler);
            }

            if (this.onlineHandler) {
                window.removeEventListener('online', this.onlineHandler);
            }
        },

        get stats() {
            return this.snapshot.stats;
        },

        get patrolStatus() {
            return this.snapshot.patrol_status;
        },

        get statusTotal() {
            const status = this.patrolStatus;

            return Number(status.sudah || 0) + Number(status.menunggu || 0) + Number(status.terlewatkan || 0);
        },

        get statusSegments() {
            const total = this.statusTotal;
            const circumference = 2 * Math.PI * 54;
            const definitions = [
                { key: 'sudah', label: 'Sudah', color: '#10b981' },
                { key: 'menunggu', label: 'Menunggu', color: '#f59e0b' },
                { key: 'terlewatkan', label: 'Terlewatkan', color: '#ef4444' },
            ];
            let offset = 0;

            return definitions.map((definition) => {
                const value = Number(this.patrolStatus[definition.key] || 0);
                const length = total > 0 ? (value / total) * circumference : 0;
                const dash = Math.max(length - 2, 0);
                const segment = {
                    ...definition,
                    value,
                    percent: total > 0 ? Math.round((value / total) * 100) : 0,
                    stroke: value > 0 ? definition.color : 'none',
                    dashArray: `${dash} ${circumference - dash}`,
                    dashOffset: -offset,
                };

                offset += length;

                return segment;
            });
        },

        get weekly() {
            return this.snapshot.weekly;
        },

        get weeklyTotal() {
            const summary = this.weekly.summary || {};

            return Number(summary.selesai || 0) + Number(summary.menunggu || 0) + Number(summary.terlewat || 0);
        },

        get weeklyIncidents() {
            return Number((this.weekly.summary || {}).insiden || 0);
        },

        get hasWeeklyData() {
            return this.weeklyTotal > 0 || this.weeklyIncidents > 0;
        },

        get chartSvg() {
            return this.renderChartSvg(this.weekly);
        },

        get cards() {
            return this.snapshot.cards;
        },

        get activeCard() {
            return this.cardModal ? this.cards[this.cardModal] : null;
        },

        get modalItems() {
            if (!this.cardModal || !this.cards[this.cardModal]) {
                return [];
            }

            if (this.cardModal === 'missed' && this.missedLoadedDate !== this.snapshot.today) {
                return this.missedCustomItems;
            }

            return this.cards[this.cardModal].items;
        },

        async refresh() {
            if (this.isRefreshing) {
                return;
            }

            this.isRefreshing = true;
            this.liveError = null;

            try {
                const url = new URL(this.liveUrl, window.location.origin);
                const params = new URLSearchParams(window.location.search);

                ['chart_range', 'chart_from', 'chart_to'].forEach((key) => {
                    if (params.has(key)) {
                        url.searchParams.set(key, params.get(key));
                    }
                });

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });

                if (!response.ok) {
                    throw new Error('Gagal memperbarui data.');
                }

                const data = await response.json();

                if (data && data.version && data.version !== this.snapshot.version) {
                    this.applySnapshot(data);
                }
            } catch (error) {
                this.liveError = 'Gagal memperbarui data. Mencoba lagi otomatis.';
            } finally {
                this.isRefreshing = false;
            }
        },

        applySnapshot(data) {
            const previousToday = this.snapshot.today;
            const viewingToday = this.missedLoadedDate === previousToday;

            this.snapshot = data;

            if (viewingToday) {
                this.missedLoadedDate = data.today;
            }

            if (this.missedDate === previousToday) {
                this.missedDate = data.today;
            }
        },

        schedulePoll() {
            this.clearPollTimer();

            if (document.hidden) {
                return;
            }

            const interval = Math.max(5, Number(this.snapshot.poll_interval) || 30) * 1000;

            this.pollTimer = window.setTimeout(async () => {
                await this.refresh();
                this.schedulePoll();
            }, interval);
        },

        clearPollTimer() {
            if (this.pollTimer) {
                window.clearTimeout(this.pollTimer);
                this.pollTimer = null;
            }
        },

        openMissed() {
            this.cardModal = 'missed';
            this.missedDate = this.snapshot.today;
            this.missedLoadedDate = this.snapshot.today;
            this.missedCustomItems = [];
            this.missedError = null;
        },

        async loadMissed() {
            this.missedLoading = true;
            this.missedError = null;

            try {
                if (this.missedDate === this.snapshot.today) {
                    this.missedLoadedDate = this.snapshot.today;
                    this.missedCustomItems = [];

                    return;
                }

                const response = await fetch(`${this.missedUrl}?date=${encodeURIComponent(this.missedDate)}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error('Gagal memuat data.');
                }

                const data = await response.json();
                this.missedCustomItems = data.items;
                this.missedLoadedDate = this.missedDate;
            } catch (error) {
                this.missedError = 'Gagal memuat checkpoint terlewat. Coba lagi.';
            } finally {
                this.missedLoading = false;
            }
        },

        renderChartSvg(weekly) {
            const days = Array.isArray(weekly.days) ? weekly.days : [];
            const dayCount = Math.max(days.length, 1);
            const chartLeft = 34;
            const chartRight = 16;
            const chartTop = 16;
            const chartHeight = 184;
            const groupWidth = Math.max((720 - chartLeft - chartRight) / dayCount, 56);
            const chartWidth = groupWidth * dayCount;
            const viewWidth = chartLeft + chartWidth + chartRight;
            const chartBottom = chartTop + chartHeight;
            const barWidth = Math.min(36, Math.max(12, groupWidth * 0.5));
            const labelStep = Math.max(1, Math.ceil(dayCount / 10));
            const incidentTop = 224;
            const incidentHeight = 28;
            const incidentBottom = incidentTop + incidentHeight;
            const maxPatrol = Math.max(1, Number(weekly.max_patrol) || 1);
            const maxIncident = Math.max(1, Number(weekly.max_incident) || 1);
            const centers = days.map((day, index) => chartLeft + groupWidth * (index + 0.5));
            const summary = weekly.summary || {};
            const parts = [];

            const ariaLabel = `Monitoring status patroli ${weekly.day_count} hari: ${summary.selesai || 0} selesai, ${summary.menunggu || 0} menunggu, ${summary.terlewat || 0} terlewat, ${summary.insiden || 0} insiden`;

            parts.push(`<svg class="h-auto w-full" style="min-width: ${viewWidth}px" viewBox="0 0 ${viewWidth} 296" role="img" aria-label="${escapeXml(ariaLabel)}">`);
            parts.push('<title>Monitoring status patroli</title>');

            for (let tick = 0; tick <= 4; tick++) {
                const gridY = chartBottom - (tick / 4) * chartHeight;
                const dash = tick > 0 ? ' stroke-dasharray="3 4"' : '';
                parts.push(`<line x1="${chartLeft}" x2="${chartLeft + chartWidth}" y1="${gridY}" y2="${gridY}" stroke="#e2e8f0" stroke-width="1"${dash} />`);
            }

            days.forEach((day, index) => {
                const center = centers[index];
                const barX = center - barWidth / 2;
                let stackY = chartBottom;
                const segments = [
                    { label: 'Selesai', value: Number(day.selesai || 0), color: '#10b981' },
                    { label: 'Menunggu', value: Number(day.menunggu || 0), color: '#f59e0b' },
                    { label: 'Terlewat', value: Number(day.terlewat || 0), color: '#ef4444' },
                ];

                segments.forEach((segment) => {
                    const segmentHeight = (segment.value / maxPatrol) * chartHeight;
                    stackY -= segmentHeight;

                    if (segment.value > 0) {
                        parts.push(`<rect x="${barX}" y="${stackY}" width="${barWidth}" height="${segmentHeight}" rx="2" fill="${segment.color}"><title>${escapeXml(day.date_label)} &bull; ${segment.label}: ${segment.value}</title></rect>`);
                    }
                });

                parts.push(`<rect x="${center - groupWidth / 2}" y="${chartTop}" width="${groupWidth}" height="${chartHeight}" fill="transparent"><title>${escapeXml(day.date_label)} &bull; Selesai: ${day.selesai}, Menunggu: ${day.menunggu}, Terlewat: ${day.terlewat}, Insiden: ${day.insiden}</title></rect>`);

                if (index % labelStep === 0 || index === dayCount - 1) {
                    parts.push(`<text x="${center}" y="${incidentTop - 8}" text-anchor="middle" font-size="10" font-weight="700" fill="#be123c">${day.insiden > 0 ? day.insiden : ''}</text>`);
                }

                parts.push(`<rect x="${chartLeft + groupWidth * index}" y="${incidentTop - 4}" width="${groupWidth}" height="${incidentHeight + 8}" fill="#fff1f2" rx="4" />`);

                if (index % labelStep === 0 || index === dayCount - 1) {
                    parts.push(`<text x="${center}" y="270" text-anchor="middle" font-size="11" font-weight="700" fill="${day.is_today ? '#0f172a' : '#64748b'}">${escapeXml(day.label)}</text>`);
                    parts.push(`<text x="${center}" y="285" text-anchor="middle" font-size="9" fill="${day.is_today ? '#334155' : '#94a3b8'}">${escapeXml(day.date_label)}</text>`);
                }
            });

            if (this.weeklyIncidents > 0 && days.length > 0) {
                const points = days.map((day, index) => {
                    const pointY = incidentBottom - (Number(day.insiden || 0) / maxIncident) * incidentHeight;

                    return `${Math.round(centers[index])},${Math.round(pointY)}`;
                }).join(' ');

                parts.push(`<polyline points="${points}" fill="none" stroke="#be123c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />`);

                days.forEach((day, index) => {
                    const pointY = incidentBottom - (Number(day.insiden || 0) / maxIncident) * incidentHeight;
                    parts.push(`<circle cx="${centers[index]}" cy="${pointY}" r="4" fill="#be123c" stroke="#ffffff" stroke-width="2"><title>${escapeXml(day.date_label)} &bull; Insiden: ${day.insiden}</title></circle>`);
                });
            }

            parts.push(`<line x1="${chartLeft}" x2="${chartLeft + chartWidth}" y1="${chartBottom}" y2="${chartBottom}" stroke="#cbd5e1" stroke-width="1" />`);
            parts.push(`<line x1="${chartLeft}" x2="${chartLeft + chartWidth}" y1="${incidentBottom}" y2="${incidentBottom}" stroke="#fecdd3" stroke-width="1" />`);
            parts.push('</svg>');

            return parts.join('');
        },
    };
}
