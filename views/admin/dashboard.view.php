<?php
$pageTitle = t('admin.nav.overview');
$activeMenu = 'overview';
$stats = $data['stats'] ?? [];
$dailySales = $data['daily_sales'] ?? [];
$paymentMethods = $data['payment_methods'] ?? [];
$topProducts = $data['top_products'] ?? [];
$statusBreakdown = $stats['orders_by_status'] ?? [];
$statusTotal = array_sum(array_map('intval', array_values($statusBreakdown)));

$decimalSeparator = current_lang() === 'id' ? ',' : '.';
$thousandSeparator = current_lang() === 'id' ? '.' : ',';
$formatCompactRupiah = static function (float|int $value) use ($decimalSeparator, $thousandSeparator): string {
    $value = (float) $value;
    if (abs($value) >= 1000000) {
        return 'Rp ' . number_format($value / 1000000, abs($value) >= 10000000 ? 0 : 1, $decimalSeparator, $thousandSeparator) . ' ' . t('dashboard.chart_million');
    }
    if (abs($value) >= 1000) {
        return 'Rp ' . number_format($value / 1000, 0, $decimalSeparator, $thousandSeparator) . ' ' . t('dashboard.chart_thousand');
    }
    return 'Rp ' . number_format($value, 0, $decimalSeparator, $thousandSeparator);
};
$fmt = static fn(float $number): string => number_format($number, 2, '.', '');

$trendMax = 0.0;
$trendMin = 0.0;
$trendHasData = false;
foreach ($dailySales as $day) {
    $revenue = (float) ($day['revenue'] ?? 0);
    $profit = (float) ($day['profit'] ?? 0);
    $trendMax = max($trendMax, $revenue, $profit);
    $trendMin = min($trendMin, $profit);
    if ($revenue != 0.0 || $profit != 0.0 || (int) ($day['orders'] ?? 0) > 0) {
        $trendHasData = true;
    }
}
if ($trendMax <= 0) {
    $trendMax = 1.0;
}
$trendRange = max(0.01, $trendMax - $trendMin);
$chartWidth = 780;
$chartHeight = 280;
$padLeft = 88;
$padRight = 18;
$padTop = 22;
$padBottom = 46;
$plotWidth = $chartWidth - $padLeft - $padRight;
$plotHeight = $chartHeight - $padTop - $padBottom;
$slotWidth = $plotWidth / max(1, count($dailySales));
$barWidth = min(30.0, max(6.0, $slotWidth * 0.48));
$valueToY = static function (float $value) use ($trendMax, $trendMin, $trendRange, $padTop, $plotHeight): float {
    return $padTop + (($trendMax - $value) / $trendRange) * $plotHeight;
};
$zeroY = $valueToY(0.0);
$trendPoints = [];
foreach ($dailySales as $index => $day) {
    $centerX = $padLeft + ($index * $slotWidth) + ($slotWidth / 2);
    $trendPoints[] = $fmt($centerX) . ',' . $fmt($valueToY((float) ($day['profit'] ?? 0)));
}

$statusColors = [
    'Pending' => '#c58a2b',
    'Processing' => '#3b6ea8',
    'Shipped' => '#7557a8',
    'Delivered' => '#2f7d5b',
    'Cancelled' => '#a43243',
];
$donutRadius = 54.0;
$donutCircumference = 2 * M_PI * $donutRadius;
$donutAccumulated = 0.0;
$statusMax = max(1, $statusTotal);

$maxPaymentRevenue = 0.0;
foreach ($paymentMethods as $method) {
    $maxPaymentRevenue = max($maxPaymentRevenue, (float) ($method['revenue'] ?? 0));
}
$maxProductRevenue = 0.0;
foreach ($topProducts as $product) {
    $maxProductRevenue = max($maxProductRevenue, (float) ($product['revenue'] ?? 0));
}

ob_start();
?>
<div class="kpi-grid">
  <div class="card">
    <p><?= e(t('dashboard.total_sales')) ?></p>
    <h2><?= format_rupiah($stats['total_sales'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p><?= e(t('dashboard.estimated_profit')) ?></p>
    <h2><?= format_rupiah($stats['total_profit'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p><?= e(t('dashboard.total_orders')) ?></p>
    <h2><?= (int) ($stats['total_orders'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p><?= e(t('dashboard.avg_order_value')) ?></p>
    <h2><?= format_rupiah($stats['average_order_value'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p><?= e(t('dashboard.profit_margin')) ?></p>
    <h2><?= e((string) ($stats['profit_margin'] ?? 0)) ?>%</h2>
  </div>
  <div class="card">
    <p><?= e(t('dashboard.low_out')) ?></p>
    <h2><?= (int) ($stats['low_stock_count'] ?? 0) ?> / <?= (int) ($stats['out_of_stock_count'] ?? 0) ?></h2>
  </div>
  <div class="card">
    <p><?= e(t('dashboard.total_customers')) ?></p>
    <h2><?= (int) ($stats['total_customers'] ?? 0) ?></h2>
  </div>
</div>

<div class="card chart-card">
  <div class="chart-heading">
    <div>
      <h3><?= e(t('dashboard.sales_trend')) ?></h3>
      <p class="chart-subtitle"><?= e(t('dashboard.sales_trend_hint')) ?></p>
    </div>
    <div class="chart-legend" aria-hidden="true">
      <span class="chart-legend-item"><span class="chart-swatch chart-swatch-bar"></span><?= e(t('dashboard.revenue')) ?></span>
      <span class="chart-legend-item"><span class="chart-swatch chart-swatch-line"></span><?= e(t('dashboard.profit')) ?></span>
    </div>
  </div>
  <?php if (!$trendHasData): ?>
    <p class="chart-empty"><?= e(t('dashboard.no_sales_data')) ?></p>
  <?php else: ?>
    <div class="chart-scroll">
      <svg class="trend-svg" viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" aria-label="<?= e(t('dashboard.sales_trend_aria')) ?>">
        <?php for ($tick = 0; $tick <= 4; $tick++): ?>
          <?php
          $tickValue = $trendMin + ($trendRange * $tick / 4);
          $tickY = $valueToY($tickValue);
          ?>
          <line x1="<?= $padLeft ?>" y1="<?= $fmt($tickY) ?>" x2="<?= $chartWidth - $padRight ?>" y2="<?= $fmt($tickY) ?>" stroke="#eee5e9" stroke-width="1" />
          <text x="<?= $padLeft - 10 ?>" y="<?= $fmt($tickY + 4) ?>" text-anchor="end" class="chart-axis-label"><?= e($formatCompactRupiah($tickValue)) ?></text>
        <?php endfor; ?>
        <line x1="<?= $padLeft ?>" y1="<?= $fmt($zeroY) ?>" x2="<?= $chartWidth - $padRight ?>" y2="<?= $fmt($zeroY) ?>" stroke="#cfc3c8" stroke-width="1.2" />

        <?php foreach ($dailySales as $index => $day): ?>
          <?php
          $revenue = (float) ($day['revenue'] ?? 0);
          $profit = (float) ($day['profit'] ?? 0);
          $orders = (int) ($day['orders'] ?? 0);
          $centerX = $padLeft + ($index * $slotWidth) + ($slotWidth / 2);
          $barX = $centerX - ($barWidth / 2);
          $revenueY = $valueToY($revenue);
          $barTop = min($revenueY, $zeroY);
          $barHeight = max(0.0, abs($zeroY - $revenueY));
          $tooltip = $day['label'] . ' — ' . t('dashboard.revenue') . ': ' . format_rupiah($revenue)
              . ', ' . t('dashboard.profit') . ': ' . format_rupiah($profit)
              . ', ' . $orders . ' ' . t('dashboard.orders_short');
          ?>
          <g>
            <title><?= e($tooltip) ?></title>
            <?php if ($barHeight > 0.2): ?>
              <rect x="<?= $fmt($barX) ?>" y="<?= $fmt($barTop) ?>" width="<?= $fmt($barWidth) ?>" height="<?= $fmt($barHeight) ?>" rx="3" fill="#5b2438" opacity="0.88" />
            <?php endif; ?>
          </g>
          <?php if ($index % max(1, (int) ceil(count($dailySales) / 7)) === 0): ?>
            <text x="<?= $fmt($centerX) ?>" y="<?= $chartHeight - 16 ?>" text-anchor="middle" class="chart-axis-label"><?= e((string) $day['label']) ?></text>
          <?php endif; ?>
        <?php endforeach; ?>

        <?php if (count($trendPoints) > 1): ?>
          <polyline fill="none" stroke="#2f7d5b" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" points="<?= e(implode(' ', $trendPoints)) ?>" />
        <?php endif; ?>
        <?php foreach ($dailySales as $index => $day): ?>
          <?php
          $centerX = $padLeft + ($index * $slotWidth) + ($slotWidth / 2);
          $profitY = $valueToY((float) ($day['profit'] ?? 0));
          $profit = (float) ($day['profit'] ?? 0);
          $tooltip = $day['label'] . ' — ' . t('dashboard.profit') . ': ' . format_rupiah($profit);
          ?>
          <circle cx="<?= $fmt($centerX) ?>" cy="<?= $fmt($profitY) ?>" r="<?= ((int) ($day['orders'] ?? 0)) > 0 ? '4' : '2.5' ?>" fill="#fff" stroke="#2f7d5b" stroke-width="2">
            <title><?= e($tooltip) ?></title>
          </circle>
        <?php endforeach; ?>
      </svg>
    </div>
  <?php endif; ?>
</div>

<div class="chart-grid chart-grid-2">
  <div class="card chart-card">
    <div class="chart-heading">
      <div>
        <h3><?= e(t('dashboard.order_status_chart')) ?></h3>
        <p class="chart-subtitle"><?= e(t('dashboard.order_status_hint')) ?></p>
      </div>
    </div>
    <?php if ($statusTotal <= 0): ?>
      <p class="chart-empty"><?= e(t('dashboard.no_sales_data')) ?></p>
    <?php else: ?>
      <div class="donut-layout">
        <svg class="donut-svg" viewBox="0 0 180 180" role="img" aria-label="<?= e(t('dashboard.status_chart_aria')) ?>">
          <circle cx="90" cy="90" r="<?= $fmt($donutRadius) ?>" fill="none" stroke="#f3eaee" stroke-width="22" />
          <?php foreach ($statusBreakdown as $status => $count): ?>
            <?php
            $count = (int) $count;
            if ($count <= 0) {
                continue;
            }
            $dash = ($count / $statusMax) * $donutCircumference;
            $offset = -($donutAccumulated / $statusMax) * $donutCircumference;
            $donutAccumulated += $count;
            $percent = round(($count / $statusTotal) * 100, 1);
            $label = status_label((string) $status);
            ?>
            <circle cx="90" cy="90" r="<?= $fmt($donutRadius) ?>" fill="none"
                    stroke="<?= e($statusColors[$status] ?? '#8b7a82') ?>"
                    stroke-width="22"
                    stroke-dasharray="<?= $fmt($dash) ?> <?= $fmt($donutCircumference) ?>"
                    stroke-dashoffset="<?= $fmt($offset) ?>"
                    transform="rotate(-90 90 90)">
              <title><?= e($label . ': ' . $count . ' (' . $percent . '%)') ?></title>
            </circle>
          <?php endforeach; ?>
          <text x="90" y="86" text-anchor="middle" class="donut-total"><?= $statusTotal ?></text>
          <text x="90" y="106" text-anchor="middle" class="donut-caption"><?= e(t('dashboard.chart_orders')) ?></text>
        </svg>
        <ul class="donut-legend">
          <?php foreach ($statusBreakdown as $status => $count): ?>
            <?php $count = (int) $count; $percent = $statusTotal > 0 ? round(($count / $statusTotal) * 100, 1) : 0; ?>
            <li>
              <span class="chart-dot" style="background:<?= e($statusColors[$status] ?? '#8b7a82') ?>"></span>
              <span class="donut-legend-label"><?= e(status_label((string) $status)) ?></span>
              <strong><?= $count ?></strong>
              <span class="donut-legend-pct"><?= e((string) $percent) ?>%</span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>

  <div class="card chart-card">
    <div class="chart-heading">
      <div>
        <h3><?= e(t('dashboard.payment_methods')) ?></h3>
        <p class="chart-subtitle"><?= e(t('dashboard.payment_methods_hint')) ?></p>
      </div>
    </div>
    <?php if (!$paymentMethods): ?>
      <p class="chart-empty"><?= e(t('dashboard.no_sales_data')) ?></p>
    <?php else: ?>
      <div class="bar-list">
        <?php foreach ($paymentMethods as $method): ?>
          <?php
          $methodRevenue = (float) ($method['revenue'] ?? 0);
          $barPercent = $maxPaymentRevenue > 0 ? round(($methodRevenue / $maxPaymentRevenue) * 100, 1) : 0;
          ?>
          <div class="bar-row">
            <div class="bar-row-head">
              <span class="bar-row-label"><?= e(payment_method_label((string) ($method['payment_method'] ?? ''))) ?></span>
              <strong><?= format_rupiah($methodRevenue) ?></strong>
            </div>
            <div class="bar-track" aria-hidden="true">
              <span class="bar-fill" style="width:<?= e((string) $barPercent) ?>%"></span>
            </div>
            <p class="bar-meta"><?= (int) ($method['order_count'] ?? 0) ?> <?= e(t('dashboard.orders_short')) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card chart-card">
  <div class="chart-heading">
    <div>
      <h3><?= e(t('dashboard.top_products')) ?></h3>
      <p class="chart-subtitle"><?= e(t('dashboard.top_products_hint')) ?></p>
    </div>
  </div>
  <?php if (!$topProducts): ?>
    <p class="chart-empty"><?= e(t('dashboard.no_sales_data')) ?></p>
  <?php else: ?>
    <div class="bar-list" role="list" aria-label="<?= e(t('dashboard.top_products_aria')) ?>">
      <?php foreach ($topProducts as $index => $product): ?>
        <?php
        $productRevenue = (float) ($product['revenue'] ?? 0);
        $barPercent = $maxProductRevenue > 0 ? round(($productRevenue / $maxProductRevenue) * 100, 1) : 0;
        ?>
        <div class="bar-row" role="listitem">
          <div class="bar-row-head">
            <span class="product-rank"><?= $index + 1 ?></span>
            <span class="product-bar-name"><?= e((string) ($product['product_name'] ?? '')) ?></span>
            <strong><?= format_rupiah($productRevenue) ?></strong>
          </div>
          <div class="bar-track bar-track-product" aria-hidden="true">
            <span class="bar-fill bar-fill-product" style="width:<?= e((string) $barPercent) ?>%"></span>
          </div>
          <p class="bar-meta">
            <?= (int) ($product['units_sold'] ?? 0) ?> <?= e(t('dashboard.units_sold')) ?>
            · <?= e(t('dashboard.profit')) ?> <?= format_rupiah($product['profit'] ?? 0) ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('dashboard.recent_orders')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('dashboard.order_number')) ?></th>
          <th><?= e(t('dashboard.customer')) ?></th>
          <th><?= e(t('common.total')) ?></th>
          <th><?= e(t('dashboard.payment')) ?></th>
          <th><?= e(t('dashboard.status')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['recent_orders'] ?? []) as $order): ?>
          <tr>
            <td><?= e($order['order_number']) ?></td>
            <td><?= e($order['full_name']) ?></td>
            <td><?= format_rupiah($order['total_amount']) ?></td>
            <td><span class="badge badge-<?= strtolower(e($order['payment_status'] ?? 'pending')) ?>"><?= e(status_label((string) ($order['payment_status'] ?? 'Pending'))) ?></span></td>
            <td><span class="badge badge-<?= strtolower(e($order['order_status'])) ?>"><?= e(status_label((string) $order['order_status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <h3 style="margin-bottom:12px;"><?= e(t('dashboard.restock')) ?></h3>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th><?= e(t('dashboard.product')) ?></th>
          <th><?= e(t('dashboard.stock')) ?></th>
          <th><?= e(t('dashboard.action')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($data['low_stock_products'] ?? []) as $prod): ?>
          <tr>
            <td><?= e($prod['product_name']) ?></td>
            <td><span class="badge <?= (int) $prod['stock'] === 0 ? 'badge-out' : 'badge-low' ?>"><?= (int) $prod['stock'] ?></span></td>
            <td><a class="btn" href="inventory.php"><?= e(t('dashboard.manage_stock')) ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
require APP_ROOT . '/views/layouts/admin_layout.php';
