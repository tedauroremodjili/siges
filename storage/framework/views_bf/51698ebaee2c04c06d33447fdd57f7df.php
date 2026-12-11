
<?php ($editable = ! $exam->isLocked() && auth()->user()->can('exams.manage')); ?>
<section class="card" id="class-rooms" data-url="<?php echo e(route('exams.classes.assign', $exam)); ?>">
    <header class="card-head">
        <h2><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'grid','size' => '17']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'grid','size' => '17']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php echo e(__('Classes and rooms')); ?></h2>
    </header>
    <div class="card-body">
        <?php if($grid['rooms'] === []): ?>
            <p class="muted"><?php echo e(__('Add the exam rooms first (list below), then tick here the rooms of each class.')); ?></p>
        <?php elseif($grid['classes'] === []): ?>
            <p class="muted"><?php echo e(__('No class has enrolled students this year.')); ?></p>
        <?php else: ?>
            <p class="muted small"><?php echo e($editable
                ? __('Tick, for each class, the rooms where its students sit. They are seated straight away, in proportion to the free seats, and the attendance lists below are updated. Untick every room to take a class out of the exam.')
                : __('This plan is validated: it can no longer be changed.')); ?></p>

            <div class="table-scroll">
                <table class="cr-grid no-stack">
                    <thead>
                        <tr>
                            <th scope="col"><?php echo e(__('Class')); ?></th>
                            <?php $__currentLoopData = $grid['rooms']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $room): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php ($full = $room['count'] >= $room['capacity']); ?>
                                <th scope="col" class="num"><?php echo e($room['name']); ?><small class="<?php echo e($full ? 'cr-full' : ''); ?>"><?php echo e($room['count']); ?>/<?php echo e($room['capacity']); ?> <?php echo e(__('seats')); ?></small></th>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            <th scope="col" class="num"><?php echo e(__('Seated')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $grid['classes']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $class): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php ($complete = $class['in_session'] && $class['seated'] >= $class['students']); ?>
                            <tr class="<?php echo e($class['in_session'] ? 'cr-in' : 'cr-out'); ?>" data-class="<?php echo e($class['id']); ?>">
                                <th scope="row"><?php echo e($class['name']); ?><small><?php echo e(trans_choice(':count student|:count students', $class['students'])); ?></small></th>
                                <?php $__currentLoopData = $grid['rooms']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $room): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php ($on = in_array($room['id'], $class['rooms'], true)); ?>
                                    <td class="num">
                                        <label class="cr-cell <?php echo e($on ? 'on' : ''); ?>">
                                            <input type="checkbox" name="rooms[]" value="<?php echo e($room['id']); ?>" form="cr-form-<?php echo e($class['id']); ?>" <?php if($on): echo 'checked'; endif; ?> <?php if(! $editable): echo 'disabled'; endif; ?>
                                                   aria-label="<?php echo e(__(':class in :room', ['class' => $class['name'], 'room' => $room['name']])); ?>">
                                            <span><?php echo e($class['seats'][$room['id']] ?? ''); ?></span>
                                        </label>
                                    </td>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                <td class="num nowrap">
                                    <?php if(! $class['in_session']): ?>
                                        <span class="muted">—</span>
                                    <?php elseif($complete): ?>
                                        <span class="cr-ok"><?php echo e($class['seated']); ?>/<?php echo e($class['students']); ?></span>
                                    <?php else: ?>
                                        <span class="cr-missing" title="<?php echo e(__('Some students have no seat.')); ?>"><?php echo e($class['seated']); ?>/<?php echo e($class['students']); ?></span>
                                    <?php endif; ?>
                                    <?php if($editable): ?>
                                        <form id="cr-form-<?php echo e($class['id']); ?>" method="POST" action="<?php echo e(route('exams.classes.assign', $exam)); ?>" class="cr-form">
                                            <?php echo csrf_field(); ?><input type="hidden" name="class_id" value="<?php echo e($class['id']); ?>">
                                            <button class="btn btn-sm cr-apply"><?php echo e(__('Apply')); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
            <div class="cr-msg small" role="status" aria-live="polite"></div>

            <h3 class="cr-title"><?php echo e(__('Attendance list of each room')); ?></h3>
            <?php $__currentLoopData = $grid['rooms']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $room): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <details class="cr-room" data-room="<?php echo e($room['id']); ?>" <?php if($i === 0): ?> open <?php endif; ?>>
                    <summary>
                        <strong><?php echo e($room['name']); ?></strong>
                        <span class="muted">— <?php echo e($room['count']); ?>/<?php echo e($room['capacity']); ?></span>
                        <?php if($room['mix']): ?><span class="muted small">· <?php echo e(collect($room['mix'])->map(fn ($n, $c) => $c.' : '.$n)->join(', ')); ?></span><?php endif; ?>
                    </summary>
                    <?php if($room['students'] === []): ?>
                        <p class="muted small"><?php echo e(__('Nobody is seated in this room yet.')); ?></p>
                    <?php else: ?>
                        <div class="cr-room-actions">
                            <a class="btn btn-sm" href="<?php echo e(route('exams.room.pdf', [$room['id'], 'list'])); ?>" target="_blank" rel="noopener"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'file','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'file','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php echo e(__('List (PDF)')); ?></a>
                            <a class="btn btn-sm" href="<?php echo e(route('exams.room.pdf', [$room['id'], 'attendance'])); ?>" target="_blank" rel="noopener"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'check','size' => '14']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'check','size' => '14']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?><?php echo e(__('Attendance sheet (PDF)')); ?></a>
                        </div>
                        <table class="cr-list no-stack">
                            <thead><tr><th class="num"><?php echo e(__('Seat')); ?></th><th><?php echo e(__('Student')); ?></th><th><?php echo e(__('Matricule')); ?></th><th><?php echo e(__('Class')); ?></th></tr></thead>
                            <tbody>
                                <?php $__currentLoopData = $room['students']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr><td class="num"><?php echo e($s['seat']); ?></td><td><?php echo e($s['name']); ?></td><td><code><?php echo e($s['matricule']); ?></code></td><td><?php echo e($s['class']); ?></td></tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </details>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </div>
</section>

<?php if (! $__env->hasRenderedOnce('2ad75d61-4ce3-413e-bf22-b124a30f4f61')): $__env->markAsRenderedOnce('2ad75d61-4ce3-413e-bf22-b124a30f4f61'); ?>
<?php $__env->startPush('scripts'); ?>
<style>
    .cr-grid th small,.cr-grid td small{display:block;font-weight:400;color:var(--muted);font-size:11.5px;text-transform:none;letter-spacing:0}
    .cr-grid small.cr-full{color:var(--amber)}
    .cr-grid tbody th{text-align:left;font-weight:600;white-space:nowrap}
    .cr-grid tr.cr-out th{color:var(--muted)}
    .cr-cell{display:inline-flex;align-items:center;gap:6px;padding:4px 8px;border:1px solid var(--line);border-radius:6px;cursor:pointer;min-width:58px;justify-content:center}
    .cr-cell.on{background:rgba(var(--teal-rgb),.14);border-color:rgba(var(--teal-rgb),.4)}
    .cr-cell input{width:auto;margin:0}
    .cr-cell span{min-width:1.5em;font-variant-numeric:tabular-nums}
    .cr-cell:has(input:disabled){cursor:default;opacity:.8}
    .cr-ok{color:var(--green);font-weight:600}.cr-missing{color:var(--red);font-weight:600}
    .cr-form{display:inline}.cr-js .cr-apply{display:none}
    .cr-msg{min-height:1.4em;margin:8px 0}.cr-msg.err{color:var(--red)}.cr-msg.ok{color:var(--green)}
    #class-rooms.cr-busy{opacity:.6;pointer-events:none}
    .cr-title{margin:18px 0 8px}
    .cr-room{border:1px solid var(--line);border-radius:8px;padding:8px 12px;margin:0 0 8px}
    .cr-room summary{cursor:pointer}
    .cr-room-actions{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}
    .cr-list{margin-top:4px}
</style>
<script>
    // Each tick re-seats the class at once; the card is redrawn with the new lists.
    (function () {
        document.documentElement.classList.add('cr-js');
        document.addEventListener('change', async function (e) {
            const box = e.target.closest('#class-rooms input[type=checkbox][form^="cr-form-"]');
            if (!box) return;
            const card = document.getElementById('class-rooms');
            const form = document.getElementById(box.getAttribute('form'));
            const open = [...card.querySelectorAll('details.cr-room[open]')].map((d) => d.dataset.room);
            card.classList.add('cr-busy');
            let res, data = {};
            try {
                res = await fetch(card.dataset.url, {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                data = await res.json().catch(() => ({}));
            } catch (err) { res = {ok: false}; }
            if (!res.ok) {
                box.checked = !box.checked;
                card.classList.remove('cr-busy');
                const msg = card.querySelector('.cr-msg');
                msg.textContent = data.message || (data.errors ? Object.values(data.errors)[0][0] : <?php echo json_encode(__('The change could not be saved.'), 15, 512) ?>);
                msg.className = 'cr-msg small err';
                return;
            }
            card.outerHTML = data.html;
            const fresh = document.getElementById('class-rooms');
            fresh.querySelectorAll('details.cr-room').forEach((d) => { d.open = open.includes(d.dataset.room); });
            const msg = fresh.querySelector('.cr-msg');
            if (msg) { msg.textContent = data.message + ' ' + <?php echo json_encode(__('Refresh the page to see the detailed room plan.'), 15, 512) ?>; msg.className = 'cr-msg small ok'; }
        });
    })();
</script>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/exams/_class_rooms.blade.php ENDPATH**/ ?>