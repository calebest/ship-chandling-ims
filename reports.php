<?php
// reports.php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Restricted to Admin and Manager
require_role(['Admin', 'Manager']);
require_once 'includes/header.php';

// Fetch data for the chart: Sales by Day (last 7 days)
$chart_labels = [];
$chart_data = [];

$stmt = $pdo->query("
    SELECT DATE(sale_date) as sdate, SUM(total_amount) as daily_total 
    FROM sales 
    GROUP BY DATE(sale_date) 
    ORDER BY sdate DESC LIMIT 7
");
$sales_data = $stmt->fetchAll();
// Reverse to show chronological order
$sales_data = array_reverse($sales_data);

foreach ($sales_data as $row) {
    $chart_labels[] = $row['sdate'];
    $chart_data[] = $row['daily_total'];
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>System Reports & Analytics</h2>
        <button onclick="exportTableToCSV('inventory_report.csv')" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Inventory CSV</button>
    </div>

    <!-- Chart Row -->
    <div class="row mb-4">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header">Sales Over the Last 7 Days (Ksh)</div>
                <div class="card-body">
                    <canvas id="salesChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory Report Table -->
    <div class="card">
        <div class="card-header">Current Warehouse Inventory Status</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="inventoryTable">
                    <thead class="table-dark">
                        <tr>
                            <th>SKU</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Warehouse Qty</th>
                            <th>Reorder Level</th>
                            <th>Value (Ksh)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $query = "SELECT p.sku, p.name, c.name as cat_name, p.warehouse_qty, p.reorder_level, (p.warehouse_qty * p.price) as total_value 
                                  FROM products p 
                                  JOIN categories c ON p.category_id = c.id 
                                  ORDER BY p.warehouse_qty ASC";
                        $stmt = $pdo->query($query);
                        while ($row = $stmt->fetch()):
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['sku']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['cat_name']); ?></td>
                            <td><?php echo $row['warehouse_qty']; ?></td>
                            <td><?php echo $row['reorder_level']; ?></td>
                            <td><?php echo number_format($row['total_value'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Render Chart
    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Total Sales (Ksh)',
                data: <?php echo json_encode($chart_data); ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Simple CSV Export Logic
    function downloadCSV(csv, filename) {
        let csvFile;
        let downloadLink;
        csvFile = new Blob([csv], {type: "text/csv"});
        downloadLink = document.createElement("a");
        downloadLink.download = filename;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = "none";
        document.body.appendChild(downloadLink);
        downloadLink.click();
    }

    function exportTableToCSV(filename) {
        const csv = [];
        const rows = document.querySelectorAll("#inventoryTable tr");
        
        for (let i = 0; i < rows.length; i++) {
            let row = [], cols = rows[i].querySelectorAll("td, th");
            for (let j = 0; j < cols.length; j++) 
                row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
            csv.push(row.join(","));        
        }
        downloadCSV(csv.join("\n"), filename);
    }
</script>

<?php require_once 'includes/footer.php'; ?>
