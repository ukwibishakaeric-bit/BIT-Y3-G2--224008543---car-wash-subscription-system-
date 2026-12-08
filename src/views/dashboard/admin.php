<section>
   <h1>Company Admin Dashboard <?= htmlspecialchars((string) ($dbUser['username'] ?? $sessionUser['username'] ?? 'Admin')) ?></h1>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 1. PLANS MANAGEMENT TABLE -->
    <div id="plans-section" class="card">
        <h2>Plans Management</h2>
        <form method="POST" action="index.php?route=admin-dashboard" class="grid-form js-validate">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
            <input type="hidden" name="action" value="<?= $editPlan ? 'update_plan' : 'create_plan' ?>">
            <?php if ($editPlan): ?>
                <input type="hidden" name="plan_id" value="<?= (int) $editPlan['plan_id'] ?>">
            <?php endif; ?>

            <input type="text" name="name" placeholder="Plan Name" value="<?= htmlspecialchars($editPlan['name'] ?? '') ?>" required>
            <input type="number" name="price" step="100" min="1" placeholder="Price (RWF)" value="<?= htmlspecialchars((string) ($editPlan['price'] ?? '')) ?>" required>
            <input type="number" name="washes_per_month" min="1" placeholder="Washes/Month" value="<?= htmlspecialchars((string) ($editPlan['washes_per_month'] ?? '')) ?>" required>
            <button type="submit" class="btn btn-primary btn-small"><?= $editPlan ? 'Update Plan' : 'Add Plan' ?></button>
            <?php if ($editPlan): ?>
                <a href="index.php?route=admin-dashboard" class="btn btn-secondary btn-small">Cancel Edit</a>
            <?php endif; ?>
        </form>

        <div class="table-responsive" style="margin-top: 14px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Plan Name</th>
                        <th>Current Price</th>
                        <th>Washes/Month</th>
                        <th>Subscriptions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plans as $p): ?>
                        <?php $hasSub = ((int) ($p['sub_count'] ?? 0)) > 0; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                            <td><?= number_format((float) $p['price'], 0) ?> RWF</td>
                            <td><?= (int) $p['washes_per_month'] ?></td>
                            <td><?= (int) ($p['sub_count'] ?? 0) ?></td>
                            <td>
                                <a href="index.php?route=admin-dashboard&edit_plan=<?= (int) $p['plan_id'] ?>" class="btn btn-secondary btn-small">Edit</a>
                                <?php if (!$hasSub): ?>
                                    <form method="POST" action="index.php?route=admin-dashboard" class="inline-form" onsubmit="return confirm('Delete this plan?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                        <input type="hidden" name="action" value="delete_plan">
                                        <input type="hidden" name="plan_id" value="<?= (int) $p['plan_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">Has Subscription (Protected)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. CUSTOMER SUBSCRIPTIONS TABLE -->
    <div id="subscriptions-section" class="card" style="margin-top: 24px;">
        <div class="table-header">
            <h2>Customer Subscriptions</h2>
            <form method="POST" action="index.php?route=admin-dashboard" onsubmit="return confirm('Delete ALL expired subscriptions?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <input type="hidden" name="action" value="delete_all_expired">
                <button type="submit" class="btn btn-danger btn-small">Delete All Expired</button>
            </form>
        </div>

        <div class="table-responsive" style="margin-top: 12px;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Car Photo</th>
                        <th>Customer & Contact</th>
                        <th>Vehicle</th>
                        <th>Plan</th>
                        <th>Plan Price</th>
                        <th>Discount</th>
                        <th>Final Price</th>
                        <th>Remaining Washes</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subscriptions)): ?>
                        <tr><td colspan="12">No customer subscriptions yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($subscriptions as $s): ?>
                            <?php
                            $subId          = (int) $s['subscription_id'];
                            $remWashes      = (int) ($s['remaining_washes'] ?? 0);
                            $totalWashes    = (int) ($s['washes_per_month'] ?? 0);
                            $status         = $s['status'];
                            $planPrice      = (float) ($s['current_plan_price'] ?? 0);
                            $finalPrice     = (float) ($s['subscribed_price'] ?? 0);
                            $discountAmount = max(0.0, $planPrice - $finalPrice);
                            ?>
                            <tr>
                                <td>#<?= $subId ?></td>
                                <td><img src="<?= Media::carImageUrl($s['image_path'] ?? '') ?>" alt="<?= htmlspecialchars($s['model']) ?>" class="car-thumb-sm"></td>
                                <td>
                                    <strong><?= htmlspecialchars($s['username']) ?></strong><br>
                                    <span class="muted"><?= htmlspecialchars($s['customer_email']) ?> | <?= htmlspecialchars($s['customer_phone']) ?></span><br>
                                    <span class="muted"><?= htmlspecialchars($s['customer_address']) ?></span>
                                </td>
                                <td><strong><?= htmlspecialchars($s['plate_no']) ?></strong> — <?= htmlspecialchars($s['model']) ?></td>
                                <td><?= htmlspecialchars($s['plan_name']) ?></td>
                                <td><?= number_format($planPrice, 0) ?> RWF</td>
                                <td>
                                    <?php if ($discountAmount > 0): ?>
                                        <span class="badge badge-confirmed">-<?= number_format($discountAmount, 0) ?> RWF</span>
                                        <?php if (!empty($s['discount_reason'])): ?>
                                            <br><span class="muted"><?= htmlspecialchars($s['discount_reason']) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= number_format($finalPrice, 0) ?> RWF</strong></td>
                                <td><strong><?= $remWashes ?> / <?= $totalWashes ?></strong></td>
                                <td><?= htmlspecialchars($s['start_date']) ?> → <?= htmlspecialchars($s['end_date']) ?></td>
                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($status) ?>"><?= htmlspecialchars(strtoupper($status)) ?></span>
                                    <?php if (!empty($s['admin_note'])): ?>
                                        <br><span class="muted"><?= htmlspecialchars($s['admin_note']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <!-- Confirm / Reject -->
                                    <form method="POST" action="index.php?route=admin-dashboard" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                        <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                        <input type="hidden" name="admin_note" value="">
                                        <button type="submit" name="action" value="confirm_subscription" class="btn btn-primary btn-small">Confirm</button>
                                        <button type="submit" name="action" value="reject_subscription" class="btn btn-danger btn-small">Reject</button>
                                    </form>

                                    <!-- Record 1 Wash -->
                                    <?php if ($status === 'confirmed' && $remWashes > 0): ?>
                                        <form method="POST" action="index.php?route=admin-dashboard" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                            <input type="hidden" name="action" value="record_wash_admin">
                                            <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                            <button type="submit" class="btn btn-secondary btn-small">Use Wash (-1)</button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Delete ONLY if status is expired -->
                                    <?php if ($status === 'expired'): ?>
                                        <form method="POST" action="index.php?route=admin-dashboard" class="inline-form" onsubmit="return confirm('Delete this expired subscription?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                            <input type="hidden" name="action" value="delete_expired_one">
                                            <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                            <button type="submit" class="btn btn-danger btn-small">Delete Expired</button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- Discount strictly below Plan Price -->
                                    <form method="POST" action="index.php?route=admin-dashboard" style="margin-top: 6px; display: flex; gap: 4px; flex-wrap: wrap;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                        <input type="hidden" name="action" value="apply_discount">
                                        <input type="hidden" name="subscription_id" value="<?= $subId ?>">
                                        <input type="number" name="discounted_price" step="1" min="1" max="<?= max(1, (int) $planPrice - 1) ?>" placeholder="Price < <?= (int) $planPrice ?>" style="width: 115px;" required>
                                        <input type="text" name="discount_reason" placeholder="Discount reason..." style="width: 125px;" required>
                                        <button type="submit" class="btn btn-secondary btn-small">Apply Discount</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. REGISTERED CUSTOMERS & VEHICLES TABLE -->
    <div class="card" style="margin-top: 24px;">
        <h2>Registered Customers & Vehicles</h2>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Car Photo</th>
                        <th>Customer</th>
                        <th>Plate No</th>
                        <th>Car Model</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vehicles)): ?>
                        <tr><td colspan="4">No customer vehicles registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td><img src="<?= Media::carImageUrl($v['image_path'] ?? '') ?>" alt="<?= htmlspecialchars($v['model']) ?>" class="car-thumb-sm"></td>
                                <td><?= htmlspecialchars($v['username']) ?> (<?= htmlspecialchars($v['account_email']) ?>)</td>
                                <td><strong><?= htmlspecialchars($v['plate_no']) ?></strong></td>
                                <td><?= htmlspecialchars($v['model']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>