<?php

session_start();

if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    header('Location: login.php');
    exit;
}

require_once 'data.php';

if (!isset($_SESSION['orders'])) {
    $_SESSION['orders'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_sku'], $_POST['order_qty'])) {
    $orderSku = $_POST['order_sku'];
    $orderQty = (int)$_POST['order_qty'];
    
    if ($orderQty > 0) {
        $_SESSION['orders'][] = [
            'sku' => $orderSku,
            'qty' => $orderQty,
            'time' => date('H:i:s')
        ];
    }
    header('Location: dashboard.php');
    exit;
}

$categoryMap = [];
foreach ($categoryObjects as $cat) {
    $categoryMap[$cat->getId()] = $cat->label();
}

$totalInventoryValue = 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - MiniShop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light pb-5">
    <div class="container mt-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <h2 class="m-0">Xin chào, <span class="text-primary"><?= htmlspecialchars($_SESSION['username']) ?></span>!</h2>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Đăng xuất</a>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body p-0">
                <table class="table table-bordered table-hover table-striped m-0">
                    <thead class="table-dark">
                        <tr>
                            <th>SKU</th>
                            <th>Tên sản phẩm</th>
                            <th>Danh mục</th>
                            <th class="text-end">Giá</th>
                            <th class="text-end">Số lượng</th>
                            <th class="text-end">Thành tiền</th>
                            <th class="text-center">Mức tồn</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productObjects as $p): ?>
                            <?php 
                                $lineTotal = $p->lineTotal();
                                $totalInventoryValue += $lineTotal;
                                $catLabel = $categoryMap[$p->getCategoryId()] ?? 'Unknown';
                                
                                $stockLabel = $p->stockLevel();
                                $badgeClass = $stockLabel === 'Du' ? 'bg-success' : ($stockLabel === 'Sap het' ? 'bg-warning text-dark' : 'bg-danger');
                            ?>
                            <tr>
                                <td class="align-middle fw-semibold"><?= htmlspecialchars($p->getSku()) ?></td>
                                <td class="align-middle"><?= htmlspecialchars($p->getName()) ?></td>
                                <td class="align-middle"><?= htmlspecialchars($catLabel) ?></td>
                                <td class="align-middle text-end"><?= number_format($p->getPrice()) ?> ₫</td>
                                <td class="align-middle text-end"><?= $p->getQty() ?></td>
                                <td class="align-middle text-end fw-bold"><?= number_format($lineTotal) ?> ₫</td>
                                <td class="align-middle text-center">
                                    <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($stockLabel) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="alert alert-info d-inline-block shadow-sm">
            <h5 class="m-0"><strong>Tổng giá trị kho:</strong> <?= number_format($totalInventoryValue) ?> ₫</h5>
        </div>

        <hr class="my-4">

        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h5 class="m-0 py-1">Đặt thử (Lưu Session)</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="dashboard.php" class="d-flex flex-column gap-3">
                            <div>
                                <label class="form-label fw-bold">Chọn sản phẩm:</label>
                                <select name="order_sku" class="form-select" required>
                                    <?php foreach ($productObjects as $p): ?>
                                        <option value="<?= htmlspecialchars($p->getSku()) ?>">
                                            <?= htmlspecialchars($p->getName()) ?> (<?= htmlspecialchars($p->getSku()) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="d-flex gap-3 align-items-end">
                                <div>
                                    <label class="form-label fw-bold">Số lượng:</label>
                                    <input type="number" name="order_qty" min="1" value="1" class="form-control" style="width: 100px;" required>
                                </div>
                                <button type="submit" class="btn btn-success">Thêm Order</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cột Lịch sử đặt -->
            <div class="col-md-6 mb-4">
                <?php if (!empty($_SESSION['orders'])): ?>
                    <div class="card shadow-sm h-100 border-primary">
                        <div class="card-header bg-primary text-white">
                            <h5 class="m-0 py-1">Lịch sử đặt (Phiên hiện tại)</h5>
                        </div>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($_SESSION['orders'] as $order): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted me-2">[<?= htmlspecialchars($order['time']) ?>]</span> 
                                        SKU: <strong><?= htmlspecialchars($order['sku']) ?></strong>
                                    </div>
                                    <span class="badge bg-secondary rounded-pill">SL: <?= $order['qty'] ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>