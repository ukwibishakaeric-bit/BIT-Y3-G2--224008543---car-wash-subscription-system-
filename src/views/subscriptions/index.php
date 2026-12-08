<?php
$isAdminView       = Auth::isAdmin();
$actionRoute       = $isAdminView ? 'index.php?route=admin-dashboard' : 'index.php?route=customer-dashboard';
$cancelEditRoute   = $isAdminView ? 'index.php?route=admin-dashboard' : 'index.php?route=customer-dashboard';
$currentEditSub    = $editSub ?? null;
$selectedPlanId    = (int) ($_GET['plan_id'] ?? ($currentEditSub['plan_id'] ?? 0));
$selectedVehicleId = (int) ($_GET['vehicle_id'] ?? ($currentEditSub['vehicle_id'] ?? 0));
$availableList     = $availableVehicles ?? ($vehicles ?? []);
$subRows           = $subscriptions ?? [];
?>
<section>
    <h1>Monthly Car Wash Subscriptions</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card form-card">
        <h2><?= $currentEditSub ? 'Edit Subscription #' . (int) $currentEditSub['subscription_id'] : 'Subscribe Vehicle to a Plan' ?></h2>
        <form method="POST" action="<?= htmlspecialchars($actionRoute) ?>" class="js-validate">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
            <?php if ($isAdminView): ?>
                <input type="hidden" name="section" value="subscriptions">
            <?php endif; ?>
            <input type="hidden" name="action" value="<?= $currentEditSub ? 'update' : 'subscribe' ?>">

            <?php if ($currentEditSub): ?>
                <input type="hidden" name="subscription_id" value="<?= (int) $currentEditSub['subscription_id'] ?>">
            <?php endif; ?>

            <?php if (!$currentEditSub): ?>
                <label for="vehicle_id">Select Vehicle (Once Per Month)</label>
                <select id="vehicle_id" name="vehicle_id" required>
                    <option value="">-- Choose an available vehicle --</option>
                    <?php foreach ($availableList as $v): ?>
                        <?php if (empty($v['is_locked_this_month']) || $isAdminView): ?>
                            <option value="<?= (int) $v['vehicle_id'] ?>" <?= $selectedVehicleId === (int) $v['vehicle_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['plate_no']) ?> — <?= htmlspecialchars($v['model']) ?>
                                <?= !empty($v['is_locked_this_month']) ? ' (Active This Month)' : '' ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <p class="muted">
                    <strong>Vehicle:</strong> <?= htmlspecialchars($currentEditSub['plate_no']) ?> — <?= htmlspecialchars($currentEditSub['model']) ?>
                    | <strong>Customer:</strong> <?= htmlspecialchars($currentEditSub['username']) ?>
                </p>
            <?php endif; ?>

            <label for="plan_id">Select Plan</label>
            <select id="plan_id" name="plan_id" required>
                <option value="">-- Choose a monthly plan --</option>
                <?php foreach ($plans as $p): ?>
                    <option value="<?= (int) $p['plan_id'] ?>" <?= $selectedPlanId === (int) $p['plan_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['name']) ?> — <?= number_format((float) $p['price'], 0) ?> RWF (<?= (int) $p['washes_per_month'] ?> washes)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="start_date">Start Date</label>
            <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($currentEditSub['start_date'] ?? date('Y-m-d')) ?>" required>

            <?php if ($currentEditSub): ?>
                <label for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($currentEditSub['end_date'] ?? date('Y-m-d', strtotime('+30 days'))) ?>" required>

                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (['active', 'cancelled', 'expired'] as $st): ?>
                        <option value="<?= $st ?>" <?= (($currentEditSub['status'] ?? 'active') === $st) ? 'selected' : '' ?>>
                            <?= ucfirst($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">
                <?= $currentEditSub ? 'Save Subscription Changes' : 'Activate Subscription' ?>
            </button>

            <?php if ($currentEditSub): ?>
                <a href="<?= htmlspecialchars($cancelEditRoute) ?>" class="btn btn-secondary">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card" style="margin-top: 24px;">
        <h2>Subscription History</h2>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Plan</th>
                        <th>Washes/Mo</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subRows)): ?>
                        <tr><td colspan="9">No subscriptions found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($subRows as $s): ?>
                            <?php $subId = (int) $s['subscription_id']; ?>
                            <tr>
                                <td>
                                    <a href="index.php?route=customer-dashboard&sub_id=<?= $subId ?>">
                                        <strong>#<?= $subId ?></strong>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($s['username']) ?></td>
                                <td>
                                    <img src="<?= Media::carImageUrl($s['image_path'] ?? '') ?>" alt="<?= htmlspecialchars($s['model'] ?? 'Vehicle') ?>" class="car-thumb-sm">
                                    <?= htmlspecialchars($s['plate_no'] ?? '') ?>
                                </td>
                                <td><?= htmlspecialchars($s['plan_name']) ?></td>
                                <td><?= (int) $s['washes_per_month'] ?></td>
                                <td><?= htmlspecialchars($s['start_date']) ?></td>
                                <td><?= htmlspecialchars($s['end_date']) ?></td>
                                <td><span class="badge badge-<?= htmlspecialchars($s['status']) ?>"><?= htmlspecialchars($s['status']) ?></span></td>
                                <td>
                                    <?php if ($isAdminView): ?>
                                        <a href="index.php?route=admin-dashboard&edit_sub=<?= $subId ?>" class="btn btn-secondary btn-small">Edit</a>
                                    <?php else: ?>
                                        <a href="index.php?route=customer-dashboard&sub_id=<?= $subId ?>" class="btn btn-secondary btn-small">Edit / View</a>
                                    <?php endif; ?>

                                    <?php if ($s['status'] === 'active'): ?>
                                        <form method="POST" action="<?= htmlspecialchars($actionRoute) ?>" class="inline-form" onsubmit="return confirm('Cancel this subscription?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                            <?php if ($isAdminView): ?>
                                                <input type="hidden" name="section" value="subscriptions">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                                <input type="hidden" name="plan_id" value="<?= (int) $s['plan_id'] ?>">
                                                <input type="hidden" name="start_date" value="<?= htmlspecialchars($s['start_date']) ?>">
                                                <input type="hidden" name="end_date" value="<?= htmlspecialchars($s['end_date']) ?>">
                                                <input type="hidden" name="status" value="cancelled">
                                            <?php else: ?>
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                            <?php endif; ?>
                                            <button type="submit" class="btn btn-danger btn-small">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <?php if (!$isAdminView): ?>
                                            <form method="POST" action="<?= htmlspecialchars($actionRoute) ?>" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                                <input type="hidden" name="action" value="activate">
                                                <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                                <button type="submit" class="btn btn-primary btn-small">Activate</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="<?= htmlspecialchars($actionRoute) ?>" class="inline-form" onsubmit="return confirm('Delete this inactive subscription record?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                                <input type="hidden" name="section" value="subscriptions">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                            </form>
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