
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['current' => null, 'initials' => '?', 'label' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['current' => null, 'initials' => '?', 'label' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div class="photo-input" data-photo-input>
    <div class="photo-preview" data-photo-preview>
        <?php if($current): ?><img src="<?php echo e($current); ?>" alt=""><?php else: ?><span><?php echo e($initials); ?></span><?php endif; ?>
    </div>
    <div class="photo-body">
        <label for="f-photo" class="photo-label"><?php echo e($label ?? __('Photo')); ?> <span class="muted small">· <?php echo e(__('optional')); ?></span></label>
        <input type="file" name="photo" id="f-photo" accept="image/jpeg,image/png,image/webp">
        <div class="hint"><?php echo e(__('JPG, PNG or WebP, 2 MB at most. You can add it later.')); ?></div>
        <?php if($current): ?>
            <label class="check small"><input type="checkbox" name="remove_photo" value="1"> <?php echo e(__('Remove the current photo')); ?></label>
        <?php endif; ?>
        <?php $__errorArgs = ['photo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
</div>
<?php if (! $__env->hasRenderedOnce('d0428eb2-eb14-4b82-9dd9-ff675b66ba7d')): $__env->markAsRenderedOnce('d0428eb2-eb14-4b82-9dd9-ff675b66ba7d'); ?>
<?php $__env->startPush('scripts'); ?>
<script>
document.querySelectorAll('[data-photo-input]').forEach(function (box) {
    const input = box.querySelector('input[type=file]');
    const preview = box.querySelector('[data-photo-preview]');
    input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        if (!file) return;
        const img = document.createElement('img');
        img.alt = '';
        img.src = URL.createObjectURL(file);
        preview.replaceChildren(img);
        const remove = box.querySelector('input[name=remove_photo]');
        if (remove) remove.checked = false;
    });
});
</script>
<?php $__env->stopPush(); ?>
<?php endif; ?>
<?php /**PATH C:\Users\HP\Documents\siges\resources\views/components/photo-input.blade.php ENDPATH**/ ?>