<section>
    <h1>Customer Dashboard — <?= htmlspecialchars($dbUser['username']) ?></h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 1. Company Plans Table + Live Search by Min Price / Max Price -->
    <div id="plans-section" class="card">
        <div class="table-header">
            <h2>Company Subscription Plans</h2>
            <div class="price-filter-wrap">
                <input type="number" id="min-price-search" placeholder="Min price (RWF)..." min="0" step="500" class="search-box">
                <input type="number" id="max-price-search" placeholder="Max price (RWF)..." min="0" step="500" class="search-box">
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Plan Name</th>
                        <th>Price</th>
                        <th>Washes/Month</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="plans-tbody">
                    <?php if (empty($plans)): ?>
                        <tr><td colspan="4">No company plans available right now.</td></tr>
                    <?php else: ?>
                        <?php foreach ($plans as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                <td><?= number_format((float) $p['price'], 0) ?> RWF</td>
                                <td><?= (int) $p['washes_per_month'] ?></td>
                                <td>
                                    <a href="index.php?route=customer-dashboard&subscribe_plan=<?= (int) $p['plan_id'] ?>#subscribe-form-box" class="btn btn-primary btn-small">
                                        Subscribe
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. Subscribe Form (blocks duplicate plate_no until existing subscription expires) -->
    <?php if ($selectedPlan): ?>
        <div id="subscribe-form-box" class="card form-card highlight-card" style="margin-top: 24px;">
            <h2>Subscribe to: <?= htmlspecialchars($selectedPlan['name']) ?> (<?= number_format((float) $selectedPlan['price'], 0) ?> RWF — <?= (int) $selectedPlan['washes_per_month'] ?> washes/month)</h2>
            <p class="muted" style="margin-bottom: 10px;">Note: You cannot subscribe the same car plate number again until its current subscription expires. Use a new/different car plate number for another active subscription.</p>
            <form method="POST" action="index.php?route=customer-dashboard" enctype="multipart/form-data" class="js-validate">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <input type="hidden" name="action" value="subscribe">
                <input type="hidden" name="plan_id" value="<?= (int) $selectedPlan['plan_id'] ?>">

                <label for="plate_no">Car Plate Number</label>
                <input type="text" id="plate_no" name="plate_no" placeholder="e.g. RAE412B" value="<?= htmlspecialchars($_POST['plate_no'] ?? '') ?>" required>

                <label for="model">Car Model</label>
                <input type="text" id="model" name="model" placeholder="e.g. Toyota Corolla" value="<?= htmlspecialchars($_POST['model'] ?? '') ?>" required>

                <label for="vehicle_image">Upload Car Photo (Saved to Database)</label>
                <input type="file" id="vehicle_image" name="vehicle_image" accept="image/*" required>

                <label for="customer_email">Your Email</label>
                <input type="email" id="customer_email" name="customer_email" value="<?= htmlspecialchars($_POST['customer_email'] ?? $dbUser['email']) ?>" required>

                <label for="customer_phone">Your Telephone</label>
                <input type="tel" id="customer_phone" name="customer_phone" placeholder="e.g. +250 788 000 000" value="<?= htmlspecialchars($_POST['customer_phone'] ?? '') ?>" required>

                <label for="customer_address">Your Address</label>
                <input type="text" id="customer_address" name="customer_address" placeholder="e.g. Huye, Ngoma / Kigali, Gasabo" value="<?= htmlspecialchars($_POST['customer_address'] ?? '') ?>" required>

                <label for="start_date">Start Date (30-Day Monthly Cycle)</label>
                <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')) ?>" required>

                <button type="submit" class="btn btn-primary">Confirm Subscription</button>
                <a href="index.php?route=customer-dashboard" class="btn btn-secondary">Close</a>
            </form>
        </div>
    <?php endif; ?>

    <!-- 3. My Subscriptions Table (Columns & Rows with Clear Discount Breakdown) -->
    <div id="my-subscriptions-section" class="card" style="margin-top: 24px;">
        <h2>My Subscriptions</h2>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Car Photo</th>
                        <th>Vehicle</th>
                        <th>Plan</th>
                        <th>Plan Price</th>
                        <th>Discount</th>
                        <th>Final Price</th>
                        <th>Remaining Washes</th>
                        <th>Contact & Address</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mySubscriptions)): ?>
                        <tr><td colspan="12">You have not subscribed to any plan yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($mySubscriptions as $s): ?>
                            <?php
                            $remWashes      = (int) ($s['remaining_washes'] ?? 0);
                            $totalWashes    = (int) ($s['washes_per_month'] ?? 0);
                            $status         = $s['status'];
                            $planPrice      = (float) ($s['current_plan_price'] ?? 0);
                            $finalPrice     = (float) ($s['subscribed_price'] ?? 0);
                            $discountAmount = max(0.0, $planPrice - $finalPrice);
                            ?>
                            <tr>
                                <td>#<?= (int) $s['subscription_id'] ?></td>
                                <td><img src="<?= Media::carImageUrl($s['image_path'] ?? '') ?>" alt="<?= htmlspecialchars($s['model']) ?>" class="car-thumb-sm"></td>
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
                                        <span class="muted">No Discount</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= number_format($finalPrice, 0) ?> RWF</strong></td>
                                <td><strong><?= $remWashes ?> / <?= $totalWashes ?></strong></td>
                                <td>
                                    <?= htmlspecialchars($s['customer_email']) ?><br>
                                    <span class="muted"><?= htmlspecialchars($s['customer_phone']) ?> | <?= htmlspecialchars($s['customer_address']) ?></span>
                                </td>
                                <td><?= htmlspecialchars($s['start_date']) ?> → <?= htmlspecialchars($s['end_date']) ?></td>
                                <td>
                                    <span class="badge badge-<?= htmlspecialchars($status) ?>"><?= htmlspecialchars(strtoupper($status)) ?></span>
                                    <?php if (!empty($s['admin_note'])): ?>
                                        <br><span class="muted"><?= htmlspecialchars($s['admin_note']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status === 'confirmed' && $remWashes > 0): ?>
                                        <form method="POST" action="index.php?route=customer-dashboard" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                            <input type="hidden" name="action" value="use_wash">
                                            <input type="hidden" name="subscription_id" value="<?= (int) $s['subscription_id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-small">Use 1 Wash (-1)</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (in_array($status, ['pending', 'confirmed'], true)): ?>
                                        <form method="POST" action="index.php?route=customer-dashboard" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="subscription_id" value="<?= (int) $s['subscription_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-small">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="index.php?route=customer-dashboard" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="subscription_id" value="<?= (int) $s['subscription_id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-small">Renew / Activate</button>
                                        </form>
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