<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Sample data for charts
$monthlyData = [
    'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
    'revenue' => [12000, 19000, 15000, 25000, 22000, 30000],
    'users' => [100, 150, 200, 250, 300, 350]
];

$categoryData = [
    'labels' => ['Electronics', 'Clothing', 'Food', 'Books', 'Other'],
    'data' => [30, 25, 20, 15, 10]
];

$dailyActivity = [
    'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    'data' => [65, 59, 80, 81, 56, 55, 40]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Dashboard</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Top Navbar -->
    <nav class="top-navbar">
        <div class="nav-left">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="nav-title">Dashboard</h1>
        </div>
        <div class="nav-right">
            <div class="user-profile">
                <img src="<?= $user['avatar'] ? 'uploads/'.$user['avatar'] : 'https://via.placeholder.com/40' ?>" class="profile-img">
                <span><?php echo htmlspecialchars($user['username']); ?></span>
                <div class="dropdown">
                    <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                    <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>Nelson Seidu</h3>
        </div>
        <ul class="sidebar-menu">
            <li class="active">
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            </li>
            <li>
                <a href="#"><i class="fas fa-chart-bar"></i> Analytics</a>
            </li>
            <li>
                <a href="#"><i class="fas fa-users"></i> Users</a>
            </li>
            <li>
                <a href="#"><i class="fas fa-shopping-cart"></i> Products</a>
            </li>
            <li>
                <a href="#"><i class="fas fa-envelope"></i> Messages</a>
            </li>
            <li>
                <a href="#"><i class="fas fa-cog"></i> Settings</a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Info Boxes -->
        <div class="info-boxes">
            <div class="info-box">
                <div class="info-box-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="info-box-content">
                    <h3>1,247</h3>
                    <p>Total Users</p>
                </div>
            </div>
            
            <div class="info-box">
                <div class="info-box-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="info-box-content">
                    <h3>$45,231</h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            
            <div class="info-box">
                <div class="info-box-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="info-box-content">
                    <h3>+23%</h3>
                    <p>Growth Rate</p>
                </div>
            </div>
            
            <div class="info-box">
                <div class="info-box-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <i class="fas fa-star"></i>
                </div>
                <div class="info-box-content">
                    <h3>4.8</h3>
                    <p>User Rating</p>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-container">
            <div class="chart-box">
                <h3>Revenue Overview</h3>
                <canvas id="barChart"></canvas>
            </div>
            
            <div class="chart-box">
                <h3>User Growth</h3>
                <canvas id="lineChart"></canvas>
            </div>
            
            <div class="chart-box">
                <h3>Sales by Category</h3>
                <canvas id="pieChart"></canvas>
            </div>
            
            <div class="chart-box">
                <h3>Daily Activity</h3>
                <canvas id="activityChart"></canvas>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h4>About</h4>
                <p>Advanced dashboard system with real-time analytics</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                    <li><a href="#">Support</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Contact</h4>
                <p>Email: support@example.com</p>
                <p>Phone: +1 (555) 123-4567</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Advanced Dashboard. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('mainContent').classList.toggle('expanded');
        });

        // Chart configurations
        const chartOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: 'rgba(255, 255, 255, 0.8)'
                    }
                }
            },
            scales: {
                x: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.6)'
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                },
                y: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.6)'
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.1)'
                    }
                }
            }
        };

        // Bar Chart
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($monthlyData['labels']); ?>,
                datasets: [{
                    label: 'Revenue ($)',
                    data: <?php echo json_encode($monthlyData['revenue']); ?>,
                    backgroundColor: 'rgba(99, 102, 241, 0.8)',
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 2,
                    borderRadius: 5
                }]
            },
            options: chartOptions
        });

        // Line Chart
        new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($monthlyData['labels']); ?>,
                datasets: [{
                    label: 'Active Users',
                    data: <?php echo json_encode($monthlyData['users']); ?>,
                    borderColor: 'rgba(255, 99, 132, 1)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: chartOptions
        });

        // Pie Chart
        new Chart(document.getElementById('pieChart'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($categoryData['labels']); ?>,
                datasets: [{
                    data: <?php echo json_encode($categoryData['data']); ?>,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(75, 192, 192, 0.8)',
                        'rgba(153, 102, 255, 0.8)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: 'rgba(255, 255, 255, 0.8)',
                            padding: 20
                        }
                    }
                }
            }
        });

        // Activity Chart
        new Chart(document.getElementById('activityChart'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dailyActivity['labels']); ?>,
                datasets: [{
                    label: 'Activity Score',
                    data: <?php echo json_encode($dailyActivity['data']); ?>,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgba(75, 192, 192, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: chartOptions
        });
    </script>

    <!-- Add this script for real-time updates -->
<script>
// Simulate real-time data updates
setInterval(() => {
    // Update info boxes with random data
    const infoBoxes = document.querySelectorAll('.info-box-content h3');
    infoBoxes[0].textContent = Math.floor(Math.random() * 2000 + 1000);
    infoBoxes[1].textContent = '$' + (Math.random() * 50000 + 30000).toFixed(0);
    infoBoxes[2].textContent = '+' + (Math.random() * 50 + 10).toFixed(0) + '%';
    infoBoxes[3].textContent = (Math.random() * 2 + 3).toFixed(1);
}, 5000);

// Add loading animation
window.addEventListener('load', () => {
    document.body.classList.add('loaded');
});
</script>
</body>
</html>