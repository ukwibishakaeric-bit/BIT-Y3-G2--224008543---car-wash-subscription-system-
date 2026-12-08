<section>
    <h1>Monthly Car Wash Subscription Plans</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($plans)): ?>
        <div class="card">
            <p class="muted">No monthly plans available at the moment.</p>
        </div>
    <?php else: ?>
        <div class="grid-cards">
            <?php foreach ($plans as $plan): ?>
                <?php
                $planId   = (int) $plan['plan_id'];
                $subCount = (int) ($plan['sub_count'] ?? 0);
                $isAdmin  = Auth::isAdmin();
                $isLogged = Auth::check();
                ?>
                <article class="card plan-card">
                    <h3><?= htmlspecialchars($plan['name']) ?></h3>
                    <p class="price"><?= number_format((float) $plan['price'], 0) ?> RWF / month</p>
                    <p><strong><?= (int) $plan['washes_per_month'] ?></strong> full washes per month</p>
                    <p class="muted">Active/Total subscriptions: <strong><?= $subCount ?></strong></p>

                    <?php if ($isLogged && !$isAdmin): ?>
                        <a href="index.php?route=customer-dashboard&plan_id=<?= $planId ?>" class="btn btn-primary">
                            Subscribe to This Plan
                        </a>
                    <?php elseif (!$isLogged): ?>
                        <a href="index.php?route=login" class="btn btn-secondary">
                            Login to Subscribe
                        </a>
                    <?php endif; ?>

                    <?php if ($isAdmin): ?>
                        <div class="admin-actions">
                            <a href="index.php?route=admin-dashboard&edit_plan=<?= $planId ?>" class="btn btn-secondary btn-small">
                                Edit
                            </a>

                            <?php if ($subCount === 0): ?>
                                <form method="POST" action="index.php?route=admin-dashboard" class="inline-form" onsubmit="return confirm('Delete this plan?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                    <input type="hidden" name="section" value="plans">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="plan_id" value="<?= $planId ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            <?php else: ?>
                                <span class="muted">Has Subscription (Protected)</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (Auth::isAdmin()): ?>
        <div class="card form-card" style="margin-top: 24px;">
            <h2><?= !empty($editPlan) ? 'Edit Monthly Plan (Admin)' : 'Add New Monthly Plan (Admin)' ?></h2>
            <form method="POST" action="index.php?route=admin-dashboard" class="js-validate">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <input type="hidden" name="section" value="plans">
                <input type="hidden" name="action" value="<?= !empty($editPlan) ? 'update' : 'create' ?>">

                <?php if (!empty($editPlan)): ?>
                    <input type="hidden" name="plan_id" value="<?= (int) $editPlan['plan_id'] ?>">
                <?php endif; ?>

                <label for="name">Plan Name</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($editPlan['name'] ?? '') ?>" required>

                <label for="price">Monthly Price (RWF)</label>
                <input type="number" id="price" name="price" step="100" min="100" value="<?= htmlspecialchars((string) ($editPlan['price'] ?? '')) ?>" required>

                <label for="washes_per_month">Washes Per Month</label>
                <input type="number" id="washes_per_month" name="washes_per_month" min="1" value="<?= htmlspecialchars((string) ($editPlan['washes_per_month'] ?? '')) ?>" required>

                <button type="submit" class="btn btn-primary">
                    <?= !empty($editPlan) ? 'Update Plan' : 'Create Plan' ?>
                </button>

                <?php if (!empty($editPlan)): ?>
                    <a href="index.php?route=admin-dashboard" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>
</section>