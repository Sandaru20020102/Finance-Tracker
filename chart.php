<?php 
session_start(); 
if (!isset($_SESSION['email'])) {
  header("Location: index.php"); 
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Analytics Dashboard</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.3.0/chart.min.css" rel="stylesheet">
  <style>
    /* THEME VARIABLES */
    :root {
      --bg: linear-gradient(to right top, #0f172a, #1e293b);
      --text: #e2e8f0;
      --glass-bg: rgba(255, 255, 255, 0.08);
      --glass-border: rgba(255, 255, 255, 0.12);
      --nav-bg: rgba(255, 255, 255, 0.05);
      --shadow-color: rgba(0, 0, 0, 0.2);
    }
    body.light {
      --bg: linear-gradient(to right top, #f9fafb, #e5e7eb);
      --text: #111;
      --glass-bg: rgba(255, 255, 255, 0.6);
      --glass-border: rgba(0, 0, 0, 0.08);
      --nav-bg: rgba(0, 0, 0, 0.03);
      --shadow-color: rgba(0, 0, 0, 0.1);
    }

    @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Roboto', sans-serif;
    }

    body {
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      padding: 1rem;
      transition: background 0.3s ease, color 0.3s ease;
    }

    /* Glassmorphic Base */
    .glass {
      background: var(--glass-bg);
      border-radius: 16px;
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid var(--glass-border);
      box-shadow: 0 4px 20px var(--shadow-color);
      transition: background 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
    }

    /* Navbar */
    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 25px;
      background-color: var(--nav-bg);
      backdrop-filter: blur(12px);
      margin: 15px auto;
      border-radius: 16px;
      width: calc(100% - 30px);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      transition: background-color 0.3s ease;
    }
    .navbar-title {
      font-size: 20px;
      font-weight: bold;
      color: var(--text);
      transition: color 0.3s ease;
    }
    .navbar-left {
      z-index: 1;
    }
    .navbar-center {
      position: absolute;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 30px;
      z-index: 0;
    }
    .nav-icon {
      position: relative;
      text-decoration: none;
      color: var(--text);
      display: flex;
      flex-direction: column;
      align-items: center;
      transition: color 0.3s ease;
    }
    .nav-icon img {
      width: 24px;
      height: 24px;
      transition: transform 0.2s ease;
    }
    .nav-icon:hover img {
      transform: scale(1.2);
    }
    .nav-label {
      position: absolute;
      top: 35px;
      background: rgba(255,255,255,0.1);
      color: var(--text);
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 12px;
      white-space: nowrap;
      opacity: 0;
      pointer-events: none;
      transform: translateY(5px);
      transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .nav-icon:hover .nav-label {
      opacity: 1;
      transform: translateY(0);
    }

    .navbar-profile img {
      width: 38px;
      height: 38px;
      object-fit: cover;
      border-radius: 50%;
      border: 2px solid var(--text);
      box-shadow: 0 0 8px rgba(0,0,0,0.3);
      transition: border-color 0.3s ease;
    }

    /* Header */
    .analytics-header {
      max-width: 1200px;
      margin: 1.5rem auto;
      text-align: center;
      margin-top: 90px; /* space for fixed navbar */
    }

    .analytics-header .glass {
      padding: 1.2rem;
    }

    .analytics-header h1 {
      font-size: 2rem;
      font-weight: 700;
      color: var(--text);
      transition: color 0.3s ease;
    }

    /* Charts Layout */
    .dashboard {
      display: flex;
      flex-wrap: wrap;
      gap: 1.5rem;
      justify-content: center;
      max-width: 1200px;
      margin: 0 auto 2rem;
    }

    .chart-card {
      flex: 1 1 320px;
      max-width: 500px;
      background: var(--nav-bg);
      border-radius: 20px;
      padding: 1.5rem;
      border: 1px solid var(--glass-border);
      box-shadow: 0 4px 30px var(--shadow-color);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      transition: transform 0.3s ease, background 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
    }

    .chart-card:hover {
      transform: translateY(-5px);
    }

    canvas {
      width: 100% !important;
      height: 300px !important;
      border-radius: 12px;
      background-color: rgba(255, 255, 255, 0.02);
      padding: 0.5rem;
      transition: background-color 0.3s ease;
    }

    @media (max-width: 768px) {
      .chart-card canvas {
        height: 250px !important;
      }
    }

    @media (max-width: 480px) {
      .chart-card canvas {
        height: 220px !important;
      }
    }
  </style>
</head>
<body>

<div class="navbar glass">
  <div class="navbar-left">
    <div class="navbar-title">Finance Tracker</div>
  </div>

  <div class="navbar-center" id="navbarCenter">
    <?php
    $icons = [
      "home",
      "salary",
      "essential",
      "additional",
      "emergency",
      "investment",
      "recurring",
      "chart",
      "cal",
      "settings",
    ];
    foreach ($icons as $icon) {
      echo "<a class='nav-icon' href='{$icon}.php'>
              <img class='theme-icon' data-icon='{$icon}' src='icons/w{$icon}.png'>
              <div class='nav-label'>" . ucfirst($icon) . "</div>
            </a>";
    }
    ?>
  </div>
</div>

<!-- Header -->
<div class="analytics-header">
  <div class="glass">
    <h1>Spending & Balance Analytics</h1>
  </div>
</div>

<!-- Dashboard -->
<div class="dashboard">
  <div class="chart-card">
    <canvas id="pieChart"></canvas>
  </div>
  <div class="chart-card">
    <canvas id="barChart"></canvas>
  </div>
  <div class="chart-card">
    <canvas id="lineChart"></canvas>
  </div>
</div>

<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.3.0/chart.umd.min.js"></script>
<script>
  fetch("chart_data.php")
    .then(res => res.json())
    .then(data => {
      // Pie Chart
      new Chart(document.getElementById("pieChart"), {
        type: "pie",
        data: {
          labels: data.pie.labels,
          datasets: [{
            data: data.pie.data,
            backgroundColor: ["#3b82f6", "#9333ea", "#10b981", "#facc15", "#ef4444"]
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { position: 'bottom', labels: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } }
          }
        }
      });

      // Bar Chart
      new Chart(document.getElementById("barChart"), {
        type: "bar",
        data: {
          labels: data.bar.labels,
          datasets: [{
            label: "Monthly Spending (Rs.)",
            data: data.bar.data,
            backgroundColor: "#3b82f6"
          }]
        },
        options: {
          responsive: true,
          scales: {
            x: { ticks: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } },
            y: { beginAtZero: true, ticks: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } }
          },
          plugins: {
            legend: { labels: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } }
          }
        }
      });

      // Line Chart
      new Chart(document.getElementById("lineChart"), {
        type: "line",
        data: {
          labels: data.line.labels,
          datasets: [{
            label: "Net Balance (Rs.)",
            data: data.line.data,
            borderColor: "#10b981",
            backgroundColor: "rgba(16,185,129,0.2)",
            fill: true,
            tension: 0.3
          }]
        },
        options: {
          responsive: true,
          scales: {
            x: { ticks: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } },
            y: { beginAtZero: true, ticks: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } }
          },
          plugins: {
            legend: { labels: { color: getComputedStyle(document.body).getPropertyValue('--text').trim() } }
          }
        }
      });
    })
    .catch(err => {
      alert("Failed to load chart data.");
      console.error(err);
    });
</script>

<script>
  // THEME HANDLING (sync with settings page)
  const body = document.body;
  const icons = document.querySelectorAll('.theme-icon');

  function updateIcons() {
    icons.forEach((img) => {
      const iconName = img.getAttribute('data-icon');
      if (body.classList.contains('light')) {
        img.src = `icons/${iconName}.png`;
      } else {
        img.src = `icons/w${iconName}.png`;
      }
    });
  }

  // Load saved theme from localStorage
  const savedTheme = localStorage.getItem('theme') || 'dark';
  if (savedTheme === 'light') {
    body.classList.add('light');
  } else {
    body.classList.remove('light');
  }
  updateIcons();
</script>

</body>
</html>
