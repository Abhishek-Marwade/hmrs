// ── Chart.js Default Config ──────────────────────────────────
Chart.defaults.color = '#94a3b8';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';
Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
Chart.defaults.font.size = 12;

const PALETTE = {
  blue:   '#4f7cff',
  purple: '#8b5cf6',
  cyan:   '#06b6d4',
  green:  '#10b981',
  orange: '#f59e0b',
  red:    '#ef4444',
  pink:   '#ec4899',
};

function hexAlpha(hex, a) {
  const r = parseInt(hex.slice(1,3),16);
  const g = parseInt(hex.slice(3,5),16);
  const b = parseInt(hex.slice(5,7),16);
  return `rgba(${r},${g},${b},${a})`;
}

// ── Bar Chart ──────────────────────────────────────────────
function createBarChart(ctx, labels, datasets, options={}) {
  return new Chart(ctx, {
    type: 'bar',
    data: { labels, datasets },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'top', labels: { padding: 20, usePointStyle: true, pointStyle: 'circle' } } },
      scales: {
        x: { grid: { display: false } },
        y: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: true }
      },
      animation: { duration: 900, easing: 'easeOutQuart' },
      ...options
    }
  });
}

// ── Line Chart ──────────────────────────────────────────────
function createLineChart(ctx, labels, datasets, options={}) {
  return new Chart(ctx, {
    type: 'line',
    data: { labels, datasets },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'top', labels: { padding: 20, usePointStyle: true, pointStyle: 'circle' } } },
      scales: {
        x: { grid: { display: false } },
        y: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: true }
      },
      elements: { point: { radius: 4, hoverRadius: 7 } },
      animation: { duration: 900, easing: 'easeOutQuart' },
      ...options
    }
  });
}

// ── Doughnut Chart ──────────────────────────────────────────
function createDoughnutChart(ctx, labels, data, colors, options={}) {
  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{ data, backgroundColor: colors, borderColor: 'transparent', borderWidth: 0, hoverOffset: 8 }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { position: 'right', labels: { padding: 16, usePointStyle: true, pointStyle: 'circle' } }
      },
      cutout: '68%',
      animation: { animateRotate: true, duration: 900 },
      ...options
    }
  });
}

// ── Polar Area Chart ────────────────────────────────────────
function createPolarChart(ctx, labels, data, colors) {
  return new Chart(ctx, {
    type: 'polarArea',
    data: {
      labels,
      datasets: [{ data, backgroundColor: colors.map(c => hexAlpha(c, 0.6)), borderColor: colors, borderWidth: 1 }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { position: 'right', labels: { padding: 14, usePointStyle: true } } },
      animation: { duration: 900 }
    }
  });
}
