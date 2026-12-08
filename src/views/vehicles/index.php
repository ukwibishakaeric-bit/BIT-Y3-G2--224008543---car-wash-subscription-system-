<?php
$isAdminView   = Auth::isAdmin();
$formRoute     = $isAdminView ? 'index.php?route=admin-dashboard' : 'index.php?route=customer-dashboard';
$cancelRoute   = $isAdminView ? 'index.php?route=admin-dashboard' : 'index.php?route=customer-dashboard';
$currentEdit   = $editVehicle ?? null;
$vehicleList   = $vehicles ?? ($allVehicles ?? []);
?>
<section>
    <h1>Registered Vehicles</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card form-card">
        <h2><?= $currentEdit ? 'Edit Vehicle' : 'Register a Vehicle' ?></h2>
        <form method="POST" action="<?= htmlspecialchars($formRoute) ?>" enctype="multipart/form-data" class="js-validate">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
            <?php if ($isAdminView): ?>
                <input type="hidden" name="section" value="vehicles">
            <?php endif; ?>
            <input type="hidden" name="action" value="<?= $currentEdit ? 'update' : 'create' ?>">

            <?php if ($currentEdit): ?>
                <input type="hidden" name="vehicle_id" value="<?= (int) $currentEdit['vehicle_id'] ?>">
            <?php endif; ?>

            <?php if ($isAdminView && !empty($users)): ?>
                <label for="user_id">Vehicle Owner</label>
                <select id="user_id" name="user_id" required>
                    <option value="">-- Choose Owner --</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['user_id'] ?>" <?= ((int) ($currentEdit['user_id'] ?? 0) === (int) $u['user_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($u['role']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label for="plate_no">Plate Number (Unique)</label>
            <input type="text" id="plate_no" name="plate_no" placeholder="e.g. RAE412B" value="<?= htmlspecialchars($currentEdit['plate_no'] ?? '') ?>" required>

            <label for="model">Car Model</label>
            <input type="text" id="model" name="model" placeholder="e.g. Toyota Corolla" value="<?= htmlspecialchars($currentEdit['model'] ?? '') ?>" required>

            <label for="vehicle_image">Vehicle Photo</label>
            <input type="file" id="vehicle_image" name="vehicle_image" accept="image/*">

            <?php if ($currentEdit && !empty($currentEdit['image_path'])): ?>
                <div style="margin-top: 8px;">
                    <img src="<?= Media::carImageUrl($currentEdit['image_path']) ?>" alt="<?= htmlspecialchars($currentEdit['model'] ?? 'Vehicle') ?>" class="car-thumb-sm">
                    <span class="muted">Current photo</span>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary"><?= $currentEdit ? 'Save Changes' : 'Add Vehicle' ?></button>
            <?php if ($currentEdit): ?>
                <a href="<?= htmlspecialchars($cancelRoute) ?>" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card" style="margin-top: 24px;">
        <div class="table-header">
            <h2>Vehicle List</h2>
            <input type="search" id="vehicle-search" placeholder="Live search plate or model..." class="search-box">
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Plate No</th>
                        <th>Model</th>
                        <th>Owner</th>
                        <th>Status / Actions</th>
                    </tr>
                </thead>
                <tbody id="vehicles-tbody">
                    <?php if (empty($vehicleList)): ?>
                        <tr><td colspan="5">No vehicles registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($vehicleList as $v): ?>
                            <?php
                            $vehicleId = (int) $v['vehicle_id'];
                            $subCount  = (int) ($v['sub_count'] ?? 0);
                            $isLocked  = !empty($v['is_locked_this_month']);
                            ?>
                            <tr>
                                <td>
                                    <img src="<?= Media::carImageUrl($v['image_path'] ?? '') ?>" alt="<?= htmlspecialchars($v['model']) ?>" class="car-thumb-sm">
                                </td>
                                <td><strong><?= htmlspecialchars($v['plate_no']) ?></strong></td>
                                <td><?= htmlspecialchars($v['model']) ?></td>
                                <td><?= htmlspecialchars($v['username']) ?></td>
                                <td>
                                    <?php if ($isLocked): ?>
                                        <span class="badge badge-expired">Subscribed This Month</span>
                                    <?php else: ?>
                                        <a href="index.php?route=customer-dashboard&vehicle_id=<?= $vehicleId ?>" class="btn btn-primary btn-small">Subscribe</a>
                                    <?php endif; ?>

                                    <?php if ($isAdminView): ?>
                                        <a href="index.php?route=admin-dashboard&edit_vehicle=<?= $vehicleId ?>" class="btn btn-secondary btn-small">Edit</a>
                                        <?php if ($subCount === 0): ?>
                                            <form method="POST" action="index.php?route=admin-dashboard" class="inline-form" onsubmit="return confirm('Delete this vehicle?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                                <input type="hidden" name="section" value="vehicles">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="vehicle_id" value="<?= $vehicleId ?>">
                                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="muted">Has Subscription (Protected)</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>