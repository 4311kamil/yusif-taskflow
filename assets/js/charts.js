(function () {
    var payloadEl = document.getElementById('analytics-data');
    if (!payloadEl || typeof Chart === 'undefined') {
        return;
    }

    var data;
    try {
        data = JSON.parse(payloadEl.textContent || '{}');
    } catch (err) {
        return;
    }

    Chart.defaults.font.family = '"IBM Plex Sans", system-ui, -apple-system, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#525C68';

    function renderEmpty(canvasId, message) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.parentElement) {
            return;
        }
        var note = document.createElement('p');
        note.className = 'chart-empty';
        note.textContent = message;
        canvas.replaceWith(note);
    }

    function hasValues(rows, key) {
        return Array.isArray(rows) && rows.some(function (r) {
            return Number(r[key] || 0) > 0;
        });
    }

    // 1. Tasks by status (doughnut)
    var statusRows = data.by_status || [];
    if (hasValues(statusRows, 'total')) {
        var statusCanvas = document.getElementById('chart-status');
        if (statusCanvas) {
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels: statusRows.map(function (r) { return r.label; }),
                    datasets: [{
                        data: statusRows.map(function (r) { return r.total; }),
                        backgroundColor: ['#525C68', '#2B5B84', '#145348', '#A9B4BF'],
                        borderColor: '#F9FAFB',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, padding: 14 }
                        }
                    }
                }
            });
        }
    } else {
        renderEmpty('chart-status', 'No matching tasks for this breakdown.');
    }

    // 2. Tasks by priority (vertical bar)
    var prioRows = data.by_priority || [];
    if (hasValues(prioRows, 'total')) {
        var prioCanvas = document.getElementById('chart-priority');
        if (prioCanvas) {
            new Chart(prioCanvas, {
                type: 'bar',
                data: {
                    labels: prioRows.map(function (r) { return r.label; }),
                    datasets: [{
                        label: 'Tasks',
                        data: prioRows.map(function (r) { return r.total; }),
                        backgroundColor: ['#A62C22', '#B35C1E', '#9A6B00', '#3D6E66', '#8C97A3'],
                        borderRadius: 3,
                        maxBarThickness: 44
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#DCE1E6' }
                        }
                    }
                }
            });
        }
    } else {
        renderEmpty('chart-priority', 'No matching tasks for priority distribution.');
    }

    // 3. Tasks by tag (horizontal bar)
    var tagRows = data.by_tag || [];
    if (hasValues(tagRows, 'total')) {
        var tagCanvas = document.getElementById('chart-tags');
        if (tagCanvas) {
            new Chart(tagCanvas, {
                type: 'bar',
                data: {
                    labels: tagRows.map(function (r) { return r.label; }),
                    datasets: [{
                        label: 'Tasks',
                        data: tagRows.map(function (r) { return r.total; }),
                        backgroundColor: '#145348',
                        borderRadius: 3,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#DCE1E6' }
                        },
                        y: { grid: { display: false } }
                    }
                }
            });
        }
    } else {
        renderEmpty('chart-tags', 'No tagged tasks match the current filters.');
    }

    // 4. Monthly created vs completed (grouped bar)
    var monthRows = data.by_month || [];
    if (monthRows.length > 0) {
        var monthCanvas = document.getElementById('chart-monthly');
        if (monthCanvas) {
            new Chart(monthCanvas, {
                type: 'bar',
                data: {
                    labels: monthRows.map(function (r) { return r.label; }),
                    datasets: [
                        {
                            label: 'Created',
                            data: monthRows.map(function (r) { return r.created; }),
                            backgroundColor: '#8C97A3',
                            borderRadius: 3,
                            maxBarThickness: 32
                        },
                        {
                            label: 'Completed',
                            data: monthRows.map(function (r) { return r.completed; }),
                            backgroundColor: '#145348',
                            borderRadius: 3,
                            maxBarThickness: 32
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, padding: 14 }
                        }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#DCE1E6' }
                        }
                    }
                }
            });
        }
    } else {
        renderEmpty('chart-monthly', 'No monthly activity matches the selected dates.');
    }
})();
