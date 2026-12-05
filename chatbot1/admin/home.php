<?php
$total_questions = 0;
$total_responses = 0;
$total_asks = 0;
$total_unanswered = 0;
$list = array();

if ($conn instanceof mysqli) {
    $q_cnt = @$conn->query("SELECT COUNT(*) AS cnt FROM `questions`");
    if ($q_cnt && $q_cnt instanceof mysqli_result) $total_questions = (int) ($q_cnt->fetch_assoc()['cnt'] ?? 0);

    $r_cnt = @$conn->query("SELECT COUNT(*) AS cnt FROM `responses`");
    if ($r_cnt && $r_cnt instanceof mysqli_result) $total_responses = (int) ($r_cnt->fetch_assoc()['cnt'] ?? 0);

    $a_cnt = @$conn->query("SELECT COUNT(*) AS cnt FROM `frequent_asks`");
    if ($a_cnt && $a_cnt instanceof mysqli_result) $total_asks = (int) ($a_cnt->fetch_assoc()['cnt'] ?? 0);

    $u_cnt = @$conn->query("SELECT COUNT(*) AS cnt FROM `unanswered`");
    if ($u_cnt && $u_cnt instanceof mysqli_result) $total_unanswered = (int) ($u_cnt->fetch_assoc()['cnt'] ?? 0);

    $questions = @$conn->query("SELECT q.id, q.question, COUNT(f.id) AS ask_count FROM `questions` q INNER JOIN `frequent_asks` f ON f.question_id = q.id GROUP BY q.id, q.question ORDER BY ask_count DESC LIMIT 5");
    if ($questions && $questions instanceof mysqli_result) {
        while ($row = $questions->fetch_assoc()) {
            $list[] = array("count" => (int) $row['ask_count'], "question" => $row['question']);
        }
    }
}

$label = array();
$data = array();
foreach ($list as $item) {
    $label[] = $item['question'];
    $data[] = $item['count'];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <h2 class="mb-0 font-weight-bold" style="color: #0f172a;">Welcome to <?php echo htmlspecialchars($_settings->info('name') ?: 'Simple ChatBot Application') ?></h2>
    <p class="text-muted mb-0">Live overview of trained questions, responses, and user interactions</p>
  </div>
  <div class="mt-2 mt-md-0">
    <a href="<?php echo base_url ?>index.php?page=portal" target="_blank" class="btn btn-primary btn-sm px-3 py-2">
      <i class="fas fa-comments mr-1"></i> Open ChatBot Portal
    </a>
  </div>
</div>

<div class="row">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="cb-stat-card">
      <div>
        <div class="text-muted small font-weight-bold text-uppercase">Trained Questions</div>
        <div class="h3 font-weight-bold mb-0 mt-1"><?php echo number_format($total_questions); ?></div>
      </div>
      <div class="cb-stat-icon cb-stat-indigo"><i class="fas fa-comments"></i></div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="cb-stat-card">
      <div>
        <div class="text-muted small font-weight-bold text-uppercase">Bot Responses</div>
        <div class="h3 font-weight-bold mb-0 mt-1"><?php echo number_format($total_responses); ?></div>
      </div>
      <div class="cb-stat-icon cb-stat-cyan"><i class="fas fa-robot"></i></div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="cb-stat-card">
      <div>
        <div class="text-muted small font-weight-bold text-uppercase">Total Frequent Asks</div>
        <div class="h3 font-weight-bold mb-0 mt-1"><?php echo number_format($total_asks); ?></div>
      </div>
      <div class="cb-stat-icon cb-stat-emerald"><i class="fas fa-chart-line"></i></div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="cb-stat-card">
      <div>
        <div class="text-muted small font-weight-bold text-uppercase">Unanswered</div>
        <div class="h3 font-weight-bold mb-0 mt-1"><?php echo number_format($total_unanswered); ?></div>
      </div>
      <div class="cb-stat-icon cb-stat-amber"><i class="fas fa-question-circle"></i></div>
    </div>
  </div>
</div>

<!-- BAR CHART -->
<div class="card card-info">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i>Top 5 Frequent Questions</h3>
    <div class="card-tools">
      <button type="button" class="btn btn-tool" data-card-widget="collapse">
        <i class="fas fa-minus"></i>
      </button>
    </div>
  </div>
  <div class="card-body">
    <div class="chart">
      <canvas id="barChart" style="min-height: 270px; height: 270px; max-height: 270px; max-width: 100%;"></canvas>
    </div>
  </div>
</div>

<script>
  $(function() {
    var barChartCanvas = $('#barChart').get(0).getContext('2d');
    var barGradient = barChartCanvas.createLinearGradient(0, 0, 0, 270);
    barGradient.addColorStop(0, 'rgba(79, 70, 229, 0.92)');
    barGradient.addColorStop(1, 'rgba(6, 182, 212, 0.78)');

    var barChartData = {
      labels: <?php echo json_encode($label); ?>,
      datasets: [
        {
          label: 'Frequent Asks',
          backgroundColor: barGradient,
          borderColor: 'rgba(79, 70, 229, 1)',
          borderWidth: 1,
          borderRadius: 6,
          data: <?php echo json_encode($data); ?>
        }
      ]
    };

    var barChartOptions = {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        yAxes: [{
          ticks: { beginAtZero: true, precision: 0 },
          gridLines: { color: 'rgba(148, 163, 184, 0.18)' }
        }],
        xAxes: [{
          gridLines: { display: false }
        }]
      }
    };

    new Chart(barChartCanvas, {
      type: 'bar',
      data: barChartData,
      options: barChartOptions
    });
  });
</script>
