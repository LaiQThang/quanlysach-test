// bcaothongke.js
document.addEventListener("DOMContentLoaded", function () {
    console.log("Chart data loaded:", window.chartData); // ← debug

    window.addEventListener('resize', () => {
        if (window.borrowChartInstance) window.borrowChartInstance.resize();
        if (window.categoryChartInstance) window.categoryChartInstance.resize();
    });

    const borrowCtx = document.getElementById('borrowChart')?.getContext('2d');
    if (borrowCtx && window.chartData?.borrow) {
        window.borrowChartInstance = new Chart(borrowCtx, {
            type: 'line',
            data: {
                labels: window.chartData.borrow.labels,
                datasets: [{
                    label: 'Lượt mượn',
                    data: window.chartData.borrow.values,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.15)',
                    tension: 0.3,
                    borderWidth: 3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } }
            }
        });
    }

    const categoryCtx = document.getElementById('categoryChart')?.getContext('2d');
    if (categoryCtx && window.chartData?.category) {
        window.categoryChartInstance = new Chart(categoryCtx, {
            type: 'pie',
            data: {
                labels: window.chartData.category.labels,
                datasets: [{
                    data: window.chartData.category.values,
                    backgroundColor: ['#667eea', '#9f7aea', '#ed64a6', '#f6ad55', '#48bb78']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right' } }
            }
        });
    }
});