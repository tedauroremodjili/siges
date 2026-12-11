<?php ($catalogue = \App\Domain\School\Modules\ModuleCatalogue::class); ?>
<?php ($enabled = old('modules', $school->exists ? $school->enabledModules() : $catalogue::keys())); ?>
<?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['title' => __('Modules'),'icon' => 'layers','id' => 'modules-card']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Modules')),'icon' => 'layers','id' => 'modules-card']); ?>
    <p class="muted small"><?php echo e(__('A disabled module hides its pages and refuses its permissions for everyone in the school. Role permissions are kept and come back when the module is enabled again.')); ?></p>
    <?php $__currentLoopData = $catalogue::keys(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($core = $catalogue::isCore($module)); ?>
        <?php ($requires = $catalogue::requires($module)); ?>
        <label class="check module-row">
            <?php if($core): ?>
                <input type="checkbox" checked disabled>
                <input type="hidden" name="modules[]" value="<?php echo e($module); ?>">
            <?php else: ?>
                <input type="checkbox" name="modules[]" value="<?php echo e($module); ?>" data-module="<?php echo e($module); ?>" data-requires="<?php echo e(implode(',', $requires)); ?>" <?php if(in_array($module, $enabled, true)): echo 'checked'; endif; ?>>
            <?php endif; ?>
            <strong><?php echo e(__('enums.perm_group.'.$module)); ?></strong>
            <span class="muted small"><?php echo e(trans_choice(':count permission|:count permissions', count($catalogue::permissions($module)))); ?></span>
            <?php if($core): ?><span class="badge badge-gray"><?php echo e(__('core')); ?></span><?php endif; ?>
            <?php if($requires): ?><span class="muted small">— <?php echo e(__('requires')); ?>: <?php echo e(collect($requires)->map(fn ($r) => __('enums.perm_group.'.$r))->join(', ')); ?></span><?php endif; ?>
        </label>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php $__env->startPush('scripts'); ?>
<script>
    // Keep the module choice consistent: enabling a module enables its requirements, disabling one disables its dependents.
    (function () {
        const boxes = [...document.querySelectorAll('#modules-card input[data-module]')];
        const box = (key) => boxes.find((b) => b.dataset.module === key);
        const requires = (b) => (b.dataset.requires || '').split(',').filter(Boolean);
        function enable(b) { requires(b).forEach((r) => { const rb = box(r); if (rb && !rb.checked) { rb.checked = true; enable(rb); } }); }
        function disable(key) { boxes.filter((b) => b.checked && requires(b).includes(key)).forEach((b) => { b.checked = false; disable(b.dataset.module); }); }
        boxes.forEach((b) => b.addEventListener('change', () => b.checked ? enable(b) : disable(b.dataset.module)));
    })();
</script>
<?php $__env->stopPush(); ?>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/admin/schools/_modules.blade.php ENDPATH**/ ?>