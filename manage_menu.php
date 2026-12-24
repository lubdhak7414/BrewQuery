<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/layout.php';

require_role('manager');
$pdo = get_pdo();

$error  = '';
$edit   = null;

// Delete item
if (isset($_POST['delete'])) {
    $id   = (int)$_POST['delete'];
    $stmt = $pdo->prepare("DELETE FROM menu_item WHERE Item_id = ?");
    try {
        $stmt->execute([$id]);
        flash('Item deleted.');
    } catch (\PDOException $ex) {
        if ($ex->getCode() !== '23000') {
            throw $ex;
        }
        flash('This item is on past orders. Mark it unavailable instead.', 'warning');
    }
    redirect('manage_menu.php');
}

// Toggle availability
if (isset($_POST['toggle'])) {
    $id   = (int)$_POST['toggle'];
    $stmt = $pdo->prepare("UPDATE menu_item SET Available = 1 - Available WHERE Item_id = ?");
    $stmt->execute([$id]);
    flash('Availability updated.');
    redirect('manage_menu.php');
}

// Load item for edit
if (isset($_GET['edit'])) {
    $id   = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM menu_item WHERE Item_id = ?");
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
}

// Handle add / update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $name      = $_POST['name']      ?? '';
    $category  = $_POST['category']  ?? '';
    $price     = $_POST['price']     ?? '0';
    $available = isset($_POST['available']) ? 1 : 0;

    if ($name === '' || $price === '') {
        $error = 'Name and price are required.';
    } elseif (!is_numeric($price) || $price < 0) {
        $error = 'Price must be zero or more.';
    } elseif ($price > 999999.99) {
        $error = 'Price cannot be more than 999999.99.';
    } else {
        if (!empty($_POST['item_id'])) {
            $id   = (int)$_POST['item_id'];
            $stmt = $pdo->prepare(
                "UPDATE menu_item SET Name = ?, Category = ?, Price = ?, Available = ? WHERE Item_id = ?"
            );
            $stmt->execute([$name, $category, $price, $available, $id]);
            flash('Item updated.');
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO menu_item (Name, Category, Price, Available) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$name, $category, $price, $available]);
            flash('Item added.');
        }
        redirect('manage_menu.php');
    }
}

$items = $pdo->query("SELECT * FROM menu_item ORDER BY Category, Name")->fetchAll();

layout_head('Menu Management');
?>
<h2 class="mb-3">Menu Management</h2>

<?php if ($error): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-8">
        <table class="table table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th><th>Name</th><th>Category</th><th>Price</th><th>Available</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?= (int)$item['Item_id'] ?></td>
                <td><?= e($item['Name']) ?></td>
                <td><?= e($item['Category']) ?></td>
                <td>$<?= number_format((float)$item['Price'], 2) ?></td>
                <td>
                    <?= post_button('manage_menu.php', 'toggle', (int)$item['Item_id'], $item['Available'] ? 'Yes' : 'No',
                        'badge border-0 ' . ($item['Available'] ? 'bg-success' : 'bg-secondary')) ?>
                </td>
                <td>
                    <a href="manage_menu.php?edit=<?= (int)$item['Item_id'] ?>"
                       class="btn btn-sm btn-outline-primary">Edit</a>
                    <?= post_button('manage_menu.php', 'delete', (int)$item['Item_id'], 'Delete', 'btn btn-sm btn-outline-danger', 'Delete this item?') ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($items)): ?>
            <tr><td colspan="6" class="text-center text-muted">No items.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <?= $edit ? 'Edit Item' : 'Add Item' ?>
            </div>
            <div class="card-body">
                <form method="POST" action="manage_menu.php">
                    <?= csrf_field() ?>
                    <?php if ($edit): ?>
                    <input type="hidden" name="item_id" value="<?= (int)$edit['Item_id'] ?>">
                    <?php endif; ?>
                    <div class="mb-2">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control"
                               value="<?= e($edit['Name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Category</label>
                        <input type="text" name="category" class="form-control"
                               value="<?= e($edit['Category'] ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Price ($)</label>
                        <input type="number" name="price" class="form-control"
                               step="0.01" min="0"
                               value="<?= e($edit ? number_format((float)$edit['Price'], 2, '.', '') : '0.00') ?>" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="available" class="form-check-input" id="availChk"
                               <?= (!$edit || $edit['Available']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="availChk">Available</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <?= $edit ? 'Update' : 'Add Item' ?>
                    </button>
                    <?php if ($edit): ?>
                    <a href="manage_menu.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
layout_foot();
