<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

include 'database/db_connection.php';
include 'includes/csrf.php';

// determine role of current user
$role = 'user';
if (isset($_SESSION['email'])) {
    $rstmt = $conn->prepare('SELECT role FROM userdata WHERE email = ?');
    if ($rstmt) {
        $rstmt->bind_param('s', $_SESSION['email']);
        $rstmt->execute();
        $rstmt->bind_result($rval);
        $rstmt->fetch();
        if ($rval) $role = $rval;
        $rstmt->close();
    }
}

$products = [];
$stmt = $conn->prepare("SELECT id, name, sku, price, purchase_price, selling_price, qty, stock_qty, action_status FROM products ORDER BY id DESC LIMIT 100");
if ($stmt) {
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $products[] = $row;
    $stmt->close();
}

// Load categories from database
$categories = [];
$cat_res = $conn->query("SHOW TABLES LIKE 'categories'");
if ($cat_res && $cat_res->num_rows > 0) {
    $cat_stmt = $conn->query("SELECT c.id, c.name, c.icon, c.color, c.description, COUNT(p.id) as product_count 
                              FROM categories c 
                              LEFT JOIN products p ON c.name = p.category 
                              GROUP BY c.id 
                              ORDER BY c.name");
    if ($cat_stmt) {
        while ($row = $cat_stmt->fetch_assoc()) $categories[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
    <title>Products</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        .layout-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar-wrapper {
            width: 280px;
            background: #f8f9fa;
            border-right: 1px solid #dee2e6;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            width: calc(100% - 280px);
        }
        @media (max-width: 768px) {
            .sidebar-wrapper {
                display: none;
            }
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="layout-container">
        <div class="sidebar-wrapper">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
        <main class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Gestion Produits et Catégories</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <!-- Tabs Navigation -->
                <ul class="nav nav-tabs mb-4" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab" aria-controls="products" aria-selected="true">
                            <i class="fa fa-cube me-2"></i>Produits
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab" aria-controls="categories" aria-selected="false">
                            <i class="fa fa-tags me-2"></i>Catégories
                        </button>
                    </li>
                </ul>

                <!-- Tabs Content -->
                <div class="tab-content" id="productTabsContent">
                    <!-- Products Tab -->
                    <div class="tab-pane fade show active" id="products" role="tabpanel" aria-labelledby="products-tab">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5>Liste des Produits</h5>
                            <?php if ($role === 'admin'): ?>
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#createProductModal">
                                    <i class="fa fa-plus me-2"></i>Créer Produit
                                </button>
                            <?php endif; ?>
                        </div>

        <div class="table-responsive">
            <table class="table table-striped table-sm">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>SKU</th>
                        <th>Prix d'Achat</th>
                        <th>Prix de Vente</th>
                        <th>Stock</th>
                        <th>Qty</th>
                        <th>Action</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">Aucun produit disponible.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $i => $p): ?>
                            <tr>
                                <td><?php echo $i+1; ?></td>
                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                <td><?php echo htmlspecialchars($p['sku'] ?? '-'); ?></td>
                                <td><?php echo number_format($p['purchase_price'] ?? 0, 2); ?> €</td>
                                <td><?php echo number_format($p['selling_price'] ?? 0, 2); ?> €</td>
                                <td><?php echo htmlspecialchars($p['stock_qty'] ?? 0); ?></td>
                                <td><?php echo htmlspecialchars($p['qty']); ?></td>
                                <td>
                                    <?php 
                                    $status = $p['action_status'] ?? 'active';
                                    $badge_class = $status === 'active' ? 'bg-success' : 'bg-secondary';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                </td>
                                <td>
                                    <?php if ($role === 'admin'): ?>
                                        <button type="button" class="btn btn-sm btn-primary" title="Modifier" onclick="editProduct(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($p['sku'] ?? '', ENT_QUOTES); ?>', <?php echo $p['purchase_price'] ?? 0; ?>, <?php echo $p['selling_price'] ?? 0; ?>, <?php echo $p['price'] ?? 0; ?>, <?php echo $p['qty']; ?>, <?php echo $p['stock_qty'] ?? 0; ?>, '<?php echo htmlspecialchars($p['action_status'] ?? 'active', ENT_QUOTES); ?>')">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <form action="products_action.php" method="post" style="display:inline-block;" onsubmit="return confirm('Supprimer ce produit?');">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                            <button class="btn btn-sm btn-danger" title="Supprimer"><i class="fa fa-trash"></i></button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($role === 'worker' || $role === 'admin'): ?>
                                        <a href="edit_stock.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-warning" title="Modifier Stock">
                                            <i class="fa fa-cubes"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
                    </div>

                    <!-- Categories Tab -->
                    <div class="tab-pane fade" id="categories" role="tabpanel" aria-labelledby="categories-tab">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5>Liste des Catégories</h5>
                            <?php if ($role === 'admin'): ?>
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                                    <i class="fa fa-plus me-2"></i>Créer Catégorie
                                </button>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($categories)): ?>
                            <div class="alert alert-warning">
                                <strong>Aucune catégorie trouvée!</strong>
                                <p class="mb-2">Vous devez d'abord créer la table des catégories.</p>
                                <a href="database/create_categories_table.php" class="btn btn-primary btn-sm">
                                    <i class="fa fa-database me-2"></i>Créer Table Catégories
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($categories as $cat): ?>
                                    <div class="col-md-3 mb-3">
                                        <div class="card text-center h-100">
                                            <div class="card-body">
                                                <i class="fa <?php echo htmlspecialchars($cat['icon']); ?> fa-3x text-<?php echo htmlspecialchars($cat['color']); ?> mb-2"></i>
                                                <h6><?php echo htmlspecialchars($cat['name']); ?></h6>
                                                <small class="text-muted"><?php echo $cat['product_count']; ?> produit(s)</small>
                                                <?php if ($role === 'admin'): ?>
                                                    <div class="mt-2">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($cat['icon'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($cat['color'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($cat['description'] ?? '', ENT_QUOTES); ?>')">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <form action="categories_action.php" method="post" style="display:inline-block;" onsubmit="return confirm('Supprimer cette catégorie?');">
                                                            <?php echo csrf_input(); ?>
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                            <button class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i></button>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
        </main>
    </div>

    <!-- Create Product Modal -->
    <div class="modal fade" id="createProductModal" tabindex="-1" aria-labelledby="createProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="createProductModalLabel">
                        <i class="fa fa-plus-circle me-2"></i>Create New Product
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="products_action.php" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="create">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required placeholder="Enter product name">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SKU</label>
                                <input type="text" name="sku" class="form-control" placeholder="Product SKU">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prix d'Achat (€)</label>
                                <input type="number" name="purchase_price" class="form-control" step="0.01" min="0" placeholder="0.00">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prix de Vente (€) <span class="text-danger">*</span></label>
                                <input type="number" name="selling_price" class="form-control" step="0.01" min="0" required placeholder="0.00">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prix (€)</label>
                                <input type="number" name="price" class="form-control" step="0.01" min="0" placeholder="0.00">
                                <small class="text-muted">Prix de base</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Quantité <span class="text-danger">*</span></label>
                                <input type="number" name="qty" class="form-control" min="0" required placeholder="0">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">Stock</label>
                                <input type="number" name="stock_qty" class="form-control" min="0" placeholder="0">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">Action</label>
                                <select name="action_status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="discontinued">Discontinued</option>
                                </select>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">Catégorie</label>
                                <select name="category" class="form-select">
                                    <option value="">Sélectionner</option>
                                    <?php if (!empty($categories)): ?>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat['name']); ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="Electronics">Electronics</option>
                                        <option value="Clothing">Clothing</option>
                                        <option value="Food">Food</option>
                                        <option value="Books">Books</option>
                                        <option value="Toys">Toys</option>
                                        <option value="Furniture">Furniture</option>
                                        <option value="Other">Other</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Enter product description"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Product Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(event)">
                            <small class="text-muted">Accepted formats: JPG, PNG, GIF (Max 5MB)</small>
                            <div id="imagePreview" class="mt-2" style="display:none;">
                                <img id="preview" src="" alt="Preview" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px; border-radius: 5px;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fa fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-check me-2"></i>Create Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fa fa-edit me-2"></i>Modifier Produit</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="products_action.php" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_product_id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="edit_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SKU</label>
                                <input type="text" name="sku" id="edit_sku" class="form-control">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prix d'Achat (€)</label>
                                <input type="number" name="purchase_price" id="edit_purchase_price" class="form-control" step="0.01" min="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prix de Vente (€) <span class="text-danger">*</span></label>
                                <input type="number" name="selling_price" id="edit_selling_price" class="form-control" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Prix (€)</label>
                                <input type="number" name="price" id="edit_price" class="form-control" step="0.01" min="0">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Quantité <span class="text-danger">*</span></label>
                                <input type="number" name="qty" id="edit_qty" class="form-control" min="0" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Stock</label>
                                <input type="number" name="stock_qty" id="edit_stock_qty" class="form-control" min="0">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Action</label>
                                <select name="action_status" id="edit_action_status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="discontinued">Discontinued</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Catégorie</label>
                                <select name="category" id="edit_category" class="form-select">
                                    <option value="">Sélectionner</option>
                                    <?php if (!empty($categories)): ?>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat['name']); ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Sauvegarder</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/category_modals.php'; ?>

    <button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
        <i class="fa fa-bars"></i>
    </button>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview').src = e.target.result;
                    document.getElementById('imagePreview').style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }

        function editProduct(id, name, sku, purchase_price, selling_price, price, qty, stock_qty, action_status) {
            document.getElementById('edit_product_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_sku').value = sku;
            document.getElementById('edit_purchase_price').value = purchase_price;
            document.getElementById('edit_selling_price').value = selling_price;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_qty').value = qty;
            document.getElementById('edit_stock_qty').value = stock_qty;
            document.getElementById('edit_action_status').value = action_status;
            new bootstrap.Modal(document.getElementById('editProductModal')).show();
        }
    </script>
</body>
</html>
