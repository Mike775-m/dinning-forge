<?php
require_once '../includes/session.php';
$session->requireRole(['waiter', 'manager', 'admin']);

if (!isset($_GET['id'])) {
    exit('Table ID required');
}

$db = Database::getInstance();
$tableId = $_GET['id'];

$tableStmt = $db->prepare("SELECT * FROM tables WHERE id = ?");
$tableStmt->bind_param("i", $tableId);
$tableStmt->execute();
$table = $tableStmt->get_result()->fetch_assoc();

if (!$table) {
    exit('Table not found');
}

$ordersStmt = $db->prepare("
    SELECT o.*, u.full_name as customer_name 
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.table_id = ? AND o.status NOT IN ('completed', 'cancelled')
    ORDER BY o.created_at DESC
");
$ordersStmt->bind_param("i", $tableId);
$ordersStmt->execute();
$orders = $ordersStmt->get_result();

$orderRows = [];
while ($o = $orders->fetch_assoc()) {
    $itemsStmt = $db->prepare("
        SELECT oi.*, mi.name 
        FROM order_items oi
        JOIN menu_items mi ON oi.menu_item_id = mi.id
        WHERE oi.order_id = ?
    ");
    $itemsStmt->bind_param("i", $o['id']);
    $itemsStmt->execute();
    $o['_items'] = $itemsStmt->get_result();
    $orderRows[] = $o;
}

$resStmt = $db->prepare("
    SELECT r.*, u.full_name as customer_name 
    FROM reservations r
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.table_id = ? AND r.reservation_date = CURDATE() AND r.status = 'confirmed'
    ORDER BY r.reservation_time
    LIMIT 1
");
$resStmt->bind_param("i", $tableId);
$resStmt->execute();
$reservation = $resStmt->get_result()->fetch_assoc();

$statusColors = [
    'available' => ['label' => 'Available', 'cls' => 'st-available'],
    'occupied'  => ['label' => 'Occupied',  'cls' => 'st-occupied'],
    'reserved'  => ['label' => 'Reserved',  'cls' => 'st-reserved'],
    'cleaning'  => ['label' => 'Cleaning',  'cls' => 'st-cleaning'],
];
$ts = $statusColors[$table['status']] ?? ['label' => ucfirst($table['status']), 'cls' => 'st-cleaning'];

$orderStatusMap = [
    'pending'   => ['label' => 'Pending',   'cls' => 'os-pending'],
    'confirmed' => ['label' => 'Confirmed', 'cls' => 'os-confirmed'],
    'preparing' => ['label' => 'Preparing', 'cls' => 'os-preparing'],
    'ready'     => ['label' => 'Ready',     'cls' => 'os-ready'],
    'served'    => ['label' => 'Served',    'cls' => 'os-served'],
];
?>
<style>
    /* Scoped to this partial — uses same design tokens as the main layout */
    .td-wrap {
        font-family: 'Source Sans 3', sans-serif;
        color: #1a1a18;
        padding: 4px 0 16px;
    }

    /* ── Table meta header ───────────────────────────────── */
    .td-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        padding-bottom: 16px;
        border-bottom: 1px solid #d4cfc7;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .td-title {
        font-family: 'Playfair Display', serif;
        font-size: 1.4rem;
        font-weight: 700;
        color: #1a1a18;
        margin-bottom: 8px;
    }

    .td-meta {
        display: flex;
        flex-direction: column;
        gap: 4px;
        font-size: 0.82rem;
        color: #6b6b63;
    }

    .td-meta span {
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .td-meta i { font-size: 13px; color: #b08b3a; }

    .status-tag {
        display: inline-block;
        font-size: 0.65rem;
        font-weight: 600;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        padding: 3px 10px;
        border-radius: 2px;
        margin-top: 6px;
    }

    .st-available { background: rgba(30,92,52,0.12);  color: #1e5c34; }
    .st-occupied  { background: rgba(139,32,32,0.10); color: #8b2020; }
    .st-reserved  { background: rgba(139,92,16,0.12); color: #8b5c10; }
    .st-cleaning  { background: rgba(100,100,95,0.1); color: #3d3d38; }

    /* ── Header actions ──────────────────────────────────── */
    .td-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: flex-start;
    }

    /* ── Section heading ─────────────────────────────────── */
    .td-section {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 20px 0 12px;
    }

    .td-section h5 {
        font-family: 'Playfair Display', serif;
        font-size: 0.82rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #1a1a18;
        white-space: nowrap;
    }

    .td-rule { flex: 1; border: none; border-top: 1px solid #d4cfc7; }

    /* ── Order card ──────────────────────────────────────── */
    .ord-card {
        border: 1px solid #d4cfc7;
        border-top: 3px solid #b08b3a;
        background: #fdfcf9;
        margin-bottom: 14px;
    }

    .ord-head {
        padding: 11px 16px;
        border-bottom: 1px solid #ece8e1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .ord-num {
        font-family: 'Playfair Display', serif;
        font-size: 0.95rem;
        font-weight: 600;
        color: #1a1a18;
    }

    .ord-meta {
        font-size: 0.76rem;
        color: #6b6b63;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .ord-meta i { font-size: 12px; }

    .os-tag {
        font-size: 0.6rem;
        font-weight: 600;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        padding: 2px 8px;
        border-radius: 2px;
    }

    .os-pending   { background: rgba(139,92,16,0.12);  color: #8b5c10; }
    .os-confirmed { background: rgba(26,58,92,0.10);   color: #1a3a5c; }
    .os-preparing { background: rgba(176,139,58,0.15); color: #7a5c10; }
    .os-ready     { background: rgba(30,92,52,0.12);   color: #1e5c34; }
    .os-served    { background: rgba(100,100,95,0.1);  color: #3d3d38; }

    .ord-body { padding: 14px 16px; }

    /* ── Items table ─────────────────────────────────────── */
    .items-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.81rem;
        margin-bottom: 12px;
    }

    .items-tbl thead th {
        font-size: 0.6rem;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #6b6b63;
        font-weight: 500;
        border-bottom: 1px solid #d4cfc7;
        padding: 4px 8px 6px;
        text-align: left;
    }

    .items-tbl thead th:not(:first-child) { text-align: right; }

    .items-tbl tbody td {
        padding: 7px 8px;
        border-bottom: 1px solid #ece8e1;
        color: #3d3d38;
        vertical-align: middle;
    }

    .items-tbl tbody tr:last-child td { border-bottom: none; }
    .items-tbl td:not(:first-child) { text-align: right; }
    .items-tbl td:first-child { color: #1a1a18; font-weight: 500; }

    .qty-dot {
        display: inline-block;
        background: #1a1a18;
        color: #fff;
        font-size: 0.62rem;
        font-weight: 600;
        padding: 1px 6px;
        border-radius: 20px;
    }

    .items-tbl tfoot td {
        padding: 8px 8px 0;
        border-top: 1px solid #d4cfc7;
        font-weight: 600;
        color: #1a1a18;
        font-size: 0.88rem;
    }

    .items-tbl tfoot td:last-child { text-align: right; font-family: 'Playfair Display', serif; }

    /* ── Card footer actions ─────────────────────────────── */
    .ord-foot {
        padding: 10px 16px;
        border-top: 1px solid #ece8e1;
        display: flex;
        gap: 8px;
    }

    /* ── Reservation strip ───────────────────────────────── */
    .res-strip {
        border: 1px solid rgba(139,92,16,0.3);
        border-left: 3px solid #b08b3a;
        background: rgba(139,92,16,0.06);
        padding: 13px 16px;
        margin-top: 8px;
    }

    .res-strip h6 {
        font-family: 'Playfair Display', serif;
        font-size: 0.82rem;
        font-weight: 600;
        color: #8b5c10;
        margin-bottom: 7px;
        display: flex;
        align-items: center;
        gap: 7px;
    }

    .res-strip p {
        font-size: 0.82rem;
        color: #3d3d38;
        margin: 0;
        line-height: 1.7;
    }

    /* ── Empty state ─────────────────────────────────────── */
    .td-empty {
        text-align: center;
        padding: 26px;
        font-size: 0.82rem;
        color: #6b6b63;
        font-style: italic;
        border: 1px dashed #d4cfc7;
        background: #f7f4ef;
    }

    /* ── Buttons (reuse from main CSS if loaded, else local) */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 14px;
        font-family: 'Source Sans 3', sans-serif;
        font-size: 0.78rem;
        font-weight: 500;
        letter-spacing: 0.04em;
        border: 1px solid transparent;
        border-radius: 2px;
        cursor: pointer;
        text-decoration: none;
        transition: opacity 0.15s;
    }

    .btn:hover { opacity: 0.85; }
    .btn i { font-size: 12px; }

    .btn-sm { padding: 5px 11px; font-size: 0.75rem; flex: 1; }

    .btn-primary { background: #1a1a18; color: #fff; border-color: #1a1a18; }
    .btn-gold    { background: #b08b3a; color: #fff; border-color: #b08b3a; }
    .btn-success { background: #1e5c34; color: #fff; border-color: #1e5c34; }
    .btn-outline { background: transparent; color: #3d3d38; border-color: #d4cfc7; }
    .btn-outline:hover { background: #f7f4ef; opacity: 1; }
</style>

<div class="td-wrap">

    <!-- ── Header ──────────────────────────────────────────── -->
    <div class="td-header">
        <div>
            <div class="td-title">Table <?php echo htmlspecialchars($table['table_number']); ?></div>
            <div class="td-meta">
                <span><i class="bi bi-people"></i> <?php echo (int)$table['capacity']; ?> persons capacity</span>
                <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($table['location'] ?? 'Main Hall'); ?></span>
            </div>
            <span class="status-tag <?php echo $ts['cls']; ?>"><?php echo $ts['label']; ?></span>
        </div>

        <div class="td-actions">
            <button class="btn btn-primary" onclick="createOrderForTable(<?php echo (int)$table['id']; ?>)">
                <i class="bi bi-plus-circle"></i> New Order
            </button>
            <button class="btn btn-outline" onclick="quickReserve(<?php echo (int)$table['id']; ?>, '<?php echo htmlspecialchars($table['table_number']); ?>')">
                <i class="bi bi-clock"></i> Reserve
            </button>
        </div>
    </div>

    <!-- ── Active orders ────────────────────────────────────── -->
    <?php if (!empty($orderRows)): ?>

        <div class="td-section">
            <h5>Active Orders</h5>
            <hr class="td-rule">
        </div>

        <?php foreach ($orderRows as $order):
            $os = $orderStatusMap[$order['status']] ?? ['label' => ucfirst($order['status']), 'cls' => 'os-served'];
        ?>
        <div class="ord-card">
            <div class="ord-head">
                <div>
                    <div class="ord-num">#<?php echo htmlspecialchars($order['order_number']); ?></div>
                    <div class="ord-meta">
                        <span><i class="bi bi-person"></i> <?php echo htmlspecialchars($order['customer_name'] ?? 'Walk-in'); ?></span>
                        <span><i class="bi bi-clock"></i> <?php echo date('h:i A', strtotime($order['created_at'])); ?></span>
                    </div>
                </div>
                <span class="os-tag <?php echo $os['cls']; ?>"><?php echo $os['label']; ?></span>
            </div>

            <div class="ord-body">
                <table class="items-tbl">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Unit</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $order['_items']->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><span class="qty-dot">×<?php echo (int)$item['quantity']; ?></span></td>
                            <td>KES <?php echo number_format($item['price'], 2); ?></td>
                            <td>KES <?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">Total</td>
                            <td>KES <?php echo number_format($order['total'], 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="ord-foot">
                <button class="btn btn-outline btn-sm" onclick="viewOrder(<?php echo (int)$order['id']; ?>)">
                    <i class="bi bi-eye"></i> View
                </button>
                <button class="btn btn-success btn-sm" onclick="processPayment(<?php echo (int)$order['id']; ?>)">
                    <i class="bi bi-cash"></i> Payment
                </button>
            </div>
        </div>
        <?php endforeach; ?>

    <?php else: ?>
        <div class="td-section">
            <h5>Active Orders</h5>
            <hr class="td-rule">
        </div>
        <div class="td-empty">No active orders for this table.</div>
    <?php endif; ?>

    <!-- ── Reservation ──────────────────────────────────────── -->
    <?php if ($reservation): ?>
        <div class="td-section">
            <h5>Today's Reservation</h5>
            <hr class="td-rule">
        </div>
        <div class="res-strip">
            <h6><i class="bi bi-calendar-check"></i> Upcoming Reservation</h6>
            <p>
                <strong><?php echo htmlspecialchars($reservation['customer_name'] ?? 'Guest'); ?></strong><br>
                <i class="bi bi-clock" style="font-size:12px;margin-right:4px;"></i><?php echo date('h:i A', strtotime($reservation['reservation_time'])); ?>
                &nbsp;&mdash;&nbsp;
                <i class="bi bi-people" style="font-size:12px;margin-right:4px;"></i><?php echo (int)$reservation['guests']; ?> guests
            </p>
        </div>
    <?php endif; ?>

</div>

<script>
function createOrderForTable(tableId) {
    window.location.href = `new-order.php?table_id=${tableId}`;
}
function viewOrder(orderId) {
    window.location.href = `view-order.php?id=${orderId}`;
}
function processPayment(orderId) {
    window.location.href = `bill.php?order_id=${orderId}`;
}
</script>