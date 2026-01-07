<!-- Create Category Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fa fa-plus-circle me-2"></i>Créer Catégorie</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="categories_action.php" method="post">
                <div class="modal-body">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icône FontAwesome</label>
                        <input type="text" name="icon" class="form-control" placeholder="fa-tag" value="fa-tag">
                        <small class="text-muted">Ex: fa-laptop, fa-book, fa-home</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Couleur</label>
                        <select name="color" class="form-select">
                            <option value="primary">Bleu (Primary)</option>
                            <option value="success">Vert (Success)</option>
                            <option value="warning">Jaune (Warning)</option>
                            <option value="danger">Rouge (Danger)</option>
                            <option value="info">Cyan (Info)</option>
                            <option value="secondary">Gris (Secondary)</option>
                            <option value="dark">Noir (Dark)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fa fa-edit me-2"></i>Modifier Catégorie</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="categories_action.php" method="post">
                <div class="modal-body">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_cat_id">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_cat_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icône FontAwesome</label>
                        <input type="text" name="icon" id="edit_cat_icon" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Couleur</label>
                        <select name="color" id="edit_cat_color" class="form-select">
                            <option value="primary">Bleu (Primary)</option>
                            <option value="success">Vert (Success)</option>
                            <option value="warning">Jaune (Warning)</option>
                            <option value="danger">Rouge (Danger)</option>
                            <option value="info">Cyan (Info)</option>
                            <option value="secondary">Gris (Secondary)</option>
                            <option value="dark">Noir (Dark)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_cat_desc" class="form-control" rows="2"></textarea>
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

<script>
function editCategory(id, name, icon, color, description) {
    document.getElementById('edit_cat_id').value = id;
    document.getElementById('edit_cat_name').value = name;
    document.getElementById('edit_cat_icon').value = icon;
    document.getElementById('edit_cat_color').value = color;
    document.getElementById('edit_cat_desc').value = description || '';
    new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
}
</script>
